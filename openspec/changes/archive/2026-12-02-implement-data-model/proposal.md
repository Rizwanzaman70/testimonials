# Proposal

## Why

The repository is a bare Laravel 13 + Inertia + Cashier + Fortify starter: it has `users`, `cache`,
`jobs`, `sessions`, `passkeys` and the Cashier `subscriptions`/`subscription_items` tables, and
nothing else. Every product entity the PRD and the reconciled data model depend on — spaces,
respondent field definitions, testimonials, variable field answers, embeds, plans and the Stripe
webhook ledger — is missing.

Without this schema there is no place to store a testimonial, no way to express the
instructor-aligned visibility predicate, and no way to enforce the Free/Pro quotas. Every
subsequent capability (public collection, inbox moderation, Wall of Love, embeds, billing) reads
and writes these tables, so the schema has to land first and has to be right the first time:
adding custom respondent fields later, for example, means `testimonial_values` rows and a
stable `field_key` must exist from the start, and the composite foreign keys that stop an answer
pointing at another space's field cannot be retrofitted cheaply.

The design is already reconciled across `docs/PRD.md` v2.0, `docs/data-model.md` v2.0 and
`docs/instructor-alignment.md`. This change implements that agreed design as schema, models and
seed data — and nothing more.

## What Changes

- **Add `plans` and `plan_stripe_prices`.** A centrally configurable tier catalogue with
  per-space and per-space-testimonial quotas, plus a historical Stripe Price ID → plan mapping so
  existing subscriptions keep resolving to the right plan when a price changes.
- **Add `spaces`.** The owner's collection space, carrying a globally unique owner-editable `slug`,
  an immutable random `public_id`, the theme slug, the rating toggle, the
  `active`/`archived` status and the soft-deletion columns (`deleted_at`, `deleted_slug`). Soft
  deletion uses Laravel's native `SoftDeletes` trait, so normal queries exclude deleted records by
  default and the authorised recovery path opts back in with `withTrashed()`/`onlyTrashed()`.
- **Add `space_fields`.** Respondent field definitions — the six predefined variable fields
  (`company`, `avatar`, `website`, `linkedin`, `twitter`, `other_social`) plus owner-defined custom
  fields — with a stable `field_key`, a single `mode` enum (`off`/`optional`/`required`), a display
  order, the `is_public_displayable` hard guard and an `active`/`retired` lifecycle.
- **Add `testimonials`.** Typed columns for the mandatory core (`name`, `email`, `email_normalized`,
  `text`) plus `rating`, the consent evidence (`consented_at`, `consent_text_version`,
  `consent_withdrawn_at`), the moderation flags (`is_favourite`, `is_wall_of_love`, `is_hidden`)
  and `deleted_at`. `email` preserves the respondent's original representation while
  `email_normalized` holds the trimmed, lowercase derivation used for analytics and comparisons;
  the original consent evidence is immutable to ordinary editing and mass assignment, while the
  withdrawal timestamp remains settable by an explicitly authorised operation. The canonical
  six-condition public visibility predicate is exposed as one shared Eloquent scope that also
  enforces parent-Space eligibility.
- **Add `testimonial_values`.** Variable answers to `space_fields`, one row per (testimonial, field),
  carrying an integrity-only `space_id` column derived from the trusted parent record and bound by
  **both** composite foreign keys — `(testimonial_id, space_id)` → `testimonials (id, space_id)`
  and `(space_field_id, space_id)` → `space_fields (id, space_id)`.
- **Add `embeds` and `embed_field_visibility`.** Saved embed configurations with typed structural
  columns plus a `display_options` JSON bag for non-field toggles, and a normalised per-embed
  per-field visibility pivot that is default-deny and carries the same cross-space integrity
  guarantee: **both** composite foreign keys — `(embed_id, space_id)` → `embeds (id, space_id)`
  and `(space_field_id, space_id)` → `space_fields (id, space_id)`.
- **Add `webhook_events`.** An independent Stripe webhook idempotency ledger keyed on a unique
  `stripe_event_id`, with a redacted payload, a status lifecycle, an attempt counter and a
  sanitised `last_error`.
- **Extend `users`** with a `timezone` column (IANA name, defaulting to `UTC`) so analytics can
  bucket on the account owner's local calendar days.
- **Extend `subscriptions`** with `plan_id`, `current_period_start` and `current_period_end`,
  preserving every existing Cashier column and behaviour.
- **Add Eloquent models and concerns** for every new table, including the
  `PubliclyVisible` scope, the `BelongsToUserThroughSpace` ownership scope, and enums for the
  controlled vocabularies.
- **Add an idempotent `PlanSeeder`** for the Free and Pro tiers that creates only what does not
  already exist, so a repeated run cannot overwrite live pricing, currency, active Stripe Price
  identifiers or their historical mappings; and factories for every new model.
- **Add `config/testimonials.php`** holding the central configuration the schema references:
  themes, field limits, analytics presets and thresholds, rate limits, retention windows, plan
  defaults and the versioned disclosure wording.
- **Add a dedicated `stripe` log channel** to `config/logging.php` for operational troubleshooting,
  separate from the durable `webhook_events` ledger.

Explicitly **out of scope** for this change: controllers, routes, Inertia pages, public endpoints,
the submission flow, the inbox UI, embed rendering, Stripe Checkout and webhook handlers, the
deletion/purge service and its scheduled commands, the authorised restoration service, the
consent-withdrawal endpoint, and analytics aggregation. This change delivers the schema, the
models that read it, and the seed/factory data that the later capabilities build on. Those
behaviours are specified in `docs/PRD.md` and `docs/data-model.md` and will be implemented by
their own changes.

The scope retained by this change is: database migrations, models and relationships, central
configuration, the shared model scopes, factories, the plan catalogue seed, and schema- and
model-level tests.

## Capabilities

### New Capabilities

- `tenant-ownership`: The single ownership chain (`users → spaces → children`), the shared
  ownership scope, and the database-level constraints that stop a record referencing another
  space's data.
- `plan-catalog`: The `plans` and `plan_stripe_prices` tables, the Free/Pro tiers, the quota
  limits they carry, and the historical Stripe Price mapping that keeps existing subscriptions
  resolvable.
- `spaces`: Space creation and configuration, the slug/`public_id` identifier strategy, the
  `active`/`archived` lifecycle, and the soft-deletion state that releases the slug while
  preserving it for restoration.
- `respondent-fields`: The `space_fields` catalogue — the mandatory core held as typed columns,
  the six predefined variable fields, owner-defined custom fields, the single `mode` enum, the
  `is_public_displayable` hard guard, the retirement lifecycle and the field-type change policy.
- `testimonial-storage`: The `testimonials` table, the typed mandatory core, consent evidence,
  moderation state, email normalisation, and the canonical public visibility predicate.
- `testimonial-values`: The `testimonial_values` variable-answer store, its composite foreign
  keys, and the value representation for each supported field type.
- `embed-configuration`: The `embeds` table, the `embed_field_visibility` pivot, and the two
  conditions that jointly decide whether a configurable field is rendered publicly.
- `webhook-ledger`: The `webhook_events` idempotency ledger, its status lifecycle, payload
  redaction and retention, and the dedicated Stripe operational log channel.

### Modified Capabilities

None. The project has no existing specs, so every capability above is new. The existing
Fortify authentication and Cashier subscription behaviour is preserved unchanged and is not
re-specified here.

## Impact

- **New migrations:** eleven, in the order fixed by the data model — `users.timezone`, `plans`,
  `plan_stripe_prices`, the `subscriptions` extension, `spaces`, `space_fields`, `testimonials`,
  `testimonial_values`, `embeds`, `embed_field_visibility`, `webhook_events`. The composite
  foreign keys require the parents' `UNIQUE (id, space_id)` indexes to exist first, so the
  migration order is not interchangeable.
- **Migration breakdown:** the eleven comprise **two additive** migrations that extend existing
  tables (`users.timezone`, and the `subscriptions` `plan_id`/period columns) and **nine
  `create_…`** migrations that add new product tables (`plans`, `plan_stripe_prices`, `spaces`,
  `space_fields`, `testimonials`, `testimonial_values`, `embeds`, `embed_field_visibility`,
  `webhook_events`).
- **Modified migrations:** none. The two additive column changes ship as new `add_...` migrations
  against the existing `users` and `subscriptions` tables; the original migrations are untouched.
- **New models:** `Plan`, `PlanStripePrice`, `Space`, `SpaceField`, `Testimonial`,
  `TestimonialValue`, `Embed`, `EmbedFieldVisibility`, `WebhookEvent`.
- **New concerns and enums:** `App\Models\Concerns\PubliclyVisible`,
  `App\Models\Concerns\BelongsToUserThroughSpace`, plus enums for `SpaceStatus`, `FieldType`,
  `FieldMode`, `FieldLifecycle`, `EmbedLayout`, `EmbedThemeMode`, `WebhookEventStatus` and
  `BillingInterval`.
- **Modified models:** `App\Models\User` gains the `timezone` fillable/cast and the new
  relationships; `App\Models\Subscription` gains `plan_id` and the period columns.
- **New config:** `config/testimonials.php`; a `stripe` channel added to `config/logging.php`.
- **New seeders and factories:** `Database\Seeders\PlanSeeder`; factories for all nine new models.
- **Database:** additive only. No existing table loses a column and no existing row is rewritten.
  MySQL 8.4 LTS is the engine; no engine change. Migration, rollback and foreign-key rejection
  tests run against a dedicated, disposable MySQL test database — never the SQLite `:memory:`
  default, which cannot demonstrate MySQL composite-foreign-key rejection. `migrate:fresh`,
  `db:wipe` and destructive rollback commands are never run against the development or production
  database; the development database is migrated only after successful test-database
  verification and only with explicit approval.
- **Dependencies:** none added. Laravel 13, Cashier 16 and Fortify 1.37 are used as installed.
- **Out of scope:** no application code, no route or controller changes, no migrations run, no
  database modification as part of this planning change.
