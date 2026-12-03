# Data Model Design

Product: Minimal Testimonial Collection SaaS
Source: `docs/PRD.md` v2.0 (reconciled with instructor reference design)
Status: Agreed design — ready for implementation
Stack: Laravel 13 + Eloquent + Inertia React + Tailwind CSS + shadcn/ui + Laravel Cashier (Stripe) + Fortify
Database: MySQL 8.4 LTS (dev and production)

> **Status of this document.** This is a design specification. It describes an intended schema and
> behaviour. It is **not** evidence that the application has been implemented, migrated or tested.
> Every test referenced here is a _planned acceptance test_, not a passing test.

---

## 1. Executive Summary

This document is the agreed data model for the testimonial collection SaaS. It was produced through
a 14-question design interview, then reconciled against a 13-question instructor reference
interview. The reconciliation is recorded in `docs/instructor-alignment.md`.

**Core architectural idea:** ownership is inherited, not copied. A `Space` belongs to a `User` via
`spaces.user_id`. Every child record reaches its owner through its space. There is exactly one
ownership chain, so there is exactly one place where an isolation bug could occur.

**Second core idea:** state is derived, not cached. A user's paid access is computed from their
verified Stripe subscription row — there is no `users.is_paid` boolean that can drift. Public
testimonial visibility is computed from a single canonical predicate applied through one shared
scope.

**Third core idea:** the public form is a data-driven document. The set of respondent fields is
stored as rows (`space_fields`), and the answers are stored as rows (`testimonial_values`), so
custom fields work without schema changes while the mandatory core (name, email, text) and the
typed, frequently-queried properties stay as real columns.

**Fourth core idea:** deletion is recoverable. Testimonials and spaces are soft-deleted, excluded
from quotas, analytics and every public surface, then permanently purged after a configurable
retention window. Nothing is destroyed the moment a user clicks delete.

### 1.1 Tables introduced by this design

| Table                    | Purpose                                                        |
| ------------------------ | -------------------------------------------------------------- |
| `plans`                  | Catalogue of subscription tiers and their limits               |
| `plan_stripe_prices`     | Historical Stripe Price ID → plan mappings                     |
| `spaces`                 | Owner's collection space, configuration and public identifiers |
| `space_fields`           | Respondent field definitions (predefined and custom)           |
| `testimonials`           | Submitted testimonials, consent evidence and moderation state  |
| `testimonial_values`     | Variable answers to `space_fields`                             |
| `embeds`                 | Saved embed configurations for a space                         |
| `embed_field_visibility` | Per-embed visibility of individual respondent fields           |
| `webhook_events`         | Stripe webhook idempotency ledger                              |

### 1.2 Tables modified

| Table                     | Change                                                      |
| ------------------------- | ----------------------------------------------------------- |
| `users`                   | Add `timezone`; normalise `email` before storage            |
| `subscriptions` (Cashier) | Add `plan_id`, `current_period_start`, `current_period_end` |

---

## 2. Design Decisions (complete record)

### Decision 1 — Ownership and tenancy _(unchanged)_

- A `Space` belongs directly to a `User` through `spaces.user_id`.
- Testimonials, field definitions, testimonial values and embeds inherit ownership through their
  associated `Space`.
- Billing attaches directly to `User` through Laravel Cashier.
- No separate `Account` or `Workspace` model.
- No duplicated ownership columns unless required for an explicitly justified integrity constraint.
- `spaces.status` (`active` | `archived`) is the non-destructive lifecycle state, retained
  independently of soft deletion.
- Tenant isolation is enforced through policies, scoped queries and database integrity constraints.

### Decision 2 — Respondent field storage _(superseded by Decision 15)_

- **Superseded.** See Decision 15 for the `space_fields` + `testimonial_values` architecture.

### Decision 3 — Space identifiers _(unchanged)_

- `slug` — human-readable, owner-editable, globally unique. Used in `/s/{slug}`.
- `public_id` — immutable, randomly generated, globally unique. Used in `/w/{public_id}`.
- Unique database constraints on both.
- A requested slug that is taken yields a suggested alternative; the existing owner's identity is
  never revealed.
- Changing the slug never affects existing embeds or the Wall of Love URL.
- An immutable `public_id` is never reused for a different Space.

### Decision 4 — Public collection page access _(unchanged)_

- `/s/{slug}` is accessible without authentication and without a separate collection secret.
- Only `active`, non-deleted spaces accept submissions; archived and deleted spaces reject.
- No public directory, listing or search for discovering spaces.
- Server-side validation, rate limiting and honeypot protection are applied.
- Per-space testimonial limits are enforced server-side.
- Private customer information is never exposed in public responses.

### Decision 5 — Public visibility and moderation _(superseded by Decision 16)_

- **Superseded.** The standalone `is_published` flag is replaced by the instructor-aligned
  conjunction: consent granted + consent not withdrawn + Wall of Love selection + not hidden +
  not deleted + eligible parent space. See Decision 16.

### Decision 6 — Consent model _(superseded by Decision 17)_

- **Superseded.** See Decision 17 for the combined public-display and social-sharing consent model.

### Decision 7 — Disclosure wording _(unchanged in substance)_

- Legal disclosure wording is stored centrally in `config/testimonials.php`.
- Space owners cannot modify the platform's disclosure wording.
- Historical wording is maintained in version-controlled configuration. No disclosure versions table
  and no administration interface for the MVP.
- Owners may customise the space title, subtitle and testimonial prompt, but not the disclosure.

### Decision 8 — Plans, subscriptions and entitlements _(updated: Free/Pro, $9.99 provisional)_

- A dedicated `plans` table holds centrally configurable pricing and limits.
- Columns: name, slug, `price_amount`, `currency`, `billing_interval`, `max_spaces`,
  `max_testimonials_per_space`, `stripe_price_id`, `is_active`.
- Monetary amounts are stored as integers in the smallest currency unit.
- Seed two plans for the MVP: **Free** (3 spaces, 100 testimonials per space) and **Pro** (25 spaces,
  1,000 testimonials per space, proposed $9.99/month).
- Internal plan slug is `pro`; the product-facing name is "Pro". The v1.0 name "Paid" is superseded.
- The exact dollar currency is not confirmed by the instructor screenshots. **USD is a provisional
  development assumption only**, with 999 minor units if USD is selected.
- Real Checkout stays disabled until the intended currency, Stripe account and Price ID are verified.
- `subscriptions` (Cashier) gains a nullable `plan_id` foreign key and nullable
  `current_period_start` / `current_period_end` columns. All existing Cashier columns and
  functionality are preserved.
- The intended plan is associated with the Checkout Session via server-controlled metadata, but paid
  entitlement is activated only after verifying the actual Stripe subscription, price and status.
- Historical Stripe Price ID mappings are preserved so existing subscriptions remain associated with
  their correct plan when pricing changes.
- Paid access is **derived** from valid `active` or `trialing` subscriptions. No `users.is_paid`
  boolean.
- Cancelled subscriptions retain paid access until their valid paid period expires.
- Unknown or invalid subscriptions grant no paid access; the user falls back to the Free plan and
  an unexpected price mapping is logged for investigation.
- A downgrade never automatically deletes existing customer data.
- Free plan limits apply once paid entitlement expires. New space creation and new testimonial
  submissions are blocked when the applicable limits are reached.
- Only non-deleted spaces count toward the space limit. Archived but non-deleted spaces still count.
- Only non-deleted testimonials count toward the per-space testimonial limit, regardless of consent,
  hidden status or Wall of Love selection. Soft deletion releases capacity.
- Restoring a deleted space or testimonial enforces the currently applicable subscription limits and
  must not allow quotas to be bypassed.
- Limits are enforced server-side using transaction-safe logic that prevents concurrent requests
  from exceeding quotas.
- `users.timezone` is added with a UTC default, validated against supported IANA identifiers.
- Verified webhooks and verified subscription data are the source of truth. Paid access is never
  granted on the basis of a successful Checkout redirect alone.
- Cashier's existing functionality is preserved; no duplicate billing logic is introduced.

### Decision 9 — Embeds and public identifiers _(expanded by Decision 18)_

- `embeds` uses typed columns for structural configuration: `space_id`, `public_id`, `name`,
  `layout` (masonry | carousel), `theme_mode` (light | dark), `background_color`,
  `animation_enabled`, `spacing_preset`, `card_style`, `created_at`, `updated_at`.
- `display_options` JSON holds validated boolean settings for `show_rating` and other non-field
  display toggles.
- Per-field visibility for predefined and custom respondent fields lives in a normalised
  `embed_field_visibility` pivot table, not in `display_options` (see Decision 18).
- Controlled enums, presets and sensible defaults; strict server-side validation. Unsupported
  configuration keys and arbitrary HTML, CSS or JavaScript are rejected.
- The embed snippet contains only the immutable `embeds.public_id`.
- The JavaScript loader creates an iframe pointing to `/widget/{embeds.public_id}`.
- Configuration is loaded from the database server-side. No configuration overrides are accepted
  through URL query parameters.
- Changes to a saved embed configuration appear on external websites on subsequent load without
  requiring a new snippet.
- A shared rendering component serves both live previews and published widgets. Unsaved
  configuration previews use validated, owner-authorised preview data.
- Public routes:
    - `/s/{slug}` — public testimonial collection page
    - `/w/{spaces.public_id}` — stable public Wall of Love page
    - `/widget/{embeds.public_id}` — individual embedded widget
    - `/embed.js` — JavaScript iframe loader
- Changing a space's slug breaks neither its Wall of Love URL nor existing embedded widgets.
- Multiple independently configured embeds are allowed per space.
- All public identifiers are identifiers, not authentication credentials.
- Widget responses expose only publicly eligible testimonials and an explicit field allowlist.
  Email addresses, internal account information, private fields and ineligible testimonials are
  never exposed. Escaped rendering, validated URLs and iframe security controls are used. Favourites
  sort first, followed by the selected deterministic order. Widgets are responsive, support multiple
  embeds per page, and work without owner authentication.
- `plan_stripe_prices` preserves historical Stripe Price IDs and their associated plans. Each
  Stripe Price ID is unique. Historical mappings are retained when a plan's active price changes.
  New Checkout Sessions use the currently configured active price; existing valid subscriptions
  continue resolving to their correct plan. Unknown or unverified Stripe prices grant no paid
  entitlement.

### Decision 10 — Themes _(unchanged)_

- Theme labels and design tokens are defined centrally in `config/testimonials.php`.
- Only the selected theme slug is stored, in `spaces.theme` — `VARCHAR(32) NOT NULL DEFAULT
  'minimal'`.
- Theme selections are validated against the available configuration keys.
- No `themes` table and no theme administration interface for the MVP.
- Three predefined, visually distinct themes: **Minimal** (clean, modern, professional), **Bold**
  (vibrant, stronger typography, prominent), **Classic** (elegant, traditional, understated).
- Each theme defines background, surface, text, muted text, accent, border, typography, border
  radius and shadow tokens. All themes are responsive and maintain accessible text contrast.
- Theme slugs already in use are never renamed or removed without a migration strategy. An
  unresolvable stored slug falls back gracefully to Minimal without breaking the public page, and the
  resolution failure is logged.
- The space theme applies to the collection page, the submission confirmation page and the public
  Wall of Love page. Embedded widgets keep independent visual configuration. Changing a space theme
  never unexpectedly changes existing embedded widgets. Shared design components are reused where
  appropriate.
- Arbitrary owner-supplied CSS, JavaScript, HTML and remote font URLs are not permitted.
- A live preview of the selected theme is provided during space creation and editing.

### Decision 11 — Analytics _(unchanged, extended to soft deletion)_

- Counts are computed on demand from `testimonials.created_at`. No pre-aggregated counter table.
- All timestamps are stored in UTC. `users.timezone` drives analytics, defaulting to UTC.
- Date range boundaries are calculated in the user's local timezone and then converted to UTC for
  SQL filtering. The start boundary is inclusive; the end boundary is exclusive. The selected end
  date is treated as inclusive in the UI by converting the following local midnight into the
  exclusive SQL bound.
- Daylight saving time and timezone changes are handled correctly.
- Empty date buckets are included with a count of zero.
- Presets and granularity thresholds live in `config/testimonials.php`:
    - Presets: last 7 days, last 30 days (default), last 90 days, last 12 months, all time, custom
      date range.
    - Granularity: up to 31 days → daily; 32–365 days → weekly; more than 365 days → monthly.
    - Explicit granularity selection is honoured where practical. Weeks begin on Monday.
- The dashboard chart is account-level by default, with an optional filter for individual spaces.
  Every analytics query is scoped to the authenticated user's owned spaces, and unauthorised space
  identifiers are rejected.
- Date and space filters apply consistently to relevant summary cards and charts.
- Counts include all accepted, non-deleted testimonials regardless of consent, hidden, favourite or
  Wall of Love state. **Soft-deleted testimonials and deleted spaces are excluded.**
- Unique contributing customers are counted by distinct normalised email address within the
  selected scope.
- Chart totals and relevant summary counters remain consistent.
- No demonstration or test testimonials are created in production. Laravel factories and
  environment-restricted seeders are used for local development, automated testing and staging. No
  `is_test_record` column is introduced.
- The frontend uses the existing Recharts and shadcn/ui chart components, supporting responsive
  charts, tooltips, loading states, empty states and date filters. Aggregated counts are returned to
  the frontend; private customer information is never exposed.
- The implementation is kept database-portable in practice, without changing the MySQL 8.4 LTS
  engine.

### Decision 12 — Deletion, cascade, email normalisation, storage _(superseded by Decision 19)_

- **Superseded.** Hard deletion is replaced by soft deletion with a recoverable lifecycle. See
  Decision 19.

### Decision 13 — Abuse protection _(unchanged)_

- Laravel's built-in `RateLimiter` and the existing database-backed cache store are used.
- Two independent submission rate limiters: per-IP (10/hour) and per-IP-plus-normalised-email
  (3/hour).
- Both thresholds are centrally configurable in `config/testimonials.php`.
- Rate-limiting identifiers use keyed HMAC-SHA256 hashes rather than plaintext IP addresses or
  email addresses in cache keys.
- The actual client IP is determined through Laravel's trusted proxy configuration; arbitrary
  forwarded IP headers are not trusted.
- No separate `submission_attempts` table and no per-space rate limiter for the MVP.
- Rate-limit responses are friendly HTTP 429 responses with appropriate `Retry-After` information.
- **Honeypot.** A server-validated honeypot field must remain empty. It does not interfere with
  legitimate users, accessibility tools or browser autofill. No CAPTCHA for the MVP; the architecture
  remains extensible for conditional CAPTCHA or Cloudflare Turnstile. Rejected spam submissions
  create no testimonial records, consume no testimonial quota and leave no uploaded assets behind.
- **Duplicate submission protection.** A cryptographically random `submission_token` is generated for
  each rendered collection form and bound to the relevant space, with a configurable expiration
  period. Its server-side payload also carries the disclosure version rendered with that form
  (`consent_text_version`) and an issued-at timestamp, so the consent wording is bound to the
  server-generated token rather than trusted from a client hidden field (Decision 17). Atomic cache
  operations prevent concurrent processing of the same token. The submit button
  is disabled while a submission is being processed. A token is not permanently consumed when
  validation fails or a database transaction rolls back. A replayed successfully-processed token
  returns the confirmation without creating another testimonial. The window is one hour for the
  MVP. Cache-based protection is temporary and does not guarantee durable idempotency after a cache
  flush or infrastructure failure — this is documented.
- The existing shared cache store serves both rate-limiting counters and submission tokens, with
  separate key namespaces and configurable expiration periods. Database-backed cache is supported
  today and Redis can be adopted later without changing business logic.
- Fortify's existing authentication throttling is preserved.
- Raw submission tokens, passwords, private email addresses and unnecessary personal information are
  never logged. Abuse checks run before expensive image processing or permanent asset storage.
  Subscription quotas continue to be enforced through transaction-safe database logic, independently
  of rate limiting.

### Decision 14 — Webhooks, plan resolution and seeding _(extended by Decision 20)_

- `webhook_events` contains `id`, `stripe_event_id` (unique), `type`, `payload` (redacted JSON),
  `status`, `received_at`, `processed_at` (nullable), `attempts`, `last_error` (nullable,
  sanitised), `created_at`, `updated_at`. States: `pending`, `processing`, `processed`, `failed`.
- Stripe webhook signatures are verified before processing or storing events. The unique
  `stripe_event_id` constraint prevents duplicate event records. Atomic processing claims or
  appropriate database locking prevent concurrent workers from processing the same event. An event
  that has already been successfully processed is acknowledged without repeating its effects. A
  previous failed attempt is safely retryable. Abandoned processing claims can be recovered after a
  worker failure. Events are marked processed only after the associated database updates have
  committed successfully. Out-of-order Stripe events are handled safely and authoritative
  subscription state is retrieved from Stripe when necessary. Successful acknowledgements are
  returned only after processing is complete or the event has been durably accepted for
  asynchronous processing.
- **Concurrency protection also covers different events affecting the same subscription.** A
  per-subscription advisory lock (or equivalent row lock) serialises subscription mutations so two
  distinct events for one subscription cannot interleave and leave a stale final state.
- `plan_stripe_prices` is the authoritative mapping between verified Stripe Price IDs and
  application plans. Unknown or unverified Stripe prices grant no paid entitlement. Unexpected
  mappings are logged without exposing private customer information.
- Checkout Session metadata identifies the intended plan for attribution and confirmation purposes
  only; paid access is never granted from metadata or a successful redirect.
- Webhook handlers synchronise subscription data, and paid access remains derived from verified
  subscription state. Subscription status is never inferred solely from invoice payment success or
  failure. Billing period timestamps are read according to the Stripe API version supported by the
  installed Cashier package.
- Only the event fields necessary for processing, recovery and troubleshooting are stored.
  Unnecessary customer information, email addresses, phone numbers and billing addresses are
  redacted. Payment credentials, API secrets and unnecessary payment information are never stored.
- A configurable 90-day retention period applies to successfully processed event payloads, with a
  scheduled pruning mechanism. Unresolved or failed webhook events are not automatically pruned.
  Minimal event identifiers and processing records are preserved beyond payload retention.
- Seed two plans: **Free** (3 spaces, 100 per space, price 0, no Stripe Price ID) and **Pro**
  (25 spaces, 1,000 per space, `$9.99` provisional, `price_amount` 999 minor units if USD).
- Currency, billing interval and Stripe Price IDs remain configurable; environment-specific Price
  IDs are read through Laravel configuration. Local development and automated tests run without real
  Stripe credentials. Checkout is prevented when the Stripe configuration is missing or invalid. The
  configured Price is validated against the expected currency, amount and billing interval before
  Checkout is enabled. `plan_stripe_prices` is seeded before the price is made available for
  Checkout. Seeders are idempotent, preserve historical price mappings and avoid overwriting
  existing production billing configuration. `is_active` is retained for plan availability without
  invalidating existing subscriptions.
- **Deleting a plan must not destroy historical Stripe Price mappings.** `plan_stripe_prices`
  rows for a retired plan are retained (with `is_active = false`) or the plan row is soft-retired
  rather than deleted, so existing subscriptions continue to resolve.

### Decision 15 — Respondent field model _(new; supersedes Decision 2)_

**Rationale.** The instructor's later interview questions refer to custom respondent fields,
including Job Title. A closed predefined vocabulary cannot express that, so the MVP expands to
support owner-defined fields without changing the schema.

**Core vs configurable.** The mandatory core — name, email, testimonial text — stays as typed columns
on `testimonials` and is **not** represented in `space_fields`. These three are always collected,
always required, and never configurable; there is no `space_fields` row for them. `rating` is a
separate `spaces` setting (`spaces.rating_enabled`) and a typed nullable column on `testimonials`.
Everything else — company, avatar, website, LinkedIn, Twitter, other social profiles and all custom
fields — is a `space_fields` row whose answer lives in `testimonial_values`. **No variable answer is
stored both as a column and as a row.**

**`space_fields` columns:**

| Column                      | Purpose                                                                     |
| --------------------------- | --------------------------------------------------------------------------- |
| `id`                        | PK                                                                          |
| `space_id`                  | FK → `spaces.id`                                                            |
| `field_key`                 | Stable identifier; does not change when the label is renamed                |
| `label`                     | Owner-customisable display label                                            |
| `field_type`                | `short_text`, `long_text`, `url`, `email`, `image`, `social_profile`        |
| `is_predefined`             | Boolean; true for the six predefined fields, false for owner-created fields |
| `mode`                      | `off`, `optional`, `required` — a single mode, not two booleans             |
| `display_order`             | Position on the public form                                                 |
| `is_public_displayable`     | Whether the field's answers may ever be shown on public surfaces            |
| `lifecycle`                 | `active`, `retired`                                                         |
| `created_at` / `updated_at` | Timestamps                                                                  |

**Single mode replaces `enabled` + `required`.** Two independent booleans permit the contradictory
state "enabled but required = false" being interpreted two ways. `mode` is one column with three
values, so the invalid combinations cannot be stored.

**Field types for the MVP.** Custom fields support `short_text`, `long_text` and `url`.
Predefined fields use `company` → `short_text`, `avatar` → `image`, `website`/`linkedin`/`twitter` →
`url`, `other_social` → `social_profile`. No arbitrary executable content, HTML, JavaScript or
unrestricted field types.

**`field_key` stability.** Predefined fields use fixed keys (`company`, `avatar`, `website`,
`linkedin`, `twitter`, `other_social`). Custom fields use a generated stable key such as
`custom_<base32>` that never changes when the owner edits the label. Renaming a label therefore
never orphans collected answers.

**Reordering.** `display_order` is edited through the collection form editor and reordering does not
alter any answer.

**Retirement, not destruction.** Setting a field's `mode` to `off`, or moving its `lifecycle` to
`retired`, stops collection and stops public display but **preserves previously collected answers**.
Answers remain stored in `testimonial_values` and are still visible to the owner in the inbox.

**Type change policy.** Changing a field's `field_type` after answers exist is rejected by default.
The permitted changes are those that cannot lose or corrupt existing data:

| From → To                          | Permitted? | Rationale                                    |
| ---------------------------------- | ---------- | -------------------------------------------- |
| `short_text` → `long_text`         | Yes        | Widening; existing answers remain valid text |
| `long_text` → `short_text`         | No         | Would truncate existing answers              |
| `short_text`/`long_text` → `url`   | No         | Existing answers may not be valid URLs       |
| `url` → `short_text`/`long_text`   | Yes        | Widening; existing URLs remain valid text    |
| any → `image`                      | No         | Existing answers are not images              |
| any → `social_profile`             | No         | Different value representation               |
| `email` → `short_text`/`long_text` | Yes        | Widening                                     |

A destructive change requires an explicit **replacement strategy**: create a new field definition
with a new `field_key`, and offer an owner-initiated migration that copies compatible answers into
the new field's `testimonial_values` rows. The old field is then retired rather than deleted.

**Centrally configurable limits** (in `config/testimonials.php`):

```
'fields' => [
    'max_custom_fields_per_space' => 10,
    'max_label_length'             => 60,
    'max_answer_length'            => 2000,   // long_text
    'max_short_answer_length'      => 255,
    'max_predefined_fields'        => 6,
],
```

### Decision 16 — Public visibility predicate _(new; supersedes Decision 5)_

**The canonical predicate.** A testimonial is publicly visible only when **all** of these hold:

```
consented_at IS NOT NULL
AND consent_withdrawn_at IS NULL
AND is_wall_of_love = true
AND is_hidden = false
AND deleted_at IS NULL
AND parent space is eligible for public display (status = 'active' AND deleted_at IS NULL)
```

This matches the instructor's PRD, which defines public visibility as the conjunction of consent
granted, marked for Wall of Love, not hidden, and not deleted — **extended** with the withdrawal
condition, so that a withdrawn consent un-publishes the testimonial without erasing the record that
consent was originally given (Decision 17).

**Why this replaces `is_published`.** The v1.0 design used a single `is_published` boolean, which
required the owner to perform a second click (publish) after selecting a testimonial for Wall of
Love. The instructor's model reaches the same outcome — owner curation required — through a single
action: marking the testimonial for Wall of Love. New submissions start with `is_wall_of_love = false`
and `is_favourite = false`, so nothing appears publicly until the owner explicitly selects it.

**A subtlety worth stating.** The predicate requires _both_ consent and Wall of Love selection. A
testimonial that the owner selects for Wall of Love but where the submitter withheld consent is
**not** public. This is intentional and matches the instructor's model: the owner cannot publish a
testimonial the respondent did not permit. Such a testimonial remains fully visible in the owner's
inbox.

**One shared scope.** All public retrieval — Wall of Love page, widget endpoint, and any public
list — uses the same scope, so the rule cannot drift between surfaces. **The scope enforces parent
Space eligibility itself**, so no caller can forget it:

```php
// app/Models/Concerns/PubliclyVisible.php  (conceptual)
trait PubliclyVisible {
    public function scopePubliclyVisible(Builder $query): Builder {
        return $query
            ->whereNotNull('consented_at')
            ->whereNull('consent_withdrawn_at')
            ->where('is_wall_of_love', true)
            ->where('is_hidden', false)
            ->whereNull('deleted_at')
            ->whereHas('space', fn (Builder $space) => $space
                ->where('status', 'active')
                ->whereNull('deleted_at'));
    }
}
```

The `whereHas('space', …)` clause is **part of the predicate**, not an optional extra applied at the
query site. Callers invoke `scopePubliclyVisible()` alone and get the full rule.

**No generated column by default.** A MySQL stored generated `is_public` column is **not** adopted.
It would duplicate the predicate as a second source of truth that can drift from the flag columns,
and every mutation path would have to keep it in step. If a query-planning measurement later shows
the predicate is expensive, a generated column may be reconsidered as a **pure derived index** that
is never written directly — but it is not part of this design.

**Independent controls retained:** `is_favourite`, `is_wall_of_love`, `is_hidden`, `deleted_at`,
`consent_withdrawn_at`, and the immutable consent evidence.

**Vocabulary.**

| Term           | Meaning                                                                                |
| -------------- | -------------------------------------------------------------------------------------- |
| Hidden         | Owner has excluded it from public surfaces; remains in the inbox                       |
| Unselected     | Owner has not marked it for Wall of Love; remains in the inbox; not public             |
| Non-consenting | Respondent withheld public-display permission; remains in the inbox; never public      |
| Withdrawn      | Consent was granted and later withdrawn; never public; the original grant is preserved |
| Deleted        | Soft-deleted; excluded from inbox, public surfaces, quotas and analytics               |

Favourite status affects ordering only and never overrides visibility requirements.

### Decision 17 — Consent model _(new; supersedes Decision 6)_

**Combined consent.** One optional, unchecked-by-default checkbox:

> "I give permission for this testimonial to be displayed publicly and shared on social media."

**Storage.**

| Column                 | Type                 | Meaning                                               |
| ---------------------- | -------------------- | ----------------------------------------------------- |
| `consented_at`         | timestamp, nullable  | Null ⇒ consent was not granted                        |
| `consent_text_version` | string(50), nullable | Identifies the exact wording shown at submission time |

The boolean `social_consent` and `social_consent_at` columns from v1.0 are replaced. `consented_at`
being non-null _is_ the consent flag.

**Version correctness — server-bound, not client-supplied.** The version recorded must be the
wording actually rendered to the submitter. A **client-supplied hidden field alone is not trusted**:
any visitor can read and alter a hidden input, so a hidden `consent_text_version` would let a
submitter claim they accepted wording that was never shown to them.

Instead, the disclosure version is **bound to the server-generated submission token**:

1. **Form render.** The server resolves the current disclosure wording and its version key. It
   mints a submission token (Decision 13) whose server-side payload includes the space id, the
   resolved `consent_text_version`, and an issued-at timestamp. The version key is also included in
   the rendered form as a hidden field, but **only for display and cross-checking** — it is never
   the source of truth.
2. **Submission.** The server loads the submission token from the cache, verifies it is unexpired and
   unclaimed, and reads the `consent_text_version` **from the token payload**. The client-supplied
   hidden field is ignored for authoritative purposes.
3. **Validation.** The server compares the token's version with the version currently configured.
    - If they match, the recorded version is the token's version. Ordinary path.
    - If they differ, the wording changed between render and submit (a deployment). The server
      **records the token's version**, because that is the wording the submitter actually saw, and
      logs the discrepancy for monitoring.
4. **Failure.** If the token is missing, expired, already claimed or malformed, the submission is
   rejected outright. There is no fallback to a client-supplied version.

The token payload is signed (or stored server-side in the cache) so it cannot be forged. Because the
token is bound to a single space and to a single render, the recorded version is provably the
version that was on screen.

**Historical wording retention.** The exact wording for every version is retained in
version-controlled configuration — `config/testimonials.php` holds a `disclosure.versions` map of
`version key → wording`. Historical versions are **never removed or edited**; a new wording creates
a new version key, and existing versions remain available so that any testimonial recorded against a
past version can be reproduced exactly. The stored `consent_text_version` is therefore resolvable to
its wording at any point in the future, and the disclosure-version context exposed to the public
form carries only the key plus the wording for the version being served.

**Immutability.** `consented_at` and `consent_text_version` are protected from owner modification.
The owner can never grant consent on a respondent's behalf.

**Separation from editable contact details.** Consent evidence is preserved independently of
`email`, `name` and answer edits.

**No scope creep.** Consent is not broadened to paid advertising or any other use. The wording
covers public display and social sharing only.

**Withdrawal.** A proposed, authorised process allows a respondent (via a signed, single-use token
link) or an authorised administrator to withdraw public-display permission. Withdrawal sets a
separate `consent_withdrawn_at` timestamp and does **not** overwrite `consented_at`, so the
historical fact that consent was originally granted is preserved. Withdrawal makes the testimonial
ineligible for public display under the canonical predicate. This is a **proposed security and
privacy improvement, not a confirmed instructor feature**, and is implemented proportionately — a
nullable column plus a small authorised endpoint.

### Decision 18 — Embed field visibility _(new; expands Decision 9)_

**Why a pivot table.** Fixed `display_options` flags are insufficient once custom fields exist: the
set of fields differs per space, and multiple embeds on the same space may display different
subsets. A normalised pivot scales without schema changes and keeps the per-field decision
queryable.

**`embed_field_visibility` columns:**

| Column                      | Type            | Notes                                       |
| --------------------------- | --------------- | ------------------------------------------- |
| `id`                        | bigint unsigned | PK                                          |
| `embed_id`                  | bigint unsigned | FK → `embeds.id`, `ON DELETE CASCADE`       |
| `space_field_id`            | bigint unsigned | FK → `space_fields.id`, `ON DELETE CASCADE` |
| `visible`                   | boolean         | Default false                               |
| `created_at` / `updated_at` | timestamps      |                                             |

**Constraints.**

- Unique on (`embed_id`, `space_field_id`).
- **An embed cannot reference a field belonging to another space.** Enforced at three levels:
    1. Server-side validation resolves the field's space and rejects a mismatch.
    2. A model-level guard on the relationship.
    3. Database integrity where practical — because `embeds.space_id` and `space_fields.space_id` are
       both present, a composite foreign key
       (`embed_field_visibility (embed_id, space_id)` → `embeds (id, space_id)`) enforces the rule at
       the database level. The `space_id` column therefore exists on the pivot **solely** as a
       justified integrity constraint, not as a duplicated ownership column — this is the one
       permitted exception under Decision 1.

**Core display rules.**

- Testimonial text is always displayed.
- **Always shown:** the respondent's **name** and the **testimonial text**. These are mandatory typed
  columns on `testimonials`, always displayed in an embed, and not configurable — no embed setting
  can hide them. This matches the instructor's Question 9 requirement.
- **Never shown:** the respondent's **email address**, and the derived `email_normalized`. These are
  never displayed or returned publicly under any configuration.
- **Rating** has a separate display toggle in `display_options`, independent of field visibility.
- **Configurable field answers** — company, profile photo, website, LinkedIn, Twitter, other social
  profiles and custom fields — are controlled by two conditions that must **both** hold:
    1. `space_fields.is_public_displayable = true` — the **hard guard**; a field set to `false` can
       never be exposed through widget configuration, whatever the embed says.
    2. `embed_field_visibility.visible = true` for this embed — the **per-embed switch**.
       A field satisfying only one of the two is not rendered.
- Newly created custom fields are **not** publicly visible by default: `is_public_displayable` is
  `false`, no `embed_field_visibility` row exists, and the renderer treats a missing row as
  `visible = false`.

**Existing answers respect the canonical predicate.** A field may be configured as visible on an
embed, but only testimonials that satisfy the canonical public visibility predicate are rendered,
and only for fields that are themselves publicly displayable.

**Rendering.** Dynamic field labels and values are escaped and validated exactly as the core fields
are. Live preview and published widget use the same rendering components and the same field
visibility resolution.

### Decision 19 — Deletion, restoration and retention _(new; supersedes Decision 12)_

**Rationale.** The instructor's design discusses soft deletion and its effect on quotas. v1.0
committed to hard deletion. The reconciled design uses recoverable soft deletion, which preserves
the ability to recover accidental deletions while still releasing quota capacity.

**Testimonial soft deletion.** Setting `deleted_at`:

- Removes it from the normal inbox and from every public surface.
- Removes it from quota counting and normal analytics.
- Retains its `testimonial_values` and associated assets for authorised recovery during the
  retention period.
- Does not expose it publicly through old asset URLs or public endpoints — assets of a soft-deleted
  testimonial are not served publicly.

**Space soft deletion.** Setting `deleted_at`:

- Makes the collection page, Wall of Love page and all widgets unavailable.
- Removes the space from subscription limit counting.
- Preserves its testimonial and embed relationships for the recovery period.
- Releases the original slug using a collision-safe strategy: the `slug` column is nulled or
  replaced with a unique tombstone value, and the original slug is preserved separately (for
  example in `spaces.deleted_slug`) for potential restoration.
- Never reuses an immutable `public_id` for a different Space.

**Retention.** A configurable **30-day recovery period** is the proposed default. This is our
proposed default, not a confirmed instructor choice.

**Two distinct kinds of permanent deletion, with different confirmation rules.**

| Kind                                      | Trigger                                                                                | Confirmation required?                                                                                                                  |
| ----------------------------------------- | -------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| **Scheduled purge**                       | A scheduled command runs after the retention window expires                            | **No.** The retention period is the owner's informed standing consent, so no further confirmation is asked. The command runs unattended |
| **Explicit immediate permanent deletion** | The owner asks to delete a record permanently now, before the retention window expires | **Yes.** A confirmation dialog stating exactly what will be removed and how many records and assets are affected                        |

The distinction matters: asking the owner to confirm something the system is already going to do on
a schedule is noise, and it would train owners to click through confirmations. Conversely, an
immediate permanent deletion shortens a period the owner was told would be available, so it must be
a deliberate, informed act.

**Restoration** must:

- Require owner authorisation.
- Enforce current subscription quotas (a restored space must fit within the space limit; a restored
  testimonial must fit within its space's testimonial limit).
- Respect the recovery deadline — a record whose retention window has already elapsed and which has
  been purged cannot be restored, and a record past its deadline is not offered for restoration.
- Resolve slug collisions safely — if the original slug has since been taken by another space,
  restoration proposes an alternative rather than failing silently or stealing the slug.
- Avoid restoring testimonials that had already been individually deleted.
- Preserve the original consent and moderation evidence.
- Never automatically broaden public visibility — a restored testimonial returns to its prior
  moderation state, and a restored space returns to `archived` unless the owner explicitly
  reactivates it.

**Permanent purge.** After the retention period, a scheduled command permanently purges deleted
records and their associated assets through the centralised deletion service. Referential integrity
is preserved with safe foreign keys and cascade rules. Only exact managed asset paths are tracked and
deleted; no unrestricted recursive directory deletion is performed.

**Durable asset cleanup.** Asset deletion happens **after** the database transaction commits, and the
cleanup work must survive both a database commit and a worker failure:

1. The relational delete commits first.
2. Every asset path to remove is recorded in a **durable cleanup task** — a persisted queue entry,
   not an in-memory list, so it survives a process crash, a worker restart or a deploy mid-job.
3. A worker claims the task, deletes each tracked path explicitly, and marks it complete.
4. On failure the task is retried with backoff and remains pending until it succeeds. A permanently
   failing task is surfaced for manual attention rather than silently dropped.

Because the task is durable and the operation is idempotent (deleting an already-deleted path is a
no-op), a crash between the database commit and the file deletion loses nothing: the task is still
queued and will be retried.

**Retiring a field does not cascade-delete answers.** Setting `space_fields.lifecycle = 'retired'`
is a state change, not a row removal, so the `ON DELETE CASCADE` from `space_fields` to
`testimonial_values` does not fire. Historical answers remain intact and visible to the owner, and
are removed only when the field row itself is permanently deleted — which happens only when the
owning space is purged. A field is never hard-deleted on its own, so retiring one cannot silently
destroy historical answers.

**Versioned asset filenames.** Avatar files use versioned or unique filenames (for example
`spaces/{space_id}/testimonials/{testimonial_id}/avatar_{uuid}.webp`) so that delayed cleanup of an
old image can never delete a replacement image.

**Account deletion.** Account deletion follows a documented cleanup path: cancel/handle the
subscription, soft-delete every owned space, remove personal data, then permanently purge assets and
rows.

**Archived vs deleted.** The `active`/`archived` `spaces.status` state is retained independently of
`deleted_at`. An archived space is a deliberate, visible operational state that still counts toward
quotas; a deleted space is a recoverable removal that does not.

**Email normalisation and protected columns** (retained from v1.0):

- `testimonials.email_normalized` is added and indexed; `testimonials.email` is preserved as typed.
  Both are kept synchronised on create and update. `users.email` is normalised before storage with
  uniqueness enforced. Plus-addressing and provider-specific dots are not stripped.
- Neither email column is exposed through public pages, embeds or widget responses. No unique
  constraint applies to testimonial email.
- Owners may correct submitter email addresses; `email_normalized` is recomputed. Documented
  consequence: correcting an email may change unique-submitter analytics.
- **Protected from owner modification:** `consented_at`, `consent_text_version`, `created_at`,
  `space_id`. (`consent_withdrawn_at` is set only by the authorised withdrawal process, never by an
  owner edit.)

### Decision 20 — Stripe operational logging _(new)_

**Purpose.** `webhook_events` is the durable event-processing ledger. The dedicated log channel is
for operational troubleshooting.

**Channel.** A dedicated Laravel log channel (for example `stripe`) with configurable driver, path,
rotation and retention. Configured in `config/logging.php` with its own environment variables.

**Recorded per event:** Stripe event ID, event type, processing attempt, outcome, and a sanitised
error category where relevant.

**Never logged:** raw payment credentials, customer email addresses, signing secrets, API keys, or
unnecessary personal data.

**Retention.** Configurable log rotation and retention, independent of the `webhook_events` payload
retention window.

**No duplication.** An event is never processed through competing subscription mutation paths.
Cashier's own subscription handling and the application's handlers must not both mutate the same
subscription row.

---

## 3. Entity Relationship Diagram

```
┌──────────────────────┐
│       users          │
│──────────────────────│
│ id (PK)              │
│ name                 │
│ email (unique)       │◄── normalised before storage
│ email_verified_at    │
│ password             │
│ timezone (default UTC)│
│ stripe_id (index)    │
│ timestamps           │
└────┬────────────┬────┘
     │ 1          │ 1
     │            │ has many
     │ N          │
┌────▼─────────┐  │  ┌──────────────────────────┐
│    spaces    │  │  │      subscriptions       │
│──────────────│  │  │──────────────────────────│
│ id (PK)      │  │  │ id (PK)                  │
│ user_id (FK) │  └─►│ user_id (FK)             │
│ title        │     │ plan_id (FK, nullable)   │
│ subtitle     │     │ type                     │
│ prompt       │     │ stripe_id (unique)       │
│ slug (unique)│     │ stripe_status            │
│ deleted_slug │     │ stripe_price             │
│ public_id    │     │ quantity                 │
│  (unique)   │     │ trial_ends_at            │
│ theme        │     │ ends_at                  │
│ rating_enabled│    │ current_period_start     │
│ status       │     │ current_period_end       │
│ deleted_at   │     │ timestamps               │
│ timestamps   │     └───────────┬──────────────┘
└──┬────┬────┬──┘                 │ N
   │ 1  │ 1  │ 1                   │ belongs to
   │ N  │ N  │ N                   │
   │    │    │             ┌───────▼──────────┐
   │    │    └────────────►│      plans       │
   │    │                  │──────────────────│
   │    │                  │ id (PK)          │
   │    │                  │ name             │
   │    │                  │ slug (unique)    │
   │    │                  │ price_amount     │
   │    │                  │ currency         │
   │    │                  │ billing_interval │
   │    │                  │ max_spaces       │
   │    │                  │ max_testimonials_│
   │    │                  │  per_space       │
   │    │                  │ stripe_price_id  │
   │    │                  │ is_active        │
   │    │                  │ timestamps       │
   │    │                  └───────┬──────────┘
   │    │                          │ 1
   │    │                          │ N
   │    │                  ┌───────▼──────────────────┐
   │    │                  │   plan_stripe_prices     │
   │    │                  │──────────────────────────│
   │    │                  │ id (PK)                  │
   │    │                  │ plan_id (FK)             │
   │    │                  │ stripe_price_id (unique) │
   │    │                  │ price_amount             │
   │    │                  │ currency                 │
   │    │                  │ is_active                │
   │    │                  │ timestamps               │
   │    │                  └──────────────────────────┘
   │    │
   │    ├──────────────►┌────────────────────────────┐
   │    │ 1            │        space_fields         │
   │    └──────────────┤────────────────────────────│
   │                   │ id (PK)                    │
   │                   │ space_id (FK)              │
   │                   │ field_key (unique per sp.) │
   │                   │ label                      │
   │                   │ field_type                 │
   │                   │ is_predefined              │
   │                   │ mode (off|optional|required)│
   │                   │ display_order              │
   │                   │ is_public_displayable      │
   │                   │ lifecycle (active|retired) │
   │                   │ timestamps                 │
   │                   └────────┬───────────────────┘
   │                            │ 1
   │                            │ N
   │                   ┌────────▼───────────────────┐
   │                   │     testimonial_values      │
   │                   │────────────────────────────│
   │                   │ id (PK)                    │
   │                   │ testimonial_id (FK)         │
   │                   │ space_field_id (FK)        │
   │                   │ space_id (FK, integrity)   │
   │                   │ value                      │
   │                   │ timestamps                 │
   │                   └────────┬───────────────────┘
   │                            │ N
   │                            │ belongs to
   │                   ┌────────▼───────────────────┐
   │                   │       testimonials          │
   │                   │────────────────────────────│
   │                   │ id (PK)                    │
   │                   │ space_id (FK, RESTRICT)    │
   │                   │ name (required)            │
   │                   │ email (required, private)  │
   │                   │ email_normalized (index)   │
   │                   │ text (required)            │
   │                   │ rating (1-5, nullable)     │
   │                   │ consented_at (nullable)    │
   │                   │ consent_text_version       │
   │                   │ consent_withdrawn_at       │
   │                   │ is_favourite               │
   │                   │ is_wall_of_love            │
   │                   │ is_hidden                  │
   │                   │ created_at                 │
   │                   │ updated_at                 │
   │                   │ deleted_at (nullable)      │
   │                   └────────────────────────────┘
   │
   ├──────────────────►┌────────────────────────────┐
   │ 1                │          embeds             │
   └──────────────────┤────────────────────────────│
                      │ id (PK)                    │
                      │ space_id (FK)              │
                      │ public_id (unique)         │
                      │ name                       │
                      │ layout                     │
                      │ theme_mode                 │
                      │ background_color           │
                      │ animation_enabled          │
                      │ spacing_preset             │
                      │ card_style                 │
                      │ display_options (JSON)     │
                      │ timestamps                 │
                      └────────┬───────────────────┘
                               │ N
                               │ N
                      ┌────────▼────────────────────┐
                      │ embed_field_visibility      │
                      │─────────────────────────────│
                      │ id (PK)                     │
                      │ embed_id (FK)               │
                      │ space_field_id (FK)         │
                      │ space_id (FK, integrity)    │
                      │ visible                     │
                      │ timestamps                  │
                      └─────────────────────────────┘

  ┌──────────────────────┐        ┌──────────────────────┐
  │    webhook_events    │        │  cache (existing)    │
  │──────────────────────│        │ rate limits + tokens │
  │ id (PK)              │        └──────────────────────┘
  │ stripe_event_id (uniq)│
  │ type                 │
  │ payload (redacted)   │
  │ status               │
  │ received_at          │
  │ processed_at         │
  │ attempts             │
  │ last_error           │
  │ timestamps           │
  └──────────────────────┘
```

**Ownership path (single chain):**

```
user ──< spaces ──< {testimonials ──< testimonial_values ──> space_fields
                   └─< embeds ──< embed_field_visibility ──> space_fields }
```

**Entitlement path (derived, never cached):**

```
users ──< subscriptions ──> plans ──< plan_stripe_prices ──> stripe_price_id
```

**`webhook_events` is an independent event ledger.** It has no foreign key to any product table. It
records Stripe events and their processing outcome; the subscription it affects is referenced
indirectly by `stripe_id` on `subscriptions`.

---

## 4. Complete Table Definitions

### 4.1 `users` (modified)

Existing Cashier/Fortify columns are preserved. One column is added.

| Column                      | Type            | Null | Default | Notes                                                |
| --------------------------- | --------------- | ---- | ------- | ---------------------------------------------------- |
| `id`                        | bigint unsigned | no   | —       | PK                                                   |
| `name`                      | string          | no   | —       |                                                      |
| `email`                     | string          | no   | —       | Unique. Normalised (trim + lowercase) before storage |
| `email_verified_at`         | timestamp       | yes  | null    |                                                      |
| `password`                  | string          | no   | —       |                                                      |
| `remember_token`            | string          | yes  | null    |                                                      |
| `stripe_id`                 | string          | yes  | null    | Indexed (Cashier)                                    |
| `pm_type`                   | string          | yes  | null    | Cashier                                              |
| `pm_last_four`              | char(4)         | yes  | null    | Cashier                                              |
| `trial_ends_at`             | timestamp       | yes  | null    | Cashier                                              |
| `timezone`                  | string(64)      | no   | `'UTC'` | **Added.** Validated against IANA identifiers        |
| `created_at` / `updated_at` | timestamp       | yes  | null    |                                                      |

Indexes: `email` (unique), `stripe_id` (index).

---

### 4.2 `plans`

| Column                       | Type             | Null | Default | Notes                                                      |
| ---------------------------- | ---------------- | ---- | ------- | ---------------------------------------------------------- |
| `id`                         | bigint unsigned  | no   | —       | PK                                                         |
| `name`                       | string(64)       | no   | —       | Product-facing name: `Free`, `Pro`                         |
| `slug`                       | string(64)       | no   | —       | Unique. `free`, `pro`                                      |
| `price_amount`               | integer          | no   | —       | Minor currency units. 0 = Free; 999 = $9.99 if USD         |
| `currency`                   | string(3)        | no   | —       | ISO 4217 lowercase. `usd` provisionally                    |
| `billing_interval`           | string(16)       | no   | —       | `month` (configurable)                                     |
| `max_spaces`                 | integer unsigned | no   | —       | Space limit for the plan                                   |
| `max_testimonials_per_space` | integer unsigned | no   | —       | Per-space testimonial limit                                |
| `stripe_price_id`            | string           | yes  | null    | Current active Price. Null for Free                        |
| `is_active`                  | boolean          | no   | `true`  | Retained for retirement without invalidating subscriptions |
| `created_at` / `updated_at`  | timestamp        | yes  | null    |                                                            |

Indexes: `slug` (unique), `stripe_price_id` (index), `is_active` (index).

**Deletion note.** A plan referenced by subscriptions or historical price mappings is **not**
hard-deleted. It is deactivated (`is_active = false`) so historical Stripe Price mappings and
existing subscriptions survive.

---

### 4.3 `plan_stripe_prices`

Preserves historical Stripe Price ID → plan mappings so existing subscriptions keep resolving
correctly when a plan's active price changes.

| Column                      | Type            | Null | Default | Notes                                                                 |
| --------------------------- | --------------- | ---- | ------- | --------------------------------------------------------------------- |
| `id`                        | bigint unsigned | no   | —       | PK                                                                    |
| `plan_id`                   | bigint unsigned | no   | —       | FK → `plans.id`, `ON DELETE RESTRICT` (never cascade-destroy history) |
| `stripe_price_id`           | string          | no   | —       | **Unique.** Historical mapping                                        |
| `price_amount`              | integer         | no   | —       | Minor units, as recorded when the mapping was created                 |
| `currency`                  | string(3)       | no   | —       |                                                                       |
| `is_active`                 | boolean         | no   | `true`  | Current price for the plan                                            |
| `created_at` / `updated_at` | timestamp       | yes  | null    |                                                                       |

Indexes: `stripe_price_id` (unique), `plan_id` (index), (`plan_id`, `is_active`) (composite).

---

### 4.4 `subscriptions` (Cashier — modified)

All existing Cashier columns are preserved. Three columns are added.

| Column                      | Type            | Null | Default | Notes                                                  |
| --------------------------- | --------------- | ---- | ------- | ------------------------------------------------------ |
| `id`                        | bigint unsigned | no   | —       | PK                                                     |
| `user_id`                   | bigint unsigned | no   | —       | FK → `users.id`                                        |
| `type`                      | string          | no   | —       | Cashier                                                |
| `stripe_id`                 | string          | no   | —       | **Unique** (Cashier)                                   |
| `stripe_status`             | string          | no   | —       | Authoritative status synchronised from Stripe          |
| `stripe_price`              | string          | yes  | null    | Cashier                                                |
| `quantity`                  | integer         | yes  | null    | Cashier                                                |
| `trial_ends_at`             | timestamp       | yes  | null    | Cashier                                                |
| `ends_at`                   | timestamp       | yes  | null    | Cancellation/expiry date                               |
| `plan_id`                   | bigint unsigned | yes  | null    | **Added.** FK → `plans.id`. Null ⇒ no paid entitlement |
| `current_period_start`      | timestamp       | yes  | null    | **Added.** From verified Stripe subscription data      |
| `current_period_end`        | timestamp       | yes  | null    | **Added.** From verified Stripe subscription data      |
| `created_at` / `updated_at` | timestamp       | yes  | null    |                                                        |

Indexes: `stripe_id` (unique), (`user_id`, `stripe_status`), `plan_id` (index).

---

### 4.5 `spaces`

| Column                      | Type            | Null | Default     | Notes                                                                                       |
| --------------------------- | --------------- | ---- | ----------- | ------------------------------------------------------------------------------------------- |
| `id`                        | bigint unsigned | no   | —           | PK                                                                                          |
| `user_id`                   | bigint unsigned | no   | —           | FK → `users.id`. **Ownership source of truth**                                              |
| `title`                     | string(160)     | no   | —           | Owner-editable                                                                              |
| `subtitle`                  | string(255)     | yes  | null        | Owner-editable                                                                              |
| `prompt`                    | string(500)     | yes  | null        | Owner-editable testimonial request                                                          |
| `slug`                      | string(120)     | yes  | null        | **Unique.** Owner-editable. Null while soft-deleted (released). Rejected if reserved (§7.4) |
| `deleted_slug`              | string(120)     | yes  | null        | Original slug preserved for restoration                                                     |
| `public_id`                 | char(26)        | no   | —           | **Unique.** Immutable, random, server-generated. Used in `/w/{public_id}`. Never reused     |
| `theme`                     | string(32)      | no   | `'minimal'` | Validated against `config('testimonials.themes')` keys                                      |
| `rating_enabled`            | boolean         | no   | `false`     | Enables 1–5 rating collection                                                               |
| `status`                    | string(16)      | no   | `'active'`  | `active` \| `archived`. Independent of `deleted_at`                                         |
| `deleted_at`                | timestamp       | yes  | null        | Soft deletion marker                                                                        |
| `created_at` / `updated_at` | timestamp       | yes  | null        |                                                                                             |

Indexes: `user_id` (index), `slug` (unique), `deleted_slug` (index), `public_id` (unique),
(`user_id`, `status`, `deleted_at`) (composite).

---

### 4.6 `space_fields`

Respondent field definitions — predefined and custom.

| Column                      | Type             | Null | Default    | Notes                                                                                                                        |
| --------------------------- | ---------------- | ---- | ---------- | ---------------------------------------------------------------------------------------------------------------------------- |
| `id`                        | bigint unsigned  | no   | —          | PK                                                                                                                           |
| `space_id`                  | bigint unsigned  | no   | —          | FK → `spaces.id`, `ON DELETE CASCADE`                                                                                        |
| `field_key`                 | string(64)       | no   | —          | Stable. Never changes when the label is renamed. Custom fields get a server-generated key; reserved keys are rejected (§7.4) |
| `label`                     | string(120)      | no   | —          | Owner-customisable. Length centrally limited                                                                                 |
| `field_type`                | string(24)       | no   | —          | `short_text`, `long_text`, `url`, `email`, `image`, `social_profile`                                                         |
| `is_predefined`             | boolean          | no   | `false`    | True for the six predefined fields                                                                                           |
| `mode`                      | string(16)       | no   | `'off'`    | `off` \| `optional` \| `required`. Single mode replaces enabled/required                                                     |
| `display_order`             | integer unsigned | no   | `0`        | Position on the public form                                                                                                  |
| `is_public_displayable`     | boolean          | no   | `false`    | Whether answers may ever appear on public surfaces                                                                           |
| `lifecycle`                 | string(16)       | no   | `'active'` | `active` \| `retired`. Retirement preserves answers                                                                          |
| `created_at` / `updated_at` | timestamp        | yes  | null       |                                                                                                                              |

Indexes: (`space_id`, `field_key`) **unique**, `space_id` (index), (`space_id`, `display_order`)
(composite), **(`id`, `space_id`) unique** — target for the `testimonial_values` composite foreign
key (§4.8).

---

### 4.7 `testimonials`

Core properties are typed columns; variable answers live in `testimonial_values`.

| Column                 | Type             | Null | Default | Notes                                                                                             |
| ---------------------- | ---------------- | ---- | ------- | ------------------------------------------------------------------------------------------------- |
| `id`                   | bigint unsigned  | no   | —       | PK                                                                                                |
| `space_id`             | bigint unsigned  | no   | —       | FK → `spaces.id`, `RESTRICT`. **Protected from owner edits**                                      |
| `name`                 | string(160)      | no   | —       | Mandatory. Always displayed publicly                                                              |
| `email`                | string(255)      | no   | —       | Mandatory. Stored as typed. Never exposed publicly                                                |
| `email_normalized`     | string(255)      | no   | —       | Trimmed + lowercase. Indexed. Analytics uniqueness key                                            |
| `text`                 | text             | no   | —       | Always required. Always displayed publicly                                                        |
| `rating`               | tinyint unsigned | yes  | null    | 1–5. Required when `spaces.rating_enabled`. DB `CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)` |
| `consented_at`         | timestamp        | yes  | null    | **Protected.** Null ⇒ consent not granted ⇒ never public                                          |
| `consent_text_version` | string(50)       | yes  | null    | **Protected.** Wording shown to the submitter                                                     |
| `consent_withdrawn_at` | timestamp        | yes  | null    | Set only by the authorised withdrawal process                                                     |
| `is_favourite`         | boolean          | no   | `false` | Sorting only. Never affects visibility                                                            |
| `is_wall_of_love`      | boolean          | no   | `false` | Owner curation. New submissions start false                                                       |
| `is_hidden`            | boolean          | no   | `false` | Owner moderation. New submissions start false                                                     |
| `created_at`           | timestamp        | yes  | null    | **Protected.** Immutable original record                                                          |
| `updated_at`           | timestamp        | yes  | null    | Reflects legitimate edits                                                                         |
| `deleted_at`           | timestamp        | yes  | null    | Soft deletion marker                                                                              |

Indexes: `space_id` (index), `email_normalized` (index),
(`space_id`, `is_wall_of_love`, `is_hidden`, `deleted_at`) (composite, supports the public predicate),
(`space_id`, `is_favourite`) (composite, supports favourite-first ordering),
`created_at` (index, supports analytics range scans),
**(`id`, `space_id`) unique** — target for the `testimonial_values` composite foreign key (§4.8).

No unique constraint on `email` — one customer may submit multiple testimonials.

**Public visibility predicate** (see Decision 16):

```sql
consented_at IS NOT NULL
AND consent_withdrawn_at IS NULL
AND is_wall_of_love = TRUE
AND is_hidden = FALSE
AND deleted_at IS NULL
AND EXISTS (
    SELECT 1 FROM spaces s
    WHERE s.id = testimonials.space_id
      AND s.status = 'active'
      AND s.deleted_at IS NULL
)
```

In application code this is expressed as the single `scopePubliclyVisible()` scope, which applies
both the testimonial conditions and the parent Space condition via `whereHas('space', …)`.

---

### 4.8 `testimonial_values`

Variable answers to `space_fields`.

| Column                      | Type            | Null | Default | Notes                                                                      |
| --------------------------- | --------------- | ---- | ------- | -------------------------------------------------------------------------- |
| `id`                        | bigint unsigned | no   | —       | PK                                                                         |
| `testimonial_id`            | bigint unsigned | no   | —       | Part of composite FK to `testimonials`                                     |
| `space_field_id`            | bigint unsigned | no   | —       | Part of composite FK to `space_fields`                                     |
| `space_id`                  | bigint unsigned | no   | —       | **Integrity-only column.** Not an ownership field — see below              |
| `value`                     | text            | yes  | null    | Validated per `space_fields.field_type`. JSON-encoded for `social_profile` |
| `created_at` / `updated_at` | timestamp       | yes  | null    |                                                                            |

**Indexes and constraints:**

| Constraint                                                      | Purpose                                                                     |
| --------------------------------------------------------------- | --------------------------------------------------------------------------- |
| `PRIMARY KEY (id)`                                              | Row identity                                                                |
| `UNIQUE (testimonial_id, space_field_id)`                       | One answer per field per testimonial                                        |
| `UNIQUE (id, space_id)`                                         | Target for the composite FK below                                           |
| `INDEX (space_field_id)`                                        | Reverse lookup by field                                                     |
| `INDEX (space_id)`                                              | Bulk operations scoped to a space                                           |
| FK `(testimonial_id, space_id)` → `testimonials (id, space_id)` | The answer's testimonial must belong to the same space. `ON DELETE CASCADE` |
| FK `(space_field_id, space_id)` → `space_fields (id, space_id)` | The answered field must belong to the same space. `ON DELETE RESTRICT`      |

**`ON DELETE` rules differ by retention requirement, not by symmetry.** The `testimonial_id` foreign
key cascades: removing a testimonial removes the answers it holds, because those answers have no
meaning without it. The `space_field_id` foreign key restricts: removing a field definition that
has collected answers is refused by the database, so a historical answer cannot be destroyed as a
side effect of removing the field it was collected for. The answers of an answered field can
therefore only be removed by removing the testimonial that holds them.

`embed_field_visibility` (§4.10) deliberately keeps `ON DELETE CASCADE` on its `space_field_id`
foreign key. That table holds only _rendering preferences_ — whether a given embed displays a
given field — and holds no respondent data, so there is no history to protect. The two rules are
deliberately different because the rows they govern are different in kind.

The referenced parent tables must therefore carry matching composite unique indexes:
`testimonials (id, space_id)` and `space_fields (id, space_id)`.

**On the `space_id` integrity column.** This is a _consistency_ column, not a duplicated ownership
field. It is not an alternative route to the owner — the single ownership chain remains
`users → spaces → testimonials → testimonial_values`, and `spaces.user_id` remains the only place
a user is recorded. `testimonial_values.space_id` exists solely so that the database can enforce
that an answer and the field it answers belong to the same space. It is written by the server from
the testimonial's space, never from client input, and it can never disagree with the testimonial's
own `space_id` because the composite foreign key enforces agreement at the database level.

This follows the same integrity principle already applied to `embed_field_visibility` (§4.10). The
two tables differ only in their referenced parents: `embed_field_visibility` binds an embed to a
field, while `testimonial_values` binds a testimonial to a field.

**Value representation by field type:**

| `field_type`     | Representation                                                                    |
| ---------------- | --------------------------------------------------------------------------------- |
| `short_text`     | Plain text, length-limited                                                        |
| `long_text`      | Plain text, length-limited                                                        |
| `url`            | Validated absolute URL string                                                     |
| `email`          | Validated email string                                                            |
| `image`          | Relative managed-storage path, e.g. `spaces/1/testimonials/42/avatar_<uuid>.webp` |
| `social_profile` | JSON array of `{label, url}` objects, validated                                   |

**Cross-space integrity.** A testimonial must not reference a field belonging to another space.
Enforced by **server-side validation** (resolving the field's space against the testimonial's
space) **and** by the composite foreign keys above, so the database rejects the row even if the
write path is bypassed.

**Why answers live here rather than in `testimonials` columns.** Company, social URLs, avatar
references and custom answers are all variable: the field set differs per space and per owner
configuration. Storing them uniformly in one table means adding a field type never requires a
migration, and the mandatory core (name, email, text) stays queryable as real columns. No variable
answer is stored in both places.

---

### 4.9 `embeds`

| Column                      | Type              | Null | Default         | Notes                                                                          |
| --------------------------- | ----------------- | ---- | --------------- | ------------------------------------------------------------------------------ |
| `id`                        | bigint unsigned   | no   | —               | PK                                                                             |
| `space_id`                  | bigint unsigned   | no   | —               | FK → `spaces.id`, `ON DELETE CASCADE`                                          |
| `public_id`                 | char(26)          | no   | —               | **Unique.** Immutable, random, server-generated. Used in `/widget/{public_id}` |
| `name`                      | string(120)       | no   | —               | Owner-facing label                                                             |
| `layout`                    | string(16)        | no   | `'masonry'`     | `masonry` \| `carousel`                                                        |
| `theme_mode`                | string(8)         | no   | `'light'`       | `light` \| `dark`                                                              |
| `background_color`          | string(20)        | no   | `'#ffffff'`     | Validated as `#RRGGBB` by the shared `HexColor` rule                           |
| `animation_enabled`         | boolean           | no   | `false`         | Respects reduced-motion preferences                                            |
| `spacing_preset`            | string(16)        | no   | `'comfortable'` | Controlled preset                                                              |
| `card_style`                | string(16)        | no   | `'elevated'`    | Controlled preset                                                              |
| `item_limit`                | smallint unsigned | no   | `12`            | Max items rendered. DB `CHECK (item_limit BETWEEN 1 AND 50)`                   |
| `display_options`           | json              | yes  | null            | Non-field display toggles, e.g. `{"show_rating":true}`                         |
| `created_at` / `updated_at` | timestamp         | yes  | null            |                                                                                |

Indexes: `space_id` (index), `public_id` (unique), **(`id`, `space_id`) unique** — target for the
`embed_field_visibility` composite foreign key (§4.10).

**Item limit.** The default (12) and the permitted range (1–50) are centrally configured in
`config('testimonials.embeds.item_limit')`. The range is enforced both by application validation
and by a database `CHECK` constraint, so a value outside the range is refused even by a write that
bypasses the application layer. The schema builder in this framework version offers no `check()`
helper, so the constraint is declared with an explicit `ALTER TABLE … ADD CONSTRAINT … CHECK`
statement immediately after the table is created.

---

### 4.10 `embed_field_visibility`

Per-embed visibility of individual respondent fields.

| Column                      | Type            | Null | Default | Notes                                                                        |
| --------------------------- | --------------- | ---- | ------- | ---------------------------------------------------------------------------- |
| `id`                        | bigint unsigned | no   | —       | PK                                                                           |
| `embed_id`                  | bigint unsigned | no   | —       | FK → `embeds.id`, `ON DELETE CASCADE`                                        |
| `space_field_id`            | bigint unsigned | no   | —       | FK → `space_fields.id`, `ON DELETE CASCADE`                                  |
| `space_id`                  | bigint unsigned | no   | —       | FK → `spaces.id`. **Integrity column only** — enables the composite FK below |
| `visible`                   | boolean         | no   | `false` | Missing row is treated as `visible = false`                                  |
| `created_at` / `updated_at` | timestamp       | yes  | null    |                                                                              |

Indexes: (`embed_id`, `space_field_id`) **unique**, `space_field_id` (index).

**Composite integrity constraint.** A composite foreign key
`embed_field_visibility (embed_id, space_id)` → `embeds (id, space_id)` prevents an embed from
referencing a field belonging to another space at the database level. This requires a unique index
on `embeds (id, space_id)` and `space_fields (id, space_id)`. Server-side validation performs the
same check before writing, so a violation produces a friendly error rather than a raw constraint
failure.

---

### 4.11 `webhook_events`

An **independent event ledger**. No foreign key to any product table.

| Column                      | Type             | Null | Default     | Notes                                                |
| --------------------------- | ---------------- | ---- | ----------- | ---------------------------------------------------- |
| `id`                        | bigint unsigned  | no   | —           | PK                                                   |
| `stripe_event_id`           | string           | no   | —           | **Unique.** Idempotency gate                         |
| `type`                      | string(120)      | no   | —           | Stripe event type                                    |
| `payload`                   | json             | yes  | null        | Redacted. Nulled after the retention window          |
| `status`                    | string(16)       | no   | `'pending'` | `pending` \| `processing` \| `processed` \| `failed` |
| `received_at`               | timestamp        | no   | —           | When the event arrived                               |
| `processed_at`              | timestamp        | yes  | null        | Set only after DB updates commit                     |
| `attempts`                  | integer unsigned | no   | `0`         | Processing attempt counter                           |
| `last_error`                | string(500)      | yes  | null        | Sanitised — no PII                                   |
| `created_at` / `updated_at` | timestamp        | yes  | null        |                                                      |

Indexes: `stripe_event_id` (unique), (`status`, `received_at`) (composite, supports claim recovery
and pruning).

---

### 4.12 `cache` (existing — reused)

Holds rate-limit counters and submission tokens in separate key namespaces, with independent
expiration periods.

```
testimonials:ratelimit:ip:{hmac(ip)}              TTL 1 hour
testimonials:ratelimit:ip-email:{hmac(ip|email)}  TTL 1 hour
testimonials:submission:{hmac(token)}             TTL 1 hour
```

---

## 5. Relationships and Cascade Strategies

| Relationship                              | Cardinality | FK                                                                           | On delete                                                          |
| ----------------------------------------- | ----------- | ---------------------------------------------------------------------------- | ------------------------------------------------------------------ |
| `users` → `spaces`                        | 1 : N       | `spaces.user_id`                                                             | Cascade (delete account ⇒ delete spaces)                           |
| `spaces` → `space_fields`                 | 1 : N       | `space_fields.space_id`                                                      | **CASCADE** (DB)                                                   |
| `spaces` → `testimonials`                 | 1 : N       | `testimonials.space_id`                                                      | **RESTRICT** (DB) — app-level purge with asset cleanup             |
| `testimonials` → `testimonial_values`     | 1 : N       | `testimonial_values.testimonial_id` + composite `(testimonial_id, space_id)` | **CASCADE** (DB)                                                   |
| `space_fields` → `testimonial_values`     | 1 : N       | `testimonial_values.space_field_id` + composite `(space_field_id, space_id)` | **RESTRICT** (DB) — an answered field definition cannot be removed |
| `spaces` → `testimonial_values`           | 1 : N       | `testimonial_values.space_id` (integrity column)                             | **CASCADE** (DB)                                                   |
| `spaces` → `embeds`                       | 1 : N       | `embeds.space_id`                                                            | **CASCADE** (DB)                                                   |
| `embeds` → `embed_field_visibility`       | 1 : N       | `embed_field_visibility.embed_id`                                            | **CASCADE** (DB)                                                   |
| `space_fields` → `embed_field_visibility` | 1 : N       | `embed_field_visibility.space_field_id`                                      | **CASCADE** (DB)                                                   |
| `spaces` → `embed_field_visibility`       | 1 : N       | `embed_field_visibility.space_id`                                            | **CASCADE** (DB)                                                   |
| `users` → `subscriptions`                 | 1 : N       | `subscriptions.user_id`                                                      | Cascade (Cashier)                                                  |
| `plans` → `subscriptions`                 | 1 : N       | `subscriptions.plan_id`                                                      | Set null (subscription becomes Free)                               |
| `plans` → `plan_stripe_prices`            | 1 : N       | `plan_stripe_prices.plan_id`                                                 | **RESTRICT** — never cascade-destroy history                       |

**Soft deletion does not fire cascades.** `deleted_at` is a state change, not a row removal. Related
rows remain intact for the recovery window and are only removed by the permanent purge, which runs
through the centralised deletion service.

**Retiring a field does not delete its answers.** Setting `space_fields.lifecycle = 'retired'` is a
state change, not a row removal, so the `ON DELETE RESTRICT` on `testimonial_values.space_field_id`
does **not** fire. Historical answers remain intact and visible to the owner.

The `RESTRICT` rule goes further than protecting retirement: the database _refuses_ to permanently
delete a field definition that has collected at least one answer. Removing a field that holds
answers is therefore not a supported operation at all, and the only way to remove those answers is
to remove the testimonials that hold them. A field definition that has collected no answers may
still be deleted, and its deletion removes the `embed_field_visibility` rows that describe it —
those rows hold rendering preferences, not respondent data.

**Corrected dependency ordering for the deferred permanent purge.** Because the field foreign key
restricts, the purge cannot delete the space and rely on the cascade to clear answers. The
ordering is:

1. Delete the space's testimonials. Each deletion cascades that testimonial's `testimonial_values`.
2. Delete the space. Its `space_fields`, `embeds` and `embed_field_visibility` rows cascade away.

Step 2 alone would fail with a constraint violation, because answered field definitions still have
answers pointing at them at that point. The purge therefore deletes testimonials first, and only
then the space.

**Deletion service responsibilities (permanent purge):**

The purge is a two-phase operation: a relational phase that commits first, and a durable asset
cleanup phase that is guaranteed to be retried until it succeeds.

1. Begin transaction.
2. Delete testimonial rows (application-level, in the owner's scope), which cascades
   `testimonial_values`. This step **must** precede the space deletion: the `RESTRICT` rule on
   `testimonial_values.space_field_id` refuses to remove an answered field definition.
3. Delete the space, which cascades `space_fields` and `embeds` (and therefore
   `embed_field_visibility`). By this point no answers remain to hold the field definitions open.
4. Commit.
5. Record every tracked asset path in a **durable cleanup task** — a persisted queue entry, created
   in the same transaction or immediately after the commit, so it cannot be lost if the process
   dies between the commit and the file deletion.
6. A worker claims the task, deletes each tracked avatar path explicitly, and marks it complete.
   No unrestricted recursive directory deletion.
7. On storage failure the task is retried with backoff and stays pending. A permanently failing
   task is surfaced for manual attention rather than silently dropped. Because the task is durable
   and the operation is idempotent, a retry is always safe.

**Which deletions need a confirmation.** The purge runs in two situations, and they are treated
differently:

| Situation                                                                  | Confirmation required | Why                                                                                                                                                             |
| -------------------------------------------------------------------------- | --------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Scheduled purge after the retention window                                 | **No**                | The retention period was communicated in advance and is the owner's standing consent; the scheduled command runs unattended                                     |
| Explicit immediate permanent deletion, requested before the window expires | **Yes**               | It shortens a recovery period the owner was told would be available, so it must be a deliberate act, confirmed with a statement of exactly what will be removed |

**Restoration respects current quotas and the recovery deadline.** Restoring a soft-deleted
testimonial or space re-consumes quota. The restore path therefore:

- Checks the space's current limit and the owner's current plan before restoring; a restore that
  would exceed the limit is refused with an explanation rather than silently creating an
  over-quota state.
- Refuses a restore whose recovery deadline has already elapsed. A record that was already purged
  cannot be restored, and one that is past its deadline is not offered for restoration.
- Re-checks Space eligibility, so a testimonial is never restored into an archived or deleted
  Space.

**Account deletion** runs the same path for every owned space, then handles the subscription, then
removes personal data.

---

## 6. Business Rules

1. A free account may own at most **3** spaces; each space may collect at most **100** testimonials.
2. A Pro account may own at most **25** spaces; each space may collect at most **1,000**
   testimonials.
3. Only non-deleted spaces count toward the space limit. Archived but non-deleted spaces still count.
4. Only non-deleted testimonials count toward the per-space testimonial limit, regardless of
   consent, hidden status or Wall of Love selection. Soft deletion releases capacity.
5. A testimonial is publicly visible only when consent was granted, consent has not been withdrawn,
   it is marked for Wall of Love, it is not hidden, it is not deleted, and its parent space is active
   and not deleted. The whole rule — including the parent space condition — is enforced by the
   single `scopePubliclyVisible()` scope.
6. Consent does not publish automatically, and the owner cannot publish a testimonial the respondent
   did not permit.
7. Only the owner may access private submitter email addresses and management functions.
8. Favourites affect ordering, not visibility.
9. Wall of Love selection is independent of favourite status.
10. All limits and pricing are centrally configurable.
11. A space must be `active` and not deleted to accept public submissions.
12. Only the space owner may edit, favourite, hide, Wall-of-Love-select, delete or restore a
    testimonial.
13. Disabling or retiring a field never destroys previously collected answers.
14. Restoring a deleted space or testimonial enforces the currently applicable subscription limits.

---

## 7. Controlled Vocabularies

### 7.1 Public route map

| Route                                       | Identifier                            | Visibility                                                                                                                                                                               |
| ------------------------------------------- | ------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `/s/{slug}`                                 | `spaces.slug`                         | Public collection page (form configuration only)                                                                                                                                         |
| `/w/{spaces.public_id}`                     | `spaces.public_id`                    | Public Wall of Love page                                                                                                                                                                 |
| `/widget/{embeds.public_id}`                | `embeds.public_id`                    | Public widget iframe                                                                                                                                                                     |
| `/embed.js`                                 | —                                     | Public loader script                                                                                                                                                                     |
| `/testimonials/{testimonial}/image/{field}` | `testimonials.id` + `space_fields.id` | Public image endpoint — re-checks testimonial, field and Space eligibility on every request (§12.1). Owner-authenticated variant serves the owner's own images without the public checks |

### 7.2 `space_fields.field_key` vocabulary

**Predefined variable fields** (fixed keys, `is_predefined = true`) — these are the six `space_fields`
rows whose answers live in `testimonial_values`:

| `field_key`    | `field_type`     | `is_public_displayable` |
| -------------- | ---------------- | ----------------------- |
| `company`      | `short_text`     | true                    |
| `avatar`       | `image`          | true                    |
| `website`      | `url`            | true                    |
| `linkedin`     | `url`            | true                    |
| `twitter`      | `url`            | true                    |
| `other_social` | `social_profile` | true                    |

**Custom fields** use a generated stable key (`custom_<base32>`), `is_predefined = false`, and
`is_public_displayable = false` by default.

Name, email and testimonial text are mandatory core fields and are **not** represented as
`space_fields` rows. They are typed columns on `testimonials` and are always required.

### 7.3 Enumerations

| Field                     | Allowed values                                                       |
| ------------------------- | -------------------------------------------------------------------- |
| `spaces.status`           | `active`, `archived`                                                 |
| `spaces.theme`            | `minimal`, `bold`, `classic` (validated against config)              |
| `space_fields.field_type` | `short_text`, `long_text`, `url`, `email`, `image`, `social_profile` |
| `space_fields.mode`       | `off`, `optional`, `required`                                        |
| `space_fields.lifecycle`  | `active`, `retired`                                                  |
| `embeds.layout`           | `masonry`, `carousel`                                                |
| `embeds.theme_mode`       | `light`, `dark`                                                      |
| `embeds.spacing_preset`   | controlled preset set                                                |
| `embeds.card_style`       | controlled preset set                                                |
| `embeds.background_color` | `#RRGGBB` (shared `HexColor` rule)                                   |
| `embeds.item_limit`       | integer 1–50 (configurable), default 12                              |
| `embeds.display_options`  | non-field display toggles (booleans only), e.g. `show_rating`        |
| `testimonials.rating`     | `NULL` or 1–5 (DB `CHECK`)                                           |
| `webhook_events.status`   | `pending`, `processing`, `processed`, `failed`                       |
| `plans.billing_interval`  | `month` (configurable)                                               |

### 7.4 Reserved identifiers

Two lists are held in a single configuration source each, so that the validation rule enforcing
them reads the configuration rather than carrying its own copy.

**Reserved space slugs** — `config('testimonials.reserved_slugs')`:

| Source                       | Slugs                                                                                     |
| ---------------------------- | ----------------------------------------------------------------------------------------- |
| Application route namespaces | `s`, `api`, `admin`, `login`, `register`, `dashboard`, `billing`, `embed`, `assets`, `up` |
| Internal route namespaces    | `w`, `widget`                                                                             |

A space may not claim any of these, in any letter case. A slug that is neither reserved nor a
prefix of a reserved slug is accepted.

**Reserved field keys** — `config('testimonials.reserved_field_keys')`:

| Source                            | Keys                                                                                                                                                                       |
| --------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| The six predefined fields         | `company`, `avatar`, `website`, `linkedin`, `twitter`, `other_social`                                                                                                      |
| Mandatory core columns            | `name`, `email`, `email_normalized`, `text`, `rating`                                                                                                                      |
| Provenance and moderation columns | `id`, `space_id`, `consented_at`, `consent_text_version`, `consent_withdrawn_at`, `is_favourite`, `is_wall_of_love`, `is_hidden`, `created_at`, `updated_at`, `deleted_at` |

A custom field may not claim any of these. In addition, custom field keys are **server-generated**:
a key supplied in the payload is discarded and replaced with a generated `custom_<random>` value,
so a reserved key cannot be reached even by bypassing the validation rule.

---

## 8. Subscription Entitlement and Quota Enforcement

### 8.1 Entitlement derivation

Paid access is derived from the verified subscription row. There is no cached boolean.

```php
// Conceptual — no persisted "is_paid" flag exists anywhere.
function hasPaidAccess(User $user): bool {
    return Subscription::query()
        ->where('user_id', $user->id)
        ->whereNotNull('plan_id')
        ->whereIn('stripe_status', ['active', 'trialing'])
        ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
        ->exists();
}
```

| Condition                                                 | Effective plan                                 |
| --------------------------------------------------------- | ---------------------------------------------- |
| A qualifying subscription exists                          | The plan referenced by `subscriptions.plan_id` |
| No qualifying subscription                                | The Free plan (`plans.slug = 'free'`)          |
| Subscription exists but `plan_id` is null (unknown price) | Free plan, and the mapping is logged           |

A cancelled subscription retains `stripe_status = 'active'` until it actually expires, so
`ends_at > now()` correctly preserves access through the paid period.

### 8.2 Webhook as the source of truth

Entitlement changes only when a verified, signature-checked Stripe webhook updates the
`subscriptions` row. A successful Checkout redirect never grants access on its own; the redirect
page resolves the Checkout Session and displays a confirmation, but the entitlement state comes
from the subscription row.

### 8.3 Quota enforcement (transaction-safe)

Enforcement must be safe against concurrent requests — two simultaneous submissions must not both
pass a limit check and both insert.

```php
// Conceptual sketch. The authoritative implementation locks the parent row.
DB::transaction(function () use ($space, $submitter) {
    // Lock the space row so concurrent submissions for this space serialise.
    $locked = Space::query()->whereKey($space->id)->lockForUpdate()->first();

    $plan = $user->resolveEffectivePlan();          // derived, never cached
    $used = Testimonial::query()
        ->where('space_id', $locked->id)
        ->whereNull('deleted_at')                    // soft-deleted rows release capacity
        ->count();

    if ($used >= $plan->max_testimonials_per_space) {
        throw new SpaceTestimonialLimitReached($plan);
    }

    $testimonial = Testimonial::create([...]);
    // ...
});
```

The same pattern applies to space creation, counting the owner's non-deleted spaces under a
`lockForUpdate()` on the user row:

```php
$used = Space::query()
    ->where('user_id', $user->id)
    ->whereNull('deleted_at')     // deleted spaces release capacity; archived ones do not
    ->count();
```

**Note.** The `lockForUpdate()` on the space row serialises concurrent submissions for one space.
For space creation, the lock is on the user row, serialising concurrent space creation for one
account. **This locking is retained deliberately.** A race-prone "count then insert without a lock"
check was considered and rejected: it can let concurrent requests exceed the quota, which is
precisely the guarantee the quota exists to provide.

**Expensive work outside the lock.** Image processing and file writing happen **before** the quota
transaction opens, or after it commits — never while the parent row lock is held. The quota check
and insert are fast; the upload is not.

### 8.4 Downgrade behaviour

When a Pro user downgrades to Free:

- No data is deleted. Existing spaces and testimonials are untouched and remain accessible.
- The Free limits (3 spaces, 100 per space) apply immediately once paid entitlement expires.
- If the account is at or above the Free space limit, **new space creation is blocked**.
- **New submissions are blocked only for spaces that have reached or exceeded their testimonial
  limit.** Other eligible spaces continue accepting submissions.
- There is no account-wide submission pause flag.
- Soft-deleted spaces and testimonials do not count toward quotas, and their restoration is subject
  to the currently applicable limits.

**Worked example.** A Pro user has two spaces containing 140 and 12 testimonials respectively.
After downgrading to Free:

| Space   | Testimonials | Free per-space limit | Result                                               |
| ------- | ------------ | -------------------- | ---------------------------------------------------- |
| Space A | 140          | 100                  | Remains readable, **cannot collect new submissions** |
| Space B | 12           | 100                  | **Continues operating normally**                     |

Deleting 45 testimonials from Space A reduces its usage to 95 and allows new submissions again.
Note that "deleting" here is a soft deletion, which immediately releases quota capacity while
keeping the testimonial recoverable for the retention window.

**45 is the instructor's illustrative figure, not the minimum.** The instructor's example deletes 45
from 140, leaving 95. That is a valid illustration, but it is **not** the smallest number of
deletions that would restore headroom, and nothing in the design requires 45. With a Free limit of
100, deleting **41** testimonials leaves 99, which is already below the limit and allows a new
submission. The space becomes writable as soon as its usage falls to **99 or lower** — that is, the
minimum required deletion count is `usage − (limit − 1)` = `140 − 99` = **41**.

The practical consequence for the owner: the block is released by removing **at least 41**
testimonials, and removing 45 simply leaves a slightly larger margin. The documentation, the
restriction message and the acceptance tests must not state or imply that 45 deletions are
mandatory.

The user-facing restriction message must state explicitly that existing data remains safe.

---

## 9. Public URL and Identifier Strategy

| Purpose            | Identifier         | Properties                                                                   |
| ------------------ | ------------------ | ---------------------------------------------------------------------------- |
| Collection page    | `spaces.slug`      | Owner-editable, globally unique, human-readable. Released while soft-deleted |
| Wall of Love page  | `spaces.public_id` | Immutable, random, globally unique. Never changes, never reused              |
| Widget             | `embeds.public_id` | Immutable, random, globally unique. Never changes                            |
| Internal relations | `id` (bigint)      | Never exposed publicly                                                       |

**Slug generation and collision handling.** On slug entry the server checks global uniqueness. If
the requested slug is taken, the response suggests available alternatives (e.g. `acme-2`, `acme-7f`)
without indicating who holds the existing slug or that it belongs to another account.

**Soft-deletion slug release.** On soft delete, `spaces.slug` is set to null (or a unique tombstone)
and the original value is copied to `spaces.deleted_slug`. The unique index still permits multiple
nulls. On restoration, the original slug is attempted; if it has since been taken, the owner is
offered an alternative.

**`public_id` format.** 26-character lowercase alphanumeric identifier (ULID-style, lexicographically
sortable, unguessable). Generated once at creation and never regenerated, never reused.

### 9.1 Response allowlists by surface

Four **distinct** surfaces, each with its own allowlist. They are deliberately separate because they
answer different questions and carry different risk.

---

#### Surface A — Public collection form configuration

Served by the collection form endpoint (`/s/{slug}` and its configuration fetch). Describes _what to
collect_, never _who submitted_.

**Permitted:**

| Group             | Values                                                                                                                                          |
| ----------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| Space display     | `title`, `subtitle`, `prompt`, `theme`, `rating_enabled`                                                                                        |
| Field definitions | `field_key`, `label`, `field_type`, `mode`, `display_order`                                                                                     |
| Disclosure        | The current disclosure wording, and the disclosure-version context — the **version key** and a **protected, non-authoritative** rendering of it |

**Not permitted:** any testimonial row; any submitter name, email, answer, rating or timestamp;
any space or embed identifier beyond what the route already resolves; `is_public_displayable`
(internal display logic, not needed to render a form); internal consent evidence.

**Note on the disclosure version.** The collection form may receive the disclosure wording and the
version context. The version context is _protected_: it is bound to the server-generated submission
token (§Decision 17) and is never authoritative on its own. A client-supplied version is ignored
when the submission is accepted.

---

#### Surface B — Public Wall of Love testimonial data

Served by the Wall of Love page (`/w/{spaces.public_id}`). Only testimonials satisfying the
canonical visibility predicate (Decision 16) are included.

**Permitted:**

| Value             | Notes                                                                                 |
| ----------------- | ------------------------------------------------------------------------------------- |
| `text`            | Always shown                                                                          |
| `name`            | Always shown                                                                          |
| `rating`          | Shown when the space has `rating_enabled`                                             |
| Per-field answers | For fields that are publicly displayable **and** enabled for the Wall of Love surface |

**Wall of Love field visibility is independent of per-embed selections.** The Wall of Love page has
its own field selection, not derived from any embed's `embed_field_visibility` rows. An embed may
hide a field that the Wall of Love shows, and vice versa — they are separate surfaces with separate
configuration. A field shown on the Wall of Love must still be publicly displayable.

**Not permitted:** `email`, `email_normalized`, `id`, `space_id`, `user_id`, `consented_at`,
`consent_text_version`, `consent_withdrawn_at`, `is_hidden`, `is_favourite`, `is_wall_of_love`,
`deleted_at`, `slug`, any plan or billing data, any soft-deleted record.

---

#### Surface C — Public embed testimonial data

Served by the widget endpoint (`/widget/{embeds.public_id}`). Only testimonials satisfying the
canonical visibility predicate are included.

**Permitted:**

| Value             | Notes                                                                                                     |
| ----------------- | --------------------------------------------------------------------------------------------------------- |
| `text`            | Always shown — not configurable                                                                           |
| `name`            | Always shown — not configurable                                                                           |
| `rating`          | Only when the embed's `show_rating` toggle is on. A separate toggle, independent of field visibility      |
| Per-field answers | Only for fields that are publicly displayable **and** enabled for this embed via `embed_field_visibility` |

**Not permitted:** `email` and `email_normalized` — never, under any configuration. Also not
permitted: `id`, `space_id`, `user_id`, `consented_at`, `consent_text_version`,
`consent_withdrawn_at`, `is_hidden`, `is_favourite`, `is_wall_of_love`, `deleted_at`, `slug`, any
plan or billing data, any soft-deleted record.

**Images.** An avatar is served only through the controlled public image endpoint (§12.1), never as
a direct storage URL.

---

#### Surface D — Private owner-facing management data

Served to the authenticated owner of the Space. This is the **only** surface that may return
private fields.

**Permitted:** everything the owner needs to manage their content — including `email`,
`email_normalized`, submission timestamps, moderation state (`is_hidden`, `is_favourite`,
`is_wall_of_love`), consent evidence (`consented_at`, `consent_text_version`,
`consent_withdrawn_at`), soft-deleted records within the recovery window, and the owner's own
private testimonial images.

**Not permitted:** any other account's data. Ownership is verified against the single ownership
chain `users → spaces → testimonials` on every request.

---

**Cross-surface leak prevention.** Soft-deleted, hidden, non-consenting and consent-withdrawn
records must not appear through any alternate public endpoint. Surface A returns only form
configuration; Surfaces B and C apply the canonical predicate; there is no generic "list testimonials
by space" public endpoint. `public_id` values are **route parameters, not response fields** — they
appear in the URL that resolves a surface, never in the surface's payload.

---

## 10. Analytics Calculations

**Storage.** All timestamps are stored in UTC. The account timezone (`users.timezone`, default
`UTC`) drives bucketing.

**Range boundaries.** Boundaries are computed as local midnights in the account timezone, then
converted to UTC for the SQL filter.

```php
$tz      = $user->timezone ?? 'UTC';
$fromUtc = CarbonImmutable::parse($range->from, $tz)->startOfDay()->utc();       // inclusive
$toUtc   = CarbonImmutable::parse($range->to,   $tz)->addDay()->startOfDay()->utc(); // exclusive
```

The UI's selected end date is inclusive; the exclusive SQL bound is the following local midnight.
This correctly handles DST transitions because the conversion happens on local calendar dates, not
on fixed UTC offsets.

**SQL filter.**

```sql
SELECT t.created_at, t.space_id
FROM testimonials t
INNER JOIN spaces s ON s.id = t.space_id
WHERE s.user_id = :user_id
  AND s.deleted_at IS NULL
  AND t.deleted_at IS NULL
  AND t.created_at >= :from_utc
  AND t.created_at <  :to_utc
  [AND t.space_id IN (:filtered_space_ids)]
```

**Bucketing (PHP).**

```php
$bucket = CarbonImmutable::parse($t->created_at)->setTimezone($tz)->toDateString();
```

**Granularity.**

| Range length | Granularity           |
| ------------ | --------------------- |
| ≤ 31 days    | daily                 |
| 32–365 days  | weekly (Monday start) |
| > 365 days   | monthly               |

An explicit user selection is honoured where practical. Empty buckets are emitted with a count of
zero so the chart has no gaps.

**Counting rules.**

| Metric             | Definition                                                                                                                 |
| ------------------ | -------------------------------------------------------------------------------------------------------------------------- |
| Total testimonials | All non-deleted testimonials across the account's non-deleted spaces, including hidden, unselected and non-consenting rows |
| Unique submitters  | Distinct `email_normalized` values within the selected scope                                                               |
| Daily count        | Accepted submissions grouped by the account timezone                                                                       |
| Chart total        | Must equal the total testimonials card for the same filters                                                                |

**Excluded from analytics:** soft-deleted testimonials and soft-deleted spaces.

**Retained from analytics:** testimonials in archived spaces (archiving is non-destructive and
archived spaces still count toward quotas), hidden testimonials, testimonials not selected for Wall
of Love, and non-consenting testimonials.

Date and space filters apply consistently to the cards and the chart. Space filters are validated
against the authenticated user's owned spaces; unauthorised identifiers are rejected.

---

## 11. Security and Privacy Requirements

**Tenant isolation.** Every protected operation performs a server-side ownership check, backed by
policies, scoped queries and database integrity constraints.

```php
// app/Models/Concerns/BelongsToUserThroughSpace.php
trait BelongsToUserThroughSpace {
    public function scopeOwnedBy(Builder $query, User $user): Builder {
        return $query->whereHas('space', fn ($q) => $q->where('user_id', $user->id));
    }
}
```

**Cross-space integrity.** `testimonial_values` and `embed_field_visibility` may not reference
records belonging to another space. Enforced in the write path, by a composite foreign key where
practical, and by a periodic integrity check.

**Input validation.** All input is validated on the server with parameterised database access.
Email formats, URL formats, text length limits, rating range (1–5), and upload type/size/dimensions
are validated. Field answers are validated against their field's type and the centrally configured
answer-length limits.

**Output escaping.** User-provided text is escaped in rendered output. URLs are sanitised and
validated. Uploaded files are validated by content, converted to a safe format, and stripped of
unnecessary metadata. Dynamic field labels and values are escaped exactly as core fields are.

**Embedding.** All embed configuration values are validated and sanitised; unsupported keys and
arbitrary HTML, CSS or JavaScript are rejected. Widget configuration is loaded server-side — no
configuration reaches the widget through URL query parameters. Public responses use an explicit
field allowlist.

**Rate limiting.** Public submission and authentication endpoints are rate limited. Client IP is
resolved via Laravel's trusted proxy configuration only. Rate-limit keys are keyed HMAC-SHA256
hashes, so no plaintext IP addresses or email addresses are stored in the cache.

**Spam.** Honeypot validation and rate limiting run before image processing or asset storage, so
rejected submissions leave no rows, consume no quota and leave no files.

**Logging.** Errors and webhook processing outcomes are logged without passwords, payment details,
raw submission tokens, private email addresses, or unnecessary personal data. Webhook payloads are
redacted before storage. The dedicated Stripe channel follows the same rules (Decision 20).

**Secrets.** All secrets live in environment variables; `.env.example` provides placeholders.

**Payment data.** Card numbers and CVC data are never stored in the application.

**Consent integrity.** `consented_at` and `consent_text_version` are immutable to owners. The
owner can never grant consent on a respondent's behalf. Withdrawal sets a separate timestamp and
does not overwrite the historical fact of consent.

---

## 12. Storage and Deletion Lifecycle

```
Upload request
  → validate content type, size, dimensions
  → convert to safe format (webp), strip metadata
  → write to the PRIVATE configured disk at:
        spaces/{space_id}/testimonials/{testimonial_id}/avatar_{uuid}.webp
  → store the relative path in testimonial_values (field_key = 'avatar')
  → no public URL is minted; the disk object is not publicly readable

Public image request
  → resolve the image reference to its owning testimonial
  → check testimonial eligibility (consent, no withdrawal, WoL, not hidden, not deleted)
  → check field eligibility (is_public_displayable, plus per-surface visibility)
  → check parent Space eligibility (active, not deleted)
  → all pass → stream bytes from the private disk
  → any fail → 404 (indistinguishable from "no such image")

Owner image request
  → authenticate and authorise against the ownership chain
  → stream bytes from the private disk
  → does NOT apply public eligibility checks (owner sees hidden, non-consenting and soft-deleted images)

Avatar replaced
  → write new file under a NEW versioned filename
  → old path is queued for deletion via the cleanup service
  → the versioned filename guarantees delayed cleanup cannot delete the replacement

Testimonial soft-deleted
  → transaction: set testimonials.deleted_at
  → commit
  → excluded from inbox, public surfaces, quotas and analytics
  → testimonial_values and assets retained for recovery during the retention window
  → the public image endpoint stops serving its assets immediately (checked per request)

Space soft-deleted
  → transaction: set spaces.deleted_at, release spaces.slug, preserve spaces.deleted_slug
  → commit
  → collection page, Wall of Love page and widgets become unavailable
  → space no longer counts toward the subscription limit
  → testimonial and embed relationships preserved for the recovery period

Restoration
  → owner authorisation required
  → recovery deadline checked — a record past its deadline is not offered for restoration
  → current subscription quotas enforced (a restore that would exceed the limit is refused)
  → parent Space eligibility re-checked — never restored into an archived or deleted Space
  → slug collision resolved by offering an alternative
  → individually deleted testimonials are not restored
  → Laravel's restore() clears the deletion marker ONLY — consent, moderation and visibility
    attributes are not reset by the framework and are not reset by the restoration path
  → a restored testimonial becomes publicly visible only if it satisfies every condition of the
    public visibility predicate; a non-consented, withdrawn or hidden testimonial stays invisible
  → a restored testimonial whose parent Space is archived or deleted stays invisible

Scheduled permanent purge (after the retention window — no further confirmation)
  → transaction: delete testimonial rows (cascades testimonial_values)
    — this MUST come first, because the RESTRICT rule on testimonial_values.space_field_id
      refuses to remove a field definition that still holds answers
  → delete the space (cascades space_fields, embeds, embed_field_visibility)
  → commit
  → durable cleanup task recorded for every tracked asset path
  → worker deletes each tracked path explicitly (no recursive prefix deletion)
  → on failure the task is retried with backoff and stays pending until it succeeds

Explicit immediate permanent deletion (owner-initiated, before the window expires — confirmation required)
  → confirmation dialog states exactly what will be removed and how many records and assets are affected
  → then follows the same commit-then-durable-cleanup path as the scheduled purge

Account deleted
  → handle subscription (cancel / release Stripe linkage)
  → same path for every owned space, then remove personal data
```

Storage disk: `local` in development, configurable object storage in production. The disk is
referenced by name in configuration; stored paths never contain an absolute URL, so the bucket or
domain can change without rewriting rows.

### 12.1 Private storage and the controlled public image endpoint

**The requirement.** An image belonging to a testimonial that is deleted, hidden, non-consenting or
consent-withdrawn must not remain reachable through an application-controlled public asset URL.
A permanently public storage URL (for example an S3 object with a guessable or leaked key) cannot
satisfy this: once the URL is known, the object remains fetchable forever, even after the
testimonial is hidden or deleted.

**The mechanism.** Uploaded images are stored on a **private** disk, and are served to the public
through an **application-controlled image endpoint** that re-checks eligibility on every request.

```
spaces/{space_id}/testimonials/{testimonial_id}/avatar_{uuid}.webp
```

The stored value is a **relative path**, never an absolute URL, and the disk is private — no public
URL is minted for it at write time.

**The endpoint.** A public route resolves an image reference to its owning testimonial, then
applies three independent checks before reading bytes from the disk:

1. **Testimonial eligibility.** The testimonial must satisfy the canonical public visibility
   predicate (Decision 16) — consent granted, consent not withdrawn, selected for Wall of Love, not
   hidden, not deleted.
2. **Field eligibility.** The answering field must be `is_public_displayable = true`, and must be
   visible for the requesting surface. The endpoint is called with the surface in mind (wall of love
   versus embed), so an embed's per-embed field selection is honoured as well.
3. **Parent Space eligibility.** The owning Space must be active and not deleted.

If any check fails, the endpoint returns 404 — deliberately indistinguishable from "no such image",
so it does not confirm the existence of a hidden or deleted testimonial.

The checks are executed on **every request**, not cached at upload time, so a testimonial that is
hidden, deleted or withdrawn stops serving immediately.

**Owner access.** The same stored files remain reachable to the authorised owner through an
owner-authenticated path that does **not** apply the public eligibility checks — the owner must be
able to see a submitted image in the inbox even when the testimonial is not published, and even
while it is soft-deleted during the recovery window. Owner access is itself authorisation-checked
against the ownership chain.

**Limitations — stated plainly.** This mechanism controls access to images **served by this
application**. It cannot retract:

- An image that a third party has already downloaded or screenshotted.
- An image that was previously fetched and cached in a browser, proxy or CDN.
- An image shared or reposted on a third-party platform.

Because the file lives on a private disk and is only ever served through the controlled endpoint,
the application never issues a durable third-party-resolvable URL for it. But no server-side
mechanism can claw back a copy that has already left the application. This is an inherent limit of
web media, and is recorded here rather than implied away.

**Interaction with versioned filenames.** Because each upload writes a **new** versioned filename
(`avatar_{uuid}.webp`) rather than overwriting, a delayed cleanup of an old path can never delete
the current file, and a public image URL for one version can be retired without affecting another.

---

## 13. Webhook Processing Lifecycle

```
Stripe delivers event
  │
  ├─ 1. Verify signature (Cashier webhook middleware)
  │      └─ invalid → reject, log to the stripe channel, no DB write
  │
  ├─ 2. INSERT webhook_events (stripe_event_id, type, payload_redacted, status='pending')
  │      ├─ success → claim the event, continue
  │      └─ unique violation → duplicate delivery
  │            ├─ status='processed' → acknowledge, no effect repeated
  │            ├─ status='failed' / 'pending' → retry (safe; handlers are idempotent upserts)
  │            └─ status='processing' but claim is stale → recover the abandoned claim
  │
  ├─ 3. UPDATE status='processing', attempts = attempts + 1
  │
  ├─ 4. Acquire the per-subscription advisory lock
  │      (serialises *different* events affecting the same subscription)
  │
  ├─ 5. Fetch authoritative subscription state from Stripe where the payload may be stale
  │      (out-of-order event protection)
  │
  ├─ 6. Resolve plan: stripe_price_id → plan_stripe_prices → plan_id
  │      ├─ resolved → subscriptions.plan_id = plan.id
  │      └─ unknown → plan_id = null, log unexpected mapping (no PII), no entitlement
  │
  ├─ 7. Upsert subscriptions row (stripe_status, stripe_price, ends_at,
  │      current_period_start, current_period_end) from verified Stripe data
  │      └─ older event must not overwrite a newer state
  │
  ├─ 8. COMMIT the database updates
  │
  ├─ 9. UPDATE webhook_events SET status='processed', processed_at=now()
  │      (only after a successful commit)
  │
  ├─ 10. Log to the dedicated stripe channel (event id, type, attempt, outcome)
  │
  └─ 11. Return 200
```

**Handler behaviour.** `checkout.session.completed` records the intended plan from server-controlled
metadata for attribution and redirect confirmation only, and never grants entitlement.
`customer.subscription.created`, `.updated` and `.deleted` synchronise the subscription row.
`invoice.payment_failed` and `invoice.payment_succeeded` synchronise the subscription status — the
status is read from the Stripe subscription, never inferred from the invoice outcome alone.

**No competing mutation paths.** An event is never processed through both Cashier's own
subscription handling and an application handler. The application's handlers are the single
authoritative path for entitlement-affecting state.

**Retention.** Successfully processed payloads are pruned after the configured 90-day window by a
scheduled command. Failed and unresolved events are not auto-pruned. The `stripe_event_id`, `type`,
`status`, `received_at` and `processed_at` columns are retained to preserve duplicate detection.

---

## 14. Plan Seeding Strategy

**Seeder.** `Database\Seeders\PlanSeeder` — idempotent, using `updateOrCreate` keyed on `slug`.

```
plans:
  slug='free'  name='Free' price_amount=0    currency='usd' billing_interval='month'
                max_spaces=3  max_testimonials_per_space=100   stripe_price_id=NULL  is_active=1
  slug='pro'   name='Pro'  price_amount=999  currency='usd' billing_interval='month'
                max_spaces=25 max_testimonials_per_space=1000  stripe_price_id=<config> is_active=1
```

**`plan_stripe_prices`.** Seeded from the same configuration source, before the price is made
available for Checkout:

```
plan_stripe_prices:
  plan_id = <pro plan>  stripe_price_id = config('testimonials.stripe.pro_price_id')
  price_amount = 999   currency = 'usd'  is_active = 1
```

**Configuration.**

```php
// config/testimonials.php
'stripe' => [
    'pro_price_id' => env('STRIPE_PRO_PRICE_ID'),
    'expected'     => [
        'currency'         => 'usd',
        'price_amount'     => 999,
        'billing_interval' => 'month',
    ],
],
```

**Checkout preconditions.** Checkout is disabled when the Stripe configuration is missing or invalid.
Before enabling Checkout, the configured Price is validated against the expected currency, amount
and billing interval. Local development and automated tests run without real Stripe credentials.

**Idempotency and production safety.** Re-running the seeder updates plan metadata but never deletes
historical `plan_stripe_prices` mappings and never overwrites an existing production Price mapping
with a different Price ID. A plan that is referenced by subscriptions or historical price mappings
is deactivated rather than deleted.

**Minor units.** USD is a two-decimal currency; its minor unit is the cent. **$9.99 = 999.** The
currency itself remains unconfirmed and configurable.

---

## 15. Proposed Migration Order

| #   | Migration                                                  | Depends on                                                                                                                               |
| --- | ---------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | `add_timezone_to_users_table`                              | `users`                                                                                                                                  |
| 2   | `create_plans_table`                                       | —                                                                                                                                        |
| 3   | `create_plan_stripe_prices_table`                          | `plans`                                                                                                                                  |
| 4   | `add_plan_and_period_columns_to_subscriptions_table`       | `plans`, `subscriptions`                                                                                                                 |
| 5   | `create_spaces_table`                                      | `users`                                                                                                                                  |
| 6   | `create_space_fields_table`                                | `spaces` — includes the composite unique index on (`id`, `space_id`)                                                                     |
| 7   | `create_testimonials_table`                                | `spaces` — includes the composite unique index on (`id`, `space_id`) and the `rating` range `CHECK`                                      |
| 8   | `create_testimonial_values_table`                          | `testimonials`, `space_fields`, `spaces` — composite FKs to (`id`, `space_id`) on both parents; `space_field_id` is `ON DELETE RESTRICT` |
| 9   | `create_embeds_table`                                      | `spaces` — includes the composite unique index on (`id`, `space_id`) and the `item_limit` range `CHECK`                                  |
| 10  | `create_embed_field_visibility_table`                      | `embeds`, `space_fields`, `spaces` — composite FK to `embeds (id, space_id)`                                                             |
| 11  | `create_webhook_events_table`                              | —                                                                                                                                        |
| 12  | `add_soft_delete_columns_to_spaces_and_testimonials_table` | (included above in 5 and 7)                                                                                                              |

**Composite key ordering.** MySQL requires the referenced columns to be a leftmost-prefix unique
index. `testimonials` and `space_fields` therefore each carry a `UNIQUE (id, space_id)` index, and
`embeds` carries `UNIQUE (id, space_id)` for the `embed_field_visibility` composite FK. The
composite foreign keys are added after their parents' indexes exist, so migrations 6, 7 and 9 must
precede migrations 8 and 10.

**Range constraints.** The schema builder in this framework version offers no `check()` helper, so
the two range constraints — `testimonials.rating` and `embeds.item_limit` — are declared with an
explicit `ALTER TABLE … ADD CONSTRAINT … CHECK` statement immediately after each table is created.
The constraints are therefore part of migrations 7 and 9 respectively; they are not separate
migrations, and the migration count remains eleven product migrations.

Existing migrations (`users`, `cache`, `jobs`, `sessions`, `password_reset_tokens`, `passkeys`,
two-factor columns, Cashier customer/subscription/subscription_items columns) are untouched except
for the additive `users.timezone` and the additive `subscriptions` columns.

**Config and support files** (not migrations):

```
config/testimonials.php          — themes, fields, plans, analytics thresholds, rate limits, disclosure,
                                  reserved slugs, reserved field keys, embed item limit
config/logging.php               — dedicated 'stripe' channel
app/Models/Concerns/BelongsToUserThroughSpace.php
app/Models/Concerns/PubliclyVisible.php
app/Models/Concerns/HasImmutablePublicId.php
app/Rules/HexColor.php
app/Rules/ReservedSlug.php
app/Rules/ReservedFieldKey.php
app/Testing/TestDatabaseGuard.php
app/Services/DeletionService.php
app/Services/PlanResolver.php
app/Services/EntitlementService.php
app/Services/FieldTypeChangePolicy.php
app/Services/AssetCleanupService.php
app/Support/Honeypot.php
app/Support/SubmissionToken.php
app/Support/Disclosure.php
app/Http/Controllers/PublicImageController.php   — controlled public image endpoint
app/Console/Commands/PurgeDeletedRecords.php
app/Console/Commands/PruneWebhookEvents.php
```

---

## 16. Example Seed Scenario

**Users**

| id  | name         | email             | timezone   | stripe_id | plan                         |
| --- | ------------ | ----------------- | ---------- | --------- | ---------------------------- |
| 1   | Aisha Rahman | aisha@example.com | Asia/Dhaka | null      | Free (3 spaces / 100 each)   |
| 2   | Ben Ortiz    | ben@example.com   | UTC        | cus_xxx   | Pro (25 spaces / 1,000 each) |

**Plans**

| id  | slug | name | price_amount | currency | interval | max_spaces | max_testimonials | stripe_price_id |
| --- | ---- | ---- | ------------ | -------- | -------- | ---------- | ---------------- | --------------- |
| 1   | free | Free | 0            | usd      | month    | 3          | 100              | null            |
| 2   | pro  | Pro  | 999          | usd      | month    | 25         | 1000             | price_xxx       |

**Subscriptions**

| id  | user_id | plan_id | stripe_id | stripe_status | ends_at | current_period_start | current_period_end |
| --- | ------- | ------- | --------- | ------------- | ------- | -------------------- | ------------------ |
| 1   | 2       | 2       | sub_xxx   | active        | null    | 2026-12-01           | 2027-01-01         |

Aisha (id 1) has no subscription row → Free plan. She owns 3 spaces, exactly at the Free limit — she
cannot create a fourth.

**Spaces**

| id  | user_id | title        | slug         | deleted_slug | public_id | theme   | rating_enabled | status   | deleted_at |
| --- | ------- | ------------ | ------------ | ------------ | --------- | ------- | -------------- | -------- | ---------- |
| 1   | 1       | Acme Reviews | acme         | null         | `01hq8x…` | minimal | true           | active   | null       |
| 2   | 1       | Acme Careers | acme-careers | null         | `01hq8y…` | bold    | false          | active   | null       |
| 3   | 1       | Old Campaign | old-campaign | null         | `01hq8z…` | classic | false          | archived | null       |
| 4   | 2       | Bean & Co.   | bean-and-co  | null         | `01hq90…` | minimal | true           | active   | null       |
| 5   | 2       | Bean Shop    | bean-shop    | null         | `01hq91…` | classic | false          | active   | null       |
| 6   | 2       | Retired Shop | null         | bean-shop-2  | `01hq92…` | minimal | false          | active   | 2026-11-01 |

Space 6 is soft-deleted: its slug is released, `deleted_slug` preserves the original for
restoration, it no longer counts toward Ben's space limit, and its Wall of Love and widgets are
unavailable.

**Space fields**

Every field belongs to exactly one space, and an embed may only reference fields belonging to its
own space (enforced by the composite FK on `embed_field_visibility`).

_Space 1 — `acme`_

| id  | space_id | field_key    | label         | field_type     | is_predefined | mode     | display_order | is_public_displayable | lifecycle |
| --- | -------- | ------------ | ------------- | -------------- | ------------- | -------- | ------------- | --------------------- | --------- |
| 101 | 1        | company      | Company       | short_text     | true          | optional | 1             | true                  | active    |
| 102 | 1        | avatar       | Your photo    | image          | true          | optional | 2             | true                  | active    |
| 103 | 1        | website      | Website       | url            | true          | optional | 3             | true                  | active    |
| 104 | 1        | linkedin     | LinkedIn      | url            | true          | off      | 4             | true                  | active    |
| 105 | 1        | twitter      | X             | url            | true          | off      | 5             | true                  | active    |
| 106 | 1        | other_social | Other profile | social_profile | true          | optional | 6             | true                  | active    |
| 107 | 1        | custom_k3x9  | Job Title     | short_text     | false         | optional | 7             | false                 | active    |
| 108 | 1        | custom_m7p2  | Team size     | short_text     | false         | off      | 8             | false                 | retired   |

_Space 4 — `bean-and-co`_

| id  | space_id | field_key | label      | field_type | is_predefined | mode     | display_order | is_public_displayable | lifecycle |
| --- | -------- | --------- | ---------- | ---------- | ------------- | -------- | ------------- | --------------------- | --------- |
| 201 | 4        | company   | Company    | short_text | true          | optional | 1             | true                  | active    |
| 202 | 4        | avatar    | Your photo | image      | true          | optional | 2             | true                  | active    |
| 203 | 4        | website   | Website    | url        | true          | optional | 3             | true                  | active    |

Field 107 is a custom field (the instructor's Job Title example). It is not publicly displayable by
default. Field 108 is retired: collection has stopped, but its previously collected answers remain
intact in `testimonial_values`.

Spaces 2, 3, 5 and 6 have no configured respondent fields in this scenario beyond the default
predefined set, so their `space_fields` rows are omitted from this table for brevity.

**Testimonials**

| id  | space | name         | email_normalized  | rating | consented_at     | consent_text_version | consent_withdrawn_at | fav   | wol   | hidden | deleted_at |
| --- | ----- | ------------ | ----------------- | ------ | ---------------- | -------------------- | -------------------- | ----- | ----- | ------ | ---------- |
| 11  | 1     | Ravi Das     | ravi@example.com  | 5      | 2026-11-28 09:14 | `2026-11`            | null                 | true  | true  | false  | null       |
| 12  | 1     | Sara Hossain | sara@example.com  | 4      | null             | `2026-11`            | null                 | false | false | false  | null       |
| 13  | 1     | Spam Bot     | spam@x.com        | 1      | null             | `2026-11`            | null                 | false | false | false  | null       |
| 14  | 1     | Ken Ito      | ken@example.com   | —      | 2026-11-30 11:02 | `2026-11`            | null                 | false | false | false  | null       |
| 15  | 1     | Lena Park    | lena@example.com  | —      | null             | `2026-11`            | null                 | false | true  | false  | null       |
| 16  | 2     | Nadia Ali    | nadia@example.com | —      | 2026-11-22 10:00 | `2026-11`            | null                 | false | true  | false  | null       |
| 17  | 2     | Tom Beck     | tom@example.com   | —      | null             | `2026-11`            | null                 | false | false | false  | null       |
| 18  | 4     | Priya Roy    | priya@example.com | 5      | 2026-11-25 13:44 | `2026-11`            | null                 | true  | true  | false  | null       |
| 19  | 4     | Luis Vega    | luis@example.com  | 5      | null             | `2026-11`            | null                 | false | true  | false  | null       |
| 20  | 4     | Mia Chen     | mia@example.com   | 4      | 2026-12-01 07:15 | `2026-12`            | null                 | false | false | false  | null       |
| 21  | 4     | Old Review   | old@example.com   | 5      | 2026-10-01 09:00 | `2026-10`            | null                 | false | true  | false  | 2026-11-15 |
| 22  | 1     | Dana Cole    | dana@example.com  | 5      | 2026-11-20 10:30 | `2026-11`            | 2026-12-01 09:00     | false | true  | false  | null       |

**Reading the scenario:**

- Testimonial 11 satisfies the full predicate → appears on the Wall of Love page _and_ in the
  widget, and sorts first because it is a favourite.
- Testimonial 12 has consent but is not selected for Wall of Love → not public. Visible in the inbox.
- Testimonial 13 has no consent and is not selected → not public, and still counts toward space 1's
  limit.
- Testimonial 15 is selected for Wall of Love but has **no consent** → **not public**. This is the
  instructor-aligned behaviour: the owner cannot publish a testimonial the respondent did not permit.
  It remains in the inbox.
- Testimonial 21 is soft-deleted: excluded from the inbox, public surfaces, quotas and analytics, but
  its answers and assets remain recoverable.
- Testimonial 22 granted consent and was selected for Wall of Love, then the respondent withdrew
  consent on 2026-12-01. `consented_at` is still populated, so the historical grant is preserved,
  but `consent_withdrawn_at` is set, so the canonical predicate fails and it is **not public**.
  It remains in the owner's inbox.
- Aisha's unique submitters are counted across her **non-deleted** spaces 1 and 2. Space 1 alone
  contributes ravi, sara, spam, ken, lena and dana = 6. Space 2 contributes nadia and tom = 2.
  Deleted testimonial 21 belongs to space 4, which is Ben's, so it does not affect Aisha's count.
  _Precisely:_ Aisha's unique submitters = ravi, sara, spam, ken, lena, dana, nadia, tom = **8**.
- Testimonial 20 shows `consent_text_version = '2026-12'`, a different disclosure revision from the
  November submissions — the version string proves which wording the submitter saw.

**Testimonial values** (space 1)

| testimonial_id | space_field_id | space_id | field_key    | value                                                  |
| -------------- | -------------- | -------- | ------------ | ------------------------------------------------------ |
| 11             | 101            | 1        | company      | Northwind                                              |
| 11             | 102            | 1        | avatar       | `spaces/1/testimonials/11/avatar_8f2c.webp`            |
| 11             | 103            | 1        | website      | `https://northwind.example`                            |
| 11             | 106            | 1        | other_social | `[{"label":"GitHub","url":"https://github.com/ravi"}]` |
| 11             | 107            | 1        | custom_k3x9  | Head of Operations                                     |
| 12             | 101            | 1        | company      | Southgate                                              |
| 14             | 107            | 1        | custom_k3x9  | Director of Marketing                                  |
| 15             | 101            | 1        | company      | Redwood Ltd                                            |
| 18             | 201            | 4        | company      | Beanworks Ltd                                          |

Every row satisfies both composite foreign keys: the testimonial's `space_id` equals the field's
`space_id` equals the row's own `space_id`. Row 9 (testimonial 18 in space 4) demonstrates the
constraint in action — it references space 4's field 201, not space 1's field 101.

**Embeds**

| id  | space_id | public_id | name          | layout   | theme_mode | background_color | animation | spacing     | card     | display_options        |
| --- | -------- | --------- | ------------- | -------- | ---------- | ---------------- | --------- | ----------- | -------- | ---------------------- |
| 31  | 1        | `01hqA0…` | Acme homepage | masonry  | light      | `#ffffff`        | true      | comfortable | elevated | `{"show_rating":true}` |
| 32  | 1        | `01hqA1…` | Acme pricing  | carousel | dark       | `#0f172a`        | false     | compact     | flat     | `{"show_rating":true}` |
| 33  | 4        | `01hqA2…` | Bean site     | masonry  | light      | `#ffffff`        | true      | comfortable | elevated | `{"show_rating":true}` |

**Embed field visibility**

| embed_id | space_field_id  | space_id | visible |
| -------- | --------------- | -------- | ------- |
| 31       | 101 (company)   | 1        | true    |
| 31       | 102 (avatar)    | 1        | true    |
| 31       | 103 (website)   | 1        | true    |
| 31       | 107 (Job Title) | 1        | false   |
| 32       | 101 (company)   | 1        | true    |
| 33       | 201 (company)   | 4        | true    |
| 33       | 202 (avatar)    | 4        | true    |

Embed 32 deliberately omits the avatar. Every row satisfies the composite FK: an embed may only
reference fields belonging to its own space, so embed 33 (space 4) references fields 201 and 202,
never space 1's fields 101–108. Fields absent from an embed are not visible.

Field 107 (Job Title) is the instructive case. It is `is_public_displayable = false`, so it is
**never** eligible for public rendering, and the embed row records `visible = false` to match.
The owner toggled the embed switch on, but the field-level guard still prevents it from appearing.
This illustrates the interaction of the two controls:

- `space_fields.is_public_displayable` is the **hard guard** — a field set to `false` can never be
  rendered publicly, whatever the embed says.
- `embed_field_visibility.visible` is the **per-embed switch** — it decides which eligible fields
  an individual embed shows.

Setting `is_public_displayable = true` on a field while `visible = false` on an embed is the
normal state for a captured-but-not-yet-shown field. The inverse — `is_public_displayable = false`
with `visible = true` — is a stale or misconfigured state and must not render. The rendering path
must apply both conditions.

**Webhook events**

| id  | stripe_event_id | type                            | status    | received_at      | processed_at     | attempts |
| --- | --------------- | ------------------------------- | --------- | ---------------- | ---------------- | -------- |
| 51  | evt_aaa         | `checkout.session.completed`    | processed | 2026-12-01 09:00 | 2026-12-01 09:00 | 1        |
| 52  | evt_bbb         | `customer.subscription.created` | processed | 2026-12-01 09:00 | 2026-12-01 09:00 | 1        |
| 53  | evt_ccc         | `invoice.payment_failed`        | processed | 2026-12-15 10:12 | 2026-12-15 10:12 | 1        |

### 16.1 Corrected demonstration seeder plan

The scenario above is the instructor's reference dataset. It is **retained here as a design
reference**; it is not executed by the data-model change, and no demonstration seeder exists in the
codebase. The following corrections apply to the demonstration dataset and are the plan of record
for the later change that will own the seeder.

| #   | Audit finding                                                              | Correction                                                                                                                                                    |
| --- | -------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Maya is described as owning three Spaces                                   | Maya owns **two** Spaces, not three                                                                                                                           |
| 2   | Dev's respondent total is stated inconsistently                            | Dev has 152 testimonials across two Spaces, giving **151** distinct respondents before soft-delete exclusions, because Priya appears in both Spaces' counts   |
| 3   | The 140 and 12 counts do not say whether deleted testimonials are included | The later change must fix one interpretation and state it explicitly — the rule is that soft-deleted testimonials are excluded from quota counts (§6, rule 4) |
| 4   | Ana appears in the normal inbox                                            | Ana belongs in the **deleted-items view**, not the normal inbox                                                                                               |
| 5   | Job Title is treated as required everywhere                                | Job Title is **required on `shiplog-reviews` only**                                                                                                           |
| 6   | Maya's Free entitlement is assumed rather than derived                     | Maya derives the Free entitlement from the **absence of a qualifying paid subscription**                                                                      |
| 7   | Null Stripe identifiers are proposed for a paid user                       | Determine the Stripe identifiers from **Cashier's actual schema** before proposing any value; a null identifier SHALL NOT be proposed without checking        |
| 8   | The seeder's isolation is unspecified                                      | Any future seeder must use **isolated fixtures, deterministic identifiers and collision checks**                                                              |

---

## 17. Comprehensive Test Matrix

> All entries below are **planned acceptance tests**. None have been implemented or executed.

### 17.1 Plan enforcement and entitlement

| Test                                                                      | Assertion                                                                                       |
| ------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| Free user creates a 4th space                                             | Blocked with an explanatory message                                                             |
| Pro user creates a 26th space                                             | Blocked                                                                                         |
| Space creation at exactly the limit                                       | Allowed                                                                                         |
| Submission exceeding the per-space limit                                  | Blocked, friendly unavailable message, no row created                                           |
| Archived space receives a submission                                      | Rejected                                                                                        |
| Soft-deleted testimonial frees capacity                                   | A new submission then succeeds                                                                  |
| Soft-deleted space frees capacity                                         | A new space can then be created                                                                 |
| Hidden, unselected and non-consenting testimonials count toward the limit | Count includes them                                                                             |
| Archived spaces count toward the space limit                              | Count includes them                                                                             |
| Downgrade from Pro to Free                                                | No data deleted; new space creation blocked when over limit; message states data is safe        |
| Downgrade: space at 140 testimonials                                      | New submissions blocked for that space only                                                     |
| Downgrade: space at 12 testimonials                                       | New submissions continue to succeed                                                             |
| Downgrade: deleting 45 testimonials from the 140 space                    | Usage becomes 95; submissions succeed again (the instructor's illustrative figure)              |
| Downgrade: deleting 41 testimonials from the 140 space                    | Usage becomes 99; submissions succeed again — 41 is the minimum required deletion count, not 45 |
| Downgrade: deleting 40 testimonials from the 140 space                    | Usage becomes 100; still at the limit, submissions remain blocked                               |
| Concurrent submissions at the limit                                       | Total never exceeds the limit                                                                   |
| Concurrent space creation at the limit                                    | Total never exceeds the limit                                                                   |
| Restoring a space beyond the space limit                                  | Restore is rejected                                                                             |
| Restoring a testimonial beyond the per-space limit                        | Restore is rejected                                                                             |

### 17.2 Ownership isolation

| Test                                                                   | Assertion                                                                        |
| ---------------------------------------------------------------------- | -------------------------------------------------------------------------------- |
| User B reads User A's space                                            | 404 / 403                                                                        |
| User B edits User A's testimonial                                      | 404 / 403                                                                        |
| User B deletes User A's testimonial                                    | 404 / 403                                                                        |
| User B selects User A's testimonial for Wall of Love                   | 404 / 403                                                                        |
| User B views User A's embed configuration                              | 404 / 403                                                                        |
| User B views User A's analytics                                        | No rows from another account                                                     |
| Cross-tenant data isolation in analytics                               | Aggregate counts exclude other accounts                                          |
| Testimonial value referencing another space's field                    | Rejected                                                                         |
| `testimonial_values` composite FK to `testimonials (id, space_id)`     | Rejects a row whose `space_id` disagrees with the testimonial's                  |
| `testimonial_values` composite FK to `space_fields (id, space_id)`     | Rejects a row whose `space_id` disagrees with the field's                        |
| Duplicate answer for the same testimonial and field                    | Rejected by the unique constraint                                                |
| `testimonial_values.space_id` supplied by a client                     | Ignored; the server derives it from the testimonial                              |
| Retiring a field                                                       | Answers preserved; no cascade delete                                             |
| Permanently deleting a field that has collected an answer              | Rejected by the database (`ON DELETE RESTRICT`); field and answers remain intact |
| Permanently deleting a field that has collected no answers             | Permitted                                                                        |
| Permanently deleting a field removes its `embed_field_visibility` rows | The rendering preferences are removed; the answers are unaffected                |
| Embed field visibility referencing another space's field               | Rejected (server validation and composite FK)                                    |
| Space `public_id` supplied in a payload                                | Discarded; the server-generated identifier is retained                           |
| Space `public_id` assigned directly then saved                         | Restored to the generated identifier                                             |
| Space `public_id` uniqueness                                           | A duplicate is rejected by the unique index                                      |
| Space `public_id` unchanged when the slug is edited                    | Required                                                                         |
| Embed `public_id` supplied in a payload                                | Discarded; the server-generated identifier is retained                           |
| Embed `public_id` assigned directly then saved                         | Restored to the generated identifier                                             |
| Embed `public_id` unchanged when the embed is renamed                  | Required                                                                         |
| Reserved space slug submitted (any case)                               | Rejected as a validation failure                                                 |
| Reserved field key submitted for a custom field (any case)             | Rejected as a validation failure                                                 |
| Core testimonial column name submitted as a field key                  | Rejected as a validation failure                                                 |
| Custom field key supplied in a payload                                 | Discarded; a server-generated key is used                                        |
| Rating written directly to the database as 0, 6 or 200                 | Rejected by the database `CHECK` constraint                                      |
| Rating written directly to the database as null, 1 or 5                | Accepted                                                                         |

### 17.3 Public submission

| Test                                                  | Assertion                                                               |
| ----------------------------------------------------- | ----------------------------------------------------------------------- |
| Valid submission by a logged-out visitor              | Row created, `is_wall_of_love = false`, inbox shows it                  |
| Missing name                                          | Validation error                                                        |
| Missing email                                         | Validation error                                                        |
| Invalid email format                                  | Validation error                                                        |
| Missing testimonial text                              | Validation error                                                        |
| Rating required when enabled but missing              | Validation error                                                        |
| Rating outside 1–5                                    | Validation error                                                        |
| Invalid URL format on a URL field                     | Validation error                                                        |
| Custom field answer exceeding the configured length   | Validation error                                                        |
| Custom field submitted for a field with mode `off`    | Not accepted from the client                                            |
| Required custom field left empty                      | Validation error                                                        |
| Non-empty honeypot                                    | Rejected; no row, no quota consumed, no asset stored                    |
| Per-space limit reached                               | Friendly unavailable message; no row created                            |
| Duplicate submission token replayed                   | Confirmation returned; no second row                                    |
| Token used against a different space                  | Rejected                                                                |
| Expired token                                         | Rejected                                                                |
| Validation failure then corrected retry               | Succeeds; the token was not permanently consumed                        |
| Transaction rollback then retry                       | Succeeds                                                                |
| Duplicate email submissions                           | Both accepted; no unique constraint violated                            |
| Consent unchecked                                     | `consented_at IS NULL`                                                  |
| Consent checked                                       | `consented_at` set                                                      |
| Deployment between form render and submission         | `consent_text_version` records the wording shown, not the current one   |
| Client alters the hidden `consent_text_version` field | Ignored; the version is read from the server-generated submission token |
| Submission token missing, expired or already claimed  | Rejected; no testimonial created                                        |
| Token version differs from configured version         | The token's version is recorded and the discrepancy is logged           |
| Historical disclosure version edited or removed       | Not permitted; past versions remain resolvable to their exact wording   |
| Submission to an archived space                       | Rejected                                                                |
| Submission to a soft-deleted space                    | Rejected                                                                |

### 17.4 Fields

| Test                                                               | Assertion                                                                        |
| ------------------------------------------------------------------ | -------------------------------------------------------------------------------- |
| Custom field created                                               | Row in `space_fields` with `is_predefined = false`, generated stable `field_key` |
| Custom field label renamed                                         | `field_key` unchanged; existing answers still linked                             |
| Field reordered                                                    | `display_order` updated; no answer changed                                       |
| Field set to `off`                                                 | Not collected; previously collected answers preserved                            |
| Field retired                                                      | Same as `off` for collection; answers preserved and visible to the owner         |
| Field type change `short_text` → `long_text`                       | Permitted; existing answers intact                                               |
| Field type change `long_text` → `short_text`                       | Rejected                                                                         |
| Field type change `short_text` → `url`                             | Rejected                                                                         |
| Field type change `url` → `short_text`                             | Permitted                                                                        |
| Field type change to `image`                                       | Rejected                                                                         |
| Destructive type change                                            | Requires an explicit replacement strategy                                        |
| Replacement strategy used                                          | Answers copied to a new field; old field retired, not deleted                    |
| Custom field count above the configured limit                      | Rejected                                                                         |
| Label longer than the configured limit                             | Rejected                                                                         |
| Custom field type not in the allowed set                           | Rejected                                                                         |
| Custom field key colliding with a predefined field key             | Rejected                                                                         |
| Custom field key colliding with a core testimonial column name     | Rejected                                                                         |
| Custom field key colliding with a reserved key in a different case | Rejected                                                                         |
| Custom field key supplied by the owner                             | Replaced with a server-generated key                                             |

### 17.5 Moderation and inbox

| Test                                                              | Assertion                                                                  |
| ----------------------------------------------------------------- | -------------------------------------------------------------------------- |
| Owner selects a testimonial for Wall of Love                      | `is_wall_of_love` flips                                                    |
| Owner hides a testimonial                                         | `is_hidden` flips; removed from public surfaces, retained in inbox         |
| Owner un-hides                                                    | Restored to public surfaces if otherwise eligible                          |
| Favourite toggles                                                 | `is_favourite` flips; visibility unchanged                                 |
| WoL selection on a non-consenting testimonial                     | Does **not** appear publicly                                               |
| WoL selection on a hidden testimonial                             | Does **not** appear publicly                                               |
| WoL selection on a withdrawn-consent testimonial                  | Does **not** appear publicly                                               |
| WoL selection attempted on a non-consenting testimonial           | The write-time guard refuses the selection                                 |
| WoL selection attempted on a withdrawn-consent testimonial        | The write-time guard refuses the selection                                 |
| WoL selection attempted on a consenting testimonial               | The selection is applied                                                   |
| Withdrawal on a selected testimonial                              | The withdrawal is recorded; the testimonial leaves public surfaces         |
| Hiding or deleting a selected testimonial                         | The change is applied; the write-time guard does not block it              |
| Editing a selected testimonial without changing its selection     | The selection is preserved and the write succeeds                          |
| A row violating the predicate inserted directly into the database | The read-time scope still excludes it                                      |
| Edit testimonial text                                             | `updated_at` changes                                                       |
| Edit submitter email                                              | `email_normalized` recomputed                                              |
| Attempt to edit `consented_at`                                    | Rejected; original preserved                                               |
| Attempt to edit `consent_text_version`                            | Rejected                                                                   |
| Attempt to edit `consent_withdrawn_at`                            | Rejected; set only by the authorised withdrawal process                    |
| Attempt to edit `created_at`                                      | Rejected                                                                   |
| Attempt to edit `space_id`                                        | Rejected                                                                   |
| Soft-delete a testimonial                                         | `deleted_at` set; absent from inbox, public surfaces, quotas and analytics |
| Restore a soft-deleted testimonial                                | Returns with original consent and moderation evidence                      |
| Restore does not restore individually deleted testimonials        | Required                                                                   |
| Restore clears only the deletion marker                           | Consent, moderation and visibility attributes are unchanged                |
| Restore of a non-consenting testimonial                           | It does not become publicly visible                                        |
| Restore of a withdrawn-consent testimonial                        | It does not become publicly visible                                        |
| Restore of a hidden testimonial                                   | It does not become publicly visible                                        |
| Restore of a fully eligible testimonial                           | It becomes publicly visible again                                          |
| Restore into a deleted parent Space                               | It does not become publicly visible                                        |
| Restore into an archived parent Space                             | It does not become publicly visible                                        |
| Hidden testimonial excluded from the Wall of Love page            | Required                                                                   |
| Hidden testimonial excluded from the widget                       | Required                                                                   |
| Non-consenting testimonial excluded from the widget               | Required                                                                   |
| Consent-withdrawn testimonial excluded from the widget            | Required                                                                   |
| Consent-withdrawn testimonial excluded from the Wall of Love page | Required                                                                   |
| Consent-withdrawn testimonial still present in the owner's inbox  | Required                                                                   |
| Withdrawal preserves the original `consented_at` value            | Required                                                                   |
| Withdrawn testimonial's public image is no longer served          | Required                                                                   |
| Unselected testimonial excluded from the widget                   | Required                                                                   |
| Favourites appear first, preserving sort order within each group  | Required                                                                   |
| Public surface on an archived space                               | Excluded; the parent Space condition is enforced by the scope              |
| Public surface on a soft-deleted space                            | Excluded; the parent Space condition is enforced by the scope              |
| `scopePubliclyVisible()` applied without a separate Space filter  | Still excludes inactive and deleted Spaces                                 |

### 17.6 Analytics

| Test                                                                  | Assertion                             |
| --------------------------------------------------------------------- | ------------------------------------- |
| Default range is the last 30 days                                     | Required                              |
| Presets: 7d, 30d, 90d, 12m, all, custom                               | Required                              |
| 31-day range → daily granularity                                      | Required                              |
| 32-day range → weekly granularity                                     | Required                              |
| 366-day range → monthly granularity                                   | Required                              |
| Week starts on Monday                                                 | Required                              |
| Timezone boundary: local midnight maps to the correct UTC bound       | Required                              |
| DST transition does not duplicate or drop a bucket                    | Required                              |
| Timezone change reflects in subsequent analytics queries              | Required                              |
| Empty buckets present with a count of zero                            | Required                              |
| Hidden, unselected and non-consenting testimonials included in counts | Required                              |
| Soft-deleted testimonials excluded                                    | Required                              |
| Soft-deleted spaces excluded                                          | Required                              |
| Archived-space testimonials included                                  | Required                              |
| Unique submitters counted by normalised email                         | Case and whitespace variants collapse |
| Email correction changes the unique-submitter count                   | Documented behaviour                  |
| Chart total equals the total card for the same filters                | Required                              |
| Unauthorised space filter rejected                                    | Required                              |
| Response contains no private customer data                            | Required                              |

### 17.7 Embeds and widgets

| Test                                                            | Assertion                                   |
| --------------------------------------------------------------- | ------------------------------------------- |
| Widget renders only publicly eligible testimonials              | Required                                    |
| Widget never exposes email addresses                            | Required                                    |
| Widget response contains only allowlisted fields                | Required                                    |
| Favourites sort first in the widget                             | Required                                    |
| `display_options` toggles hide the corresponding field          | Required                                    |
| Per-field visibility hides an individual field                  | Required                                    |
| A field absent from `embed_field_visibility` is not rendered    | Required                                    |
| A field with `is_public_displayable = false` is never rendered  | Required                                    |
| Newly created custom field is not publicly visible by default   | Required                                    |
| Testimonial text always displayed                               | Required                                    |
| Respondent name always displayed                                | Required                                    |
| Email never displayed                                           | Required                                    |
| Rating toggle independent of field visibility                   | Required                                    |
| Unsupported configuration key rejected                          | Required                                    |
| Arbitrary HTML/CSS/JS in configuration rejected                 | Required                                    |
| Invalid `background_color` rejected                             | Required                                    |
| `background_color` that is not `#RRGGBB` rejected               | Required                                    |
| `background_color` of the form `#RRGGBB` accepted               | Required                                    |
| `item_limit` defaults to the configured default                 | Required                                    |
| `item_limit` below the configured minimum rejected              | Required                                    |
| `item_limit` above the configured maximum rejected              | Required                                    |
| `item_limit` outside the range written directly to the database | Rejected by the database `CHECK` constraint |
| Invalid `layout` / `theme_mode` / preset rejected               | Required                                    |
| Query parameters cannot override stored configuration           | Required                                    |
| Configuration changes appear on the next external load          | Required                                    |
| Changing the space slug does not break the widget               | Required                                    |
| Changing the space slug does not break the Wall of Love URL     | Required                                    |
| Multiple embeds on one external page                            | Required                                    |
| Two embeds on one space showing different field subsets         | Required                                    |
| Widget works without owner authentication                       | Required                                    |
| Live preview uses the shared rendering component                | Required                                    |
| Unsaved preview data is owner-authorised and validated          | Required                                    |
| `reduced-motion` preference disables animation                  | Required                                    |
| Soft-deleted space's widget                                     | Unavailable                                 |

### 17.8 Billing and webhooks

| Test                                                                | Assertion                                                         |
| ------------------------------------------------------------------- | ----------------------------------------------------------------- |
| Invalid webhook signature                                           | Rejected; no row written                                          |
| Duplicate webhook delivery                                          | Effects applied once                                              |
| Concurrent processing of the same event                             | Effects applied once                                              |
| Two different events affecting the same subscription                | Serialised by the per-subscription lock; final state is correct   |
| Failed processing then retry                                        | Succeeds on retry; `attempts` increments                          |
| Abandoned processing claim recovered                                | Required                                                          |
| Event marked processed only after commit                            | Required                                                          |
| Out-of-order event does not overwrite a newer state                 | Required                                                          |
| Unknown Stripe Price ID                                             | No entitlement; logged without PII                                |
| Historical Price ID still resolves to the correct plan              | Required                                                          |
| Deleting or deactivating a plan                                     | Historical price mappings and subscriptions survive               |
| Subscription created                                                | `subscriptions` row upserted; `plan_id` resolved                  |
| Subscription cancelled                                              | `ends_at` set; access retained until expiry                       |
| Subscription expired                                                | Access ends                                                       |
| Payment failure                                                     | `stripe_status` synchronised from the Stripe subscription         |
| Payment recovery                                                    | Access restored                                                   |
| Checkout metadata alone grants no access                            | Required                                                          |
| Successful redirect alone grants no access                          | Required                                                          |
| Minor unit conversion: $9.99 = 999                                  | Required                                                          |
| Missing Stripe configuration                                        | Checkout prevented                                                |
| Configured Price currency/amount/interval validated before Checkout | Required                                                          |
| Plan seeding is idempotent                                          | Re-running changes nothing                                        |
| Plan seeding preserves historical price mappings                    | Required                                                          |
| Plan seeding does not overwrite a production Price mapping          | Required                                                          |
| Webhook payload redaction                                           | Emails, phones and billing addresses absent                       |
| Payload retention pruning                                           | Processed payloads removed after the window; identifiers retained |
| Failed events are not auto-pruned                                   | Required                                                          |
| Dedicated Stripe log channel records outcome                        | Event id, type, attempt, outcome present                          |
| Stripe log contains no customer email or secret                     | Required                                                          |

### 17.9 Abuse protection

| Test                                | Assertion                                           |
| ----------------------------------- | --------------------------------------------------- |
| Per-IP rate limit (10/hour)         | 429 with `Retry-After` and a friendly message       |
| Per-IP + email rate limit (3/hour)  | 429                                                 |
| Rate-limit keys are hashed          | No plaintext IP or email in the cache               |
| Client IP from trusted proxies only | Spoofed headers ignored                             |
| Authentication throttling preserved | Login, register, password reset, email verification |

### 17.10 Storage, deletion and restoration

| Test                                                                        | Assertion                                                                                                            |
| --------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------- |
| Soft-deleting a space releases its slug                                     | `slug` nulled; `deleted_slug` preserved                                                                              |
| Soft-deleted space is unavailable publicly                                  | Collection, Wall of Love and widgets return not-found                                                                |
| Soft-deleted space does not count toward the limit                          | Required                                                                                                             |
| Restoring a space whose original slug was taken                             | Alternative offered; no slug stolen                                                                                  |
| Restoring a space                                                           | Relations preserved; owner authorisation required                                                                    |
| `space_fields` cascade on space purge                                       | Required                                                                                                             |
| `embeds` cascade on space purge                                             | Required                                                                                                             |
| `embed_field_visibility` cascade on embed purge                             | Required                                                                                                             |
| `testimonial_values` cascade on testimonial purge                           | Required                                                                                                             |
| `space_fields` → `testimonial_values` RESTRICT                              | An answered field definition cannot be permanently deleted                                                           |
| `testimonials.space_id` FK prevents orphan rows                             | Required                                                                                                             |
| Asset cleanup failure is retried and durably recorded                       | Required                                                                                                             |
| Space purge removes explicitly tracked paths, not arbitrary prefixes        | Required                                                                                                             |
| Replaced avatar file is not deleted by a delayed cleanup of the old path    | Required (versioned filenames)                                                                                       |
| Uploaded image content, size and dimensions validated                       | Required                                                                                                             |
| Metadata stripped from processed images                                     | Required                                                                                                             |
| Account deletion removes all owned spaces and assets                        | Required                                                                                                             |
| Permanent purge after the retention window                                  | Records and assets removed                                                                                           |
| Soft-deleted testimonial's asset not served publicly                        | Required                                                                                                             |
| Public image endpoint on a hidden testimonial                               | 404                                                                                                                  |
| Public image endpoint on a non-consenting testimonial                       | 404                                                                                                                  |
| Public image endpoint on a consent-withdrawn testimonial                    | 404                                                                                                                  |
| Public image endpoint on an unselected testimonial                          | 404                                                                                                                  |
| Public image endpoint on an archived space                                  | 404                                                                                                                  |
| Public image endpoint on a soft-deleted space                               | 404                                                                                                                  |
| Public image endpoint for a field with `is_public_displayable = false`      | 404                                                                                                                  |
| Public image endpoint does not reveal that a hidden testimonial exists      | Response indistinguishable from an unknown image                                                                     |
| Owner requests their own hidden testimonial's image                         | Served; owner access is not subject to public eligibility                                                            |
| Owner requests another user's testimonial image                             | 403 / 404                                                                                                            |
| Storage disk for uploaded images is private                                 | No publicly readable object URL is produced                                                                          |
| Eligibility is re-checked per request, not cached at upload                 | Hiding a testimonial immediately stops its image being served                                                        |
| Scheduled purge after the retention window requires no further confirmation | The command runs unattended; no confirmation prompt is presented                                                     |
| Explicit immediate permanent deletion requires confirmation                 | A confirmation prompt states what will be removed; the delete does not proceed without it                            |
| Immediate permanent deletion after the confirmation is dismissed            | Nothing is deleted                                                                                                   |
| Asset cleanup task survives a worker failure                                | The task remains pending after a simulated worker crash and is picked up on the next run                             |
| Asset cleanup task survives a database commit that precedes it              | The task is created in the same transaction as the delete, so a crash between commit and file deletion loses no path |
| Asset cleanup task that fails permanently                                   | Surfaced for manual attention; not silently dropped                                                                  |
| Asset cleanup task retried after a transient storage failure                | Succeeds on retry; the operation is idempotent                                                                       |
| Restoring a testimonial that would exceed the current quota                 | Refused with an explanation; no over-quota state is created                                                          |
| Restoring a record whose recovery deadline has elapsed                      | Not offered for restoration                                                                                          |
| Restoring into an archived or deleted Space                                 | Refused; Space eligibility is re-checked                                                                             |
| Retiring a `space_field`                                                    | `lifecycle = 'retired'`; the `ON DELETE RESTRICT` does not fire and historical answers remain intact                 |
| Permanently deleting an answered `space_field`                              | Rejected by the database; the field and its answers remain intact                                                    |

### 17.11 Themes

| Test                                                                | Assertion        |
| ------------------------------------------------------------------- | ---------------- |
| Theme selection validated against config keys                       | Invalid rejected |
| Unknown stored theme falls back to Minimal                          | Required         |
| Theme resolution failure logged                                     | Required         |
| Collection, confirmation and Wall of Love pages use the space theme | Required         |
| Widgets are unaffected by a space theme change                      | Required         |
| Live theme preview during create and edit                           | Required         |
| All themes meet text contrast requirements                          | Required         |

---

## 18. Known Trade-offs

1. **Over-limit state after a downgrade.** A downgraded user over the space limit can only regain
   capacity by upgrading or permanently deleting spaces. PRD §5.11 mandates that downgrade never
   deletes data, so this is an intentional MVP trade-off. Soft deletion now softens it, since a
   soft-deleted space releases capacity while remaining recoverable. The restriction message must
   state that existing data remains safe.

2. **Archived spaces count toward the space limit.** Archiving is therefore not a capacity tool,
   only a way to stop accepting submissions without losing data.

3. **Non-public testimonials consume quota.** A spam flood can fill a space's quota even though
   nothing is published. Mitigated by rate limiting and the honeypot, not eliminated.

4. **Consent is a hard gate on public visibility.** A testimonial the owner selects for Wall of
   Love but where the respondent withheld consent stays private. This matches the instructor's model
   and is a deliberate constraint: the owner's curation cannot override the respondent's permission.

5. **Two actions are needed for full curation.** The owner must select a testimonial for Wall of
   Love _and_ the submitter must have consented. A consented testimonial that is not selected is
   private.

6. **The public collection page has no secret.** Anyone who knows the slug can submit. Accepted in
   exchange for shareability; mitigated by rate limiting, the honeypot and the per-space limit.

7. **Analytics are computed per request.** No pre-aggregation. Acceptable at the plan ceilings
   (25,000 rows maximum); a large Pro account would eventually benefit from caching.

8. **The consent version is a string, not a foreign key.** Historic wording lives in version-controlled
   configuration rather than a database table. Reconstructing exact historic wording requires git
   history.

9. **Themes live in configuration, not the database.** Adding a theme requires a deploy rather than
   an admin action.

10. **Field type changes are mostly prohibited.** A conservative allow-list (Decision 15) means some
    owner requests require creating a new field rather than editing one in place. This protects
    collected data at the cost of some flexibility.

11. **The 30-day recovery window is our proposal.** It is not a confirmed instructor choice, and the
    instructor's final Space deletion selection was not visible in the screenshots.

12. **Consent withdrawal is our proposal.** The withdrawal endpoint, token flow and
    `consent_withdrawn_at` column are a security/privacy improvement beyond the instructor's
    reference design, kept deliberately small in scope.

13. **Duplicate-submission protection is cache-based.** It is not durable across a cache flush or
    infrastructure failure. Documented as such.

14. **Webhook payloads are redacted and pruned after 90 days.** Deep debugging of old events is
    limited to the retained identifiers and processing records.

15. **`webhook_events` has no foreign key to product tables.** It is a standalone ledger, so
    correlating an event to a subscription requires the `stripe_id` on `subscriptions` rather than
    a join.

16. **Soft-deleted testimonials still hold personal data.** The retention window keeps names and
    emails recoverable. The window must be short enough, and the purge reliable, to satisfy data
    minimisation expectations.

---

## 19. Assumptions Requiring Instructor Verification

| #   | Assumption                                                                                                                                                                                               | Risk if wrong                                                                                                   |
| --- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------- |
| 1   | **Pro plan is $9.99/month**, taken from the instructor's screenshot.                                                                                                                                     | The `plans` seed row and the Stripe Price amount change. Pricing is configurable                                |
| 2   | **The currency is USD.** The screenshot shows `$` but the exact dollar currency is not confirmed. USD is a provisional development assumption only                                                       | Minor-unit conversion and the Stripe Price amount change                                                        |
| 3   | **$9.99 = 999 minor units.** USD's minor unit is the cent                                                                                                                                                | A wrong minor-unit assumption would charge 100× or 10× incorrectly. Asserted in tests                           |
| 4   | **"Monthly" is the only billing interval for the MVP.**                                                                                                                                                  | `billing_interval` is already configurable                                                                      |
| 5   | **Free: 3 spaces / 100 per space. Pro: 25 spaces / 1,000 per space.**                                                                                                                                    | `plans` seed rows only                                                                                          |
| 6   | **The supported Stripe payment methods for the target market.**                                                                                                                                          | Payment method configuration, not schema                                                                        |
| 7   | **The Wall of Love page is included in the MVP** at `/w/{public_id}`.                                                                                                                                    | If deferred, `is_wall_of_love` survives and is exposed to embeds only                                           |
| 8   | **The 30-day soft-deletion recovery period.** Our proposed default, not a confirmed instructor choice                                                                                                    | A configuration value                                                                                           |
| 9   | **The instructor's final Space deletion selection was not visible.** Our recoverable soft deletion is our chosen design                                                                                  | Behavioural divergence from the reference                                                                       |
| 10  | **Consent withdrawal mechanism.** Our proposed improvement, not a confirmed instructor feature                                                                                                           | One nullable column plus a small authorised endpoint                                                            |
| 11  | **Rating is a required 1–5 score when enabled.**                                                                                                                                                         | `testimonials.rating` stays nullable and is validated only when the space enables it                            |
| 12  | **Testimonial text is always required.**                                                                                                                                                                 | Validation rule only                                                                                            |
| 13  | **Unique submitters are keyed on normalised email and are not a verified identity.**                                                                                                                     | `email_normalized` semantics only                                                                               |
| 14  | **Profile photos are stored in managed object storage.**                                                                                                                                                 | Stored path format only                                                                                         |
| 15  | **The application timezone defaults to UTC until a user configures one.**                                                                                                                                | Default value only                                                                                              |
| 16  | **MySQL 8.4 LTS is the production and development engine.** Confirmed in the local `.env`; the PRD's earlier PostgreSQL suggestion is superseded                                                         | No engine change planned; migration syntax stays portable where practical                                       |
| 17  | **Custom field types for the MVP are short text, long text and URL.** Our implementation default within the instructor's "custom fields including Job Title" direction                                   | Additional types would need config and validation updates, not a migration                                      |
| 18  | **The scheduled purge asks for no confirmation, but an explicit immediate permanent deletion does.** Our design decision, not an instructor selection                                                    | Only the confirmation prompt and the purge entry point change                                                   |
| 19  | **The 30-day recovery window is also a deadline, not only a delay.** We chose to stop offering restoration once the window elapses                                                                       | The restore endpoint refuses an expired record; the owner's inbox shows fewer recoverable items                 |
| 20  | **Asset cleanup is delivered as a durable queue task rather than a synchronous post-commit call.** Our implementation choice                                                                             | A queue-backed cleanup task must be added to the deployment's worker and scheduler wiring                       |
| 21  | **The consent version is bound to the submission token rather than trusted from the hidden field.** Our implementation choice; the instructor's reference did not specify a mechanism                    | The token payload format and the form-render flow change. The stored `consent_text_version` column is unchanged |
| 22  | **Images live on a private disk behind an application-controlled endpoint**, rather than on a publicly readable disk. Our design decision; the instructor's reference did not specify storage visibility | Object storage must be configured as a private bucket with no public URL policy                                 |
| 23  | **The public image endpoint's route shape** (`/testimonials/{testimonial}/image/{field}`) is our proposal                                                                                                | The route is renamed; the eligibility checks and the 404 behaviour are unaffected                               |

---

## 20. PRD Cross-Check

Every PRD requirement was checked against this model. Findings:

### 20.1 Requirements satisfied

| PRD section                                                                 | Model coverage                                                                                   |
| --------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| §3.1 Ownership model                                                        | §5, §11 — ownership inherited via `spaces.user_id`, one shared scope, policies + constraints     |
| §5.1 Authentication and account                                             | §4.1, §13 — Fortify preserved, rate limiting + honeypot                                          |
| §5.2 Dashboard cards, chart, filters, upgrade banner                        | §10 — derived counts, config-driven presets and granularity                                      |
| §5.3 Space CRUD, unique slug, success page, archive, limits                 | §4.5, §6, §9                                                                                     |
| §5.4 Respondent field configuration                                         | §4.6, §4.8, Decision 15, §7.2                                                                    |
| §5.5 Public submission, consent, success message, limits                    | §4.7, §6, §13                                                                                    |
| §5.6 Inbox, search/filter, favourite, WoL, hide, edit, delete, restore      | §4.7, §6, Decision 19                                                                            |
| §5.7 Wall of Love                                                           | §4.7, Decision 16, §9                                                                            |
| §5.8 Embeds, layouts, customisation, preview, JS + iframe, field visibility | §4.9, §4.10, Decision 18, §11                                                                    |
| §5.9 Consent and disclosure                                                 | §4.7, Decision 17                                                                                |
| §5.10 Deletion, restoration and retention                                   | Decision 19, §12                                                                                 |
| §5.11 Billing and plans                                                     | §4.2–4.4, §8, §13, §14                                                                           |
| §6 Business rules                                                           | §6                                                                                               |
| §7 Suggested data model                                                     | §4 — every entity present, including the new `testimonial_values` and `embed_field_visibility`   |
| §8 UX and design requirements                                               | Presentation layer; not a data concern beyond §4                                                 |
| §9 Technical and security requirements                                      | §11                                                                                              |
| §9.2 Private asset storage and the controlled image endpoint                | §12.1, §4.7, §11 — private disk, relative paths, per-request eligibility re-check                |
| §9.3 Response allowlists by surface                                         | §9.1 — four separate allowlists (A collection form, B Wall of Love, C embed, D owner management) |
| §9.4 Stripe operational logging                                             | Decision 20, §13                                                                                 |
| §10 Analytics definitions                                                   | §10                                                                                              |
| §11 MVP acceptance criteria                                                 | §17 (planned)                                                                                    |
| §12 Implementation sequence                                                 | §15                                                                                              |
| §13 Environment variables                                                   | §14                                                                                              |
| §14 Assumptions                                                             | §19                                                                                              |

### 20.2 Inconsistencies found and resolved

| #   | PRD text                                                                                                                                                                                   | Finding                                                                                                                                                                        | Resolution                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | §5.3 "unique, **non-guessable or collision-checked** public slug" vs. an owner-editable human-readable slug                                                                                | "Non-guessable" contradicts an owner-chosen slug                                                                                                                               | Resolved by Decision 3: the "or" is satisfied by the collision-checked branch. An immutable random `public_id` carries the unguessable role                                                                                                                                                                                                                                                                                                                     |
| 2   | v1.0 §5.5 "consent is not required to submit" vs §5.6 "hidden" vs §5.7 "visible"                                                                                                           | The PRD mixed _hidden_ (a moderation act) with _not yet approved_ (a default state)                                                                                            | **Resolved by Decision 16:** the canonical six-condition predicate — the instructor's four-part conjunction, plus the withdrawal condition and the parent-space eligibility condition. The instructor's conjunction is adopted verbatim. Note that consent remains optional _to submit_ but is required _to publish_ — these are not in conflict                                                                                                                |
| 3   | v1.0 §7 `Testimonial: … social_consent, is_favourite, is_wall_of_love, is_hidden`                                                                                                          | v1.0 modelled consent as a boolean and publication as `is_published`                                                                                                           | **Resolved by Decision 17:** consent becomes `consented_at`; `is_published` is removed                                                                                                                                                                                                                                                                                                                                                                          |
| 4   | v1.0 §7 `Testimonial: … company, avatar_url, website_url, social_urls`                                                                                                                     | Fixed columns cannot express custom fields                                                                                                                                     | **Resolved by Decision 15 and §4.8:** variable answers move to `testimonial_values`                                                                                                                                                                                                                                                                                                                                                                             |
| 5   | v1.0 §5.6 "Delete: **permanent deletion**" vs §7 "permanent testimonial deletion should remove the record"                                                                                 | The PRD assumed hard delete                                                                                                                                                    | **Resolved by Decision 19:** soft deletion with a 30-day recovery window and scheduled purge. Documented as our chosen design                                                                                                                                                                                                                                                                                                                                   |
| 6   | v1.0 §7 `Space: … status` and §5.3 archive semantics                                                                                                                                       | Archiving and deletion were both "deletion"                                                                                                                                    | **Resolved by Decision 19:** `status` (active/archived) is retained independently of `deleted_at`                                                                                                                                                                                                                                                                                                                                                               |
| 7   | v1.0 §5.8 `Embed: … display_options (JSON)`                                                                                                                                                | Fixed JSON flags cannot express per-field visibility across multiple embeds                                                                                                    | **Resolved by Decision 18:** `embed_field_visibility` pivot with a composite integrity constraint                                                                                                                                                                                                                                                                                                                                                               |
| 8   | v1.0 §5.9 "Paid" plan name and BDT 999                                                                                                                                                     | The instructor's design uses **Free** and **Pro**, and the screenshot shows $9.99/month                                                                                        | **Resolved by Decision 8:** plan renamed to Pro; pricing moved to a provisional $9.99. The exact dollar currency remains unconfirmed                                                                                                                                                                                                                                                                                                                            |
| 9   | v1.0 §9 "PostgreSQL with Prisma"                                                                                                                                                           | Direct conflict with the existing Laravel/MySQL repository                                                                                                                     | **Resolved:** the repository stack takes precedence, per the PRD's own instruction to follow the established stack                                                                                                                                                                                                                                                                                                                                              |
| 10  | v1.0 §5.9 "block new creations/submissions above the new limit"                                                                                                                            | Ambiguous about whether a downgrade blocks submissions account-wide                                                                                                            | **Resolved by §8.4:** submission blocking is **per space**, based on that space's own limit. The 140/12 worked example is normative                                                                                                                                                                                                                                                                                                                             |
| 11  | v1.0 §7 `Plan: … price` and §9 "seed the Free/Paid plan configuration"                                                                                                                     | The repo had no `plans` table at all                                                                                                                                           | Resolved by Decision 8: `plans` and `plan_stripe_prices` introduced                                                                                                                                                                                                                                                                                                                                                                                             |
| 12  | v1.0 §5.9 "Persist … period dates" vs Cashier's schema                                                                                                                                     | Cashier's table has no period columns or plan reference                                                                                                                        | Resolved by Decision 8: `plan_id`, `current_period_start`, `current_period_end` added                                                                                                                                                                                                                                                                                                                                                                           |
| 13  | v1.0 §10 "Exclude test/seed records from production analytics"                                                                                                                             | Implies a marker column the model lacks                                                                                                                                        | Resolved: factories plus environment-restricted seeders; no test rows in production, so no column is needed                                                                                                                                                                                                                                                                                                                                                     |
| 14  | v1.0 §5.7 "Provide a public Wall of Love page per space, **or** a clearly defined shareable URL"                                                                                           | Ambiguous about inclusion                                                                                                                                                      | Resolved: the page is included at `/w/{spaces.public_id}`                                                                                                                                                                                                                                                                                                                                                                                                       |
| 15  | v1.0 §5.8 "The iframe should … **receive validated configuration parameters**"                                                                                                             | Suggests the URL carries config, conflicting with the injection requirement                                                                                                    | Resolved by Decision 9: the iframe receives only the validated `public_id`; configuration loads server-side. Flagged as an interpretation                                                                                                                                                                                                                                                                                                                       |
| 16  | v1.0 §7 `Plan` and `WebhookEvent` entities                                                                                                                                                 | Both absent from the repository                                                                                                                                                | Resolved: both introduced (§4.2, §4.11)                                                                                                                                                                                                                                                                                                                                                                                                                         |
| 17  | v1.0 §7 `Testimonial: … social_consent, social_consent_at`                                                                                                                                 | The instructor's reference uses a single combined consent checkbox                                                                                                             | **Resolved by Decision 17:** the boolean pair is superseded by `consented_at` + `consent_text_version`. Note the semantics changed: consent is now a **hard gate** on public display, not an optional side-channel. Per-use consent remains a possible later additive change                                                                                                                                                                                    |
| 18  | v1.0 §7 `Space: … slug` with no `deleted_slug`                                                                                                                                             | Soft deletion releases the slug; restoration needs the original value preserved                                                                                                | **Resolved by Decision 19:** `spaces.deleted_slug` added. PRD v2.0 §5.10 describes the behaviour; §7 now names the column                                                                                                                                                                                                                                                                                                                                       |
| 19  | v1.0 §7 `EmbedFieldVisibility` had no space reference                                                                                                                                      | Cross-space field references were possible                                                                                                                                     | **Resolved by Decision 18:** `space_id` integrity column plus composite FK to `embeds (id, space_id)`. PRD v2.0 §7 updated to match                                                                                                                                                                                                                                                                                                                             |
| 20  | v1.0 §7 `Embed: … background_colour` vs the American spelling used throughout                                                                                                              | The same column appeared under two names                                                                                                                                       | **Resolved:** `background_color` used consistently; PRD v2.0 §7 corrected                                                                                                                                                                                                                                                                                                                                                                                       |
| 21  | v1.0 §17 test matrix used field type `text`                                                                                                                                                | `text` was never in the `field_type` enum                                                                                                                                      | **Resolved:** the matrix now uses `short_text` / `long_text` / `url`, matching §7.3                                                                                                                                                                                                                                                                                                                                                                             |
| 22  | v2.0 §6 rule 5 and §5.8 described the predicate in places as a four-part conjunction, and the shared scope applied the parent-Space condition at the query site                            | A caller could invoke the scope and omit Space eligibility, so a public surface could leak a testimonial from an archived or deleted Space                                     | **Resolved by Decision 16:** the canonical predicate is six conditions in all three documents, and `whereHas('space', …)` is **inside** `scopePubliclyVisible()`. PRD §6 rule 5, §9.3 Surfaces B/C, the SQL in §4.7, the instructor-alignment §3.3 block, the seed scenario and the §17 test matrix all carry the same six conditions                                                                                                                           |
| 23  | v2.0 §5.9 accepted a client-supplied hidden `consent_text_version`                                                                                                                         | A hidden form field is read and alterable by any visitor, so it is not evidence of the wording displayed                                                                       | **Resolved by Decision 17:** the disclosure version is carried in the server-generated submission token payload, validated on submission, and recorded from the token. The hidden field is display-only and non-authoritative. Historical wording is retained per version in `config/testimonials.php` and never edited or removed                                                                                                                              |
| 24  | v2.0 §5.10 / §9.2 implied images were served from storage paths                                                                                                                            | A permanently public object URL keeps serving a deleted, hidden or non-consenting testimonial's image forever                                                                  | **Resolved by §12.1:** private managed disk, relative paths only, and an application-controlled public image endpoint that re-checks testimonial, field and Space eligibility per request. Owners keep access to their own images. The limitation is stated: copies already downloaded or reposted third-party cannot be reclaimed                                                                                                                              |
| 25  | v2.0 §7 `TestimonialValue` had only single-column FKs to `testimonials` and `space_fields`                                                                                                 | An answer could reference a testimonial in one Space and a field belonging to another                                                                                          | **Resolved by §4.8:** `testimonial_values.space_id` added as an **integrity-only** column, with composite FKs to `testimonials (id, space_id)` and `space_fields (id, space_id)`, plus `UNIQUE (id, space_id)` on both parents. The single ownership chain is unchanged and no user-ownership field is duplicated                                                                                                                                               |
| 26  | v2.0 §5.4 / §5.8 and the instructor-alignment §3.1–§3.2 described name, email and testimonial text as configurable field rows, and the embed rules did not state that email is never shown | Contradicts instructor Question 4 (typed columns vs. variable answers) and Question 9 (name and text always, email never)                                                      | **Resolved:** the **mandatory core** (name, email, text) is typed columns on `testimonials`; the six **predefined variable fields** (company, avatar, website, LinkedIn, Twitter, other social) and all custom fields are answers in `testimonial_values`. PRD §5.4, §5.8, data-model §7.2 and Decision 18, and instructor-alignment §3.1–§3.2 and the Q4/Q9 rows now agree                                                                                     |
| 27  | v2.0 §9.3 and §9.1 described a single public allowlist, simultaneously allowing and prohibiting `public_id`, `consent_text_version` and `is_public_displayable`                            | A contradiction that cannot be implemented                                                                                                                                     | **Resolved:** four separate allowlists — **A** public collection form configuration (disclosure wording and protected version context, no testimonial rows), **B** public Wall of Love data (field visibility independent of per-embed selections), **C** public embed data, **D** private owner management. `public_id` is a **route parameter, never a response field**                                                                                       |
| 28  | The instructor-alignment §1 used an invented question sequence and claimed "11 of 13 topics converge"                                                                                      | The instructor's actual Q1–Q13 sequence was not reproduced, and the convergence count was unsupported                                                                          | **Resolved:** §1 now lists the actual sequence — Q1 Space ownership, Q2 slug uniqueness, Q3 field configuration, Q4 typed columns vs. variable answers, Q5 visibility, Q6 collection-graph timezone, Q7 plan and limits, Q8 per-Space count enforcement, Q9 embed field display, Q10 webhook idempotency, Q11 logging, Q12 consent, Q13 Space deletion — with no numerical convergence claim. §9 gained a Question column and every cross-reference was updated |
| 29  | v2.0 §8.4 implied the instructor's 45-deletion figure was the minimum required to comply with a downgrade                                                                                  | The figure is illustrative; 41 deletions leave 99, which is sufficient                                                                                                         | **Resolved:** the instructor's example is retained verbatim and explicitly labelled illustrative, with the minimum formula `usage − (limit − 1)` = 41 documented alongside it. The prohibition on implying 45 is mandatory is stated                                                                                                                                                                                                                            |
| 30  | v2.0 §5.10 required "explicit confirmation" for every permanent purge, and asset cleanup was described as a post-commit step without a durability guarantee                                | Asking the owner to confirm a scheduled, already-communicated purge trains click-through; and a worker failure between the commit and the file delete could lose an asset path | **Resolved by Decision 19:** the **scheduled** purge asks for no further confirmation, while an **explicit immediate** permanent deletion requires it. Restoration respects current quotas and the recovery deadline. Asset cleanup runs from a **durable cleanup task** that survives the commit, a process crash, a worker restart and a deploy. Retiring a field is a state change, so the `ON DELETE CASCADE` does not fire and historical answers survive  |

### 20.3 PRD items requiring no data model

Presentation-layer items with no schema footprint: the humorous confirmation message and optional
GIF (§5.5), the pagination or incremental loading mechanism (§5.6), the free-plan upgrade banner
(§5.2), the Customer Portal session (§5.11), accessible labels and focus states (§8), the
collection form editor UI (§5.4), and the confirmation dialogs for destructive actions (§8) — the
underlying counts for the space-deletion dialog are modelled and specified in §12.

---

_End of data model design v2.0 (reconciled)._

## Implementation update — 2026-12-03

This addendum records the implementation differences from the original reconciled design above. The current migrations and models are authoritative for the physical schema; see [ERD](ERD.md) for the current relationship overview.

- The Wall of Love migration adds `space_fields.show_on_wall` (boolean, default false). It is separate from the global public-display guard and per-embed visibility table.
- The asset cleanup migration adds independent `asset_cleanup_tasks`: bigint ID, managed relative path, unsigned attempts (default zero), indexed next-attempt timestamp, nullable indexed completion timestamp, nullable last error, and creation/update timestamps. There is no product foreign key. The retention service writes these records in the same transaction as permanent relational deletion, and the scheduled command retries pending tasks with backoff.
- The implemented private avatar format is a re-encoded PNG in `testimonial-avatars/{uuid}.png` on the local private disk, not the proposed WebP object storage path. Public and owner photo endpoints enforce their respective authorization rules. Production object storage remains unverified.
- The billing implementation uses the existing Cashier subscription and item tables, plan and historical Price mappings, and independent webhook event ledger. Only the customer and subscription identifiers needed for reconciliation are retained from incoming events. A per-owner database row lock serializes synchronization. Processed payload retention currently uses the configured 30-day default; maintenance runs every 15 minutes.
- The local Stripe gateway accepts only test-mode keys and events; a successful browser return cannot activate paid access. See [acceptance audit](acceptance-audit.md) for external verification and deployment boundaries.
