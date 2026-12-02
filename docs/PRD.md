# Product Requirements Document (PRD)

Product: Minimal Testimonial Collection SaaS
Status: Reconciled with instructor reference design — ready for implementation
Version: 2.0
Date: 2026-12-02
Supersedes: v1.0 (2026-12-01)
Companion documents: `docs/data-model.md`, `docs/instructor-alignment.md`

---

## 1. Product Overview

Build a minimal, multi-tenant SaaS that lets businesses create public testimonial collection pages,
collect testimonials without requiring submitters to register, manage submissions, and embed
selected testimonials on external websites.

The product uses a freemium model with one free tier and one paid tier (**Free** and **Pro**).
Prioritise a simple, responsive user experience and a reliable end-to-end collection flow.

**Version 2.0 changes:** expands the collection form to support custom respondent fields (including
Job Title), adopts the instructor-aligned public visibility predicate, introduces a variable
testimonial answer store, replaces hard deletion with a recoverable soft-deletion lifecycle, aligns
plan naming and reference pricing with the instructor's screenshots, and adds a dedicated Stripe
operational log channel. Security and reliability decisions retained from v1.0 are unchanged unless
explicitly superseded.

---

## 2. Goals and Non-Goals

### Goals

- Let users sign up, create and manage testimonial spaces.
- Give every space a shareable public collection URL.
- Collect testimonials and optional respondent details from unauthenticated visitors.
- Support a configurable respondent field set per space, including owner-defined custom fields.
- Provide an inbox, basic analytics, favourites, moderation and Wall of Love selection.
- Let owners create and preview embeddable testimonial widgets with per-field display controls.
- Enforce plan limits and manage paid subscriptions through Stripe.

### Non-Goals (MVP)

- Native mobile applications.
- Video/audio testimonial recording.
- Custom domains, team accounts, advanced roles or approval workflows.
- Multiple paid tiers, coupons, annual billing or invoices beyond Stripe's standard facilities.
- AI-generated summaries, sentiment analysis or automated marketing.
- Public discovery marketplace of spaces.
- Arbitrary executable content in fields or embeds (no custom HTML, JavaScript or CSS).
- Public discovery or indexing of spaces.
- Paid advertising repurposing of testimonials.

---

## 3. Users and Roles

**Space owner (authenticated):** creates spaces, configures collection pages and respondent fields,
views and manages testimonials, configures embeds and billing.

**Testimonial submitter (public/unauthenticated):** submits a testimonial through a space's public
page, optionally granting public-display consent.

**Platform administrator:** operational access for support and abuse handling; an admin console is
not required for MVP.

All owner data must be isolated by account. A user must never access another user's spaces,
testimonials, embeds or billing data.

### 3.1 Ownership model

A `Space` belongs directly to a `User` through `spaces.user_id`. Testimonials, field definitions and
embeds inherit ownership through their associated Space. Billing attaches directly to the `User`
through Laravel Cashier. There is no separate Account or Workspace model, and no duplicated
ownership columns are introduced. Tenant isolation is enforced through policies, scoped queries and
database integrity constraints.

---

## 4. Core User Journeys

1. User registers or signs in and lands on their dashboard.
2. User creates a space, configures its copy, respondent fields, rating option and theme, then saves it.
3. The app shows a success state with the public URL and copy/share action.
4. A customer opens the URL, completes the configured form and submits without logging in.
5. The owner sees the new submission in the space inbox and dashboard statistics.
6. The owner can favourite, select for Wall of Love, hide, edit, delete or restore a submission.
7. The owner configures an embed, previews it and copies the generated code.
8. The owner views plan usage and upgrades through Stripe Checkout.

---

## 5. Functional Requirements

### 5.1 Authentication and Account

- Support email/password registration, login, logout and password reset.
- Protect all dashboard routes and APIs.
- Store account identity and timestamps. Store a user timezone, defaulting to UTC.
- Normalise the account email before storage and enforce uniqueness.
- Public testimonial submission must not require an account.
- Add basic abuse protection to public forms (rate limiting and a honeypot strategy).
- Preserve Laravel Fortify's existing authentication throttling.

### 5.2 Dashboard

Display account-level summary cards:

- Total testimonials collected across all spaces.
- Total unique submitters (normalised email as the MVP uniqueness key).
- Number of active spaces.
- Current plan and usage against limits.

Include a time-series chart of testimonials collected:

- Default range: last 30 days.
- Presets: last 7 days, last 30 days, last 90 days, last 12 months, all time, and a custom date range.
- Granularity: daily, weekly or monthly, appropriate to the selected range.
- Respect the account's timezone; default to UTC if not available.
- Show a free-plan upgrade banner with a clear link to Billing. Do not show it to paid users.

### 5.3 Spaces

- List, create, edit, archive, restore and delete spaces.
- Each space has: title, subtitle, testimonial prompt/request, public slug, immutable public
  identifier, theme, rating-enabled setting, respondent field configuration, status and timestamps.
- Generate a unique, collision-checked public slug. Allow the owner to copy the public URL.
- Provide a creation success page with the public link and copy action.
- Space status: `active` or `archived`. Archived spaces reject new submissions but retain existing data.
- Enforce plan space limits when creating spaces.
- Deleting a space must require confirmation and explain that its testimonials and embeds will also be
  removed. See §5.10 for the soft-deletion lifecycle.

### 5.4 Respondent Field Configuration

The collection form is composed of a **mandatory core** plus **configurable fields**.

**Mandatory core (always present, not configurable):**

- Name (required).
- Email address (required and validated).
- Testimonial text (always required).

These three are stored as **typed columns on `testimonials`**. They are **not** configurable field
definitions — there is no field row for them, they cannot be turned off, made optional, renamed or
reordered, and they are never stored as variable answers.

**Predefined configurable fields:**

- Company name.
- Profile photo / avatar upload.
- Website URL.
- LinkedIn URL.
- X / Twitter URL.
- Other social profile URL(s).

These six are configurable field definitions. Their answers are **variable answers**, stored in
`testimonial_values` — not as columns on `testimonials`.

**Custom fields:** owners may define additional respondent fields. For the MVP, the supported custom
field types are **short text**, **long text** and **URL**. Custom fields may be relabelled and
reordered freely. Custom field answers are also stored in `testimonial_values`.

**Rating** is a separate Space setting, independent of the field system, and is stored as a typed
column on `testimonials` when enabled.

**Each field definition carries:**

- A stable `field_key` that does not change when the owner renames the label.
- A display label.
- A field type.
- A predefined/custom classification.
- A field mode: `off`, `optional` or `required` (a single mode, not two booleans that can
  contradict each other).
- A display order.
- Public-display eligibility.
- A lifecycle state where necessary (active or retired).
- Timestamps.

**Field modes:**

| Mode       | Meaning                    |
| ---------- | -------------------------- |
| `off`      | Not collected              |
| `optional` | Collected but not required |
| `required` | Collected and mandatory    |

**Public-display eligibility is a hard guard.** A field whose public-display eligibility is
disabled can never be rendered on any public surface — the Wall of Love, a widget or a public
answer list — regardless of any per-embed setting. A per-embed field switch only decides which
_eligible_ fields a given embed shows; it can never override the field-level guard. Newly added
custom fields default to not publicly displayable and must be explicitly opted in.

**Rating** remains a separate Space setting, independent of the field system.

**Owner capabilities:**

- Enable, disable, configure and reorder fields through the collection form editor.
- Preview the public form before publishing.
- Set required/optional per field.

**Validation and limits:**

- Validate email and URL formats.
- Rating, when enabled, is a required 1–5 score.
- Enforce reasonable text and upload size/type limits.
- Centrally configurable limits on custom field count, label length and answer length.
- Disabling or retiring a field must not silently destroy previously collected answers.
- Changing a field's type after submissions exist is prevented unless handled through an explicit
  migration or replacement strategy.
- Arbitrary executable code, HTML, custom JavaScript and unrestricted field types are not permitted.

**Public form must display** the space title, subtitle, prompt, configured fields and the consent
control.

### 5.5 Public Testimonial Submission

- Public route resolves a space by its slug (`/s/{slug}`).
- Show only active, non-deleted spaces.
- Allow submission without registration or login.
- Capture testimonial text, submitter name/email, configured field answers, rating (if enabled),
  consent and submission timestamp.
- Include a clearly worded, **optional, unchecked-by-default** consent checkbox (see §5.9).
- Do not imply that consent is required to submit.
- On success, show a humorous confirmation message. A GIF/meme is optional and must not block the core flow.
- Prevent duplicate accidental submissions and provide clear validation/error states.
- Enforce per-space testimonial limits. When the limit is reached, show a friendly unavailable
  message and do not accept more submissions.
- Never expose private customer information through public responses.
- The collection endpoint returns **configuration only** — the space's public display settings, the
  configured field definitions, the current disclosure wording and the protected disclosure-version
  context. It must not return any testimonial row, submitter name, email, answer, rating or
  timestamp.
- There is no generic public "list testimonials by space" endpoint. Public testimonial data is
  served only through the vetted Wall of Love (`/w/{spaces.public_id}`) and widget
  (`/widget/{embeds.public_id}`) paths, each of which applies the §6 rule 5 visibility predicate.
- Public `public_id` values are **route parameters, not response fields** — they resolve a surface
  but never appear in its payload.

### 5.6 Testimonial Inbox and Management

- Provide an inbox per space, with newest submissions first by default.
- Each row/card shows submitter name, email, testimonial text, rating (if enabled), submission date,
  and visibility/favourite/Wall of Love states.
- Support search by name/email/text and basic filters (all, hidden, favourites, Wall of Love).
- Actions:
    - **Favourite/unfavourite:** favourited testimonials appear before non-favourites in the space's
      public display/embed; preserve selected sort order within each group. Favourite status affects
      ordering only and never overrides visibility requirements.
    - **Wall of Love toggle:** include/exclude the testimonial from the Wall of Love collection.
    - **Hide/show:** hidden testimonials are excluded from all public pages and embeds but remain in the
      owner's inbox.
    - **Edit:** owner can edit testimonial text and displayed submitter details; retain an updated
      timestamp and do not alter the original consent record.
    - **Delete / Restore:** see §5.10.
- All actions must be available from the inbox.
- Add pagination or incremental loading for larger inboxes.

### 5.7 Wall of Love

- Provide a dedicated owner-facing view of testimonials marked for Wall of Love.
- Only visible testimonials marked for Wall of Love may appear publicly.
- Provide a public Wall of Love page per space at `/w/{spaces.public_id}`, using the selected theme.
- The Wall of Love displays testimonial text, name, rating (when the space enables it), and
  per-field answers for fields that are publicly displayable and enabled for the Wall of Love.
- **Wall of Love field visibility is configured independently of per-embed selections.** An embed may
  show a field the Wall of Love hides, and vice versa.
- Respondent email addresses are never shown on the Wall of Love.

### 5.8 Embeds

- Dedicated embed management page for each space, supporting multiple independently configured embeds.
- Layout options: masonry and carousel.
- Customisation controls:
    - Light/dark mode.
    - Background colour.
    - Animation on/off (respect reduced-motion preferences).
    - Basic spacing and card style presets.
    - Optional display of rating (a separate toggle, independent of field visibility).
    - Per-field display controls for predefined and custom respondent fields.
- **Always-shown content.** The respondent's **name** and the **testimonial text** are always
  displayed. They are not configurable and cannot be hidden by any embed setting.
- **Never-shown content.** The respondent's **email address** is never displayed in an embed, under
  any configuration.
- **Configurable content.** Company, profile photo, website, social profile URLs and custom field
  answers are controlled by two conditions working together:
    1. The field must be publicly displayable (`is_public_displayable = true`) — a hard guard.
    2. The field must be enabled for this embed via `embed_field_visibility` — a per-embed switch.
       A field satisfying only one of the two is not rendered.
- Show a live preview that updates as settings change, using the same rendering components as the
  published widget.
- Generate copyable embed code using a JavaScript loader and iframe-based rendering. The iframe loads
  a hosted widget URL and receives only a stable public identifier; configuration is loaded
  server-side.
- Public embed output includes only publicly eligible testimonials; favourite items appear first.
- Provide a responsive widget that works on common desktop and mobile widths.
- Validate and sanitize all embed configuration values; never allow arbitrary script injection.
- Embeds must continue to work without the owner being logged in.

### 5.9 Consent and Disclosure

- Use a single combined, optional, unchecked-by-default consent checkbox conveying:
    > "I give permission for this testimonial to be displayed publicly and shared on social media."
- A customer may submit a testimonial without granting this permission. The form must clearly
  distinguish operational form submission from optional public-display permission.
- A testimonial without valid public consent must never appear in public widgets, the Wall of Love
  or other public listings, but must remain accessible in the owner's private inbox.
- Store consent evidence as:
    - `consented_at`: nullable timestamp; null indicates consent was not granted.
    - `consent_text_version`: identifies the exact wording presented at submission time.
- The stored version must correspond to the wording actually shown to the submitter, including when a
  deployment occurs between rendering the form and submitting it.
- **The version must be bound server-side, not trusted from the client.** The disclosure version is
  recorded in the server-generated submission token issued when the form was rendered, and the
  server reads the version from that token when accepting the submission. A hidden form field alone
  is never authoritative — it can be read and altered by any visitor.
- If the token's version differs from the currently configured version (a deployment between render
  and submit), the server records the **token's** version, because that is the wording the
  submitter actually saw, and logs the discrepancy.
- A missing, expired, already-claimed or malformed submission token causes the submission to be
  rejected; there is no fallback to a client-supplied version.
- Maintain historical consent wording in version-controlled configuration. Historical versions must
  never be removed or edited — a new wording creates a new version key, and every past version stays
  resolvable so a testimonial recorded against it can be reproduced exactly.
- The owner must never be able to grant consent on the respondent's behalf or modify original
  consent evidence.
- Preserve original submission consent evidence independently of editable contact details.
- Do not silently broaden previously granted consent to additional uses such as paid advertising.
- Provide a safe, authorised process to withdraw public permission without overwriting the historical
  fact that consent was originally granted. This is a **proposed security and privacy improvement**,
  not a confirmed instructor feature, and must stay proportionate to the MVP.
- Withdrawal records `consent_withdrawn_at` and leaves `consented_at` untouched. A withdrawn
  testimonial fails the §6 rule 5 visibility predicate immediately, so it leaves every public
  surface, while remaining in the owner's inbox.
- The legal disclosure wording is centrally stored in configuration; space owners cannot modify it.

### 5.10 Deletion, Restoration and Retention

- Testimonials use **soft deletion**. A soft-deleted testimonial disappears from the normal inbox and
  all public surfaces, and no longer counts toward quotas or normal analytics. Its answers and
  associated assets remain available for authorised recovery during the retention period, and it
  cannot be exposed publicly through old asset URLs or public endpoints. Images are held on a private
  disk and served only through the controlled public image endpoint (§9.2), so a soft-deleted
  testimonial's image stops being served immediately.
- Spaces use **recoverable soft deletion** with slug release and eventual permanent purge. When a
  space is soft-deleted:
    - Public collection, Wall of Love and widgets become unavailable.
    - The space no longer counts toward the subscription limit.
    - Existing testimonial and embed relationships are preserved during the recovery period.
    - The original slug is released using a collision-safe deletion strategy, and the original slug is
      preserved separately for potential restoration.
    - An immutable `public_id` is never reused for a different Space.
- Use a configurable **30-day recovery period** as the default. This is our proposed default, not a
  confirmed instructor choice.
- Restoration must require owner authorisation, enforce current subscription quotas, resolve slug
  collisions safely, avoid restoring testimonials that had already been individually deleted, preserve
  the original consent and moderation evidence, and never automatically broaden public visibility.
  Restoration also respects the **recovery deadline** — a record whose retention window has elapsed
  and which has already been purged cannot be restored, and one past its deadline is not offered for
  restoration. A restore that would exceed the owner's current quota is refused with an explanation
  rather than creating an over-quota state, and parent Space eligibility is re-checked so nothing
  is restored into an archived or deleted Space.
- **Permanent purge happens in two situations, and they are treated differently.**
    - **Scheduled purge** after the configured retention period requires **no further manual
      confirmation**. The retention period was communicated in advance and is the owner's standing
      consent; the scheduled command runs unattended.
    - **Explicit immediate permanent deletion**, requested by the owner before the window expires,
      **requires confirmation**. A dialog states exactly what will be removed and how many records and
      assets are affected. This shortens a recovery period the owner was told would be available, so it
      must be a deliberate act.
- In both cases the purge runs through the centralised deletion service: the relational delete
  commits first, then asset cleanup proceeds from a **durable cleanup task** — a persisted queue
  entry, not an in-memory list — so it survives a database commit, a process crash, a worker restart
  or a deploy mid-job. A failed task is retried with backoff and stays pending; a permanently failing
  task is surfaced for manual attention rather than silently dropped. Because the operation is
  idempotent, a crash between the commit and the file deletion loses nothing.
- **Retiring a field must not cascade-delete historical answers.** Setting
  `space_fields.lifecycle = 'retired'` is a state change, not a row removal, so the
  `ON DELETE CASCADE` to `testimonial_values` does not fire. A field is never hard-deleted on its
  own; its answers are removed only when the owning Space is permanently purged.
- The `active`/`archived` space state is retained independently of soft deletion.

### 5.11 Billing and Plans

Implement these initial plans:

| Feature                | Free | Pro              |
| ---------------------- | ---- | ---------------- |
| Price                  | 0    | $9.99 per month* |
| Spaces                 | 3    | 25               |
| Testimonials per space | 100  | 1,000            |

- **\* Pricing assumption to confirm.** The instructor's screenshot shows $9.99/month. The exact
  dollar currency is not confirmed by the screenshots; USD is used as a provisional development
  assumption only, with 999 minor units. Keep currency, amount and billing interval configurable.
  Do not hard-code price values in UI or business logic.
- Do not enable real Checkout until the intended currency, Stripe account and Price ID have been
  verified.
- Billing page shows plan comparison, current plan, subscription status and usage.
- Upgrade action starts a Stripe Checkout Session for the paid monthly plan.
- On successful return, show a confirmation state, but treat the Stripe webhook—not the
  redirect—as the source of truth.
- Implement and verify Stripe webhooks for at least checkout completion, subscription
  creation/update/deletion and invoice payment failure/success as applicable.
- Verify webhook signatures and make webhook processing idempotent.
- Persist Stripe customer ID, subscription ID, price/plan, status and period dates.
- Handle cancelled, past-due and incomplete states clearly. Define paid access based on a valid
  active/trialing subscription; remove paid entitlements when the subscription is no longer entitled.
- Provide a manage/cancel subscription path using Stripe Customer Portal if enabled.
- Never store card numbers or CVC data in the application.
- Enforce plan limits on the server, not only in the UI. Existing data must not be deleted if a
  subscription downgrades; block new creations/submissions above the new limit and explain the
  restriction.

---

## 6. Key Business Rules

1. A free account can own at most 3 spaces; each space can collect at most 100 testimonials.
2. A Pro account can own at most 25 spaces; each space can collect at most 1,000 testimonials.
3. Count accepted submissions toward the limit, including hidden, unselected and non-consenting
   testimonials. Soft-deleted testimonials do not count and release capacity.
4. Only non-deleted spaces count toward the space limit. Archived but non-deleted spaces still count.
5. A testimonial is publicly visible only when **all** of the following hold:
    - Consent was granted (`consented_at IS NOT NULL`).
    - Consent has not been withdrawn (`consent_withdrawn_at IS NULL`).
    - The testimonial is marked for Wall of Love (`is_wall_of_love = true`).
    - The testimonial is not hidden (`is_hidden = false`).
    - The testimonial is not deleted (`deleted_at IS NULL`).
    - The parent space is eligible for public display (active, not deleted).
      This is the single canonical predicate. It is implemented once as a shared query scope that
      enforces **both** the testimonial conditions and the parent Space condition, so no public
      surface can omit either.
6. Consent to public display is a separate flag and does not automatically publish a testimonial.
   Granting consent is necessary but not sufficient — Wall of Love selection is also required.
7. Only the owner can access private submitter email addresses and management functions.
8. Favourites affect ordering, not visibility.
9. Wall of Love selection is independent of favourite status.
10. All limits and pricing must be centrally configurable.
11. Restoring a deleted space or testimonial must enforce the currently applicable subscription limits
    and must not allow quotas to be bypassed.

---

## 7. Suggested Data Model

Use relational storage. Suggested entities and key fields:

- **User:** id, name, email (normalised, unique), password/auth provider fields, timezone, created_at.
- **Plan:** id, name, slug, price_amount, currency, billing_interval, max_spaces,
  max_testimonials_per_space, stripe_price_id, is_active.
- **PlanStripePrice:** id, plan_id, stripe_price_id (unique), price_amount, currency, is_active,
  created_at. Preserves historical Stripe Price mappings.
- **Subscription:** id, user_id, plan_id, stripe customer/subscription/price IDs, stripe_status,
  current_period_start/end.
- **Space:** id, user_id, title, subtitle, prompt, slug (unique), public_id (unique), theme,
  rating_enabled, status, deleted_at, deleted_slug, created_at, updated_at.
  `deleted_slug` preserves the released slug so a soft-deleted space can be restored.
- **SpaceField:** id, space_id, field_key, label, field_type, is_predefined, mode, display_order,
  is_public_displayable, lifecycle state, timestamps.
  `mode` is a single enum (`off` | `optional` | `required`).
  `is_public_displayable` defaults to `false` for custom fields and `true` for the six
  predefined fields, so a newly added custom field is never public until explicitly opted in.
- **Testimonial:** id, space_id, name, email, email_normalized, text, rating, consented_at,
  consent_text_version, consent_withdrawn_at, is_favourite, is_wall_of_love, is_hidden,
  created_at, updated_at, deleted_at.
- **TestimonialValue:** id, testimonial_id, space_field_id, space_id, value, timestamps.
  `space_id` is an integrity-only column (not a duplicated ownership field) enabling composite
  foreign keys to `testimonials (id, space_id)` and `space_fields (id, space_id)`, so an answer can
  never reference a field belonging to another space. Unique on
  (`testimonial_id`, `space_field_id`).
- **Embed:** id, space_id, public_id (unique), name, layout, theme_mode, background_color,
  animation_enabled, spacing_preset, card_style, display_options (JSON), timestamps.
- **EmbedFieldVisibility:** id, embed_id, space_field_id, space_id, visible, timestamps.
  `space_id` is an integrity-only column enabling a composite FK to `embeds (id, space_id)`,
  so an embed can never reference a field belonging to a different space.
  A missing row is treated as `visible = false`.
- **WebhookEvent:** id, stripe_event_id (unique), type, payload (redacted), status, received_at,
  processed_at, attempts, last_error, timestamps.

Add foreign keys, indexes and uniqueness constraints (including unique space slug and unique
`embed_id` + `space_field_id` pairs). Use soft deletion for testimonials and spaces; permanent
purge after the retention window removes the record and associated uploaded assets.

---

## 8. UX and Design Requirements

- Minimal, clean SaaS interface with clear navigation: Dashboard, Spaces, Inbox, Wall of Love,
  Embeds, Billing, Account.
- Responsive desktop-first dashboard and mobile-friendly public collection form.
- Consistent empty, loading, success, validation and error states.
- Accessible labels, keyboard navigation, adequate contrast and focus states.
- Confirmation dialogs for destructive actions, including an **explicit immediate permanent
  deletion**. The **scheduled purge** that runs after the retention period is unattended and asks for
  no confirmation (§5.10).
- Use a small set of reusable components and design tokens.
- Configuration-based themes: **Minimal**, **Bold** and **Classic**, each with a distinct token set.

---

## 9. Technical and Security Requirements

If the repository already has an established stack, inspect it first and follow its conventions
rather than replacing it without reason. **This repository is Laravel 13 + Eloquent + Inertia React +
Tailwind CSS + shadcn/ui + Laravel Cashier + Laravel Fortify on MySQL 8.4 LTS.** The PostgreSQL and
Prisma suggestion in earlier drafts is superseded; the repository's own instruction to follow the
established stack takes precedence.

Additional requirements:

- Server-side authorization and ownership checks on every protected operation.
- Validate all inputs on the server; use parameterized database access.
- Rate-limit public submission and authentication endpoints.
- Escape user-provided text in rendered output; sanitize URLs and uploaded files.
- Keep secrets in environment variables; provide an `.env.example`.
- Log errors and webhook processing outcomes without logging passwords, payment details or
  unnecessary personal data.
- Use database migrations and seed the Free/Pro plan configuration.
- Include automated tests for plan enforcement, ownership isolation, public submission, moderation,
  custom field handling, deletion/restoration and Stripe webhook processing.

### 9.2 Private asset storage and controlled public image access

Uploaded images must not remain publicly retrievable through an application-controlled asset URL
after the owning testimonial becomes deleted, hidden, non-consenting or consent-withdrawn.

- Store uploaded images on a **private** managed disk. Never write a durable public object URL; store
  only a relative path.
- Serve public images through an **application-controlled image endpoint** that re-checks
  eligibility on **every request**:
    - the testimonial satisfies the §6 rule 5 public visibility predicate;
    - the answering field is publicly displayable and visible for the requesting surface;
    - the parent Space is active and not deleted.
- Return 404 when any check fails, so the endpoint does not confirm that a hidden or deleted
  testimonial exists.
- Authorised owners retain access to their own testimonial images — including hidden,
  non-consenting and soft-deleted ones — through an owner-authenticated path that does not apply the
  public eligibility checks.
- **Documented limitation:** this controls images served by this application only. It cannot retract
  an image already downloaded, cached by a browser or proxy, or reposted on a third-party platform.
  No server-side mechanism can reclaim a copy that has already left the application.

### 9.3 Response allowlists by surface

Four distinct surfaces, each with its own allowlist.

**A. Public collection form configuration.** Describes what to collect, never who submitted.
Permitted: space display settings, configured field definitions, the current disclosure wording and
the protected disclosure-version context. Not permitted: any testimonial row, submitter name, email,
answer, rating or timestamp.

**B. Public Wall of Love testimonial data.** Only for testimonials satisfying the §6 rule 5
predicate. Permitted: testimonial text, name, rating (when the space enables it), and per-field
answers for fields that are publicly displayable and enabled for the Wall of Love. **Wall of Love
field visibility is independent of per-embed selections** — the two surfaces are configured
separately. Not permitted: email, ownership identifiers, consent evidence, moderation flags.

**C. Public embed testimonial data.** Only for testimonials satisfying the §6 rule 5 predicate.
Permitted: testimonial text and name (always), rating (only when the embed's separate
`show_rating` toggle is on), and per-field answers for fields that are publicly displayable and
enabled for this embed. Not permitted: email — never, under any configuration — nor ownership
identifiers, consent evidence or moderation flags.

**D. Private owner-facing management data.** The only surface that may return private fields:
email, submission timestamps, moderation state, consent evidence, soft-deleted records within the
recovery window, and the owner's own private images. Never another account's data.

Public `public_id` values are **route parameters, not response fields** — they resolve a surface but
never appear in its payload.

### 9.4 Stripe operational logging

In addition to the `webhook_events` ledger, define a dedicated Laravel log channel for Stripe
operations. Record:

- Stripe event ID.
- Event type.
- Processing attempt.
- Outcome.
- Sanitised error category where relevant.

Use configurable log rotation and retention. Never log raw payment credentials, customer email
addresses, signing secrets, API keys or unnecessary personal data. The `webhook_events` table
remains the durable event-processing ledger; the dedicated log channel is for operational
troubleshooting.

---

## 10. Analytics Definitions

- **Total testimonials:** accepted, non-deleted submissions across all account spaces, including
  hidden, unselected and non-consenting testimonials. Soft-deleted testimonials and deleted spaces
  are excluded.
- **Unique submitters:** distinct normalised email addresses across all account spaces.
- **Daily count:** accepted submissions grouped by the account timezone.
- Date filters apply consistently to cards and chart where relevant.
- Exclude test/seed records from production analytics.

---

## 11. MVP Acceptance Criteria

The MVP is complete when:

- A user can register, log in and securely access their own dashboard.
- A user can create a space within plan limits and obtain a working public URL.
- A logged-out visitor can submit a valid testimonial using the configured fields, including custom
  fields.
- Submission confirmation is shown and the testimonial appears in the correct inbox.
- The owner can favourite, mark for Wall of Love, hide/show, edit, delete and restore testimonials.
- Hidden, unselected, non-consenting, consent-withdrawn and deleted testimonials never appear on
  public pages or embeds.
- The recorded consent version is the wording actually shown to the submitter, taken from the
  server-generated submission token rather than a client-supplied field, and remains resolvable to
  its exact historical wording.
- Public images are served only through an application-controlled endpoint that re-checks testimonial
  eligibility, field eligibility and parent Space eligibility at request time.
- The scheduled purge after the retention period runs unattended with no further confirmation, while
  an explicit immediate permanent deletion requires confirmation. Asset cleanup runs from a durable
  task that survives a worker failure, and retiring a field leaves its historical answers intact.
- Dashboard cards and date-filtered chart reflect stored submissions accurately.
- An owner can configure an embed, including per-field visibility, preview it and copy working code
  for an external page.
- Free and Pro limits are enforced server-side, including the downgraded per-space behaviour.
- Stripe Checkout and signed webhooks correctly update subscription entitlements, including
  failure/cancellation paths.
- Data belonging to one account cannot be accessed or modified by another account.
- Core flows work on current desktop and mobile browsers.

---

## 12. Implementation Sequence

1. **Foundation:** inspect repository, set up database/schema/migrations, authentication, account
   isolation and plan configuration.
2. **Spaces and public collection:** space CRUD, respondent field configuration (predefined and
   custom), theme configuration, public page, submission validation and success state.
3. **Inbox and moderation:** listing, search/filter, favourite, Wall of Love, hide, edit, delete and
   restore.
4. **Dashboard:** metrics, date filters and chart.
5. **Embeds:** configuration, per-field visibility, live preview, hosted widget endpoint and copyable
   snippet.
6. **Billing:** Stripe Checkout, webhook handling and operational logging, subscription status,
   Customer Portal and server-side limits.
7. **Hardening:** accessibility, responsive QA, rate limiting, automated tests, error handling,
   retention/purge scheduling and deployment documentation.

---

## 13. Environment Variables and External Setup

Document and provide placeholders for:

- Database connection string.
- Authentication secret and allowed application URL.
- Stripe secret key, publishable key, webhook signing secret and paid Price ID.
- Object storage credentials and public asset base URL.
- CAPTCHA credentials, if selected.
- Stripe log channel configuration and retention.

Provide setup instructions for local development, migrations, seed data, Stripe webhook
forwarding/testing and production deployment.

---

## 14. Assumptions and Open Decisions

Use these defaults unless the product owner changes them:

- Pro plan is $9.99/month — the instructor's reference price, read from their screenshot. USD is a
  provisional development assumption only, because the screenshot does not establish the exact dollar
  currency; currency and interval remain configurable.
- Rating is a required 1–5 score when enabled.
- Testimonial text is always required.
- Public-display and social-sharing consent is optional, unchecked by default, and stored separately.
- The public Wall of Love page is included in the MVP.
- The public form does not expose submitter email on any public surface.
- A unique normalised email is the basis for unique-submitter analytics; it is not a verified identity.
- Profile photo upload is optional and stored using managed object storage.
- The application timezone defaults to UTC until the user configures one.
- The 30-day soft-deletion recovery window is our proposed default, not a confirmed instructor choice.
- The consent-withdrawal process is a proposed security and privacy improvement, not a confirmed
  instructor feature.
- Before launch, confirm the pricing currency/interval, payment account and supported Stripe payment
  methods for the target market.

---

_End of PRD v2.0._
