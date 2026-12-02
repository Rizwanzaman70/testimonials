# Instructor Alignment — Reference Design Comparison

**Status:** Documentation reconciliation only. This document records decisions, comparisons and remaining assumptions. It is **not** evidence that any feature has been implemented, migrated, seeded or tested.

**Version:** 1.0

**Companion documents:**

- `docs/PRD.md` — v2.0 (reconciled product requirements)
- `docs/data-model.md` — v2.0 (reconciled data model specification)

> **Scope note.** Every test named in these documents is a _planned acceptance test_, not a test that has been run or passed. Every table, column and field named here is a _design_, not an existing migration. Where this document compares the instructor's reference design with ours, the instructor's side is reconstructed from the instructor's interview screenshots and briefing — not from instructor-authored code we have read. Where the instructor's final answer was not visible to us, this document says so explicitly rather than asserting a selection.

---

## 1. The instructor's 13-question comparison

The instructor ran a 13-question data-model interview. The table below uses the **actual instructor
question sequence** and, for each question, separates four things that are easy to conflate:

- **Instructor requirement** — what the instructor's question asks for.
- **Visible recommendation** — an option Claude presented and that was visible in the reference.
  This is _not_ the same as the instructor having selected it.
- **Unconfirmed selection** — where the instructor's final answer was not visible to us.
- **Our proposal** — our own design choice, where we went beyond or diverged from the reference.

| #   | Instructor question                                                      | Instructor requirement                                                                                                    | Visible recommendation                                                         | Our position                                                                                                                                                                              | Status                          |
| --- | ------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------- |
| Q1  | What does a Space belong to?                                             | A Space has a single owner; no team or workspace layer.                                                                   | A Space belongs to a User directly.                                            | `spaces.user_id`. Single ownership chain: user → spaces → children.                                                                                                                       | **Aligned**                     |
| Q2  | Is a Space's slug globally unique, or unique per user?                   | The slug's uniqueness scope must be decided.                                                                              | Globally unique.                                                               | Globally unique `spaces.slug`, plus an immutable random `spaces.public_id` for external embeds.                                                                                           | **Aligned**                     |
| Q3  | How is a Space's field configuration stored?                             | Field configuration is per-space and owner-configurable, including custom fields such as Job Title.                       | A normalised configuration table.                                              | `space_fields` rows with `field_key`, `label`, `field_type`, `is_predefined`, `mode`, `display_order`, `is_public_displayable`, `lifecycle`.                                              | **Adopted**                     |
| Q4  | Which fields live on testimonials, and which live in testimonial_values? | The split between typed columns and variable answers must be decided.                                                     | A hybrid: mandatory core as columns, variable answers in a child table.        | **Core (name, email, text) as typed columns — not field rows. All variable answers (company, avatar, website, social, custom) in `testimonial_values`.**                                  | **Adopted**                     |
| Q5  | How do we model testimonial visibility?                                  | Visibility is a conjunction of conditions, not one flag.                                                                  | Consent **and** Wall of Love selection **and** not hidden **and** not deleted. | Four-part predicate plus `consent_withdrawn_at IS NULL` and parent-Space eligibility, all enforced in one shared scope.                                                                   | **Adopted, extended**           |
| Q6  | Whose day does the collection graph group by?                            | The analytics grouping timezone must be attributed to a specific party.                                                   | The **account owner's** timezone.                                              | `users.timezone` (IANA name), defaulting to UTC. Bucketing on the account owner's local calendar days.                                                                                    | **Aligned**                     |
| Q7  | How is a user's plan and its limits represented?                         | Plan tiers and their quotas are centrally configured.                                                                     | A `plans` table with per-space and per-space-testimonial limits.               | `plans` + `plan_stripe_prices`, with Free/Pro naming and $9.99/month (the instructor's reference price) in provisional USD.                                                               | **Adopted, renamed**            |
| Q8  | How is the per-Space testimonial count enforced?                         | The limit is per Space, not per account.                                                                                  | Block new submissions when the limit is reached; never delete data to comply.  | Transaction-safe enforcement with `lockForUpdate()`; per-space blocking after downgrade; nothing auto-deleted.                                                                            | **Adopted, extended**           |
| Q9  | How does the embed decide which fields to show?                          | **Respondent name and testimonial text are always shown; email is never shown.** Other fields are configurable per embed. | A per-embed field configuration.                                               | `embed_field_visibility` pivot, default-deny, combined with the `is_public_displayable` hard guard. Name and text always shown; email never shown.                                        | **Adopted**                     |
| Q10 | How are Stripe webhooks made idempotent?                                 | The same Stripe event must not be applied twice.                                                                          | A webhook ledger keyed on the Stripe event ID.                                 | Full ledger with a unique `stripe_event_id`, atomic claims, per-subscription advisory locking, out-of-order protection.                                                                   | **Retained (ours)**             |
| Q11 | How do we satisfy the logging requirement?                               | Stripe activity must be traceable.                                                                                        | A dedicated log channel.                                                       | A dedicated `stripe` log channel, with the `webhook_events` table remaining the durable ledger. No PII logged.                                                                            | **Adopted**                     |
| Q12 | How is consent recorded?                                                 | Consent is captured at submission and preserved.                                                                          | A consent timestamp plus the disclosure wording version.                       | Combined consent: `consented_at` + `consent_text_version`, with the version **bound to the server-generated submission token**. Withdrawal via `consent_withdrawn_at` — **our proposal**. | **Adopted, extended**           |
| Q13 | What happens when a Space is deleted?                                    | The deletion semantics for a Space and its content must be decided.                                                       | Not visible to us.                                                             | **Soft deletion with a 30-day recovery window — our proposal**, not a confirmed instructor selection.                                                                                     | **Unconfirmed — see §9, row 1** |

### 1.1 How to read this table

- **Aligned** — the instructor's requirement and our design coincide.
- **Adopted** — we implemented the instructor's requirement, in the form the reference showed.
- **Adopted, extended** — we implemented it and added a safeguard beyond the reference. Each
  extension is labelled in §3 and §8.
- **Retained (ours)** — our design was already stronger than the reference on this point and was kept.
- **Unconfirmed** — the instructor's final selection was **not visible to us**. We did not infer it,
  and we did not claim the instructor chose an option they may not have chosen. Where we made a
  choice anyway, it is labelled as **our proposal**.

We make no numerical claim about how many questions "converge", because such a count depends on
how finely the questions are split and would overstate what the visible material supports. Two
questions have an explicitly unconfirmed instructor selection — **Q12 (consent granularity)** and
**Q13 (Space deletion)** — and both are recorded in §9.

---

## 2. Original design decisions

Our v1.0 data model (the pre-reconciliation design) made these decisions. They are retained here so the delta is auditable.

| #   | Original decision (v1.0)                                                                                                   | Status after reconciliation                                                                                                                                                                                             |
| --- | -------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Single ownership chain: `spaces.user_id` → children inherit ownership. No Account/Workspace model.                         | Retained unchanged                                                                                                                                                                                                      |
| 2   | Space identity: `slug` (editable, globally unique) + `public_id` (immutable, random)                                       | Retained unchanged                                                                                                                                                                                                      |
| 3   | Hybrid answer storage: fixed nullable core columns + `space_fields` + `social_profiles` JSON                               | **Superseded** — core columns kept, variable answers moved to `testimonial_values`                                                                                                                                      |
| 4   | Publication: a single `is_published` boolean, default `false`                                                              | **Superseded** — replaced by the canonical six-condition testimonial predicate (§3.3)                                                                                                                                   |
| 5   | Consent: `social_consent` / `social_consent_at` / `consent_disclosure_version`, social consent does not block publication  | **Superseded** — a single combined `consented_at` + `consent_text_version` replaces the boolean pair. Note the semantics changed: consent is now a **hard gate** on public display (§3.3), not an optional side-channel |
| 6   | Disclosure wording in `config/testimonials.php`, versioned centrally, not owner-editable                                   | Retained unchanged, extended to `consent_text_version`                                                                                                                                                                  |
| 7   | Plans table, `plan_stripe_prices` historical Price mapping, derived entitlement from verified subscription rows            | Retained unchanged                                                                                                                                                                                                      |
| 8   | Embeds: typed columns + `display_options` JSON, server-side config, per-field control originally represented as JSON flags | **Extended** — JSON flags superseded by `embed_field_visibility`                                                                                                                                                        |
| 9   | Themes: config-driven tokens, `spaces.theme` VARCHAR, three predefined themes, graceful fallback                           | Retained unchanged                                                                                                                                                                                                      |
| 10  | Analytics: on-demand derivation, no counter table, timezone-correct bucketing, configurable limits                         | Retained unchanged                                                                                                                                                                                                      |
| 11  | Rate limiting, honeypot, cache-claimed submission tokens                                                                   | Retained unchanged                                                                                                                                                                                                      |
| 12  | Hard deletion of spaces and testimonials, no `deleted_at`                                                                  | **Superseded** — soft deletion with 30-day recovery                                                                                                                                                                     |
| 13  | Email normalisation (`email` + `email_normalized`), owner-editable with protected fields                                   | Retained unchanged                                                                                                                                                                                                      |
| 14  | Stripe webhook ledger with idempotency, redacted payloads, 90-day pruning                                                  | Retained, extended with advisory locking and a dedicated log channel                                                                                                                                                    |

---

## 3. Revised decisions

These are the decisions that changed as a result of the reconciliation.

### 3.1 Custom respondent fields (MVP expansion)

- `space_fields` becomes a first-class configuration table with: `field_key` (stable), `label` (owner-editable), `field_type`, `is_predefined`, `mode`, `display_order`, `is_public_displayable`, `lifecycle`.
- `mode` is a **single** enum (`off` / `optional` / `required`) that replaces the original pair of `enabled` + `required` booleans, which could contradict one another.
- Custom fields added to the MVP scope, with **Job Title** as the canonical worked example.
- **Name, email and testimonial text are mandatory typed columns on `testimonials`. They are not
  `space_fields` rows and are never configurable.** They cannot be turned off, made optional, renamed
  or reordered — they are always collected, always stored as columns, and always required.
- The **six predefined variable fields** — which _are_ `space_fields` rows carrying
  `is_predefined = true` — are: `company`, `avatar`, `website`, `linkedin`, `twitter` and
  `other_social`. Their labels and modes remain owner-configurable, and they cannot be deleted while
  in use.
- `rating` is a separate `spaces` setting (`spaces.rating_enabled`), not a field row.

### 3.2 Testimonial answer storage (`testimonial_values`)

- **Typed columns on `testimonials`:** `name`, `email` (plus the derived `email_normalized`) and
  `text` — the mandatory core. `rating` is also a typed column, present only when
  `spaces.rating_enabled`.
- **Everything else is a variable answer stored in `testimonial_values`:** company, avatar, website,
  LinkedIn, Twitter, other social profiles, and all custom fields. One row per (testimonial, field)
  answer, carrying the answer value, the field it answers, and the field type it was captured as.
- **No variable answer is stored in both places.** There is no `company` column, no `avatar_path`
  column and no social-URL column on `testimonials` — those answers exist only as
  `testimonial_values` rows. This is the point of the hybrid model: the mandatory core stays
  queryable as real columns, while the variable set scales without schema changes.
- `testimonial_values` carries an integrity-only `space_id` column, with composite foreign keys to
  `testimonials (id, space_id)` and `space_fields (id, space_id)`, so an answer can never reference
  a field belonging to another space. This mirrors `embed_field_visibility` and does not duplicate
  any ownership field — the single ownership chain is unchanged.

### 3.3 Public visibility predicate

Replaces `is_published`. A testimonial is publicly visible only when **all** of the following hold:

```
consented_at IS NOT NULL
AND consent_withdrawn_at IS NULL
AND is_wall_of_love = true
AND is_hidden = false
AND deleted_at IS NULL
AND parent space is eligible for public display (status = 'active' AND deleted_at IS NULL)
```

The `consent_withdrawn_at` condition is **our extension** of the instructor's four-part conjunction,
not part of the instructor's stated model. The parent Space condition is also ours. Both are
implemented inside the single shared scope, so a public surface cannot omit either.

This keeps owner curation (selecting for the Wall of Love) as one deliberate action, while the hard consent gate cannot be bypassed by curation alone. A Wall-of-Love-selected testimonial that lacks consent remains private.

### 3.4 Plans, pricing and quota enforcement

- Tiers renamed **Free** and **Pro** (from "Free" and "Paid").
- Pro price recorded as **$9.99 per month USD, provisional**. $9.99/month is the **instructor's reference price**, read from their screenshot. The **currency is our assumption** — the screenshot does not establish the exact dollar currency — so USD remains provisional.
- Quotas: Free = 3 spaces / 100 testimonials per space; Pro = 25 spaces / 1,000 testimonials per space.
- Quota enforcement is **per space** and **blocking**: after a downgrade, a space that is already over its new limit rejects new submissions until the owner brings it back under the limit. Nothing is ever auto-deleted on downgrade.
- The normative worked example is retained: a Pro user with spaces holding 140 and 12 testimonials
  downgrades to Free (limit 100 per space). The 140 space is blocked; the 12 space keeps working.
  The instructor's illustrative figure deletes **45**, leaving 95. That is **not** the minimum —
  deleting **41** leaves 99 and is sufficient, so the space becomes writable as soon as its usage
  falls to 99 or lower. The documentation must not imply that 45 deletions are mandatory.

### 3.5 Embed field visibility

- `embed_field_visibility` is a normalised pivot between embeds and `space_fields`, with `visible` defaulting to `false`.
- A **missing row means not visible** — the system is default-deny.
- The pivot carries `space_id` as an **integrity-only** column so a composite FK can guarantee an embed can never reference a field belonging to a different space.

### 3.6 Consent model

- `consented_at` (nullable timestamp) records when consent was granted at submission.
- `consent_text_version` records the exact disclosure wording the respondent saw.
- The v1.0 pair `social_consent` / `social_consent_at` is **superseded**. The instructor's reference
  design uses a single combined checkbox ("displayed publicly and shared on social media"), so one
  `consented_at` timestamp carries the consent signal. Social sharing is not separately gated,
  because the combined wording covers both uses together.
    - **Trade-off accepted:** a respondent cannot grant public-display permission while withholding
      social sharing. This is the instructor-aligned behaviour and is deliberately _not_ the more
      granular v1.0 model. If per-use consent is wanted later, it is an additive change
      (`social_consent_at` nullable column), not a rewrite.
- Withdrawal of consent is a **proposal of ours**, not a confirmed instructor feature. It is modelled but explicitly labelled as such.

### 3.7 Soft deletion, restoration and retention

- `deleted_at` on spaces and testimonials, plus `deleted_slug` to preserve a deleted space's slug for restoration.
- On deletion of a space: its slug is released (`slug` → `null`) and preserved in `deleted_slug`; existing embeds break only in the sense that they no longer resolve to a live space — their `public_id` is never reassigned.
- Restoration window: **30 days** (configurable). Scheduled purge removes rows after the window.
- Soft-deleted rows are excluded from quota usage counts and from all public surfaces.
- **Two kinds of permanent deletion, treated differently.** A _scheduled purge_ after the retention window
  asks for no further manual confirmation — the retention period is the owner's informed standing
  consent and the command runs unattended. An _explicit immediate permanent deletion_, requested
  before the window expires, **requires confirmation**, stating exactly what will be removed and
  how many records and assets are affected.
- **Restoration respects current quotas and the recovery deadline.** A restore that would exceed
  the owner's current limit is refused rather than silently creating an over-quota state, parent
  Space eligibility is re-checked, and a record whose recovery deadline has elapsed is not offered
  for restoration.
- **Durable asset cleanup.** The relational delete commits first; every tracked asset path is then
  recorded in a **durable cleanup task** — a persisted queue entry, not an in-memory list — so it
  survives a database commit, a process crash, a worker restart or a deploy mid-job. A failed task
  is retried with backoff and stays pending; a permanently failing task is surfaced for manual
  attention rather than silently dropped. The operation is idempotent, so a crash between the
  commit and the file deletion loses nothing.
- **Retiring a field does not cascade-delete historical answers.** `space_fields.lifecycle =
  'retired'` is a state change, so the `ON DELETE CASCADE` to `testimonial_values` does not fire. A
  field is never hard-deleted on its own; its answers are removed only when the owning Space is
  permanently purged.

_All of the above is **our proposal** — the instructor's final selection on Space deletion semantics
was not visible to us (see §9, row 1)._

### 3.8 Stripe operational logging

- A dedicated `stripe` log channel, separate from the application log, so Stripe lifecycle events can be filtered and retained independently.

### 3.9 Webhook idempotency

- Retained and extended. Ledger table `webhook_events` with a unique `stripe_event_id`, atomic claims, per-subscription advisory locking so that two _different_ events affecting the _same_ subscription cannot interleave, and out-of-order protection by retrieving authoritative state from Stripe rather than inferring it.

---

## 4. Features added

Features that did not exist in our v1.0 design and were introduced by the reconciliation.

| Feature                                                                          | Where it lives                         | Why                                                                                                                            |
| -------------------------------------------------------------------------------- | -------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| Owner-configurable custom respondent fields                                      | `space_fields`                         | Instructor requirement; broadens the MVP                                                                                       |
| Per-field collection modes (`off`/`optional`/`required`)                         | `space_fields.mode`                    | Replaces contradictory booleans                                                                                                |
| Per-field public display control                                                 | `space_fields.is_public_displayable`   | Prevents accidental exposure of sensitive custom data (e.g. Job Title)                                                         |
| Normalised variable-answer storage                                               | `testimonial_values`                   | Scales beyond a fixed set of columns                                                                                           |
| Per-embed, per-field visibility                                                  | `embed_field_visibility`               | Embed-specific field control                                                                                                   |
| Combined consent timestamps                                                      | `consented_at`, `consent_text_version` | Hard consent gate for public display                                                                                           |
| Consent withdrawal                                                               | `consent_withdrawn_at` + cascade       | **Our proposal**, not a confirmed instructor feature                                                                           |
| Soft deletion with 30-day recovery                                               | `deleted_at`, `deleted_slug`           | **Our proposal**; replaces hard deletion                                                                                       |
| Slug release and preservation on delete                                          | `spaces.deleted_slug`                  | Allows restoration without slug squatting                                                                                      |
| Scheduled purge of expired soft-deleted rows                                     | Scheduled command                      | Bounded data retention                                                                                                         |
| Scheduled purge asks no confirmation; explicit immediate permanent deletion does | Deletion service                       | The retention period is standing consent; an early permanent delete shortens a promised recovery window and must be deliberate |
| Durable asset cleanup tasks                                                      | Cleanup service                        | A failed file delete must not be lost when the worker or the process dies                                                      |
| Retirement of a field preserves its historical answers                           | `space_fields.lifecycle`               | `ON DELETE CASCADE` must not fire on a state change                                                                            |
| Dedicated Stripe log channel                                                     | `config/logging.php`                   | Operational separation                                                                                                         |
| Composite FK for embed field integrity                                           | `embed_field_visibility.space_id`      | Prevents cross-space field leakage                                                                                             |
| Composite FK for variable-answer integrity                                       | `testimonial_values.space_id`          | Prevents an answer pointing at a field in a different Space                                                                    |
| Plan Stripe price history preservation                                           | `plan_stripe_prices`                   | Price changes must not orphan history                                                                                          |
| Four separate response allowlists                                                | Surface-specific serializers           | A single public allowlist cannot serve the collection form, Wall of Love, embeds and owner management                          |
| Private storage with a controlled image endpoint                                 | Private disk + image controller        | A permanent public object URL keeps serving a deleted or hidden testimonial's image                                            |
| Server-bound consent version                                                     | Submission token payload               | A client-supplied hidden field is not evidence of what was actually displayed                                                  |

---

## 5. Features retained

Our design decisions that survived the reconciliation unchanged, and the instructor's reference design did not conflict with:

1. **Single ownership chain** — `spaces.user_id`, no Account/Workspace entity.
2. **Dual space identifiers** — editable globally-unique `slug` + immutable random `public_id`; slug changes never break embeds.
3. **Public URL strategy** — `/s/{slug}` collection, `/w/{public_id}` wall of love, `/widget/{public_id}` widget, `/embed.js` loader.
4. **Config-driven themes** — `spaces.theme` VARCHAR, no themes table, graceful fallback to Minimal.
5. **Server-side widget configuration** — the snippet carries only the embed `public_id`; configuration is fetched from the database; no query-parameter overrides.
6. **Central disclosure wording** — owners may customise title/subtitle/prompt but never the legal wording.
7. **Derived entitlement** — access is derived from verified Stripe subscription rows rather than a cached boolean.
8. **Historical Price mapping** — `plan_stripe_prices` retains Price → plan mappings across price changes; unknown Price IDs grant no entitlement.
9. **On-demand analytics** — no counter table; counts derived with correct timezone bucketing.
10. **Timezone-correct analytics boundaries** — UTC storage, local-midnight → UTC conversion, inclusive start / exclusive end, zero-filled buckets.
11. **Rate limiting and honeypot** — per-IP and per-IP+email limits, HMAC-keyed identifiers, server-side validation.
12. **Cache-claimed submission tokens** — atomic single-use tokens bound to a space, with a configurable expiry.
13. **Email normalisation** — `email_normalized` alongside the preserved original email.
14. **Webhook ledger** — unique event ID, redacted payloads, 90-day pruning of resolved payloads, unresolved events preserved.
15. **Asset path discipline** — server-generated relative paths, replaced avatars deleted via a cleanup service with retries.
16. **Fortify throttling preserved** — the platform's existing auth throttling is not duplicated.
17. **Referral/name-slug generation is server-controlled** — suggested alternatives are produced without exposing owner information.

---

## 6. Features superseded

| Superseded v1.0 feature                             | Replacement                                             | Reason                                                                                                                                                                                                                                                         |
| --------------------------------------------------- | ------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `is_published` boolean                              | The canonical six-condition testimonial predicate       | A single flag cannot express the interaction between consent, curation, hiding and deletion                                                                                                                                                                    |
| `enabled` + `required` boolean pair on fields       | Single `mode` enum                                      | The pair could contradict; a three-state enum cannot                                                                                                                                                                                                           |
| `social_consent` / `social_consent_at` boolean pair | Single combined `consented_at` + `consent_text_version` | The instructor's reference uses one combined checkbox. Consent becomes a hard gate on public display                                                                                                                                                           |
| Free-form custom answers in columns/JSON            | `testimonial_values`                                    | Fixed columns do not scale to arbitrary owner-defined fields                                                                                                                                                                                                   |
| Per-field embed flags in `display_options` JSON     | `embed_field_visibility` pivot                          | JSON flags cannot be foreign-keyed or queried reliably                                                                                                                                                                                                         |
| Hard deletion of spaces and testimonials            | Soft deletion with 30-day recovery                      | **Our proposal**; preserves recoverability and audit trail                                                                                                                                                                                                     |
| "Paid" plan name                                    | "Pro"                                                   | Naming alignment                                                                                                                                                                                                                                               |
| BDT 999 (minor units 99,900) pricing assumption     | USD $9.99 (minor units 999), provisional                | The instructor's reference figure replaces the earlier pricing assumption. The v1.0 BDT conversion was arithmetically correct for BDT; what was superseded is the **pricing assumption**, not the arithmetic. The exact dollar currency remains **unverified** |
| PostgreSQL / Prisma stack suggestion in PRD v1.0    | Laravel 13 / Eloquent / MySQL 8.4 LTS                   | The actual dev database and the existing repository are MySQL + Laravel                                                                                                                                                                                        |
| Deleting content automatically on downgrade         | Blocking new submissions in over-limit spaces           | Data loss on billing events is unacceptable                                                                                                                                                                                                                    |

---

## 7. Architecture differences intentionally retained

These are places where our design knowingly differs from the instructor's reference architecture. Each is a deliberate choice, not an oversight.

| #   | Difference                                                 | Our approach                                                                                                                                        | Rationale                                                                                                                                                                                                |
| --- | ---------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | **Normalised answers vs. JSON answers**                    | `testimonial_values` rows                                                                                                                           | FK integrity, queryable per-field data, referential cascade on field retirement, no JSON extraction in MySQL for filtering                                                                               |
| 2   | **Derived analytics vs. pre-aggregated counters**          | On-demand aggregation                                                                                                                               | Avoids dual-write drift; dataset sizes are well within MySQL's comfort zone for indexed queries                                                                                                          |
| 3   | **Config-driven themes vs. a themes table**                | `spaces.theme` + config token sets                                                                                                                  | Themes are code-defined, not user-defined; a table would imply owner-defined themes that we do not support                                                                                               |
| 4   | **Soft deletion vs. hard deletion**                        | `deleted_at` + scheduled purge                                                                                                                      | Reversibility and auditability; the instructor's final selection here was not visible to us                                                                                                              |
| 5   | **Webhook ledger with advisory locking vs. simple dedupe** | Full ledger with per-subscription locks                                                                                                             | Handles different events touching the same subscription concurrently, which a unique-event-id check alone does not                                                                                       |
| 6   | **Composite FK on embed field visibility**                 | `space_id` carried on the pivot                                                                                                                     | Database-level guarantee against cross-space field references                                                                                                                                            |
| 7   | **Composite FK on testimonial values**                     | `testimonial_values.space_id` carried as an integrity column, with composite FKs to `testimonials (id, space_id)` and `space_fields (id, space_id)` | Same principle as #6; database-level guarantee that an answer never references another space's field. Does not duplicate any ownership field — the single ownership chain is unchanged                   |
| 8   | **Four distinct response allowlists**                      | Collection form configuration / Wall of Love data / embed data / owner management data                                                              | Separates "what the form looks like" from "what the public sees" from "what the owner sees"; prevents a generic public listing endpoint leaking records, and keeps private fields out of public payloads |
| 9   | **Private storage with a controlled image endpoint**       | Images on a private disk, served through an endpoint that re-checks testimonial, field and Space eligibility per request                            | A permanent public object URL would keep serving a deleted or hidden testimonial's image; this stops it immediately                                                                                      |
| 10  | **Server-bound consent version**                           | The disclosure version is bound to the server-generated submission token, not read from a client hidden field                                       | A client-supplied hidden field is trivially editable, so it cannot be the authoritative record of what wording was shown                                                                                 |
| 11  | **Rate limiting keyed by HMAC**                            | HMAC-SHA256 keyed identifiers                                                                                                                       | Raw IPs/emails never used as cache keys or logs                                                                                                                                                          |
| 12  | **Submission tokens in the cache, not the DB**             | Cache-claimed tokens                                                                                                                                | No new table; documented as non-durable by design                                                                                                                                                        |
| 13  | **Entitlement derived from Stripe rows**                   | No `users.is_paid` cache column                                                                                                                     | Avoids a stale flag; Stripe is the source of truth                                                                                                                                                       |
| 14  | **Central disclosure wording in config**                   | `config/testimonials.php`                                                                                                                           | Owners cannot alter legal wording; no admin UI in MVP                                                                                                                                                    |
| 15  | **MySQL 8.4 + Eloquent over PostgreSQL/Prisma**            | Laravel-native                                                                                                                                      | Matches the existing repository and dev database                                                                                                                                                         |

---

## 8. Recommended safeguards beyond the instructor's reference

These are additions we recommend on top of the reference design. They are **our recommendations**, not confirmed instructor decisions.

| #   | Safeguard                                                                                   | Purpose                                                                                     |
| --- | ------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------- |
| 1   | Default-deny on missing `embed_field_visibility` rows                                       | A newly added field must never leak into an existing embed by omission                      |
| 2   | `is_public_displayable` defaults to `false` for all custom fields                           | Prevents a newly added "Job Title"-style field from being exposed until explicitly opted in |
| 3   | Collection endpoint returns **configuration only**, never testimonial rows                  | Eliminates a whole class of accidental data exposure                                        |
| 4   | No generic public "list testimonials by space" endpoint                                     | Public reads go only through the vetted wall-of-love / widget paths                         |
| 5   | Public predicate implemented as a single shared Eloquent scope                              | Prevents two code paths drifting and leaking soft-deleted or non-consenting rows            |
| 6   | Consent gate is independent of curation                                                     | A Wall-of-Love selection can never publish a non-consenting testimonial                     |
| 7   | Quota check runs inside a transaction with `lockForUpdate()` on the parent space row        | Prevents concurrent submissions both passing the limit                                      |
| 8   | Soft-deleted rows excluded from quota counts; restoration re-checked against current quotas | Restoring cannot push a space back into violation without notice                            |
| 9   | Entitlement derived from verified Stripe rows only                                          | An unknown or revoked Price ID grants nothing                                               |
| 10  | Unknown Stripe Price IDs grant no entitlement and are logged without PII                    | Prevents accidental entitlement from misconfigured prices                                   |
| 11  | Webhook payloads redacted before storage; secrets never persisted                           | Minimises blast radius of a ledger leak                                                     |
| 12  | Webhook handler retrieves authoritative subscription state from Stripe                      | Prevents out-of-order events from corrupting state                                          |
| 13  | Different events affecting the same subscription are serialised by advisory lock            | Closes a concurrency hole that unique-event-id alone leaves open                            |
| 14  | Asset deletions are durably tracked and retried                                             | A failed file delete is not lost                                                            |
| 15  | `plan_stripe_prices` rows are never deleted when a plan is deactivated                      | Price history must survive plan changes                                                     |
| 16  | Seeders are idempotent and must not overwrite production pricing config                     | A reseed must not silently change live prices                                               |
| 17  | Rate limiting independent of quota enforcement                                              | Abusers cannot exhaust a space's quota                                                      |
| 18  | Rate-limit identifiers hashed; raw IPs and emails never logged                              | Privacy                                                                                     |
| 19  | Honeypot submissions create no records, quota usage or assets                               | Spam rejection is side-effect free                                                          |
| 20  | Disclosure wording versioned in version control; version recorded on every testimonial      | Historic wording can be reproduced exactly                                                  |
| 21  | Owner-editable testimonials protect consent and provenance columns                          | Owners cannot rewrite a respondent's consent record                                         |
| 22  | Soft-deleted and hidden testimonials are unreachable from every public path                 | Verified by planned acceptance tests across all public routes                               |
| 23  | Configurable retention for soft-deleted rows and for processed webhook payloads             | Retention policy is a policy, not a hardcoded constant                                      |
| 24  | Test data isolated to factories and environment-restricted seeders                          | No test or demo records in production                                                       |

---

## 9. Unconfirmed instructor decisions

These are points where the instructor's final answer was **not visible to us**. We have not inferred a selection. Each is either recorded as our own proposal, or held as an open decision.

Rows 1–8 concern a selection the instructor plausibly made but that we could not read. Rows 9–12 are **not** instructor selections at all — they are implementation choices we introduced in this correction pass, recorded here so they are not mistaken for confirmed instructor requirements.

| #   | Question | Topic                                                                        | What we know                                                                                                                                                                         | What we did                                                                                                            | Open?                                                                                                                                                                                                                                                                                   |
| --- | -------- | ---------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | Q13      | **Space deletion semantics** (hard vs. soft)                                 | The instructor asked what happens when a Space is deleted, but the final selection was not visible.                                                                                  | We adopted **soft deletion with 30-day recovery as our proposal**. The instructor's reference may use hard deletion.   | **Yes — needs confirmation.** If the instructor chose hard deletion, §3.7, PRD §5.10 and data-model Decisions 19 / §4 / §12 change, but nothing else in the model does.                                                                                                                 |
| 2   | Q12      | **Consent withdrawal**                                                       | Withdrawal appears as a process concern; the instructor's chosen mechanism was not visible.                                                                                          | Modelled `consent_withdrawn_at` + cascade to unpublish, **as our proposal**.                                           | **Yes — needs confirmation.**                                                                                                                                                                                                                                                           |
| 3   | Q13      | **Retention period (30 days)**                                               | Not stated by the instructor.                                                                                                                                                        | 30 days, configurable, chosen by us.                                                                                   | **Yes — needs confirmation.**                                                                                                                                                                                                                                                           |
| 4   | Q7       | **Pro plan price and currency**                                              | The reference shows $9.99/month, but the exact dollar currency was not established by the screenshot.                                                                                | Recorded as **$9.99 USD/month, provisional**, retaining the instructor's reference price.                              | **Yes — needs confirmation.**                                                                                                                                                                                                                                                           |
| 5   | Q4       | **Variable-answer storage form**                                             | The reference stores variable answers in a flexible form.                                                                                                                            | We chose a **normalised table** rather than JSON.                                                                      | Partly open — functionally equivalent, architecturally different. See §7 #1.                                                                                                                                                                                                            |
| 6   | Q9       | **Per-field embed visibility representation**                                | The reference expresses per-field embed control in a flexible structure.                                                                                                             | We chose a **normalised pivot with a composite FK**.                                                                   | Partly open — see §7 #6.                                                                                                                                                                                                                                                                |
| 7   | Q3       | **Whether the instructor's UI shows Job Title publicly**                     | The example exists; the display default was not confirmed.                                                                                                                           | Default `is_public_displayable = false`; display requires explicit opt-in.                                             | **Yes — needs confirmation.**                                                                                                                                                                                                                                                           |
| 8   | Q12      | **Whether consent is one combined checkbox or two independent permissions**  | The instructor's reference uses a single combined checkbox, but the instructor's own final answer was not visible in enough detail to rule out a separate social-sharing permission. | Adopted the combined checkbox (`consented_at` + `consent_text_version`). The v1.0 `social_consent` pair is superseded. | **Yes — needs confirmation.** The trade-off: a respondent cannot grant public-display permission while withholding social sharing. If per-use consent is wanted, it is an **additive** change (a nullable `social_consent_at` column plus a second checkbox), not a rewrite — see §3.6. |
| 9   | Q12      | **How the displayed disclosure version is bound to the submission**          | The instructor's reference does not specify a mechanism for proving which wording a respondent saw.                                                                                  | We bind the version to the server-generated submission token and treat the hidden field as display-only.               | Not an instructor question; an implementation choice of ours. Worth confirming only if the instructor expects a different evidence model.                                                                                                                                               |
| 10  | Q13      | **Whether a scheduled purge needs a second confirmation**                    | Not addressed by the instructor.                                                                                                                                                     | We chose: scheduled purge asks nothing; an explicit immediate permanent deletion requires confirmation.                | Our choice; confirm if the instructor wants confirmation on every purge.                                                                                                                                                                                                                |
| 11  | Q13      | **Whether restoration is limited by current quotas and a recovery deadline** | Not addressed by the instructor.                                                                                                                                                     | Both limits apply to restoration.                                                                                      | Our choice; confirm if the instructor wants unconditional restoration within the window.                                                                                                                                                                                                |
| 12  | Q13      | **Whether uploaded images must be unreachable after deletion or hiding**     | The instructor's reference does not state a storage-visibility policy.                                                                                                               | Private managed storage plus an application-controlled image endpoint that re-checks eligibility per request.          | Our choice; the strongest gap between our model and the reference. Worth confirming explicitly.                                                                                                                                                                                         |

---

## 10. Remaining pricing and deployment assumptions

### 10.1 Pricing assumptions

| Assumption                   | Value                                    | Status                                                                                                                                                                                                                                                                      |
| ---------------------------- | ---------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Pro plan price               | **$9.99 per month**                      | **Provisional.** $9.99/month is the **instructor's reference price**, read from the screenshot. It is not a figure we invented, and it is not yet confirmed.                                                                                                                |
| Currency                     | **USD**                                  | **Provisional.** The instructor's screenshot shows a `$` sign but does not establish the exact dollar currency, so USD remains a provisional development assumption only.                                                                                                   |
| Billing period               | Monthly                                  | Reasonable; not independently confirmed.                                                                                                                                                                                                                                    |
| Minor units                  | $9.99 → `999` (cents)                    | Correct for USD. Note that our v1.0 BDT assumption (999 BDT = `99900` poisha) was internally consistent and arithmetically correct for BDT; the **underlying pricing assumption has been superseded** by the instructor's reference figure, not the arithmetic being wrong. |
| Free tier price              | `0`                                      | No Stripe Price ID.                                                                                                                                                                                                                                                         |
| Free tier quotas             | 3 spaces / 100 testimonials per space    | Our design; retained through reconciliation.                                                                                                                                                                                                                                |
| Pro tier quotas              | 25 spaces / 1,000 testimonials per space | Our design; retained through reconciliation.                                                                                                                                                                                                                                |
| Stripe region / tax handling | Not modelled                             | Open; not addressed in either document.                                                                                                                                                                                                                                     |
| Currency display in the UI   | Not modelled                             | Open; the dashboard's plan display should show the plan name and price from the `plans` table.                                                                                                                                                                              |

### 10.2 Deployment assumptions

| Assumption              | Value                                                                     | Status                                                                                              |
| ----------------------- | ------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------- |
| Database engine         | MySQL 8.4 LTS                                                             | Confirmed from the project's `.env`. The PRD v1.0's PostgreSQL/Prisma suggestion is **superseded**. |
| Application stack       | Laravel 13 + Eloquent + Inertia v3 (React) + Tailwind + shadcn/ui         | Confirmed from `composer.json` / `package.json`.                                                    |
| Payments                | Laravel Cashier v16                                                       | Confirmed from `composer.json` / `config/cashier.php`.                                              |
| Testing                 | Pest 4 + Larastan                                                         | Confirmed from `composer.json`.                                                                     |
| Config directory        | `config/testimonials.php` to be created                                   | Not yet present in the repository.                                                                  |
| Cache store             | Database-backed by default; Redis-ready                                   | Shared cache required across instances for rate limits and submission tokens.                       |
| Object storage          | Local disk in development; configurable object storage in production      | Required for avatar storage.                                                                        |
| File storage            | S3-compatible in production; local in development                         | Required for avatar storage.                                                                        |
| Scheduled commands      | Purge of expired soft-deleted rows; prune of processed webhook payloads   | Requires scheduler wiring at deploy time.                                                           |
| Stripe webhooks         | Must be reachable at the Cashier webhook path                             | Deploy-time configuration.                                                                          |
| Environment variables   | Stripe keys, app key, database, cache, filesystems                        | PRD §13 lists the full set.                                                                         |
| Timezone                | `users.timezone` IANA name, e.g. `Asia/Dhaka`                             | Confirmed from the original interview.                                                              |
| Seeding                 | Idempotent, environment-restricted; must not overwrite production pricing | Required.                                                                                           |
| Test strategy           | Pest; planned acceptance tests only                                       | **No test has been run.**                                                                           |
| `docs/` and `openspec/` | Documentation only at this stage                                          | No implementation has been authorised or started.                                                   |

---

## 11. Summary

- **Question coverage.** All thirteen instructor questions are addressed in §1, using the actual instructor sequence, with each question's status classified as aligned, adopted, adopted-and-extended, retained-ours, or unconfirmed. We make no numerical convergence claim.
- **Deliberate divergence.** We keep normalised variable-answer storage, derived analytics, config-driven themes, soft deletion, an advisory-locked webhook ledger, composite FK integrity on both pivots, four separate response allowlists, private storage with a controlled image endpoint, and a server-bound consent version — each with a stated rationale in §7.
- **Open items.** Eight points require instructor confirmation of a selection the instructor actually made (§9, rows 1–8). Rows 9–12 are recorded separately because they are **our own implementation choices**, not instructor selections awaiting confirmation — they are listed so the distinction stays visible. Of the confirmed-category items, the two with the widest blast radius are **Space deletion semantics (Q13)** and **consent granularity and withdrawal (Q12)**. The Pro price ($9.99 USD) remains provisional.
- **Status.** These three documents are a **reconciled design specification**. No migrations, seeders, models, controllers, jobs, routes, or tests exist for any of this yet. Every referenced test is a planned acceptance test.
