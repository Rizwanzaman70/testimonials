# Tasks

## 0. Preconditions and environment safety

- [x] 0.1 Confirm the working tree is the isolated worktree `testimonials-workspaces/space-management` on branch `feature/space-management`, and that the main worktree and every other feature worktree are untouched
- [x] 0.2 Confirm the effective testing database configuration resolves to the disposable MySQL test database on port 3308, and that the development database on port 3308 is a separate database, before running any test command — verifying without printing passwords or environment file contents
- [x] 0.3 Confirm that no `migrate:fresh`, `db:wipe`, destructive rollback or database reset command will be run against the development database; this change creates no migration and runs none
- [x] 0.4 Run the existing suite as a baseline and record the result, confirming the change starts from a green suite
- [x] 0.5 Confirm that no environment file contents or credentials appear in any committed file, test, log line or error message produced by this change, and that no application key, password or token is printed
- [x] 0.6 Confirm that no helper script from the PUKU memory directory is read or executed, and that no old helper script containing hard-coded paths to the main project is run
- [x] 0.7 Confirm the test suites that require a database outside the default transaction — the concurrency suite — are declared explicitly in `phpunit.xml`, so that they are actually discovered

## 1. Production predefined field catalogue

- [x] 1.1 Create `app/Support/PredefinedFields.php` holding the canonical predefined field definitions as production application code — keys, labels, types and modes — extracted from the existing `SpaceFactory::PREDEFINED_FIELDS`
- [x] 1.2 Preserve every existing key, label, field type, collection mode, predefined flag, public-display eligibility, lifecycle and ordering exactly as they are today
- [x] 1.3 Confirm the catalogue is reachable from a production install — it MUST NOT live under `Database\Factories`, which is autoloaded only in development
- [x] 1.4 Update `database/factories/SpaceFactory.php` to consume the shared catalogue instead of carrying its own copy, and remove the duplicated constant
- [x] 1.5 Confirm no existing test relying on the factory's predefined fields breaks, and that the factory and the write path now read the same definitions

## 2. Entitlement resolver

- [x] 2.1 Create `app/Services/EntitlementResolver.php` with a typed method that resolves a user's effective plan, following the derivation in `docs/data-model.md` §8.1: a subscription with a non-null `plan_id`, a `stripe_status` of `active` or `trialing`, and either a null `ends_at` or an `ends_at` in the future
- [x] 2.2 Fall back to the Free plan — resolved by `plans.slug = 'free'` — in every other case: no subscription, a null `plan_id`, a non-qualifying status (`past_due`, `unpaid`, `incomplete`, `canceled`, and any other), an elapsed `ends_at`, or a plan reference that resolves to no plan row
- [x] 2.3 Resolve a cancellation grace period correctly: a subscription whose status remains `active` with a future `ends_at` SHALL qualify, and one whose `ends_at` has elapsed SHALL NOT
- [x] 2.4 When several qualifying subscriptions exist, resolve to the **most restrictive** of the qualifying plans — the smallest space limit, then the smallest per-space testimonial limit, then the lowest plan identifier — and never combine or accumulate their entitlements
- [x] 2.5 Fail clearly, with a dedicated exception, when the plan catalogue holds no Free plan, rather than permitting an unlimited space count
- [x] 2.6 Confirm the resolver reads only the local `subscriptions` and `plans` tables and makes no external call, and that no `is_paid`-style flag is added to `users`
- [x] 2.7 Confirm no client-supplied value — form field, query parameter or request header — can influence the resolved plan
- [x] 2.8 Add `tests/Feature/Space/EntitlementResolverTest.php` covering every documented case: an `active` subscription resolves its plan; a `trialing` subscription resolves its plan; no subscription resolves to Free; a null `plan_id` resolves to Free; a `past_due` status resolves to Free; an `unpaid` status resolves to Free; an `incomplete` status resolves to Free; a `canceled` status resolves to Free; an elapsed `ends_at` resolves to Free; a future `ends_at` resolves its plan; a null `ends_at` resolves its plan; an unresolvable plan reference resolves to Free; several qualifying subscriptions resolve to the most restrictive plan; their entitlements are never combined; the resolution is deterministic among equally permissive plans; an ambiguous additional subscription cannot increase the entitlement; a missing Free plan raises the dedicated error

## 3. Quota guard

- [x] 3.1 Create `app/Services/SpaceQuotaGuard.php` with a typed method that checks the owner's space limit and throws a dedicated exception when the limit is reached
- [x] 3.2 Run the check inside a database transaction that takes `lockForUpdate()` on the owner's row before counting, so concurrent creations for one owner are serialised
- [x] 3.3 Resolve the effective plan inside that same transaction, so the applied limit cannot disagree with the resolved plan
- [x] 3.4 Count the owner's non-deleted spaces, including archived ones and excluding soft-deleted ones
- [x] 3.5 Compare the count against the effective plan's `max_spaces` as resolved by the entitlement resolver, and refuse the creation when the count is at or above the limit
- [x] 3.6 Ensure the exception's message states that the owner's existing spaces and testimonials are unaffected
- [x] 3.7 Verify no migration, model or configuration change is introduced by the guard

## 4. Slug support

- [x] 4.1 Create `app/Support/SpaceSlug.php` with a typed method that derives a slug from a title — lowercase, letters and digits retained, everything else collapsed to single hyphens, leading and trailing hyphens removed
- [x] 4.2 Return an empty result for a title that yields no slug, so the caller can require the slug from the owner rather than inventing one
- [x] 4.3 Add a typed method that makes a derived slug unique by appending a numeric suffix, without revealing who holds the existing slug
- [x] 4.4 Ensure the suffixed slug never exceeds the stored maximum length of 120 characters, shortening the base on a hyphen boundary where necessary
- [x] 4.5 Verify the derivation and the de-duplication are pure functions that do not touch the database
- [x] 4.6 Identify the `spaces.slug` uniqueness violation by the violated **index's name** — `spaces_slug_unique` — read from the driver's own error, and never by a substring test over the exception's message, which also matches unrelated violations whose interpolated SQL carries a slug value
- [x] 4.7 Ensure an unrelated integrity violation — the public identifier, a foreign key, a not-null column — is never converted into a slug validation error, and that it keeps its own identity

## 5. Actions

- [x] 5.1 Create `app/Actions/Space/InitialisePredefinedFieldsAction.php` with a typed `execute(Space $space): void`, creating the six predefined `space_fields` rows for a space with their canonical keys, field types, `is_predefined = true`, `mode = off`, `is_public_displayable = true`, `lifecycle = active` and a sequential `display_order`
- [x] 5.2 Read the predefined field definitions from the shared production catalogue `App\Support\PredefinedFields`, not from any testing factory
- [x] 5.3 Create `app/Actions/Space/CreateSpaceAction.php` with a typed `execute(User $owner, array $attributes): Space`, which opens the transaction, runs the quota guard, creates the space against the supplied owner, and initialises the predefined fields inside the same transaction
- [x] 5.4 Create `app/Actions/Space/UpdateSpaceAction.php` with a typed `execute(Space $space, array $attributes): Space`, which updates only the title, subtitle, prompt and slug, and leaves the public identifier and the field definitions untouched
- [x] 5.5 Ensure neither Action accepts or writes `public_id`, and that the create Action leaves the identifier to the server
- [x] 5.6 Verify the create Action's slug handling: a supplied slug is used as given, and an absent slug is derived from the title and made unique
- [x] 5.7 Confirm a failed field initialisation rolls back the entire space creation

## 6. Requests

- [x] 6.1 Create `app/Http/Requests/Space/StoreSpaceRequest.php` with `title` required, `subtitle` and `prompt` nullable, and lengths matching the `spaces` column lengths of 160, 255 and 500
- [x] 6.2 Validate the slug's shape against `^[a-z0-9]+(?:-[a-z0-9]+)*$` with a maximum length of 120, and make the slug nullable so the server may derive it
- [x] 6.3 Enforce global slug uniqueness against the `spaces` table, ignoring soft-deleted rows and — on update — the space being edited
- [x] 6.4 Apply the existing `App\Rules\ReservedSlug` rule to the slug, so the reserved list is read from `config('testimonials.reserved_slugs')` rather than carried in the request
- [x] 6.5 Create `app/Http/Requests/Space/UpdateSpaceRequest.php` with the same rules, requiring the slug to be non-empty when the owner clears it on an existing space
- [x] 6.6 Confirm both requests' `authorize()` returns true and that authorisation is left to the policy

## 7. Policy

- [x] 7.1 Create `app/Policies/SpacePolicy.php` granting `view`, `update` and `delete` to the space's owning user and denying them to every other account
- [x] 7.2 Register the policy for `App\Models\Space` in `AppServiceProvider`
- [x] 7.3 Confirm the policy is consulted for the update and delete routes through route-model binding, so a non-owner receives a forbidden response before the controller runs

## 8. Controllers and routes

- [x] 8.1 Create `app/Http/Controllers/Space/SpaceController.php` with an `index` method that returns the owner's active spaces and the owner's archived-space count
- [x] 8.2 Create `app/Http/Controllers/Space/SpaceCreateController.php` with `create` and `store` methods, delegating the write to `CreateSpaceAction`
- [x] 8.3 Create `app/Http/Controllers/Space/SpaceEditController.php` with `edit` and `update` methods, delegating the write to `UpdateSpaceAction`
- [x] 8.4 Add the five routes to `routes/web.php` inside the existing `auth` and `verified` middleware group: `GET /spaces`, `GET /spaces/create`, `POST /spaces`, `GET /spaces/{space}/edit`, `PATCH /spaces/{space}`
- [x] 8.5 Verify the controllers contain no write logic beyond resolving the route, authorising, calling the Action and rendering the response
- [x] 8.6 Verify the index query is scoped to the authenticated owner and excludes soft-deleted spaces and spaces owned by another account
- [x] 8.7 Verify a concurrent slug collision surfaces as a field-level validation error on the slug, not as an unhandled database exception — translate the database's unique-constraint violation into a dedicated exception in both write Actions, and report it against the slug field in both controllers

## 9. Frontend — shared types and components

- [x] 9.1 Create `resources/js/types/spaces.ts` with the typed shape of a space card, its public URL and its action availability
- [x] 9.2 Create `resources/js/components/spaces/public-url-field.tsx`, displaying the space's public collection URL with a copy action, using the existing clipboard hook
- [x] 9.3 Create `resources/js/components/spaces/space-card.tsx`, carrying the space's name, its public URL and its available actions
- [x] 9.4 Create `resources/js/components/spaces/space-empty-state.tsx`, carrying the heading `No Spaces yet`, the description `Create your first Space to start collecting testimonials from your customers.` and its own Create Space action
- [x] 9.5 Create `resources/js/components/spaces/space-form.tsx`, holding the title, subtitle, prompt and slug fields with their validation errors, used by both the create and the edit page
- [x] 9.6 Build every component from the existing shadcn/ui primitives and the semantic Tailwind tokens, so no colour is hard-coded and both themes render correctly
- [x] 9.7 Implement the Visit action so that it is disabled with a clear explanation that the collection page is not yet available, and enabled when a collection route exists

## 10. Frontend — pages

- [x] 10.1 Create `resources/js/pages/spaces/index.tsx` with the heading `Spaces`, the description `Public pages where you collect testimonials.`, and a Create Space action in the top-right corner of the page header
- [x] 10.2 Render the empty state when the owner holds no active space, and the card grid otherwise
- [x] 10.3 Create `resources/js/pages/spaces/create.tsx` with the space form, submitting to the create route and surfacing validation errors
- [x] 10.4 Create `resources/js/pages/spaces/edit.tsx` with the space form pre-filled from the space, submitting to the update route and surfacing validation errors
- [x] 10.5 Add the breadcrumb for each page, following the existing `Dashboard` page's pattern
- [x] 10.6 Make the pages responsive: the header stacks the heading and the create action on narrow viewports, and the card grid collapses to a single column
- [x] 10.7 Verify the pages render correctly under both the light and the dark application theme

## 11. Navigation

- [x] 11.1 Add a `Spaces` entry to the sidebar navigation in `resources/js/components/app-sidebar.tsx`, pointing at the spaces index route
- [x] 11.2 Confirm the navigation entry is a plain link, and that no Space Switcher or per-Space sidebar navigation is added — those belong to the next OpenSpec change
- [x] 11.3 Regenerate the Wayfinder route helpers so the new named routes resolve in TypeScript

## 12. Tests

- [x] 12.1 Create `tests/Feature/Space/SpaceIndexTest.php` covering: the index requires authentication; the index requires a verified email; the index renders the owner's active spaces; a deleted space is absent; another account's space is absent; the archived count is reported
- [x] 12.2 Create `tests/Feature/Space/SpaceCreateTest.php` covering: a space is created against its owner with its title, subtitle and prompt; the subtitle and prompt are optional; a missing title is rejected; the created space carries a generated public identifier; a supplied public identifier is discarded; the creation redirects to the new space's edit form
- [x] 12.3 Create `tests/Feature/Space/SpacePredefinedFieldsTest.php` covering: the created space holds exactly six predefined fields; their keys, types, predefined flag, collection mode and public-display eligibility are the canonical ones; no field definition exists for the mandatory core; a failed creation stores neither the space nor any field
- [x] 12.4 Create `tests/Feature/Space/SpaceSlugTest.php` covering: a slug is derived from the title; the derived slug is normalised; a taken derived slug is made unique; the suffixed slug stays within the maximum length; a title yielding no slug is rejected; an invalid slug shape is rejected; a slug held by another account is rejected; a supplied duplicate slug is rejected without being silently changed; a reserved slug is rejected; a reserved slug in a different case is rejected; editing without changing the slug is accepted
- [x] 12.5 Create `tests/Feature/Space/SpaceEditTest.php` covering: the editable attributes are updated; the public identifier is unchanged; the respondent field definitions are unchanged and not duplicated; a removed title is rejected; a cleared slug is rejected
- [x] 12.6 Create `tests/Feature/Space/SpaceOwnershipTest.php` covering: the owner may reach the edit form; a non-owner receives a forbidden response on the edit form; a non-owner's edit submission is forbidden and the space is unchanged; a non-owner's delete attempt is forbidden
- [x] 12.7 Create `tests/Feature/Space/SpaceQuotaTest.php` covering: a space is created within the limit; a space is created at exactly the limit; a space beyond the limit is refused with no space stored; the refusal message states that existing data is safe; a deleted space does not count toward the limit; an archived space counts toward the limit; a Pro subscriber is allowed up to the Pro limit; a Free account is refused at the Free limit
- [x] 12.8 Create a separate top-level test directory for the concurrency suite — outside the `Feature` directory so that it does not inherit the database-transaction trait — declaring its own testsuite in `phpunit.xml`
- [x] 12.9 In the concurrency suite, exercise two simultaneous space creations for one owner against the disposable test database using independent database connections, and confirm the owner's total number of spaces does not exceed the plan limit
- [x] 12.10 In the concurrency suite, exercise two simultaneous creations claiming the same slug and confirm one is stored and the other is refused with a slug validation failure
- [x] 12.11 Confirm every test above runs against the disposable MySQL test database, and that no test writes to the development database
- [x] 12.12 Confirm no pre-existing test coverage has been weakened — no existing assertion removed, skipped or loosened
- [x] 12.13 In the concurrency suite, start each worker with an argument array rather than a shell command line, and build the child's environment from `getenv()` rather than from `$_ENV`, so that the same orchestration runs on Windows and on Linux
- [x] 12.14 Place the barrier file in the system's temporary directory on a path unique to the run, so that parallel runs cannot collide and the repository is never written to during a test
- [x] 12.15 Have each worker signal that it has reached the barrier, and release the barrier only once every worker has signalled, so that the writes genuinely overlap
- [x] 12.16 Have each worker independently verify the configured connection name, the configured database name, the database the server reports as selected, the driver of the live PDO handle, and that the target is not the development database — before it writes anything, and refusing with a non-zero exit if it cannot confirm its target
- [x] 12.17 Ensure the temporary artefacts and the barrier are removed on success, on failure and on timeout, and that a worker that fails leaves no connection or lock behind

## 13. Verification

- [x] 13.1 Run the Pest suite for all new Space Management functionality, and confirm every test passes
- [x] 13.2 Run the authentication and email-verification tests, and confirm they pass
- [x] 13.3 Run the cross-tenant authorization tests, and confirm they pass
- [x] 13.4 Run the slug validation and concurrency tests, and confirm they pass
- [x] 13.5 Run the entitlement and quota tests, and confirm they pass
- [x] 13.6 Run the predefined field initialisation and rollback tests, and confirm they pass
- [x] 13.7 Run `vendor/bin/pint --test` over the changed PHP files and confirm no style issues remain, then run `vendor/bin/pint` to fix any
- [x] 13.8 Run `vendor/bin/phpstan analyse --memory-limit=1G` and confirm no errors are reported
- [x] 13.9 Run `npm run types:check` and confirm no type errors are reported
- [x] 13.10 Run `npm run check` and confirm no lint or formatting issues are reported
- [x] 13.11 Run `npm run build` and confirm the frontend builds successfully
- [x] 13.12 Run `composer ci:check` and confirm it passes end to end
- [x] 13.13 Run `openspec validate --all --strict` and confirm every change is valid with no warnings and no errors
- [x] 13.14 Perform browser-based visual and functional checks of the Spaces index, create and edit pages on port 8002, in both the light and the dark theme, if a browser is available
- [x] 13.15 Confirm the deferred capabilities remain deferred — the Space Switcher, per-Space sidebar navigation, the marketing homepage, testimonial submission, inbox management, embed rendering, payment checkout, space archive/restore/delete, custom field management, the theme picker and the rating toggle are NOT implemented by this change
- [x] 13.16 Confirm that no migration was created, edited or run, and that no destructive command was run against the development database
- [x] 13.17 Confirm that no live Stripe service was contacted and that no Stripe Checkout, webhook or customer-portal behaviour was implemented

## 14. Documentation of deferred and unsatisfiable dependencies

- [x] 14.1 Record that the entitlement resolver can only ever grant the Free plan until the billing capability writes a verified subscription row, and that the Pro limit is therefore exercised by writing the subscription row directly in tests
- [x] 14.2 Record that the slug-availability suggestion affordance described in `docs/data-model.md` §9 is deferred, and that a slug conflict currently produces a plain uniqueness validation failure
- [x] 14.3 Record that the archived spaces are counted but not listed, and that no route reaches them until the lifecycle capability lands
- [x] 14.4 Record that the theme picker and the rating toggle are stored and readable but not editable through the space form in this change
- [x] 14.5 Record that the public collection URL displayed on the space card does not resolve until the collection capability adds the `/s/{slug}` route, and that the Visit action is disabled with an explanation accordingly
- [x] 14.6 Record that the behaviour for an account holding several qualifying subscriptions is not specified in the approved documentation, and that this change resolves it — with explicit approval — by taking the **most restrictive** of the qualifying plans, so that entitlements are never combined and an ambiguous record can never increase what an account holds
- [x] 14.7 Record that duplicate subscription prevention and reconciliation of subscription rows against the payment provider are future **billing** requirements, owned by the billing capability rather than by this change, and that the resolver's conservative resolution is what protects the quota until they exist
