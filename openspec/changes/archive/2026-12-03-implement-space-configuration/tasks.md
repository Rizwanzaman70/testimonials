# Tasks

## 1. Owner settings

- [x] 1.1 Add policy-authorized settings read and update routes, a Form Request and a transactional Action. Verify owner access, tenant-scoped references, theme and rating persistence, and atomic rejection of invalid writes with targeted feature tests.
- [x] 1.2 Implement predefined edits, custom creation and editing, ordering, eligibility and explicit retirement using existing field models and limits. Test stable keys, defaults, field limits, type compatibility and retention of existing answers.

## 2. Editor and preview

- [x] 2.1 Add the Collection Settings page and navigation link using existing controls and Wayfinder. Check the editor can save all settings and present validation errors.
- [x] 2.2 Share collection form presentation with a draft preview. Check theme, rating, field order, required indicators and consent in a focused keyboard and mobile-width walkthrough. Verify the preview cannot submit and the live form changes after save.

## 3. Public collection integration

- [x] 3.1 Verify saved configuration drives the existing GET and POST paths. Extend public collection feature tests for rating states, ordered fields, custom types, required and optional modes, rejection of off or retired fields, and independence from answer display eligibility.
- [x] 3.2 Verify a conflicting in-flight settings save cannot persist stale answers or leave uploaded assets. Run targeted Pest tests after confirming the disposable `testimonials_test` connection, then run Pint for changed PHP, frontend checks and strict OpenSpec validation.
