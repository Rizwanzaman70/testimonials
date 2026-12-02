# Design

## Context

The repository is a Laravel 13 starter kit with Inertia v3, Tailwind v4, shadcn/ui, Laravel
Cashier 16, Laravel Fortify 1.37 and Pest 4. The dev and production database is MySQL 8.4 LTS.
The schema today contains only `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`,
`jobs`, `job_batches`, `failed_jobs`, `passkeys`, `subscriptions` and `subscription_items`.

Constraints that shape the approach:

- **Additive only.** Existing migrations are already applied in at least one environment. Every
  schema change must therefore ship as a new migration; no existing migration may be edited and
  no existing table may lose a column.
- **Cashier's `subscriptions` table is Cashier's own.** It was created by the Cashier package
  migration and its columns are consumed by `Laravel\Cashier\Subscription`. Extending it means
  adding a new migration against that table, not editing the package migration.
- **MySQL composite foreign keys require a leftmost-prefix unique index on the referenced
  columns.** The cross-space integrity constraints therefore force `UNIQUE (id, space_id)` onto
  `testimonials`, `space_fields` and `embeds`, which in turn fixes the migration order: those three
  migrations must run before `testimonial_values` and `embed_field_visibility`.
- **`config/testimonials.php` does not exist yet.** The schema references configuration for themes,
  field limits, plan defaults, retention windows, analytics thresholds and the versioned
  disclosure wording, so the config file is part of this change, not a later one.
- **No `.ai/rules` directory exists** in this repository, so the Laravel Boost guidelines in
  `AGENTS.md` are the governing conventions: `php artisan make:*` for file creation, `#[Fillable]`
  and `#[Hidden]` attributes on models (matching the existing `User` model), PHPDoc blocks over
  inline comments, curly braces, explicit return types, and Pest for tests.

## Goals / Non-Goals

**Goals:**

- Land the reconciled schema from `docs/data-model.md` v2.0 exactly as specified, so that every
  later capability can be implemented against it without a second migration pass.
- Express every behavioural rule that the schema is responsible for — the visibility predicate,
  the ownership scope, the email normalisation, the field-type change policy — as code that the
  later capabilities will call, rather than leaving them implicit in the column definitions.
- Keep the integrity guarantees in the database so that a bug in a later write path cannot leak
  cross-tenant or cross-space data.
- Keep the change reversible: every migration has a working `down()`.

**Non-Goals:**

- No application behaviour. There are no controllers, routes, Inertia pages, public endpoints,
  form submission, inbox, embed rendering, Stripe Checkout, webhook handlers, deletion service,
  purge command or analytics aggregation in this change.
- No migration is run and no database is modified as part of this change.
- No change to Cashier's or Fortify's behaviour, and no new dependency.
- The consent-withdrawal endpoint, the scheduled purge command and the durable asset-cleanup
  queue are specified in the data model but implemented by later changes; this change only creates
  the columns and tables they will use.
- **Deferred by design, and named here so the distinction is not lost.** The following are
  explicitly _not_ implemented by this change and must not be pulled into it: the authorised
  space/testimonial restoration service and its quota check; the controlled deletion and
  asset-cleanup service; the consent-withdrawal endpoint; the public form submission path; the
  embed rendering path; Stripe Checkout; and Stripe webhook processing. What this change provides
  for each of them is the schema, the models, the shared scopes and the model-level rules they
  will call.

## Decisions

### D1 — Composite foreign keys for cross-space integrity, with a server-derived `space_id`

**Decision.** `testimonial_values` and `embed_field_visibility` each carry a `space_id` column
that is written by the server from the trusted parent record, and each is bound to **both** of its
parents by composite foreign keys:

- `testimonial_values (testimonial_id, space_id)` → `testimonials (id, space_id)`
- `testimonial_values (space_field_id, space_id)` → `space_fields (id, space_id)`
- `embed_field_visibility (embed_id, space_id)` → `embeds (id, space_id)`
- `embed_field_visibility (space_field_id, space_id)` → `space_fields (id, space_id)`

The parent tables carry `UNIQUE (id, space_id)` to satisfy MySQL's referenced-column rule.

**Rationale.** This is the one place the design permits a second space reference, and it is not a
second ownership route: `spaces.user_id` remains the only place a user is recorded. The column
exists purely so the database can reject an answer or a visibility row that points at another
space's field or parent. Server validation alone would not be enough — a write path that forgets
the check would silently create the bad row.

**Both composite foreign keys are required, not one.** For `embed_field_visibility` the
`(embed_id, space_id)` key binds the row to its embed and the `(space_field_id, space_id)` key
binds it to its field definition; either key on its own leaves a cross-space hole open, because
the row's `space_id` would be constrained against only one of its two parents. The same pair is
required on `testimonial_values`. Both must be present in the migrations, and the database-level
tests must prove that a mismatched cross-space reference is rejected by the constraint and not
merely by application validation.

**Derivation.** The integrity-only `space_id` on both child tables is derived from the trusted
parent record — for `testimonial_values` from the testimonial's space, for
`embed_field_visibility` from the embed's space — and never accepted from client input.

**Alternative considered — single-column foreign keys plus application validation.** Rejected: it
makes the guarantee depend on every future write path remembering the check, which is exactly the
class of bug that leaks data across tenants. The cost is the extra composite indexes on three
parent tables, which is a small, fixed price.

**Alternative considered — a separate `space_id` on the pivot without composite keys.** Rejected:
the column would then be decorative, able to disagree with the parent rows, and the constraint
would be unenforceable.

### D2 — The migration order is fixed by the composite key dependency chain

**Decision.** Eleven migrations in this order — **two** additive migrations that extend existing
tables and **nine** `create_…` migrations that add new product tables:

1. `add_timezone_to_users_table` — **additive** (extends `users`)
2. `create_plans_table`
3. `create_plan_stripe_prices_table`
4. `add_plan_and_period_columns_to_subscriptions_table` — **additive** (extends `subscriptions`)
5. `create_spaces_table`
6. `create_space_fields_table` — includes `UNIQUE (id, space_id)`
7. `create_testimonials_table` — includes `UNIQUE (id, space_id)`
8. `create_testimonial_values_table` — composite FKs to 7 and 6
9. `create_embeds_table` — includes `UNIQUE (id, space_id)`
10. `create_embed_field_visibility_table` — composite FKs to 9 and 6
11. `create_webhook_events_table`

The timestamps follow the existing convention in `database/migrations/` (the package migrations
use `2026_12_02_045353_…`-style names), so the new files are dated after those and sort after
them.

**Rationale.** MySQL refuses to create a foreign key whose referenced columns are not covered by
a leftmost-prefix unique index. Migrations 8 and 10 therefore cannot run before 6, 7 and 9.

**Alternative considered — one consolidated migration.** Rejected: a single migration would make
the `down()` ordering brittle and would put eleven unrelated tables in one file, against the
repository's one-table-per-migration convention.

**Alternative considered — add the composite indexes in a later migration.** Rejected: it would
leave the intermediate schema in a state where the child tables cannot be created, splitting one
logical change across two deploys.

### D3 — `ON DELETE` rules are chosen so soft deletion and field retirement are safe

**Decision.**

| Relationship                                                                        | Rule     | Reason                                                                                          |
| ----------------------------------------------------------------------------------- | -------- | ----------------------------------------------------------------------------------------------- |
| `spaces.user_id` → `users`                                                          | CASCADE  | Account deletion removes owned spaces                                                           |
| `space_fields.space_id` → `spaces`                                                  | CASCADE  | Field definitions die with their space                                                          |
| `embeds.space_id` → `spaces`                                                        | CASCADE  | Embeds die with their space                                                                     |
| `embed_field_visibility (embed_id, space_id)` → `embeds (id, space_id)`             | CASCADE  | Visibility rows die with the embed, and the row cannot reference another space's embed          |
| `embed_field_visibility (space_field_id, space_id)` → `space_fields (id, space_id)` | CASCADE  | Visibility rows die with the field, and the row cannot reference another space's field          |
| `embed_field_visibility.space_id` → `spaces`                                        | CASCADE  | Belt-and-braces for the integrity column                                                        |
| `testimonials.space_id` → `spaces`                                                  | RESTRICT | A space cannot be removed while testimonials remain; the deletion service removes them first    |
| `testimonial_values (testimonial_id, space_id)` → `testimonials (id, space_id)`     | CASCADE  | Answers die with the testimonial, and the row cannot reference another space's testimonial      |
| `testimonial_values (space_field_id, space_id)` → `space_fields (id, space_id)`     | RESTRICT | An answered field cannot be permanently deleted; the row cannot reference another space's field |
| `testimonial_values.space_id` → `spaces`                                            | CASCADE  | Integrity column                                                                                |
| `subscriptions.plan_id` → `plans`                                                   | SET NULL | A removed plan must not delete a live subscription; a null plan grants no entitlement           |
| `plan_stripe_prices.plan_id` → `plans`                                              | RESTRICT | Price history must never be cascade-destroyed                                                   |

**Rationale.** `testimonials.space_id` is RESTRICT precisely because the permanent purge has to
remove a space's testimonials before removing the space — the deletion service owns that ordering,
and the database should refuse to let the order be got wrong.

`space_fields → testimonial_values` is RESTRICT for a related but distinct reason. An answered
field carries the respondent's historical answers, and the answers are the evidence. A CASCADE
rule would make a single stray `DELETE` on `space_fields` silently destroy the answer history of
every testimonial that field ever collected. RESTRICT refuses the deletion instead, so the
historical answers can only be destroyed by removing the testimonial that holds them — which is
the ordering the permanent purge already needs to follow.

**The two rules are deliberately different, and the difference is about retention rather than
symmetry.** `embed_field_visibility` holds rendering preferences — "show this field in this
embed" — and no respondent data at all. Its key to `space_fields` is therefore CASCADE: once the
embed is gone, or the field definition is permanently removed, the preference is meaningless and
nothing is lost by removing it. `testimonial_values` holds the respondent's actual answers, so its
key is RESTRICT. The two rules differ because the retention requirements differ.

**Retirement still preserves answers.** Retirement sets `lifecycle = 'retired'` rather than
deleting the row, so no `ON DELETE` rule fires and the answers survive. The RESTRICT rule only
constrains a _permanent_ deletion of the field row.

**Corrected dependency ordering for the deferred permanent purge.** The purge is a two-phase
operation and the database now enforces the relational phase's ordering:

1. Delete the space's **testimonials** first. This cascades to `testimonial_values`, removing
   the answers along with the testimonials that hold them.
2. Delete the space. This cascades to `space_fields` and `embeds`, and therefore to
   `embed_field_visibility`.

Step 2 alone would fail with a constraint violation, because the `testimonial_values` rows still
reference the `space_fields` rows. This is the intended failure mode: the deletion service owns
the ordering, and the database refuses to let the order be got wrong.

**Alternative considered — CASCADE on `testimonial_values.space_field_id`.** Rejected: a single
stray deletion of a field definition would silently destroy the historical answers of every
testimonial that field collected, with no constraint violation and no audit trail.

**Soft deletion does not change these rules.** `SoftDeletes` (D4) deletes rows by setting
`deleted_at`, so none of the cascades above fire on a soft delete; the child rows remain exactly
as they were, which is what the recovery contract requires. The rules above describe what happens
on a _permanent_ deletion, which today only the controlled deletion and asset-cleanup service
will perform. That service is not implemented in this change.

**Both composite foreign keys are required.** `embed_field_visibility` carries two composite
foreign keys, not one: `(embed_id, space_id)` → `embeds (id, space_id)` and
`(space_field_id, space_id)` → `space_fields (id, space_id)`. The first binds the row to its
embed; the second binds it to its field definition. Either one alone would leave a hole — the
first would still allow a row to point at another space's field definition, and the second would
still allow a row to point at another space's embed. `testimonial_values` carries the same pair of
composite foreign keys against `testimonials` and `space_fields`.

**Alternative considered — CASCADE on `testimonials.space_id`.** Rejected: it would let a space be
deleted without its testimonials being purged alongside, breaking the durable asset-cleanup
contract (assets whose rows are gone would be orphaned with no path recorded).

### D4 — Soft deletion uses Laravel's native `SoftDeletes` trait

**Decision.** `spaces` and `testimonials` carry a nullable `deleted_at` timestamp, and both models
use Eloquent's native `SoftDeletes` trait. Normal Eloquent queries therefore exclude soft-deleted
records by default, with no explicit `whereNull('deleted_at')` needed at the call site. The
authorised recovery path uses `withTrashed()` to reach deleted records and `onlyTrashed()` to
select them, and the trait's `restore()` is used to bring a record back. Permanent deletion
(`forceDelete()`) is never called directly from a request path; it is reserved for the controlled
deletion and asset-cleanup service, which is implemented by a later change and is **not** part of
this change.

**Rationale.** The trait is the framework-native mechanism, it is what a Laravel reviewer expects
to see on a soft-deletable model, and it makes the default safe: a query that forgets to exclude
deleted rows cannot accidentally leak them. The earlier draft of this design used a bare
`deleted_at` column with an explicit filter at every call site, on the reasoning that a global
scope hides deleted rows from the owner's "deleted items" view. That reasoning is wrong for this
product: `withTrashed()` and `onlyTrashed()` are the framework's own answers to exactly that
requirement, so there is no need to trade a safe default for an explicit-but-easily-forgotten
filter.

**What the trait does _not_ do — the important caveat.** The trait's global scope applies to the
model that uses it. It does **not** cascade: soft-deleting a space does not soft-delete its
testimonials, field definitions or embeds, and soft-deleting a testimonial does not soft-delete its
variable answers. Those child rows remain visible to their own queries. Any code that needs to
respect a deleted parent must say so explicitly:

- The `PubliclyVisible` scope checks the parent space's deletion state explicitly (see D5).
- Quota counting and analytics must join or filter on the parent's deletion state explicitly.
- Raw SQL and join queries must add their own `deleted_at IS NULL` predicates; the trait's scope
  is not applied to hand-written SQL.

**Slug release is unaffected.** `SoftDeletes` only manages the `deleted_at` column and the query
scope. Releasing the slug and preserving it in `deleted_slug` remains the space model's explicit
responsibility, performed when the space is soft-deleted — the trait does not and cannot do it.

**Restoration and permanent deletion are downstream concerns.** The trait provides `restore()` and
`forceDelete()`; it does not provide the authorisation, quota check, recovery-deadline check or
asset cleanup that surround them. Restoration must eventually pass through the authorised,
quota-checked restoration service, and permanent deletion must eventually pass through the
controlled deletion and asset-cleanup service. Neither service is implemented in this change.

**Alternative considered — a bare `deleted_at` column with explicit filters at each call
site.** Rejected. It makes the safe behaviour opt-in and therefore easy to forget, and it
reimplements a framework feature that the project already depends on.

**Alternative considered — using `SoftDeletes` and adding a global scope to opt deleted rows back
in everywhere.** Rejected: it defeats the purpose of the trait's default and would reintroduce the
same footgun by another route.

### D4a — Soft deletion on a parent does not filter child queries

**Decision.** The `SoftDeletes` trait's global scope applies only to the model that declares it.
Soft-deleting a space SHALL NOT automatically exclude its testimonials, field definitions or
embeds from their own queries, and soft-deleting a testimonial SHALL NOT exclude its variable
answers. Code that must respect a deleted parent SHALL filter on the parent's deletion state
explicitly, either through a relationship constraint (`whereHas('space', …)`) or through an
explicit `deleted_at IS NULL` predicate in raw SQL and joins.

**Rationale.** This is the single most likely source of a leak in the implementation: a query
such as "count a space's testimonials" would return the testimonials of a soft-deleted space
unless the parent state is checked. Making the caveat explicit in the design and covering it with
acceptance tests is the mitigation.

**Alternative considered — cascading the parent's soft deletion to its children.** Rejected: the
data model requires that a soft-deleted space's testimonials and embeds be preserved intact for
recovery, and that a restored space not automatically resurrect testimonials that were
individually deleted. Cascading would destroy that distinction.

### D5 — The visibility predicate and the ownership scope are shared model concerns

**Decision.** Two traits under `app/Models/Concerns/`:

- `PubliclyVisible` — `scopePubliclyVisible(Builder $query)`, which applies all six conditions
  of the canonical predicate, including `whereHas('space', …)` for the parent-space condition.
- `BelongsToUserThroughSpace` — `scopeOwnedBy(Builder $query, User $user)`, which resolves
  ownership through the space relationship.

The `PubliclyVisible` scope SHALL check `consent_withdrawn_at IS NULL` explicitly, as one of the
six canonical conditions.

**Rationale.** The predicate is the single most security-relevant rule in the product, and the
whole point of centralising it is that a caller cannot omit the parent-space condition. Making it
a scope on the model — rather than a helper that returns a query builder — means the space
condition is inside the scope and a caller cannot forget it. The trait is applied to
`Testimonial`; the ownership trait is applied to every model that hangs off a space
(`Testimonial`, `TestimonialValue`, `SpaceField`, `Embed`, `EmbedFieldVisibility`).

**Interaction with `SoftDeletes`.** `Testimonial` uses `SoftDeletes` (D4), so the scope's own
"not deleted" condition is belt-and-braces against a caller who has called `withTrashed()`. That
is deliberate: `scopePubliclyVisible()` must hold even when the caller has explicitly asked for
trashed rows, because a public surface must never render a deleted testimonial. The scope's
parent-space condition is _not_ belt-and-braces — as D4a records, `whereHas('space', …)` is the
only thing excluding a soft-deleted space's testimonials, and the scope MUST include it.

**Alternative considered — a service class returning a builder.** Rejected: the trait keeps the
rule attached to the model it constrains, and makes it composable in the chain without a static
entry point.

### D6 — Controlled vocabularies are PHP enums, not string constants

**Decision.** Backed string enums under `app/Enums/`: `SpaceStatus`, `FieldType`, `FieldMode`,
`FieldLifecycle`, `EmbedLayout`, `EmbedThemeMode`, `WebhookEventStatus`, `BillingInterval`.

**Rationale.** The data model defines eight closed vocabularies. Enums give one definition of the
allowed values that the model cast, the validation rule and the migration default can all share.
The enum cases provide the single source of truth for the allowed values, so the model cast, the
migration default and the validation rule cannot drift apart.

**Alternative considered — plain strings plus validation rule arrays.** Rejected: it triples the
list of allowed values across the model, the request validation and the migration, and the
divergence risk is exactly what the data model was written to eliminate.

### D7 — `users.timezone` and email normalisation are applied on write, in the model

**Decision.** `User::normalizeEmail()` and `Testimonial::normalizeEmail()` are static helpers that
trim and lowercase. The `User` model's `creating`/`saving` hook normalises the email before it is
stored.

For `Testimonial` the two columns have different jobs, and the model treats them differently:

- `email` preserves the respondent's **original** email representation as submitted, subject only
  to ordinary input validation (well-formedness, length). It is not rewritten, lowercased or
  otherwise rewritten by the model.
- `email_normalized` holds the **trimmed, lowercase** form derived from `email`, and is the column
  used for analytics and for comparisons between addresses.

The two columns are kept in step on create and on update: whenever `email` is written, the model
recomputes `email_normalized` from it. When an authorised owner corrects a respondent's address,
the correction lands in `email` and `email_normalized` is recomputed from the corrected value.

**Rationale.** The data model requires the normalised form to be kept in step with the original on
every write. Doing it in a model event means no write path — a factory, a seeder, an admin
script, a test — can produce a row where the two disagree. Keeping the original representation
in `email` is a deliberate separation: the original is what the respondent typed and is what a
correction rewrites, while the normalised form is a derived index key.

**No provider-specific normalisation.** Neither the model nor the migration applies dot removal
or plus-address stripping. `foo.bar+baz@example.com` and `foobar@example.com` are distinct
addresses for this product's purposes, and collapsing them would merge two different people into
one analytics row. User account email normalisation remains governed by the existing
authentication design (Fortify), which is out of scope for this change.

**Alternative considered — normalising only in form requests.** Rejected: it leaves the invariant
undefended for every write path that is not a form request.

**Alternative considered — lowercasing `email` itself.** Rejected: it discards the respondent's
original representation, which the data model requires to be preserved.

### D8 — `email_normalized` is a stored column, not a computed one

**Decision.** `testimonials.email_normalized` is a stored, indexed column maintained alongside
`email`, holding the trimmed, lowercase derivation of `email` (see D7). `email` itself keeps the
respondent's original representation.

**Rationale.** Unique-submitter analytics counts distinct normalised addresses across an owner's
spaces. A stored column with an index makes that a plain `COUNT(DISTINCT …)`. Generating it in
MySQL as a generated column was considered and rejected: MySQL's generated-column expression rules
make the lower/trim semantics awkward, and a stored value keeps the normalisation logic in one
place — the PHP helper — instead of splitting it across the model and the schema.

**Alternative considered — a MySQL generated column.** Rejected for the drift risk: the PHP
normaliser and the SQL expression would be two implementations of the same rule.

### D8a — Consent evidence is immutable, and the withdrawal timestamp is not arbitrarily editable

**Decision.** The original consent evidence on a testimonial — `consented_at`,
`consent_text_version` and the original submission timestamp (`created_at`) — is immutable once
written. Ordinary owner editing and ordinary mass assignment MUST NOT be able to modify any of
them: they are excluded from the model's fillable set and from any general "update attributes"
path.

`consent_withdrawn_at` is likewise not part of the fillable set and cannot be set by ordinary
owner editing or mass assignment. It is, however, deliberately **not** made impossible to set:
an explicitly authorised withdrawal operation must eventually be able to write it. The model
therefore exposes a narrow, explicit method for that operation rather than making the column
globally un-writable, and the operation that calls it — the withdrawal endpoint — is implemented
by a later change and is **not** part of this change.

The `PubliclyVisible` scope checks `consent_withdrawn_at IS NULL` explicitly, as one of the six
canonical conditions (see D5).

**Rationale.** The consent evidence is the record that a respondent agreed to a specific wording
at a specific time. If ordinary editing could rewrite it, the record would prove nothing, and a
dispute over consent would be unanswerable. Making the evidence immutable is therefore a hard
requirement rather than a nicety.

The withdrawal timestamp needs the opposite treatment. If immutability were applied to it too,
withdrawal would become impossible — a testimonial that a respondent asked to be taken down
could never be marked as withdrawn, and the public visibility predicate would keep rendering it.
The requirement is not "the field is immutable" but "the field cannot be changed by accident or
by ordinary editing; only an explicitly authorised operation may change it". Making it globally
un-writable would satisfy the first half of that and break the second.

**Alternative considered — making `consent_withdrawn_at` immutable like the other consent
fields.** Rejected: it would make a legitimate consent withdrawal impossible, which the data model
requires to remain possible.

**Alternative considered — leaving all four fields fillable and relying on the request layer to
protect them.** Rejected: it leaves the invariant undefended for every write path that is not a
request, exactly like the normalisation decision in D7.

### D9 — `config/testimonials.php` is created now, as the schema's configuration source

**Decision.** The config file is added with: `themes` (Minimal, Bold, Classic and their tokens),
`fields` (the custom-field, label and answer length limits), `plans` (the seeded tier defaults
and Stripe expectations), `retention` (the recovery window and webhook payload retention),
`analytics` (the range presets and granularity thresholds), `rate_limits` (the per-IP and
per-IP-plus-email submission thresholds), `disclosure` (the versioned wording map) and `stripe`
(the Price identifier and the expected currency, amount and interval).

**Rationale.** The schema encodes configuration-derived defaults — the `spaces.theme` default of
`minimal`, `space_fields.mode` default of `off`, the `users.timezone` default of `UTC`, the plan
seed values. If the config file did not exist, those defaults would have to be hard-coded in the
migrations, which is exactly what the data model forbids.

**Alternative considered — defer the config file to the capability that first needs it.** Rejected:
the migrations need it in this change.

### D10 — The disclosure wording is version-controlled configuration, not a table

**Decision.** `config/testimonials.php` holds a `disclosure.versions` map of version key → wording.
Historical versions are never removed or edited. The `testimonials.consent_text_version` column
holds the key.

**Rationale.** The data model chose configuration over a table deliberately: there is no
disclosure-version administration interface in the MVP, and configuration gives a git history of
every wording revision, which is what makes a historic version reproducible exactly. The known
trade-off — reconstructing a historic wording requires git history rather than a database row — is
accepted.

### D11 — `plan_stripe_prices` is a separate table from `plans.stripe_price_id`

**Decision.** `plans` carries a nullable `stripe_price_id` for the current active Price, and
`plan_stripe_prices` holds the full historical mapping.

**Rationale.** When a plan's price changes, the old Price must keep resolving to that plan, or
every existing subscription on the old Price silently loses its entitlement. `plans.stripe_price_id`
alone cannot express that; a separate mapping table can. The data model accepts the mild
redundancy — the current Price appears in both places — because it buys a stable plan row that
reads directly and a history table that is never rewritten.

### D12 — The Stripe log channel is a configured Laravel channel, and the ledger stays the source of truth

**Decision.** A `stripe` channel is added to `config/logging.php` with its own driver, path and
retention settings driven by environment variables. The `webhook_events` table remains the durable
processing ledger; the log channel is for operational troubleshooting only.

**Rationale.** The two serve different purposes: the ledger is queried by the application and is
the idempotency gate, while the channel is a rotated operational stream. Keeping them separate
means log retention can be short while the ledger retains processing records long enough to
detect duplicate deliveries.

**Alternative considered — writing Stripe events only to the application log.** Rejected: the
data model requires Stripe activity to be filterable and retainable independently of application
errors.

### D13 — Factories for every model, and a seeder that creates only plans

**Decision.** A factory for each of the nine new models, using the existing `UserFactory` as the
style reference. `Database\Seeders\PlanSeeder` creates the plan catalogue idempotently, keyed on
slug, but it is deliberately **not** a blanket `updateOrCreate` over every column:

- The seeder creates a plan row only when the slug does not already exist.
- On an existing plan, it does **not** overwrite `price_amount`, `currency`, `stripe_price_id`,
  `stripe_price_active`, or the plan's limits. Existing pricing, currency, active Stripe Price
  identifiers and their history are preserved.
- The historical mapping in `plan_stripe_prices` is never overwritten with a different Stripe
  Price identifier. A new Price for an existing plan is added as an additional mapping row by an
  explicit billing-configuration action, not by re-running the seeder.
- Re-running the seeder is therefore safe in production: it is idempotent in the sense that it
  never destroys or silently reprices live configuration.

`DatabaseSeeder` is inspected before it is changed. It currently creates a `Test User`; that
behaviour is left intact, and `PlanSeeder` is called from it only if that inspection confirms the
call is appropriate. Catalogue verification in this change uses an explicit
`db:seed --class=PlanSeeder` invocation rather than running the whole seeder set.

**Rationale.** The `AGENTS.md` guidance is to create useful factories and seeders with new
models. The plan catalogue is the only thing in this change with reference data that must exist
in any environment; everything else has no meaningful seed. The data model explicitly forbids
seeding demonstration testimonials, so `DatabaseSeeder` must not create any.

**Separating catalogue creation from billing configuration.** The catalogue — which tiers exist,
what they are called — is reference data that the seeder owns. The billing configuration — the
live Stripe Price identifiers, the amount, the currency — is a decision that only a human who has
confirmed it with Stripe may make. A seeder that overwrites billing configuration on every run
would make an unconfirmed price authoritative the first time it was run against a live database.
The seeder therefore only creates what does not exist, and changing live pricing is a separate,
deliberate act.

**Live Checkout stays disabled.** Until the pricing and the Stripe configuration are actually
confirmed, the Checkout path is not enabled. This change does not implement Checkout at all, and
the seeded amount and currency are provisional defaults read from configuration (see D9 and the
Open Questions section).

**Alternative considered — a blanket `updateOrCreate` over every plan column.** Rejected: it
makes a routine `db:seed` capable of silently repricing a live plan or repointing its Stripe
Price identifier, which is exactly the failure the data model's Price-history table exists to
prevent.

**Alternative considered — seeding a demonstration space and testimonials for local development.**
Rejected: the data model states that no demonstration or test testimonials are created and that
factories and environment-restricted seeders are used instead.

### D14 — The `stripe_id` uniqueness on `subscriptions` is left as Cashier created it

**Decision.** The `subscriptions` migration adds only `plan_id`, `current_period_start` and
`current_period_end`. It does not add a unique constraint on `stripe_id` — Cashier's own
migration already declares `stripe_id` unique, and re-declaring it would be a duplicate index.

**Rationale.** The data model lists `stripe_id` as unique, and it already is. Adding it again
would create a redundant index on every row for no benefit.

### D15 — `spaces.public_id` and `embeds.public_id` are `char(26)` ULIDs

**Decision.** Both are `char(26)`, generated with a ULID, unique, and generated once at creation.

**Rationale.** The data model specifies a 26-character lowercase alphanumeric identifier that is
lexicographically sortable and unguessable. A ULID gives both properties from a standard library
call. `char(26)` rather than `varchar(26)` because the length is fixed and the column is used in
index lookups on every public request.

**Alternative considered — `uuid`.** Rejected: a UUID is 36 characters and is not lexicographically
sortable by time, so index locality on insert would be worse.

### D16 — The public identifier is immutable at the application layer, and the schema guarantees uniqueness

**Decision.** `spaces.public_id` and `embeds.public_id` are generated by the server on creation and
are never writable afterwards. Two mechanisms enforce this, and they defend against different
things:

1. The identifier is **not mass-assignable**. A `create()` or `update()` call that passes the
   identifier in its payload has it silently discarded, so no request can choose it.
2. The identifier is **restored on every save**. Assigning to the attribute directly and then
   calling `save()` would otherwise persist the new value, because Eloquent's dirty-checking has
   no notion of "immutable". The `saving` hook puts the original value back, so the write is a
   no-op rather than a silent rewrite.

Both are provided by the `HasImmutablePublicId` concern, applied to `Space` and `Embed`.

**Rationale.** The identifier is the public route parameter for the Wall of Love page and for the
widget. If it could change, a published URL would silently start resolving to a different space,
and the old link would break for every person who had it.

**The enforcement boundary, stated honestly.** These are application-layer guarantees. They hold
for every write that goes through Eloquent — mass assignment, direct attribute assignment,
`fill()`, `forceFill()`, and the models' own methods. They do **not** hold for a raw database
update: a `DB::table(...)->update(...)`, a `DB::statement(...)`, a migration, or a console command
using the query builder would all be able to rewrite the identifier. Nothing in the schema prevents
that, because a `char(26)` column cannot carry a "never changes" constraint.

That boundary is documented rather than hidden. The guarantee the schema _does_ provide is
uniqueness: the column carries a unique index, so a raw update still cannot produce a duplicate
identifier, and the generator retries on the (vanishingly unlikely) collision.

**Collision handling.** The generator checks whether the candidate identifier is already taken and
retries, up to five times, before failing loudly. A ULID carries 80 bits of randomness, so a
collision is extraordinarily unlikely; it is handled rather than assumed away.

**Alternative considered — a database trigger.** Rejected: it would enforce the rule against raw
writes too, but it introduces a second, invisible source of truth for the identifier's value, and
it makes the trigger part of every deploy and rollback. The application-layer guarantee plus the
schema's uniqueness constraint is the simpler and more honest combination.

### D17 — Range constraints that the database enforces are declared explicitly

**Decision.** Two range constraints are enforced by the database rather than by application
validation alone:

- `testimonials`: `CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)`
- `embeds`: `CHECK (item_limit BETWEEN 1 AND 50)`

**Rationale.** A write path that forgets the range check would otherwise be able to store a rating
of two hundred or an embed limit of zero. Putting the constraint in the schema means the guarantee
holds for every write, including one that bypasses the application's validation entirely.

The schema builder of this framework version has no `check()` helper, so each constraint is
declared with an explicit `ALTER TABLE ... ADD CONSTRAINT ... CHECK` statement immediately after
the table is created.

**A null rating is permitted.** The rating is optional unless the parent space enables it, so the
constraint allows null.

### D18 — The embed's item limit and background colour are centrally configured

**Decision.** `embeds.item_limit` defaults to `12` and is bounded by `1` and `50`. The default and
the bounds are read from `config('testimonials.embeds.item_limit')`, and the database enforces the
bounds.

The embed's background colour is validated by a reusable `HexColor` rule that accepts only the
`#RRGGBB` form — a leading hash and exactly six hexadecimal digits.

**Rationale.** The limit bounds how much a single embed can render, which keeps a public widget
from becoming an unbounded query on a space with thousands of testimonials. The default and the
bounds are configuration so that they can be changed without a code change, while the database
constraint keeps the stored value usable whatever the configuration says.

The colour rule is strict on purpose. The stored value is written into a `style` attribute by the
embed renderer, so a named CSS colour, a three-digit shorthand, an alpha-channel notation or an
`rgb()` function is all refused rather than sanitised. The value that reaches the database is
therefore always safe to interpolate into a style attribute.

### D19 — Reserved slugs and reserved field keys live in one configuration source each

**Decision.** Two configuration lists are the single source of truth for the values that may not be
claimed:

- `config('testimonials.reserved_slugs')` — `s`, `api`, `admin`, `login`, `register`, `dashboard`,
  `billing`, `embed`, `assets`, `up`, plus the application's own route namespaces `w` and
  `widget`.
- `config('testimonials.reserved_field_keys')` — the six predefined respondent field keys, the
  mandatory testimonial core column names, and the testimonial record's internal and moderation
  column names.

Each list is enforced by exactly one reusable validation rule, `ReservedSlug` and
`ReservedFieldKey` respectively, and neither rule keeps its own copy of the list.

**Rationale.** A reserved slug that lives in two places is a reserved slug that one of the two
places will eventually forget. The application already serves `/up` (Laravel's health route),
`/dashboard`, `/login`, `/register` and `/settings`, and it reserves `/s` for the public
collection page, `/w` for the Wall of Love page and `/widget` for the embed.

A field key that collided with a core column name would make the answer row ambiguous: an answer
looked up by field key would be indistinguishable from the typed core column of the same name. A
field key that collided with a predefined key would make the two indistinguishable in the
published response.

**Custom field identifiers remain server-generated.** A custom field's key is generated on
creation and never changes; a supplied key for a custom field is discarded. The reserved-key rule
defends the boundary, and the server-generated key is what makes the collision unreachable in the
first place.

### D20 — The public identifier's write-time protection is complemented by a write-time consent guard

**Decision.** An ordinary application operation SHALL NOT newly select a testimonial for the Wall
of Love unless consent was granted and has not been withdrawn. The guard is enforced by the
`Testimonial` model's `saving` hook, and it applies only when the Wall of Love flag is being
_raised_.

The guard does not prevent the operations that take a testimonial _away_ from the public surfaces:
withdrawing consent, hiding it, deselecting it, and deleting it all remain possible. A testimonial
that was already selected before its consent was withdrawn keeps its selection; the guard is about
not _newly_ making a public claim the respondent never authorised.

**Rationale.** The canonical read-time scope already refuses to render a testimonial without
consent. The write-time guard closes the other half of the problem: it stops the row from
_claiming_ to be published when it is not, so that an inconsistent record cannot be created in the
first place by an ordinary write path.

**The read-time scope remains independently protective.** The two mechanisms are not alternatives.
The scope is the guarantee; the guard is the belt to its braces. A row written straight to the
database — bypassing the model entirely — is still excluded from the public results, and there is
a test that proves it.

**Alternative considered — a database CHECK constraint.** Rejected: the constraint would have to
express "the Wall of Love flag may only be true when consent was granted and not withdrawn", which
is a conditional on two other columns that the withdrawal operation is itself allowed to change.
Enforcing it in the model keeps the withdrawal operation legal.

## Risks / Trade-offs

- **[The public identifier's immutability is an application-layer guarantee, and a raw database
  update can still rewrite it]** → This boundary is stated in D16 rather than hidden. The
  mass-assignment guard and the save-time restore hold for every write that goes through Eloquent.
  They do not hold for a raw `DB::table(...)->update(...)`, a `DB::statement(...)`, a migration, or
  a console command using the query builder. The schema's contribution is the unique index, which
  still prevents a duplicate identifier from being produced by such a write. Mitigated by tests
  that assert the application-layer behaviour and a test that proves the unique index still rejects
  a duplicate written directly to the database.
- **[A `RESTRICT` foreign key on `testimonial_values.space_field_id` makes a field deletion fail
  while answers remain]** → This is intentional and is documented in D3. The database refuses to
  remove an answered field, so the historical answers cannot be destroyed by a stray deletion. The
  permanent purge removes the testimonials first, which cascades to the answers, and only then
  removes the space, which cascades to the field definitions. If the deletion service is not
  implemented, the failure mode is a clear constraint violation rather than silent data loss.
- **[The test suite's destructive refresh runs as `root` against the same MySQL server as the
  development database]** → The pre-flight guard (`TestDatabaseGuard`) checks the effective
  connection, driver and database name _before_ `migrate:fresh` runs, and fails closed rather than
  afterwards. The isolation therefore rests on the database name, not on server-level account
  separation. Creating a dedicated MySQL account restricted to the `testimonials_test` schema would
  add a second layer, but it means granting MySQL privileges and was therefore not done without
  approval; it is recorded here as an operational recommendation.
- **[Composite foreign keys cannot be added to an existing table in MySQL without a full table
  rebuild]** → The constraint only ever appears at table-creation time in this change, so the
  rebuild cost is paid once, on empty new tables. Adding it later to a populated table would be
  far more expensive, which is one more reason the schema lands in one pass.
- **[`char(26)` public identifiers are guessable if the generator's randomness is weak]** → ULIDs
  use 80 bits of randomness and 48 bits of timestamp; the identifier is a public route parameter
  and is explicitly not an authorisation credential. The rate limiter and honeypot, not the
  identifier, are the abuse defences.
- **[A `RESTRICT` foreign key on `testimonials.space_id` will make a naive space delete fail]** →
  This is intentional and is documented in the design: the deletion service owns the ordering.
  A future change that adds space deletion MUST remove the testimonials first. If that service is
  not implemented, the failure mode is a clear constraint violation rather than silent data loss.
- **[The `SoftDeletes` global scope does not cascade to children, so a soft-deleted space's
  testimonials, fields and embeds remain visible to their own queries]** → This is the likeliest
  leak vector in the change. It is mitigated by D4a, which makes the parent-deletion check an
  explicit requirement for every child query, by the `whereHas('space', …)` condition inside
  `scopePubliclyVisible()`, and by acceptance tests in `docs/data-model.md` §17.5 and §17.10 that
  assert deleted rows are absent from the inbox, public surfaces, quotas and analytics. Raw SQL
  and join queries must add their own `deleted_at IS NULL` predicates; the trait's scope is not
  applied to hand-written SQL.
- **[The default test configuration is SQLite `:memory:`, which cannot prove MySQL composite
  foreign-key rejection]** → Composite-FK and integrity tests MUST run against a dedicated,
  disposable MySQL test database, never the SQLite default. The effective testing database
  configuration is verified before any destructive test command, and no `migrate:fresh`,
  `db:wipe` or destructive rollback is ever run against the development or production database.
  A SQLite run may still be used for the fast unit suite, but it is not evidence that the
  cross-space integrity constraints hold.
- **[The `SoftDeletes` trait hides deleted rows from the owner's deleted-items view unless the
  query opts in]** → Accepted. The recovery path uses `withTrashed()` and `onlyTrashed()`, which
  are the framework's own answer to this requirement. The trait's default is safe; the opt-in is
  one call.
- **[The `mode` enum removes the ability to express "enabled but not required" as two
  booleans]** → This is the point. The data model chose a three-state enum precisely because the
  two-boolean pair permitted a contradictory state that could be read two ways.
- **[Field-type changes are mostly rejected once answers exist]** → Accepted trade-off. The
  permitted-widening table in the data model is narrow on purpose, and the destructive path is a
  new field plus an explicit owner-initiated migration, which is implemented by a later change.
- **[The `stripe` log channel's retention is environment-driven and could be set to unlimited]** →
  Documented in the config with a default retention, and the same configuration is what the
  deployment checklist in `docs/PRD.md` §13 refers to.
- **[Stripe customer email addresses must not reach the log, but Stripe payloads contain them]** →
  The redaction step is applied before the payload is stored, and the log channel receives only the
  event identifier, type, attempt and outcome. This is enforced by the redaction helper, which
  strips known personal-data keys recursively rather than relying on a blocklist of individual
  fields.
- **[Pricing is unconfirmed]** → `price_amount` is read from configuration and the currency is
  provisional. Changing either requires a config change and a reseed, not a code change. The
  Checkout path is not implemented in this change, so no live price can be charged from an
  unconfirmed value.

## Migration Plan

1. The eleven migrations are added in the order fixed by D2. They are additive: **two** `add_…`
   migrations extend `users` and `subscriptions`, and **nine** `create_…` migrations add new
   tables. No existing migration is edited and no existing column is dropped or renamed.
2. Every migration has a working `down()`. The two `add_…` migrations drop only what they add;
   the `create_…` migrations drop their tables. Because the composite foreign keys are declared
   inside the child tables' definitions, dropping a child table removes its constraints, so the
   reverse order rolls back cleanly.
3. `plans` and `plan_stripe_prices` are created before the `subscriptions` extension, so the
   `plan_id` foreign key can reference `plans` in the same migration that adds the column.
4. Deploy order: apply the migrations, then run `db:seed --class=PlanSeeder` (idempotent, safe to
   re-run). The seeder reads the plan definitions from `config/testimonials.php` and creates only
   what does not exist, so a production reseed cannot silently change live pricing or repoint an
   active Stripe Price identifier (D13).
5. **Rollback.** `php artisan migrate:rollback --step=11` reverts all eleven migrations in
   reverse dependency order. The `plan_stripe_prices` and `plans` tables are dropped last, after
   the `subscriptions.plan_id` column that references them has been removed. Rolling back discards
   the plan catalogue, so it must be re-seeded afterwards. Because the whole change is additive and
   the application does not read the new tables yet, a rollback in a deployed environment loses no
   live data — there is no traffic depending on these tables until a later change ships.
6. **Where migrations and integrity tests run.** Migration, rollback, foreign-key rejection and
   database-integrity tests run against a **dedicated, disposable MySQL test database**. The
   effective testing database configuration is verified before any destructive test command runs.
   The default `phpunit.xml` configuration uses SQLite `:memory:`, which cannot demonstrate MySQL
   composite-foreign-key rejection, so a SQLite run is **not** accepted as evidence that the
   cross-space integrity constraints hold; the composite-FK and integrity tests must be run
   against MySQL.
7. **Prohibited database commands.** `migrate:fresh`, `db:wipe`, destructive rollback commands and
   any other database reset operation MUST NOT be run against the development or production
   database. They are permitted only against the dedicated disposable test database. The
   development database is migrated only after the implementation has been verified on the test
   database, and only with explicit approval.
8. **No migration is executed as part of this planning change.** Running them is the first task of
   the apply workflow, after the artifacts have been reviewed, and only against the disposable test
   database until explicit approval is given for the development database.

## Open Questions

None that would change the specs, the approach or the task breakdown. The following are already
resolved by the reconciled design documents and are recorded here only so the apply workflow does
not re-open them:

- The Pro plan's currency is a provisional assumption (USD, 999 minor units). The amount and
  currency live in configuration, so confirming them later is a config change, not a redesign.
- The 30-day recovery window is a configurable default, not a confirmed instructor choice.
- Consent withdrawal is modelled but the endpoint is implemented by a later change.
- The public image endpoint's route shape is a proposal; the schema it depends on is settled.

## Appendix A — `docs/data-model.md` §17 acceptance-test audit

`docs/data-model.md` §17 lists the planned acceptance tests for the whole product. This change is
the schema-and-model layer only, so each planned test is either **implemented here** (and covered
by a passing Pest test in this change) or **explicitly deferred** to the capability that owns the
behaviour. Nothing in §17 is silently dropped.

### §17.1 Plan enforcement and entitlement — deferred

Every test here asserts a _runtime outcome_ of the entitlement gate (subscription state resolved,
space count compared against a limit, a request refused with a message). The schema, the plan
catalogue, the quota columns and the `Subscription` → `plan` linkage this change provides are the
inputs to that gate, but the gate itself is HTTP behaviour.

**Deferred to:** the entitlement and submission capability. **Provided here:** `plans`,
`plan_stripe_prices`, the `Subscription` linkage and period columns, the seeder, and the
`plan_stripe_prices` constraints that make historical Price identifiers resolvable.

### §17.2 Ownership isolation — partially implemented here

**Implemented here** (passing tests in `tests/Feature/OwnershipScopeTest.php`,
`tests/Feature/DatabaseIntegrityTest.php`, `tests/Feature/TestimonialValueTest.php`,
`tests/Feature/EmbedTest.php`):

- A record belonging to account B is invisible to a query scoped to account A.
- An answer whose field belongs to another space is rejected by the composite foreign key.
- An answer whose testimonial belongs to another space is rejected by the composite foreign key.
- An answer whose integrity `space_id` disagrees with either parent is rejected.
- A duplicate answer for the same testimonial and field is rejected by the unique constraint.
- A client-supplied `space_id` on an answer is ignored in favour of the server-derived value.
- A visibility row whose field belongs to another space is rejected by the composite foreign key.
- A visibility row whose embed belongs to another space is rejected by the composite foreign key.
- A visibility row whose integrity `space_id` disagrees with either parent is rejected.
- Retiring a field preserves its existing answers.

**Deferred to:** the controller and analytics capabilities — the HTTP 404/403 responses, the
per-space analytics isolation and the unauthorised-space-filter rejection are request-handling
behaviour that has no representation at the model layer.

### §17.3 Public submission — deferred

Every test asserts form submission behaviour: validation, honeypots, submission tokens, quota
messages, the consent checkbox, and the archived/soft-deleted space rejections at the request
boundary.

**Deferred to:** the public form submission capability. **Provided here:** the `testimonials`
columns the submission writes (typed core, original and normalised email, rating, consent
evidence, withdrawal timestamp, the three moderation flags), the `consent_text_version`
column and the disclosure-version map in `config/testimonials.php` that the token will carry.

### §17.4 Fields — partially implemented here

**Implemented here** (passing tests in `tests/Feature/SpaceFieldTest.php`,
`tests/Feature/FactoryTest.php`):

- A custom field created is stored with `is_predefined = false` and a generated stable
  `field_key`.
- A custom field label renamed leaves `field_key` untouched and its answers still linked.
- A predefined field set exposes the six fixed keys with their fixed types and default modes.
- A duplicate `(space_id, field_key)` pair is rejected; the same key in another space is accepted.
- A custom field defaults to not publicly displayable.

**Deferred to:** the field-management capability — the interactive reorder, the mode transitions
(`off` → `active` → `retired`), the field-type change policy (rejected and permitted
transitions), the replacement strategy for destructive type changes, and the configurable limit
enforcement at the request boundary. The `mode` and `lifecycle` columns, the
`is_public_displayable` guard column and the configured limits in `config/testimonials.php` are
provided here for those checks to call.

### §17.5 Moderation and inbox — partially implemented here

**Implemented here** (passing tests in `tests/Feature/TestimonialTest.php`,
`tests/Feature/PublicVisibilityScopeTest.php`):

- Wall of Love, hidden and favourite flags flip and are stored.
- Editing the text updates `updated_at` and leaves `created_at` unchanged.
- Editing the submitter email recomputes `email_normalized` while the original representation is
  preserved.
- Attempts to edit `consented_at`, `consent_text_version`, `consent_withdrawn_at`, `created_at` and
  `space_id` are rejected; the original evidence is preserved.
- The authorised withdrawal operation can set `consent_withdrawn_at` while ordinary mass
  assignment cannot.
- A soft-deleted testimonial is excluded from the owner's space count while its answers remain
  stored.
- A public surface on an archived space and on a soft-deleted space is excluded by
  `scopePubliclyVisible()` with no additional space filter applied.
- `scopePubliclyVisible()` still excludes deleted rows when the query explicitly requests
  soft-deleted rows.

**Deferred to:** the moderation and inbox capability — the inbox lists, the favourite-first
sorting, the per-surface rendering rules (Wall of Love page, widget), the image-serving endpoint
and the restore-on-request flow. The moderation columns, the public visibility scope and the
consent-protection rules are provided here for those surfaces to call.

### §17.6 Analytics — deferred

Every test asserts a query shape, a granularity choice, a timezone boundary or a response body.

**Deferred to:** the analytics capability. **Provided here:** the `created_at` index and the
composite predicate indexes on `testimonials`, the `timezone` column on `users`, and the analytics
presets and thresholds in `config/testimonials.php`.

### §17.7 Embeds and widgets — partially implemented here

**Implemented here** (passing tests in `tests/Feature/EmbedTest.php`,
`tests/Feature/DatabaseIntegrityTest.php`):

- An embed carries a unique 26-character public identifier.
- The layout, colour mode, animation toggle, spacing, card presets and display options are stored
  and cast.
- A per-field visibility row defaults to not visible, and a missing row is treated as not visible.
- A visibility row cannot cross spaces — proven by the database constraint alone, in all four
  mismatch directions.

**Deferred to:** the embed rendering capability — the widget response, the allowlist, the
`display_options` toggles, the always-shown and never-shown content rules, the configuration
validation and the live preview. The schema, the enums, the JSON display options and the
visibility rows are provided here.

### §17.8 Billing and webhooks — partially implemented here

**Implemented here** (passing tests in `tests/Feature/WebhookEventTest.php`,
`tests/Feature/PlanTest.php`):

- The Stripe event identifier is unique.
- The ledger holds no foreign key to any product table.
- Customer email addresses, phone numbers and billing addresses are absent from the stored
  payload after redaction.
- A failed event retains its payload past the configured retention window.
- The processing status is stored and cast, with arrival and processing timestamps and an attempt
  counter.
- Plan seeding is idempotent, preserves historical price mappings, does not overwrite a
  production Price mapping, does not reprice an existing plan and does not repoint an active
  Stripe Price identifier.
- The dedicated `stripe` log channel resolves.
- The subscription carries `plan_id`, `current_period_start` and `current_period_end` alongside
  every pre-existing Cashier column.

**Deferred to:** the Stripe Checkout and webhook-processing capabilities — signature verification,
the effect application and its idempotency, the per-subscription lock, the out-of-order guard, the
checkout flow, the retention pruning job and the log-writing of the outcome. The ledger, its
redactor, its retention configuration, the price catalogue and the log channel are provided here.

### §17.9 Abuse protection — deferred

Every test asserts rate-limit responses and cache-key hashing.

**Deferred to:** the abuse-protection capability. **Provided here:** the rate-limit configuration
in `config/testimonials.php`. Authentication throttling is unaffected by this change.

### §17.10 Storage, deletion and restoration — partially implemented here

**Implemented here** (passing tests in `tests/Feature/SpaceTest.php`,
`tests/Feature/DatabaseIntegrityTest.php`, `tests/Feature/TestimonialTest.php`):

- Soft-deleting a space releases its slug and preserves it in `deleted_slug`.
- A soft-deleted space is excluded from the owner's space count but an archived space is included.
- Normal queries exclude deleted spaces by default; the authorised recovery path reaches them by
  opting back in.
- Soft-deleting a space does not mark its testimonials, fields or embeds as deleted.
- `testimonials.space_id` prevents orphan rows.
- `space_fields` cascade on space purge.
- `embeds` cascade on space purge.
- `embed_field_visibility` cascade on embed purge.
- A space cannot be removed while its testimonials remain.
- Retiring a `space_field` leaves historical answers intact — the `ON DELETE CASCADE` does not
  fire.

**Deferred to:** the storage, deletion and restoration capability — the asset-cleanup service and
its durable queue, the upload validation and image processing, the public image endpoint, the
scheduled purge, the account-deletion cascade, the explicit-confirmation permanent deletion and
the restoration service with its quota and deadline checks. The `deleted_at` markers, the
`deleted_slug` column, the cascade rules and the `lifecycle` column are provided here for those
operations to call.

### §17.11 Themes — partially implemented here

**Implemented here:** the three themes and their token sets exist in `config/testimonials.php` and
are readable via `config('testimonials.themes')`; the space stores a theme key.

**Deferred to:** the theme and rendering capability — theme resolution and fallback, the contrast
requirements, the live preview and the page-level application of the space theme.

## Appendix B — Deferred capabilities confirmed absent

Task 12.10 requires that the deferred capabilities remain deferred. The following were checked
against the working tree and are **not** implemented by this change:

| Deferred capability                           | Confirmed absent by                                                                                                                                                       |
| --------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Authorised restoration service                | No `app/Services/`, no `app/Jobs/`, no restore command; `restore()` is available on the models but no authorisation or quota check is wrapped around it                   |
| Controlled deletion and asset-cleanup service | No `app/Services/`, no `app/Jobs/`, no `app/Console/Commands/`; the only commands are the framework defaults in `routes/console.php`                                      |
| Consent-withdrawal endpoint                   | No route or controller; `withdrawConsent()` is a model operation only, and `routes/web.php` still serves only `/`, `/dashboard` and the settings routes                   |
| Public form submission path                   | No submission route, controller or request; the `testimonials` schema is present but nothing writes to it from HTTP                                                       |
| Embed rendering path                          | No embed route, controller or Inertia page; `routes/web.php` and `routes/settings.php` are unchanged from the starter kit                                                 |
| Stripe Checkout                               | No checkout route or controller; `app/Models/Plan.php`, `PlanStripePrice.php`, `Subscription.php` and `WebhookEvent.php` reference Stripe only as data                    |
| Stripe webhook processing                     | No webhook route or controller; no `Cashier::webhook()` or equivalent handler is registered                                                                               |
| Entitlement resolver and subscription state   | No `app/Services/EntitlementService.php` and no `app/Services/PlanResolver.php`; `Subscription` carries the `plan_id` relation but nothing derives an entitlement from it |
| Transactional quota enforcement               | No quota check wraps a write; the limits are configuration values only                                                                                                    |
| Space creation service and predefined fields  | No space-creation route or service; the six predefined field definitions are not created automatically by any code path                                                   |
| Field reactivation service                    | No route or service; a retired field's `lifecycle` is not written back by any code path                                                                                   |
| Dashboard analytics and distinct respondents  | No analytics controller, service or route; the `email_normalized` column exists but nothing aggregates by it                                                              |
| Representative MySQL `EXPLAIN` verification   | No `EXPLAIN` assertion in the test suite                                                                                                                                  |
| Demonstration dataset execution               | `database/seeders/` contains only `PlanSeeder.php` and `DatabaseSeeder.php`; no demonstration seeder exists and none is executed                                          |
| Lower-privilege dedicated MySQL test account  | The suite still runs under the existing `root` account; `TestDatabaseGuard` provides the pre-flight check but no account separation was introduced                        |

The route table is unchanged apart from the starter kit, `app/Http/Controllers/` contains only the
pre-existing `Settings` controllers, and `app/Services/`, `app/Jobs/`, `app/Policies/` and
`app/Console/Commands/` are all empty or absent. Nothing in this change implements application
behaviour that belongs to a later capability.

### B.1 The deferred capabilities are recorded, not dropped

Task 14 of `tasks.md` lists each deferred capability with the capability that will own it, so that a
later OpenSpec change does not silently omit it. The list is deliberately exhaustive: a capability
that appears nowhere in the specification is a capability that will be forgotten. The list is
recorded as ordinary documentation bullets rather than executable task checkboxes, because none of
these capabilities is in scope for this change and none is claimed as implemented by it.

### B.2 The demonstration dataset is retained, not executed

The instructor's reference dataset is retained in `docs/data-model.md` §16 as a design reference,
with the seven audit corrections recorded in §16.1 as the plan of record for the later seeding
capability. `tasks.md` §15 carries the same corrections as documentation bullets for that later
change. No seeder was implemented and no dataset was written to any database by this change.
