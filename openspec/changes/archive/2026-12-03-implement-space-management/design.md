# Design

## Context

The repository is a Laravel 13 application with Inertia v3 (React), Tailwind v4, shadcn/ui,
Laravel Cashier 16, Laravel Fortify 1.37, Pest 4 and Larastan. The database is MySQL 8.4 LTS. The
data model was implemented and archived in the `implement-data-model` change, which shipped eleven
product migrations, the models, the shared scopes, the plan catalogue and its seed data.

What exists today that this change builds on:

- `App\Models\Space` — carries `user_id`, `title`, `subtitle`, `prompt`, `slug` (globally unique,
  nullable so soft deletion can release it), `deleted_slug`, `public_id` (`char(26)`, unique),
  `theme`, `rating_enabled`, `status` and `deleted_at`. It uses Laravel's native `SoftDeletes`
  trait and the `HasImmutablePublicId` concern.
- `App\Models\SpaceField` — carries `space_id`, `field_key`, `label`, `field_type`,
  `is_predefined`, `mode`, `display_order`, `is_public_displayable` and `lifecycle`. Its
  `field_key` is server-generated for custom fields and never changes.
- `App\Models\Plan` and `App\Models\Subscription` — the catalogue and the Cashier-backed
  subscription row. `Subscription` carries `plan_id` and `current_period_start` /
  `current_period_end`; `stripe_status` and `ends_at` are Cashier's own columns.
- `App\Rules\ReservedSlug` — reads `config('testimonials.reserved_slugs')` and rejects a match
  case-insensitively.
- `App\Models\Concerns\BelongsToUserThroughSpace` — the shared `scopeOwnedBy()` mechanism that
  resolves ownership through the space relationship.
- `config/testimonials.php` — the themes, the field limits, the plan catalogue with its limits,
  the reserved slugs and the reserved field keys.

What does not exist yet:

- No controller, action, form request, policy, route or Inertia page for spaces.
- No entitlement resolver. Nothing derives a user's effective plan from the subscription rows.
- No service that creates the six predefined respondent fields for a new space.

Constraints that shape the approach:

- **The schema is frozen.** The data model is implemented, archived and tested, and it is
  correct for this capability. No migration is created or edited. If the implementation appears to
  need a column, the design is wrong, not the schema.
- **The ownership chain has exactly one link.** `spaces.user_id` is the only place a user is
  recorded, and every child inherits ownership through its space. A space-management feature that
  introduced a second ownership route would violate the tenant-ownership specification.
- **Entitlement is derived, never cached.** `docs/data-model.md` §8.1 is explicit that there is no
  `users.is_paid` flag, and that a subscription with an unresolved price grants no paid
  entitlement. A cached entitlement column would also require a migration.
- **The public collection route belongs to another capability.** `/s/{slug}` is the collection
  capability's, so this change can display the URL but cannot make it resolve.
- **Production code must not depend on testing code.** The `Database\Factories` namespace is
  registered under `autoload-dev`, so a factory is not guaranteed to exist in a production
  install. The canonical predefined field definitions therefore move to a production class, and
  the factory consumes that class rather than the other way round.
- **There is no `.ai/rules` directory** in this repository, so the Laravel Boost guidelines in
  `AGENTS.md` govern: `php artisan make:*` for file creation, `#[Fillable]` attribute style on
  models, PHPDoc blocks over inline comments, explicit return types, and Pest for tests.

## Goals / Non-Goals

**Goals:**

- Give an authenticated owner a working Spaces interface: an index of their active spaces, a
  create flow, and an edit flow.
- Reproduce the instructor's Spaces interface faithfully — heading, description, top-right
  Create Space button, empty state with its own Create Space button, and a card per space carrying
  its name, its public URL and its available actions.
- Enforce the canonical write rules in one place: globally unique slug, reserved slugs, immutable
  public identifier, and the plan's space limit enforced transaction-safely.
- Create the six predefined respondent fields with every new space, so a space created through this
  capability is immediately usable by the collection form.
- Derive the effective plan through a single, well-defined resolver covering the complete
  entitlement rule set, so the limit that is enforced and the limit that is displayed come from the
  same source.
- Preserve tenant isolation and the authentication and email-verification requirements without
  weakening either.
- Keep the predefined field definitions in production code, so that no runtime path depends on a
  testing factory.
- Verify the concurrency guarantees with genuinely concurrent transactions on independent
  database connections, rather than asserting them from sequential execution.

**Non-Goals:**

- **The Space Switcher and per-Space sidebar navigation.** These belong to the next OpenSpec
  change, and this change adds only a plain `Spaces` entry to the sidebar.
- **The marketing homepage.** It is untouched.
- **Testimonial submission, inbox management, embed rendering and payment checkout.** Each belongs
  to its own capability.
- **Archive, restore and delete.** The authorised restoration service and the controlled deletion
  and asset-cleanup service were deferred by the `implement-data-model` change to the lifecycle
  capability. This change does not implement them, and does not add a delete button.
- **Custom field management.** The six predefined fields are created; adding, renaming, reordering,
  retiring or retyping a field belongs to the field-management capability.
- **The theme picker and the rating toggle as editable controls.** Both are stored on the space and
  are readable by the interface, but the space form in this change edits the title, subtitle,
  prompt and slug. The canonical spaces specification lists the theme and the rating toggle as
  space settings, not as form fields, so this is a scoping decision rather than a contradiction.
- **Any Stripe API call.** The entitlement resolver reads only the local `subscriptions` table.
  Checkout, webhook processing and the customer portal are the billing capability's.
- **Any schema change.** No migration is created, edited or run.
- **Slug-availability suggestions.** `docs/data-model.md` §9 says that when a requested slug is
  taken, the response should suggest alternatives without indicating who holds the existing slug.
  This change returns a plain uniqueness validation failure instead, and the alternative-suggestion
  affordance is deferred to the change that owns slug management. The de-duplication on the
  server-side derivation path still produces a unique slug, so this is a UX difference, not a
  correctness one.

## Decisions

### D1 — The effective plan is derived by a dedicated resolver, and the resolver never grants more

than the local records justify

**Decision.** `App\Services\EntitlementResolver` exposes one typed method that resolves a user's
effective plan. It reads the `subscriptions` table and finds the user's **qualifying**
subscription. A subscription qualifies when all three hold:

1. its `plan_id` is not null;
2. its `stripe_status` is `active` or `trialing`;
3. it has no `ends_at`, or an `ends_at` in the future.

When a qualifying subscription exists and its `plan_id` resolves to a `Plan` row, that plan is the
effective plan. In every other case the effective plan is the Free plan, found by
`plans.slug = 'free'`.

**Rationale.** `docs/data-model.md` §8.1 specifies exactly this derivation and gives it in
conceptual code; Decision 8 states the same rule in prose — "Paid access is derived from valid
`active` or `trialing` subscriptions. No `users.is_paid` boolean." The plan-catalog specification
requires that "a subscription with no resolved plan SHALL grant no paid entitlement".

**The full status matrix, and what each case resolves to.** The statuses below are the ones the
documentation names. Every case is verified by a test.

| Case                            | `stripe_status` | `ends_at`      | `plan_id`                         | Effective plan      | Authority                                                                                                              |
| ------------------------------- | --------------- | -------------- | --------------------------------- | ------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| No subscription row             | —               | —              | —                                 | Free                | §8.1 "No qualifying subscription → the Free plan"                                                                      |
| Active subscription             | `active`        | null or future | resolved                          | The referenced plan | Decision 8 "Paid access is derived from valid `active` … subscriptions"                                                |
| Trialing subscription           | `trialing`      | null or future | resolved                          | The referenced plan | Decision 8 "… or `trialing` subscriptions"                                                                             |
| Cancellation grace period       | `active`        | future         | resolved                          | The referenced plan | §8.1 "A cancelled subscription retains `stripe_status = 'active'` until it actually expires"                           |
| Expired subscription            | `active`        | past           | resolved                          | Free                | §8.1 the `ends_at` predicate                                                                                           |
| Past-due subscription           | `past_due`      | null or future | resolved                          | **Free**            | §8.1 — only `active`/`trialing` qualify                                                                                |
| Unpaid subscription             | `unpaid`        | null or future | resolved                          | **Free**            | §8.1 — only `active`/`trialing` qualify                                                                                |
| Incomplete subscription         | `incomplete`    | null or future | resolved                          | **Free**            | §8.1 — only `active`/`trialing` qualify                                                                                |
| Cancelled subscription          | `canceled`      | null or future | resolved                          | **Free**            | §8.1 — only `active`/`trialing` qualify                                                                                |
| Missing plan mapping            | any             | any            | null                              | Free                | plan-catalog "Unresolved Price grants no entitlement"                                                                  |
| Invalid plan mapping            | any             | any            | points at a missing `plans` row   | Free                | Decision 8 "Unknown or invalid subscriptions grant no paid access"                                                     |
| Retired plan                    | any             | any            | resolved to an inactive plan      | Free                | plan-catalog "A retired plan is deactivated rather than deleted" — a retired plan is not offered, so it grants nothing |
| Downgrade to Free               | —               | —              | —                                 | Free                | §8.4 "Free plan limits apply immediately once paid entitlement expires"                                                |
| Historical Stripe Price mapping | `active`        | null or future | resolved via `plan_stripe_prices` | The referenced plan | plan-catalog "Historical mapping survives a price change"                                                              |

**Multiple subscription records.** When an account holds several subscription rows, the resolver
considers only the qualifying ones and resolves the plan from one of them. It does **not** take
the most recently created row and does not take the first row it happens to find: it selects the
qualifying subscriptions and resolves the single plan they point at. If the qualifying
subscriptions point at **more than one** plan, the resolver takes the **most restrictive** of them
— the plan with the smallest space limit, and, where those are equal, the smallest per-space
testimonial limit, and finally the lowest plan identifier. The entitlements of the qualifying
subscriptions are never combined or accumulated: the enforced limits are always the limits of one
plan, never a sum of several.

**Why the most restrictive, and not the most generous.** The two mistakes are not symmetric. A
quota enforced too tightly produces a refusal the owner can resolve by upgrading; a quota enforced
too loosely grants capacity that was never paid for. The conservative direction is therefore the
correct one for a limit whose whole purpose is to cap what an account holds.

This also makes the resolver safe against the states the billing layer has not yet ruled out. A
duplicate subscription, or a stale row left behind by a failed webhook, can only ever _reduce_
the entitlement granted — it can never increase it. The alternative — taking the largest limit —
would let an unreconciled row raise the entitlement of an account, which is precisely the failure
mode the quota exists to prevent.

The ordering is total, so the result does not depend on the order the rows were read in: the
space limit decides first, then the per-space testimonial limit, then the plan's identifier. Two
distinct plans can never compare equal.

**Residual ambiguity, and what will close it.** This case is not named explicitly in the
documentation. It is resolved here by extension of "Paid access is derived from valid `active` or
`trialing` subscriptions", and it is recorded as a residual ambiguity in task 13. Two billing
requirements will close it properly, and both belong to the billing capability rather than to this
one:

- **Duplicate subscription prevention.** The billing capability SHALL ensure that an account holds
  at most one active or trialing subscription at a time, so that a second qualifying row is not a
  state the system can reach in normal operation.
- **Billing reconciliation.** The billing capability SHALL reconcile subscription rows against the
  payment provider on a schedule and on demand, so that a stale row left behind by a failed or
  delayed webhook is brought back into agreement with the provider instead of persisting.

Until both exist, the conservative resolution is what protects the quota.

**Why not cache the plan on the user.** A cached column would be a second source of truth that
can go stale between the Stripe webhook and the write, and it would require a migration. The
data model explicitly forbids it.

**Why the Free plan and not a hard-coded limit.** The Free tier's limits live in the `plans`
table, seeded from `config/testimonials.php`. Resolving the Free plan by slug means a change to
the configured Free limit needs no code change, which the plan-catalog specification requires.

**The Free plan must exist.** If the plan catalogue has not been seeded, the resolver cannot fall
back to anything. This change therefore treats a missing Free plan as a hard failure with a clear
message rather than silently allowing unlimited spaces. The `PlanSeeder` is idempotent and is
wired into `DatabaseSeeder`, so the catalogue is present in any seeded environment.

**Boundary.** The resolver reads local rows only. It does not call Stripe, does not verify
signatures, and does not repair an inconsistent row. A `stripe_status` that says `active` is
taken at face value, because the row is only written by the verified webhook path that the
billing capability owns. No client-supplied value — no form field, no query parameter, no header
— can influence the result: the resolver's only input is a `User` model.

**Alternative considered — a `User::resolveEffectivePlan()` method.** Rejected: the derivation
concerns plans and subscriptions, not the user, and putting it on the user model would make the
`User` model the home of billing logic. A service with an explicit interface is also trivially
mockable in tests, which a model method is not.

### D2 — The space limit is enforced inside a transaction, under a row lock on the owner

**Decision.** `App\Services\SpaceQuotaGuard` exposes one typed method that checks the owner's
space limit and throws a dedicated exception when the limit is reached. The method is called from
**inside** the creation transaction, and the lock it takes is taken on the owner's row.

The creation transaction, in order, is:

1. open the transaction;
2. lock the owner's row with `lockForUpdate()`;
3. resolve the effective plan — reading the `subscriptions` and `plans` rows **inside** the
   transaction and under that same lock;
4. count the owner's non-deleted spaces;
5. compare the count against the effective plan's `max_spaces` and refuse when the count is at or
   above the limit;
6. create the space;
7. initialise the six predefined field rows;
8. commit.

**Rationale.** `docs/data-model.md` §8.3 is explicit that "the authoritative implementation locks
the parent row", that for space creation the lock is on the user row, and that the locking is
retained deliberately because a race-prone "count then insert without a lock" check "can let
concurrent requests exceed the quota, which is precisely the guarantee the quota exists to
provide". The data-model's own conceptual sketch names the same count: `where('user_id', $user->id)`
with `whereNull('deleted_at')`.

**The entitlement is resolved inside the same transaction and under the same lock.** Resolving it
outside the transaction would reintroduce the race the lock exists to close: a concurrent
subscription change between the resolution and the count could leave the two disagreeing. The
transaction therefore resolves the plan itself, and the guard receives the already-resolved plan
rather than resolving it independently.

**Why the count excludes deleted and includes archived spaces.** The canonical business rules
state it twice: "Only non-deleted spaces count toward the space limit. Archived but non-deleted
spaces still count." The `spaces` specification repeats it as two scenarios, and the existing
`SpaceTest` already asserts both halves through the model's soft-delete scope. The count therefore
uses the default query scope — which excludes soft-deleted rows — and does not filter on `status`.

**Why the lock is on the user row.** The unit of contention for space creation is the owner, not
any particular space: two concurrent creates by the same owner must not both observe the same
count. Locking the user row serialises exactly those requests and leaves different owners
uncontended. `docs/data-model.md` §8.3 specifies this lock explicitly.

**A failed field initialisation rolls back the whole creation.** The six field rows are written
inside the same transaction as the space, and the action does not catch the failure. A space that
exists without its fields would be unusable by the collection form, so the two writes commit
together or not at all. This is verified by a test that forces the initialisation to fail and
asserts that no space row exists afterwards.

**Alternative considered — checking the limit in the Form Request.** Rejected: the request is not
inside the transaction, so the check and the write would not be atomic, and the same validation
would then need to be repeated in the action.

**Alternative considered — a database constraint.** Rejected: the limit depends on a derived
plan and on the owner's current non-deleted space count, neither of which a constraint can express.

### D3 — The write rules live in typed Action classes, and the controllers stay thin

**Decision.** Three Action classes under `app/Actions/Space/` carry the write behaviour. Each
exposes a single typed `execute()` method:

- `CreateSpaceAction::execute(User $owner, array $attributes): Space` — opens the transaction,
  locks the owner, resolves the entitlement, runs the quota check, creates the space and
  initialises the predefined fields; returns the created space.
- `UpdateSpaceAction::execute(Space $space, array $attributes): Space` — updates the editable
  attributes and leaves everything else alone.
- `InitialisePredefinedFieldsAction::execute(Space $space): void` — creates the six predefined
  `SpaceField` rows for a space.

The controllers do no more than resolve the route, authorise, call the action and render the
response.

**Rationale.** The brief requires typed Action classes with an `execute()` method and thin
controllers. It also keeps the write rules — the quota transaction, the field initialisation, the
slug handling — in one testable place rather than spread across a request and a controller. The
three Actions are separated because they have genuinely different responsibilities, and
`InitialisePredefinedFieldsAction` is separated because it is a distinct rule that the
`respondent-fields` specification owns.

**Why the Action takes a `User` explicitly rather than reading the current user.** The Action is
called from a request context, but taking the owner as a parameter keeps it callable from a
console command, a job or a test without any ambient authentication. It also makes the ownership
assertion explicit at the call site.

### D4 — The predefined field definitions live in a production catalogue, not in a factory

**Decision.** The canonical definitions of the six predefined respondent fields live in a
production class, `App\Support\PredefinedFields`, which exposes them as a typed list. The
`InitialisePredefinedFieldsAction` writes the rows from that catalogue, and
`Database\Factories\SpaceFactory` reads the same catalogue for its `withPredefinedFields()` state.

**Rationale.** Production code must not depend on a testing factory. A factory is a
`Database\Factories` class under the `autoload-dev` autoloader and is not present in a
production-only install; depending on it from an Action would be a latent production failure and
would invert the dependency between production and test code. The catalogue lives under `app/`,
so it is autoloaded by the `App\` PSR-4 rule in both environments.

**Why the catalogue is a class and not a configuration key.** `config/testimonials.php` holds the
theme token sets, the field **limits** and the plan catalogue. The predefined field _definitions_
are domain data with fixed keys, fixed types and fixed defaults — the kind of thing the
respondent-fields specification pins down as unchangeable. A dedicated class makes them a single
typed source with a docblock, discoverable by the IDE and checkable by PHPStan, rather than an
untyped array in a config file that would need `config()` calls and `mixed` handling at every use
site.

**What the catalogue holds.** For each of the six fields: the stable `field_key`, the default
`label`, the `field_type`, the default `mode`, whether it is predefined, whether it is publicly
displayable, and its lifecycle state. The display order is the array's own order, which is the
canonical order — `company`, `avatar`, `website`, `linkedin`, `twitter`, `other_social` — and the
action assigns the zero-based index.

**Both consumers read the same source.** The factory's `withPredefinedFields()` state and the
action's initialisation both iterate the catalogue, so the value the factory produces in a test is
by construction the value production writes. The existing `FactoryTest` assertion and the new
initialisation assertion therefore check the same data.

**The catalogue is the single source of truth for the predefined set, and the reserved-key list
remains separate.** `config('testimonials.reserved_field_keys')` holds the keys that a _custom_
field may not claim, and it deliberately also lists the six predefined keys — that list protects
against collisions and is a different concern from the definitions themselves. Both lists are
unchanged; the six predefined keys continue to appear in the reserved list exactly as before.

**Nothing about the definitions changes.** The keys, types, labels, modes, predefined flag,
public-display eligibility and ordering are exactly those the existing `SpaceFactory` constant
already encodes. This is a relocation, not a redesign.

### D5 — Ownership is enforced by a policy, and the index query is scoped by the owner

**Decision.** `App\Policies\SpacePolicy` grants `view` and `update` to the space's owning user and
denies them to every other account. The routes bind the space through route-model binding, so the
policy's `update` ability is consulted before the controller runs and a non-owner receives a 403
rather than a 404 or a validation error. The index query is scoped explicitly to the authenticated
user's id, so a space belonging to another account cannot appear in the listing even in principle.

**Rationale.** The tenant-ownership specification requires that "every owner-facing retrieval of a
space-scoped record SHALL apply" the shared ownership scoping mechanism, and that no record
belonging to another account is returned. It also requires that a record with no direct user
reference resolves ownership through its space — which is what `BelongsToUserThroughSpace` does
for the child records. The spaces themselves carry `user_id` directly, so the space query filters
on it.

**Why the policy rather than an ownership check in the action.** The policy is Laravel's
canonical authorisation mechanism, it is registered in `AppServiceProvider`, it is consulted
automatically by route-model binding, and it is the single place a future capability can extend.
An inline check in the controller would have to be repeated by every future action.

**Why 403 rather than 404.** The space is a real resource that simply is not the caller's to
manage. A 403 says so honestly. The index never exposes another account's space, so the 403 does
not leak the existence of a space beyond its identifier, which the caller already has.

### D6 — The slug is derived on the server, validated globally, and the reserved list stays in

configuration

**Decision.** The slug field is always present on the create and edit forms. On create, when the
owner leaves it blank, the server derives it from the title: the title is lowercased, stripped of
anything that is not a letter, a digit or a hyphen, whitespace is collapsed to a single hyphen,
and leading and trailing hyphens are removed. If the derived slug is empty — a title consisting
only of punctuation — the slug field becomes required and the request fails validation. If the
derived slug is already taken, a numeric suffix is appended (`acme`, `acme-2`, `acme-3`) until it
is free.

When the owner supplies a slug, it is validated rather than derived: it must match
`/^[a-z0-9]+(?:-[a-z0-9]+)*$/`, must be unique across all spaces, and must not be a reserved slug
or a reserved slug in a different letter case. On edit, the slug is validated the same way, with
the uniqueness check ignoring the space being edited.

**Rationale.** The canonical spaces specification requires the slug to be globally unique and
owner-editable, and requires the reserved-slug rule to read `config('testimonials.reserved_slugs')`
rather than carrying its own list — which the existing `App\Rules\ReservedSlug` already does, so
the rule is reused rather than reimplemented. The uniqueness check reads the reserved list case
-insensitively, which the rule already provides.

**Why the uniqueness check is a validation rule and not only the database index.** The database
index is the backstop, but it raises a `QueryException` that would surface as a 500. The
validation rule turns it into a field-level error before the write, which is what the owner
actually needs to see. The index remains the guarantee against a concurrent race.

**A supplied duplicate slug is a validation error, never a silent rewrite.** When the owner
explicitly supplies a slug that is already taken, the write is rejected with a field-level
validation error. The server does **not** silently substitute `acme-2` for the owner's chosen
`acme`: the owner asked for a specific address, and quietly giving them a different one would
make the address they share with their customers wrong. Only the **derived** path — where the
owner expressed no preference — de-duplicates automatically.

**The derived numeric suffix never exceeds the column length.** `spaces.slug` is `varchar(120)`,
and the validation maximum is 120. When a suffix is appended, the base slug is first truncated so
that the base plus the separator plus the suffix fits within 120 characters. Truncation happens on
a hyphen boundary where one is available, so the result stays a well-formed slug, and never leaves
a trailing hyphen. A base slug that is already at the maximum length leaves no room for a suffix,
so the base is truncated to make room for at least the separator and one digit.

**A concurrent slug collision is handled by the database constraint, not by a lock.** Two
requests that both read "the slug is free" and then both write it are a race that a uniqueness
index, not application logic, is designed to settle: the second write fails on the unique index.
The application catches that failure and converts it into the same field-level validation error,
so the owner sees a form error rather than a 500. This is the same arrangement as the uniqueness
index's role in the canonical spaces specification, where "the second write SHALL be rejected as
a uniqueness violation" — the index is the enforcing mechanism, and the validation rule is the
friendly face of it.

**Soft-deletion behaviour is preserved unchanged.** A soft-deleted space releases its slug, and
the original is preserved in `deleted_slug`. The existing `Space` model's `deleting` hook already
does this, and the uniqueness validation ignores soft-deleted rows, whose `slug` is null — so the
validation rule and the index agree.

**Why the reserved check is case-insensitive.** The canonical specification says so directly: "A
reserved slug is rejected regardless of case". The existing rule lowercases both sides, so this
needs no new code — but it does need a test.

**Why the derived slug is not reserved-checked silently.** The derivation produces a slug from the
title, which cannot be one of the reserved words unless the title is literally that word. The
derived value still passes through the same validation, so a title of "Login" derives `login` and
is rejected. This is correct: the owner is told their title produces a reserved address.

**The slug is validated for uniqueness across all spaces, not per owner.** The instructor's
alignment document records Q2 as "Globally unique", and the canonical spaces specification says
"the second write SHALL be rejected as a uniqueness violation" for two spaces with the same slug
regardless of owner. The database index is global, so a per-owner rule would be unenforceable.

### D7 — The public identifier is never touched by this capability

**Decision.** The create and edit paths never accept, read or write `public_id`. The space is
created without it and the `HasImmutablePublicId` concern generates it; the update path does not
include it in its attribute set at all.

**Rationale.** The canonical spaces specification requires the public identifier to be generated
by the server on creation, to be discarded when supplied, and to be restored when directly
assigned. The `HasImmutablePublicId` concern already enforces all of that for every path that
goes through Eloquent. The safest thing this capability can do is not participate: it does not
put `public_id` in the fillable set, does not pass it through from the request, and does not
expose it as a form field. The existing `ImmutablePublicIdTest` already proves the mechanism.

**The identifier is not displayed either.** The Wall of Love URL (`/w/{public_id}`) is a
different surface that the wall-of-love capability owns, and the instructor's Spaces interface
shows the collection URL, which is the slug-based one. Showing a public identifier in a place
where it is not needed would put the immutable identifier into a copyable field, which is exactly
the sort of thing that ends up being edited.

### D8 — The index lists the owner's active spaces, and reports the archived count separately

**Decision.** The index query returns the authenticated owner's spaces with `status = 'active'`,
excluding soft-deleted rows through the model's default scope. The page also receives the count of
the owner's archived, non-deleted spaces, and displays it as a short, non-interactive note. The
archived spaces themselves are not listed, and there is no route that lists them in this change.

**Rationale.** The brief specifies "the authenticated user's own active Spaces", and the
instructor's reference shows a list of live spaces. The archived count is included because
silently hiding an archived space is a small trap: the owner would have no way of telling
"archived" from "deleted" from "never existed", because archived spaces are not deleted and
cannot be restored by the same means.

**Why there is no archive action in this change.** Archiving, restoring and deleting are the
lifecycle capability's, and the `implement-data-model` change deferred the restoration service and
the controlled deletion service to it. Adding an archive button here would put a state change in
place without the restoration path that makes it recoverable.

### D9 — The interface reproduces the instructor's Spaces screen, and the Visit action is disabled

with an explanation

**Decision.** The index page renders:

- The heading `Spaces`.
- The description `Public pages where you collect testimonials.`.
- A `Create Space` button in the top-right corner of the page header.
- The empty state — heading `No Spaces yet`, description `Create your first Space to start
  collecting testimonials from your customers.`, and a `Create Space` button inside the empty state.
- One card per space, carrying the space's title, its public collection URL with a copy action,
  and the available actions.

The card's `Visit` action is rendered but disabled, with the explanation that the collection page
is not yet available. The public URL is still displayed and copyable, because it is the space's
eventual address and the owner needs to know it.

**Rationale.** The brief specifies the exact copy, and the instructor's reference design is the
source of the layout. The `Visit` action follows the brief's own conditional: "Provide a Visit
page action only when a valid collection route exists; otherwise clearly indicate that collection
is not yet available." Since `/s/{slug}` is the collection capability's route and does not exist
here, the second branch applies. Rendering the disabled action and explaining why is more honest
than hiding it, and it reserves the position for the collection capability to enable.

**The URL is derived, not stored.** The public collection URL is `{app.url}/s/{slug}`. The slug is
the space's identity in that URL, and the URL is recomputed whenever it is displayed, so it can
never drift from the slug. `route()` cannot be used for it, because the route does not exist yet;
the URL is assembled from the application URL and the slug.

**Light and dark themes.** The page uses only the existing Tailwind semantic tokens —
`bg-background`, `text-foreground`, `text-muted-foreground`, `border-border` and so on — and the
existing shadcn/ui primitives, so the existing appearance mechanism controls both themes. No
colour is hard-coded, and no theme-specific branch is written.

**Responsive behaviour.** The card grid is one column on small screens and two or three on wider
ones, following the existing `md:` and `lg:` breakpoint conventions already used in
`dashboard.tsx`. The page header stacks the heading and the Create Space button on narrow
viewports.

### D10 — The Form Requests own the validation, and they read the reserved list through the

existing rule

**Decision.** `StoreSpaceRequest` and `UpdateSpaceRequest` are separate classes under
`app/Http/Requests/Space/`. Each declares:

- `title` — required, string, max 160 characters (the column's length).
- `subtitle` — nullable, string, max 255 characters.
- `prompt` — nullable, string, max 500 characters.
- `slug` — nullable on create (so the server may derive it), required on update if the owner
  clears it; string, max 120 characters, matching the `^[a-z0-9]+(?:-[a-z0-9]+)*$` shape; unique
  across the `spaces` table, ignoring the space being edited and ignoring soft-deleted rows, whose
  slugs are released anyway; and passing the existing `App\Rules\ReservedSlug` rule.

**Rationale.** The title's 160, subtitle's 255 and prompt's 500 limits are the column lengths
from the `spaces` migration, so the request rejects a value the database would reject anyway, but
as a field error rather than a 500.

**Why the slug is nullable on create.** The derivation path needs to distinguish "the owner left
it blank, derive it" from "the owner supplied it, validate it". On update, a blank slug is
rejected, because silently re-deriving a slug on edit would change the space's public address
without the owner asking.

**Why uniqueness ignores soft-deleted rows.** A soft-deleted space has `slug = null` — the slug
is released — so its rows can never collide with a unique index in any case. Ignoring them makes
the validation rule agree with the index.

**A slug lost to a concurrent write is a validation failure, not a server error.** The uniqueness
rule is checked before the write, but two writes can both pass that check and reach the database's
unique constraint together. The loser of that race receives a raw
`UniqueConstraintViolationException`, which would otherwise surface as a 500. Both write Actions
therefore translate a slug constraint violation into a dedicated `SpaceSlugTakenException`, and
both controllers catch it and report it against the slug field with the same message the
uniqueness rule uses. The owner sees one consistent message whether the slug was taken before
the request or during it.

**The `authorize()` method returns true.** Authorisation is the policy's job, and the policy runs
before the request is authorised by route-model binding. Duplicating the ownership check in
`authorize()` would be the second place the rule lives.

### D11 — The predefined fields are created with their canonical keys, types and defaults

**Decision.** Every space created through this capability immediately carries the six predefined
`space_fields` rows:

| `field_key`    | `label`               | `field_type`     | `mode` | `is_predefined` | `is_public_displayable` |
| -------------- | --------------------- | ---------------- | ------ | --------------- | ----------------------- |
| `company`      | Company               | `short_text`     | `off`  | `true`          | `true`                  |
| `avatar`       | Profile photo         | `image`          | `off`  | `true`          | `true`                  |
| `website`      | Website               | `url`            | `off`  | `true`          | `true`                  |
| `linkedin`     | LinkedIn              | `url`            | `off`  | `true`          | `true`                  |
| `twitter`      | X / Twitter           | `url`            | `off`  | `true`          | `true`                  |
| `other_social` | Other social profiles | `social_profile` | `off`  | `true`          | `true`                  |

**Rationale.** The canonical respondent-fields specification requires the six predefined keys,
requires each predefined field to be flagged as predefined, fixes their types, and requires their
public-display eligibility to be enabled by default. It also requires that creating a predefined
field creates no respondent field definition for the mandatory core — name, email and testimonial
text stay as typed columns on `testimonials` and are never created as `space_fields` rows. The
`display_order` values are `0` through `5` in the order above.

**The values come from one place.** The canonical set lives in the production catalogue
`App\Support\PredefinedFields` described in D4. The `InitialisePredefinedFieldsAction` writes the
rows from it, and `Database\Factories\SpaceFactory` reads the same catalogue for its
`withPredefinedFields()` state — so the factory's expectation and the production behaviour cannot
drift apart. Production code does not reference the factory.

**The field rows are created inside the creation transaction.** A space that exists without its
fields would be unusable by the collection form, so the two writes commit together or not at
all. A failure during initialisation rolls the space creation back entirely, and this is verified
by a test that forces the failure and asserts that no space row survives.

**The `SpaceField` model's `creating` hook does not interfere.** That hook replaces the
`field_key` of a non-predefined field with a generated one and leaves a predefined field's key
alone, so the canonical keys are stored exactly as specified.

### D12 — The list of tests follows the failure modes, not the implementation

**Decision.** The Pest feature tests cover the behaviours a user or an owner could observe:

- The index renders, requires authentication, requires a verified email, and lists only the
  authenticated owner's active spaces.
- A space belonging to another account does not appear in the index.
- Creating a space persists the title, subtitle, prompt and slug, and redirects to the new space's
  edit form, so the owner can adjust what they have just written without navigating back.
- A space created without a title is rejected.
- A created space carries exactly the six predefined fields with their canonical keys, types,
  modes and public-display eligibility.
- A created space carries an immutable public identifier that is unchanged by a subsequent slug
  edit.
- A slug that is already taken by another owner's space is rejected.
- A reserved slug is rejected, in a different letter case too.
- A space belonging to another account cannot be edited, and the edit attempt returns a 403.
- The edit updates the title, subtitle, prompt and slug, and leaves the public identifier
  unchanged.
- Editing a space does not create a second set of predefined fields.
- A space created by an owner at their plan's space limit is rejected, and a space created at
  exactly the limit is allowed.
- A Pro subscriber is allowed up to the Pro limit, and a user with no qualifying subscription
  gets the Free limit.
- A subscription whose `stripe_status` is not qualifying, or whose `ends_at` has passed, grants
  the Free limit.
- A subscription with a null `plan_id` grants the Free limit.
- The effective plan is the Free plan when the account has no subscription row.

**Rationale.** The AGENTS.md testing guidance is to "test the changed behavior and its important
failure modes, but do not add tests beyond them". The list above is the set of failure modes that
matter for this capability: cross-tenant access, slug conflicts, quota enforcement, predefined
field initialisation and validation failures — the five the brief names explicitly — plus the
entitlement derivation cases that the quota depends on.

**The existing tests are not modified.** The data-model tests already cover the schema and model
behaviour; this change's tests cover the new capability.

### D13 — Concurrency is verified with independent database connections, not with sequential tests

**Decision.** The quota and slug concurrency behaviours are verified with tests that use
**independent database connections** against the disposable MySQL test database. A sequential
test that creates two spaces in sequence cannot demonstrate anything about concurrency, because
the second create observes the first one's committed state. The tests therefore open separate
connections, hold the row locks deliberately, and observe the blocking behaviour.

**Rationale.** A quota guarantee that is only ever exercised sequentially is not verified. The
canonical data model states that "limits are enforced server-side using transaction-safe logic
that prevents concurrent requests from exceeding quotas", and it is explicit that the locking is
retained deliberately because a race-prone check "can let concurrent requests exceed the quota,
which is precisely the guarantee the quota exists to provide". Demonstrating that requires
genuinely concurrent transactions.

**How the test is arranged.** Each concurrent creation runs in its **own PHP process**, with its
own database connection. Two calls inside one process run one after the other, so the second would
simply observe the first one's committed result and the contention the test is about would never
occur. Separate processes give genuinely overlapping writes.

The parent test starts one worker process per creation and then releases a shared barrier so that
every worker begins writing at the same moment. A worker that is still starting up when the
barrier is released would write late, and the overlap the test depends on would not happen — so
each worker signals that it has reached the barrier, and the barrier is released only once every
worker has signalled. The barrier is a file in the system's temporary directory, on a path unique
to the test run, so that parallel runs cannot collide and the repository is never written to
during a test.

**The orchestration is platform-neutral.** The workers are started with an argument array rather
than a shell command line, because shell quoting differs between platforms. The child's
environment is built from `getenv()` rather than from `$_ENV`, because PHP only populates `$_ENV`
when `variables_order` includes `E`, which is not guaranteed on every platform. The same code
therefore runs on a Windows workstation and on the Linux CI runner.

**Each worker verifies its own target.** The parent's checks do not travel with the child
process, so a worker cannot rely on them. Every worker independently confirms the configured
connection name, the configured database name, the database the server reports as selected, the
driver of the live PDO handle, and that the target is not the development database — before it
writes anything. A worker that cannot confirm its target writes nothing and exits non-zero. The
parent invokes the same guard before the suite starts.

**The database must support it.** This requires a real MySQL server with row-level locking, which
is why the disposable MySQL test database is used rather than the SQLite `:memory:` default. The
existing `TestDatabaseGuard` already enforces that the effective testing connection is MySQL.

**The tests must not corrupt the shared test database.** Because the tests open extra connections
and hold locks, they run in a dedicated directory and clean up their own rows, and the workers
close their connection when they finish. A failure or a timeout releases the barrier and removes
the temporary artefacts rather than leaving them behind.

**Why this is separate from the ordinary feature tests.** The `RefreshDatabase` trait wraps each
test in a transaction on the default connection, which is incompatible with a second connection
observing committed state. The concurrency tests therefore live in a directory that does not use
`RefreshDatabase`, following the pattern the existing `tests/DatabaseGuard` suite already
establishes for the same reason — a separate top-level directory, because Pest's `->in()` matches
recursively and unions traits from every matching path.

## Risks / Trade-offs

- **The entitlement resolver reads a local table that only a verified webhook writes.** Until the
  billing capability exists, no row will ever carry `active`, so every account resolves to the
  Free plan. That is the correct behaviour for a product with no live billing, and it is why the
  Pro limit is exercised in tests by writing the subscription row directly rather than by mocking
  Stripe.
- **The slug derivation is a simple transliteration.** A title with accented characters, emoji or
  non-Latin script may derive an empty slug, in which case the owner is asked to supply one. A
  richer slugifier, or the alternative-suggestion affordance from `docs/data-model.md` §9, is
  deferred rather than guessed at here.
- **The quota check is only as strong as the lock.** It is strong against concurrent creates for
  one owner, because the owner's row is locked for the duration of the transaction. It does not
  protect against a write that bypasses the application, in the same way and for the same reason
  that the immutable public identifier is an application-layer guarantee rather than a schema one.
- **The slug uniqueness check has the same boundary.** A concurrent collision is caught by the
  database's unique index, not by the validation rule, and the application converts the index
  failure into the same field-level error. That is the correct ordering: the index is the
  guarantee, the validation rule is its friendly face.
- **The page shows a URL that does not resolve yet.** This is deliberate and matches the brief, but
  it means the owner's first reaction to the product is a copyable link that 404s. The disabled
  Visit action and its explanation are what keep that honest.
- **The archived count is a count without a list.** An owner who wants to find an archived space
  has no way to do so until the lifecycle capability lands. This is a smaller trap than hiding
  archived spaces entirely, and it is the smallest amount of information that avoids the "is it
  gone?" ambiguity.
- **The multiple-subscription case is an extension, not a documented rule.** The documentation
  does not say what happens when an account holds several qualifying subscriptions pointing at
  different plans. The resolver takes the **most restrictive** of the qualifying plans, so that the
  enforced limits are never combined and an ambiguous row can never increase entitlement. The
  rule was approved explicitly on that basis, and the case is recorded as a residual ambiguity in
  task 13. If the instructor's intent is ever a different rule — most recent wins, for instance —
  it is a one-line change in one place.

## Migration Plan

No migration. The schema for this capability is already in place and is not modified.

The rollout is additive application code: new Actions, services, a production field catalogue,
requests, policy, controllers, routes and Inertia pages, plus two changed existing files — the
`Spaces` sidebar entry, and the `SpaceFactory`, which now reads the shared catalogue instead of
carrying its own copy of the predefined field list. The factory change is behaviour-preserving:
the values it produces are identical.

Nothing existing changes behaviour, so there is nothing to roll back other than removing the added
code. The `Spaces` sidebar entry points at a route that exists as soon as this change is deployed.

## Open Questions

None blocking. The four decisions that needed product input — the index scope, the editable field
set, the slug derivation rule and the Visit action's behaviour — were resolved before this design
was written, and their answers are recorded in D6, D8 and D9.

One residual ambiguity is resolved by extension rather than by an explicit instruction, and is
recorded here and in task 13: the behaviour when an account holds several qualifying subscriptions
pointing at different plans. The resolver takes the **most restrictive** of the qualifying plans,
so that entitlements are never combined and an ambiguous record can never increase the entitlement
granted. The rule was approved on that basis. The billing requirements that will close the
ambiguity properly — duplicate subscription prevention and reconciliation against the payment
provider — belong to the billing capability and are recorded in D1 and in the proposal.
