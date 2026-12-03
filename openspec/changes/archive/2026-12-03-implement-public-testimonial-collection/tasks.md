# Tasks

## 1. Public access and intake

- [x] 1.1 Add the named public GET and POST routes, active-Space resolution and allowlisted Inertia configuration. Test guest access, 404s for unavailable Spaces and response privacy for signed-in visitors.
- [x] 1.2 Implement Space-bound submission tokens, disclosure lookup, honeypot and configured throttles. Test invalid, expired and foreign tokens, replay and retry behavior, and HTTP 429 with retry timing.
- [x] 1.3 Validate the core fields, rating and current Space-scoped field definitions, including avatar and social profiles. Test required and optional modes, invalid types and disabled, retired or foreign inputs.

## 2. Private persistence and quota

- [x] 2.1 Add the locked submission action using the existing relationships and entitlement resolver. Test consent and version provenance, private defaults, correct Space assignment, last-slot concurrency, downgrade limits and capacity released by soft deletion.
- [x] 2.2 Store validated, re-encoded avatars on the private disk. Test metadata-safe storage and cleanup when acceptance fails.

## 3. Collection experience

- [x] 3.1 Build the themed, mobile-friendly form and confirmation with existing controls. Verify keyboard use, small-screen layout, conditional fields, validation feedback and a logged-out submission through confirmation.
- [x] 3.2 Wire the Visit action and owner URL to the named route. Verify that eligible Spaces open the matching collection page, edited slugs update the link and archived Spaces have no enabled Visit action.
