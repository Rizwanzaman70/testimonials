# Design

## Context

`Space`, `SpaceField`, `Testimonial` and `TestimonialValue` already model the collection flow. `Testimonial` normalises email and the answer table's composite foreign keys enforce same-Space references. `EntitlementResolver` resolves the owner's effective plan from local data. The Spaces card already receives `can_visit`.

## Goals / Non-Goals

Use the existing schema, entitlement resolution and Laravel action and request conventions. This change ends at private acceptance and confirmation. See the proposal for deferred owner workflows.

## Decisions

- **Public route and response.** Add named GET and POST web routes outside the owner middleware group, retaining CSRF on POST. Resolve by active, non-deleted Space slug on both routes. Allowlist form props and suppress inherited private Inertia props and flashed respondent input on collection responses, including for signed-in visitors. Use the named GET route for the owner URL and the card's Wayfinder Visit link.
- **Validation and presentation.** Build Form Request rules from the Space's current active, enabled fields and configured limits. Scope answer keys to that set, validate nested social profiles and safe URL schemes, and reject unrecognised or disabled inputs in the answer map. Use existing UI components and theme tokens with accessible form controls, inline errors and a confirmation after redirect. Disable Submit while processing.
- **Consent and abuse.** Use the shared cache for random, expiring Space-bound tokens carrying the issued-at time and disclosure version. Atomically claim a token for processing, mark it successful only after commit, and release it on validation failure or rollback. Return confirmation on a completed same-Space replay. Use the configured 10/hour IP and 3/hour IP-plus-normalised-email limits with HMAC cache keys and Laravel's trusted client IP. Reject filled honeypots before image work. Keep submitted values and tokens out of logs.
- **Atomic acceptance.** After preflight, lock the Space row in the transaction and recheck slug, eligibility and the validated field configuration. Resolve the owner's current entitlement and count non-deleted testimonials under the lock. Write the testimonial and answers through their relationships. Set consent evidence server-side and leave Wall of Love selection off. A preliminary quota check may improve feedback, while the locked check governs acceptance.
- **Avatar lifecycle.** Validate image content, size and dimensions, then safely re-encode and strip metadata. Write to a unique path on the private disk outside the quota transaction. Persist the relative path with the answer and clean up the file when acceptance fails.

## Risks / Trade-offs

- Cache-backed deduplication depends on cache retention. Cache loss or a failure between database commit and cache completion can break replay confirmation. The Space lock still protects the quota.
- The database and filesystem commit independently. Compensating deletion handles ordinary failures. A process crash can leave an orphaned private file.

## Migration Plan

Deploy routes and the updated frontend together. The current database schema and seeded plan catalogue support the change. Rollback can remove the public routes and Visit link while retaining accepted records and their private assets.
