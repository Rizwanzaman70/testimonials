# Proposal

## Why

The data model is implemented, archived and tested, but the application has no Space Management
capability at all. `routes/web.php` exposes exactly two authenticated routes — `dashboard` and the
settings routes — and there is no controller, action, request, policy, Inertia page or route for
spaces. The `spaces` and `space_fields` tables exist and are populated by nothing but factories.

This matters because Space Management is the entry point to the product. A signed-in owner cannot
create a space, cannot give it a name, cannot give it a public address, and cannot see the spaces
they already have. Everything downstream — the public collection page, the inbox, the Wall of
Love, embeds, billing usage — is addressed by a Space that the owner creates here. The MVP
acceptance criterion in `docs/PRD.md` §11 that reads "A user can create a space within plan
limits and obtain a working public URL" is therefore unmet.

Two further gaps block this capability specifically:

- **There is no entitlement resolver.** `docs/data-model.md` §8.1 specifies that paid access is
  derived from the verified `subscriptions` row rather than a cached flag, and the plan-catalog
  specification requires that a subscription with no resolved plan grants no paid entitlement.
  Nothing in the codebase performs that derivation. The space limit cannot be enforced without it.
- **The six predefined respondent fields are never created.** `docs/data-model.md` §7.2 and the
  respondent-fields specification require each space to carry the six predefined variable fields
  (`company`, `avatar`, `website`, `linkedin`, `twitter`, `other_social`) with fixed keys and
  fixed types. The archived `implement-data-model` change deferred the space creation service
  that would create them to exactly this change. A space created today would be unusable by the
  public form, because the form has nothing to render.

The instructor's reference design shows a basic Spaces interface — a heading, a description, a
Create Space button in the top-right corner, an empty state, and a card per space carrying its
name, its public URL and its available actions. That interface is the shape this change
implements.

## What Changes

- **Add a `space-management` capability** covering the owner's authenticated Spaces index, the
  create flow, the edit flow, ownership authorisation, slug rules, public-identifier handling,
  predefined-field initialisation and plan-limit enforcement.
- **Add an entitlement resolver** (`app/Services/EntitlementResolver.php`) that derives a user's
  effective plan from the verified subscription rows, exactly as `docs/data-model.md` §8.1
  specifies: a qualifying subscription (`plan_id` non-null, `stripe_status` in `active`/`trialing`,
  and either no `ends_at` or an `ends_at` in the future) resolves to the referenced plan, and
  anything else resolves to the Free plan. Every non-qualifying status — `past_due`, `unpaid`,
  `incomplete`, `canceled` — resolves to Free, as does an elapsed `ends_at`, a null `plan_id` and
  a plan reference that resolves to no plan row. No paid entitlement is ever granted by a price
  the application cannot resolve, no Stripe API call is made, and no client-supplied value can
  influence the result.
- **Resolve multiple qualifying subscriptions conservatively.** Where an account holds more than
  one qualifying subscription, the **most restrictive** of them applies — the plan carrying the
  smallest space limit, and, where those are equal, the smallest per-space testimonial limit, and
  finally the lowest plan identifier. Entitlements are never combined or accumulated: the
  enforced limits are always the limits of one plan, never a sum of several. The choice is
  deliberate, because the two possible errors are not symmetric — an over-granted quota gives away
  capacity that was never paid for, whereas an under-granted quota produces a refusal the owner
  can resolve by upgrading. Taking the smallest limit also means an ambiguous record can never
  _increase_ what an account holds, so a duplicate or unreconciled subscription row can only ever
  reduce entitlement. The ordering is total, so the same set of rows always resolves to the same
  plan.
- **Add a quota guard** that enforces the effective plan's space limit inside a database
  transaction, locking the owner row with `lockForUpdate()` before counting and resolving the
  entitlement within that same transaction, so that concurrent space creation cannot exceed the
  limit. The count excludes soft-deleted spaces and includes archived ones, per the canonical
  business rules.
- **Add a typed Action layer** under `app/Actions/Space/`: `CreateSpaceAction`, `UpdateSpaceAction`
  and the shared `InitialisePredefinedFieldsAction` behaviour, so the controllers stay thin and
  the write rules live in one place.
- **Add a production predefined-field catalogue** (`app/Support/PredefinedFields.php`) holding the
  six canonical respondent field definitions as application code, consumed both by the
  initialisation Action and by `SpaceFactory`. Production code must not depend on a test factory —
  `Database\Factories` is autoloaded only in development — and the two definitions must not drift.
- **Add Form Requests** (`StoreSpaceRequest`, `UpdateSpaceRequest`) that validate the title, the
  optional subtitle and prompt, and the slug — globally unique, not reserved, and case-insensitively
  checked against the reserved list held in `config/testimonials.php`.
- **Add a `SpacePolicy`** that authorises an owner to view, update and manage their own space, and
  denies every other account, enforced on every owner-facing route through route-model binding.
- **Add the authenticated Spaces routes** — `GET /spaces` (index), `GET /spaces/create`,
  `POST /spaces`, `GET /spaces/{space}/edit` and `PATCH /spaces/{space}` — behind the existing
  `auth` and `verified` middleware, so the authentication and email-verification requirements are
  preserved.
- **Add the Inertia pages** `resources/js/pages/spaces/index.tsx`, `create.tsx` and `edit.tsx`,
  built from the existing Inertia, React, TypeScript, Tailwind and shadcn/ui primitives. The index
  reproduces the instructor's interface: the heading `Spaces`, the description `Public pages where
  you collect testimonials.`, a Create Space button in the top-right corner, and the empty state
  `No Spaces yet` with the description `Create your first Space to start collecting testimonials
  from your customers.` and its own Create Space button.
- **Display the public collection URL** for each space, derived from the space's slug, together
  with a copy action.
- **Provide a Visit action** on each space card that is disabled with a clear explanation that
  collection pages are not yet available, because the `/s/{slug}` public collection route belongs to
  the deferred collection capability.
- **Support light and dark application themes** through the existing appearance mechanism, with no
  hard-coded colours.
- **Add the `Spaces` entry to the sidebar navigation**, so the capability is reachable.

### Explicitly out of scope

- The **Space Switcher** and per-Space sidebar navigation, which belong to the next OpenSpec change.
- The **marketing homepage**, which stays as it is.
- **Testimonial submission**, inbox management, embed rendering and payment checkout, all of which
  belong to their own capabilities.
- **Archive, restore and delete** — the space lifecycle capability owns the authorised restoration
  service and the controlled deletion service, and the archived `implement-data-model` change
  deferred both to it.
- **Custom field management** — the six predefined fields are created, but adding, renaming,
  reordering, retiring or changing the type of a field belongs to the field-management capability.
- **The theme picker and the rating toggle** as editable controls. Both are stored on the space and
  are readable, but the space form in this change edits the title, subtitle, prompt and slug.
- **Any Stripe API call, Checkout session, or webhook processing.** The entitlement resolver reads
  only the local `subscriptions` table.
- **Duplicate subscription prevention and billing reconciliation.** These are billing requirements
  that this change does not implement, and it must not implement them, because the billing
  capability owns them and owns the webhooks that keep the subscription rows true. The entitlement
  resolver is written to be correct even when they are missing:
    - The billing capability SHALL ensure that an account holds at most one active or trialing
      subscription at a time, so that a second qualifying row is not a state the system can reach
      in normal operation.
    - The billing capability SHALL reconcile subscription rows against the payment provider on a
      schedule and on demand, so that a stale row left behind by a failed or delayed webhook is
      brought back into agreement with the provider rather than persisting indefinitely.
    - Until both are implemented, the resolver's conservative resolution is what protects the
      quota: an unexpected second qualifying subscription can only reduce the entitlement that is
      granted, never increase it.
- **Any change to the existing migrations.** The schema is already correct and is not touched.
- **Any modification of the main worktree or of another feature worktree.**

## Capabilities

### New Capabilities

- `space-management`: The owner's authenticated Spaces index, create flow, edit flow, ownership
  authorisation, globally unique and reserved-aware slug validation, immutable public identifiers,
  predefined respondent field initialisation, transaction-safe plan-limit enforcement, the public
  collection URL, and the instructor-aligned interface.

### Modified Capabilities

- `spaces`: Adds the owner-facing management behaviours that the existing schema-level
  specification did not cover — the index listing scope, the create and edit write paths, and the
  rule that a space creation is rejected when the owner is at their plan's space limit.
- `plan-catalog`: Adds the entitlement derivation rule, so that the catalogue's limits are
  reachable through a single defined resolver rather than through ad-hoc reads of the
  `subscriptions` table.
- `respondent-fields`: Adds the rule that a space carries the six predefined fields from the moment
  it is created, with their fixed keys, fixed types and public-display eligibility enabled.

## Impact

- **New migrations:** none. The `spaces` and `space_fields` tables already exist with the columns,
  indexes and constraints this capability needs. No migration is created, edited or run by this
  change.
- **New models:** none. `Space`, `SpaceField`, `Plan`, `Subscription` and `User` already exist and
  are not modified.
- **New application code:**
    - `app/Actions/Space/CreateSpaceAction.php`
    - `app/Actions/Space/UpdateSpaceAction.php`
    - `app/Actions/Space/InitialisePredefinedFieldsAction.php`
    - `app/Services/EntitlementResolver.php`
    - `app/Services/SpaceQuotaGuard.php`
    - `app/Http/Requests/Space/StoreSpaceRequest.php`
    - `app/Http/Requests/Space/UpdateSpaceRequest.php`
    - `app/Policies/SpacePolicy.php`
    - `app/Http/Controllers/Space/SpaceController.php`
    - `app/Http/Controllers/Space/SpaceCreateController.php`
    - `app/Http/Controllers/Space/SpaceEditController.php`
    - `app/Support/SpaceSlug.php` — slug normalisation and de-duplication
    - `app/Support/SpaceSlugConstraint.php` — identifies the `spaces.slug` uniqueness violation
      among database errors, by the violated index's name rather than by the exception's message
    - `app/Support/PredefinedFields.php` — the production catalogue of the six predefined
      respondent field definitions
- **New frontend files:**
    - `resources/js/pages/spaces/index.tsx`
    - `resources/js/pages/spaces/create.tsx`
    - `resources/js/pages/spaces/edit.tsx`
    - `resources/js/components/spaces/space-card.tsx`
    - `resources/js/components/spaces/space-form.tsx`
    - `resources/js/components/spaces/space-empty-state.tsx`
    - `resources/js/components/spaces/public-url-field.tsx`
    - `resources/js/types/spaces.ts`
- **Modified frontend files:** `resources/js/components/app-sidebar.tsx` gains a `Spaces`
  navigation entry.
- **Modified backend files:** `database/factories/SpaceFactory.php` now consumes the shared
  `App\Support\PredefinedFields` catalogue instead of carrying its own copy of the six
  definitions.
- **Modified routes:** `routes/web.php` gains the five authenticated space routes.
- **Modified test configuration:** `phpunit.xml` gains a testsuite entry for the concurrency
  suite, which lives outside `tests/Feature` so that it does not inherit the database-transaction
  trait and can use independent database connections.
- **Modified configuration:** none. The reserved slug list, the plan catalogue limits and the
  theme definitions are read from the existing `config/testimonials.php`; no new configuration key
  is introduced, so no limit or reserved slug is duplicated in code.
- **New tests:** `tests/Feature/Space/SpaceIndexTest.php`,
  `tests/Feature/Space/SpaceCreateTest.php`, `tests/Feature/Space/SpaceEditTest.php`,
  `tests/Feature/Space/SpaceOwnershipTest.php`,
  `tests/Feature/Space/SpaceSlugTest.php`,
  `tests/Feature/Space/SpaceSlugConstraintTest.php`,
  `tests/Feature/Space/SpaceQuotaTest.php`,
  `tests/Feature/Space/SpacePredefinedFieldsTest.php` and
  `tests/Feature/Space/EntitlementResolverTest.php`, plus a separate concurrency suite covering
  simultaneous creations for one owner and simultaneous claims on one slug.
- **Dependencies:** none added. Laravel 13, Inertia v3, Cashier 16, Fortify 1.37, Pest 4 and
  Larastan are used as installed.
- **Database:** read and write only, and only through the application. No `migrate:fresh`, no
  `db:wipe`, no destructive rollback and no schema change is run against the development or
  production database.
