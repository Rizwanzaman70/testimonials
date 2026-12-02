# Tasks

## 0. Testing environment safety

- [ ] 0.1 Establish a dedicated, disposable MySQL test database for this change and verify the effective testing database configuration resolves to it — the default `phpunit.xml` configuration uses SQLite `:memory:`, which cannot demonstrate MySQL composite-foreign-key rejection
- [ ] 0.2 Confirm that no `migrate:fresh`, `db:wipe`, destructive rollback or database reset command will be run against the development or production database, and that every migration and rollback command in this change targets the disposable test database only
- [ ] 0.3 Confirm that the development database is migrated only after the test-database verification has succeeded, and only with explicit approval

## 1. Configuration and shared enums

- [ ] 1.1 Create `config/testimonials.php` with the `themes` key (Minimal, Bold, Classic and their token sets) and verify `php artisan config:show testimonials.themes` lists all three theme slugs
- [ ] 1.2 Add the `fields` key to `config/testimonials.php` (max custom fields per space, max label length, max short and long answer lengths, max predefined fields) and verify each limit is readable via `config('testimonials.fields.*')`
- [ ] 1.3 Add the `plans`, `retention`, `analytics`, `rate_limits`, `disclosure` and `stripe` keys to `config/testimonials.php`, including a `disclosure.versions` map holding the version key `2026-11` and its wording, and verify `php artisan config:show testimonials.disclosure.versions` resolves the wording
- [ ] 1.4 Create the backed enums `SpaceStatus`, `FieldType`, `FieldMode`, `FieldLifecycle`, `EmbedLayout`, `EmbedThemeMode`, `WebhookEventStatus` and `BillingInterval` under `app/Enums/` with the exact allowed values from `docs/data-model.md` §7.3, and verify a Pest unit test asserts each enum's cases match that list
- [ ] 1.5 Add a dedicated `stripe` channel to `config/logging.php` with driver, path and retention driven by environment variables, and verify `php artisan config:show logging.channels.stripe` resolves without error
- [ ] 1.6 Run `vendor/bin/pint --format agent` and `vendor/bin/phpstan analyse` and verify both report no errors for the files added in this group

## 2. Plan catalogue schema

- [ ] 2.1 Create the `plans` migration with the columns, defaults, unique slug index, indexed Stripe Price identifier and availability flag from `docs/data-model.md` §4.2, and verify against the disposable test database that `php artisan migrate` creates the table and `php artisan migrate:rollback` removes it
- [ ] 2.2 Create the `plan_stripe_prices` migration with the plan reference, unique Stripe Price identifier, price snapshot, currency and availability flag, and the RESTRICT delete rule from §4.3, and verify against the disposable test database that a migration rollback removes the table cleanly
- [ ] 2.3 Create the `add_plan_and_period_columns_to_subscriptions_table` migration adding a nullable `plan_id` reference with SET NULL, plus nullable `current_period_start` and `current_period_end`, and verify every pre-existing Cashier column still exists afterwards
- [ ] 2.4 Add a Pest test asserting the `plans` table's columns, defaults and indexes, and asserting `plan_stripe_prices` rejects a duplicate Stripe Price identifier and refuses to delete a mapping whose plan still exists

## 3. Plan models, seeder and entitlement data

- [ ] 3.1 Create the `Plan` model with the `#[Fillable]` attribute style used by the existing `User` model, the enum casts, and the `planStripePrices` and `subscriptions` relationships, and verify `php artisan test` passes with the model resolving a seeded plan
- [ ] 3.2 Create the `PlanStripePrice` model with its casts and relationships, and verify a Pest test asserts a mapping resolves back to its plan and that its stored price snapshot is independent of the plan's current price
- [ ] 3.3 Create `Database\Seeders\PlanSeeder` keyed on slug, reading the Free tier (0, 3 spaces, 100 per space) and the Pro tier (999 minor units, 25 spaces, 1000 per space) from `config/testimonials.php`, creating a plan only when the slug does not already exist, and verify a Pest test asserts both rows exist with the expected values after seeding
- [ ] 3.4 Add a Pest test asserting the seeder is idempotent — running it twice leaves exactly two plans — and asserting it does not overwrite an existing Pro Stripe Price mapping with a different identifier, does not reprice an existing plan, does not repoint an active Stripe Price identifier, and does not overwrite an existing plan's limits
- [ ] 3.5 Inspect the existing `DatabaseSeeder` before changing it, then wire `PlanSeeder` into it only if appropriate, preserving its existing behaviour, and verify the plan catalogue with an explicit `php artisan db:seed --class=PlanSeeder` rather than running unrelated seeders

## 4. Spaces schema and model

- [ ] 4.1 Create the `add_timezone_to_users_table` migration adding a `timezone` string column defaulting to `UTC`, and verify a newly created account stores `UTC` and an explicitly set IANA identifier persists
- [ ] 4.2 Create the `spaces` migration with the title, subtitle, prompt, unique slug, `deleted_slug`, unique `char(26)` public identifier, theme, rating toggle, status, deletion marker and timestamps from `docs/data-model.md` §4.5, including the indexes on owner, slug, deleted slug, public identifier and the owner/status/deletion composite, and verify against the disposable test database that the table is created and rolled back cleanly
- [ ] 4.3 Create the `Space` model with the `#[Fillable]` attribute, the `SpaceStatus` cast, Laravel's native `SoftDeletes` trait, the `owner`, `spaceFields`, `testimonials`, `embeds` and `testimonialValues` relationships, and a ULID-based `public_id` generated on create, and verify a Pest test asserts a created space has a 26-character public identifier and a unique slug
- [ ] 4.4 Add a Pest test asserting the slug is globally unique, the public identifier is globally unique and unchanged after a slug edit, and that marking a space as deleted releases the slug while preserving it in `deleted_slug`
- [ ] 4.5 Add a Pest test asserting the owner's space count excludes spaces marked as deleted but includes archived spaces, that normal queries exclude deleted spaces by default, that the authorised recovery path reaches them by opting back in, and that soft-deleting a space does not mark its testimonials, fields or embeds as deleted

## 5. Respondent field schema and model

- [ ] 5.1 Create the `space_fields` migration with the stable key, label, field type, predefined flag, single `mode` column, display order, public-display eligibility, lifecycle state and timestamps from §4.6, including the unique `(space_id, field_key)` index, the `(space_id, display_order)` index and the `UNIQUE (id, space_id)` index required by the composite foreign keys, and verify against the disposable test database that the table is created and rolled back cleanly
- [ ] 5.2 Create the `SpaceField` model with the `FieldType`, `FieldMode` and `FieldLifecycle` casts, the `space` relationship, and a `field_key` that is generated on create for custom fields and never changes, and verify a Pest test asserts a renamed label leaves the key untouched
- [ ] 5.3 Add a Pest test asserting a duplicate `(space_id, field_key)` pair is rejected while the same key in a different space is accepted
- [ ] 5.4 Add a Pest test asserting the predefined field set exposes the six fixed keys with their fixed types, and that a custom field defaults to not publicly displayable and to a generated key

## 6. Testimonials schema and model

- [ ] 6.1 Create the `testimonials` migration with the typed core columns, the original email and the normalised email, rating, consent evidence, withdrawal timestamp, the three moderation flags, timestamps and the `deleted_at` deletion marker from §4.7, including the composite indexes on the predicate columns, the favourite ordering columns, the creation timestamp and the normalised email, plus the `UNIQUE (id, space_id)` index, and verify against the disposable test database that the table is created and rolled back cleanly
- [ ] 6.2 Create the `Testimonial` model with the `#[Fillable]` attribute, Laravel's native `SoftDeletes` trait, the datetime and boolean casts, the `space` and `testimonialValues` relationships, and an email handling rule in which `email` preserves the respondent's original representation subject only to input validation while `email_normalized` holds the trimmed, lowercase derivation, kept in step on create and on update, and verify a Pest test asserts the original representation is preserved, the normalised form is derived, and the normalised form is recomputed when the owner corrects the address
- [ ] 6.3 Verify that neither the model nor the migration applies provider-specific dot removal or plus-address stripping, and that user account email normalisation remains governed by the existing authentication design
- [ ] 6.4 Create `app/Models/Concerns/PubliclyVisible.php` with `scopePubliclyVisible()` applying all six canonical conditions including the parent-space condition via `whereHas('space', …)` and checking `consent_withdrawn_at IS NULL` explicitly, and verify a Pest test asserts a fully eligible testimonial is returned and each of the six failing conditions excludes it
- [ ] 6.5 Add a Pest test asserting the scope excludes a testimonial whose parent space is archived or deleted without any additional space filter being applied, and that the scope still excludes deleted testimonials when the query explicitly requests soft-deleted rows
- [ ] 6.6 Add a Pest test asserting the model rejects an attempt to change the consent timestamp, the disclosure version, the withdrawal timestamp, the parent space reference or the creation timestamp, that the consent evidence and the creation timestamp are also immune to ordinary mass assignment, that an explicitly authorised withdrawal operation is nevertheless able to set the withdrawal timestamp, and that an edit to the text updates the updated timestamp and leaves the creation timestamp unchanged
- [ ] 6.7 Add a Pest test asserting two testimonials may share an email address, that a deleted testimonial is excluded from the owner's space count, and that its answers remain stored

## 7. Variable answer store

- [ ] 7.1 Create the `testimonial_values` migration with the testimonial, field and integrity space references, the nullable value and timestamps from §4.8, including the unique `(testimonial_id, space_field_id)` index, the `UNIQUE (id, space_id)` index, the indexes on the field and space references, and the two composite foreign keys to `testimonials (id, space_id)` and `space_fields (id, space_id)`, and verify against the disposable test database that the table is created and rolled back cleanly
- [ ] 7.2 Create the `TestimonialValue` model with its casts and its `testimonial` and `spaceField` relationships, and verify a Pest test asserts the space reference on a created value is derived from the trusted parent testimonial's space rather than any value supplied in the request
- [ ] 7.3 Add a database-level Pest test asserting the composite foreign keys reject an answer whose field belongs to another space, reject an answer whose testimonial belongs to another space, and reject an answer whose space reference disagrees with either parent — proving rejection comes from the constraint, not only from application validation
- [ ] 7.4 Add a Pest test asserting a duplicate answer for the same testimonial and field is rejected, and that a null value is accepted

## 8. Embeds schema and models

- [ ] 8.1 Create the `embeds` migration with the space reference, unique `char(26)` public identifier, name, layout, colour mode, background colour, animation toggle, spacing and card presets, the display-options JSON and timestamps from §4.9, including the `UNIQUE (id, space_id)` index, and verify against the disposable test database that the table is created and rolled back cleanly
- [ ] 8.2 Create the `Embed` model with the `EmbedLayout` and `EmbedThemeMode` casts, the JSON cast for the display toggles, the `space` and `embedFieldVisibility` relationships, and a ULID-based `public_id` generated on create, and verify a Pest test asserts a created embed has a unique 26-character public identifier
- [ ] 8.3 Create the `embed_field_visibility` migration with the embed, field and integrity space references, the visible flag defaulting to false and timestamps from §4.10, including the unique `(embed_id, space_field_id)` index and **both** composite foreign keys — `(embed_id, space_id)` → `embeds (id, space_id)` and `(space_field_id, space_id)` → `space_fields (id, space_id)` — and verify against the disposable test database that the table is created and rolled back cleanly
- [ ] 8.4 Create the `EmbedFieldVisibility` model with its casts and relationships, and verify a Pest test asserts a missing row is treated as not visible and a created row defaults to not visible
- [ ] 8.5 Add a database-level Pest test asserting the composite foreign keys reject an embed field visibility row whose field belongs to another space, reject a row whose embed belongs to another space, and reject a row whose space reference disagrees with either parent — proving rejection comes from the constraint, not only from application validation — and that the space reference is derived from the embed rather than accepted from client input

## 9. Webhook ledger schema and model

- [ ] 9.1 Create the `webhook_events` migration with the unique Stripe event identifier, event type, redacted payload, status, arrival and processing timestamps, attempt counter and sanitised last error from §4.11, including the composite index on status and arrival time, and verify against the disposable test database that the table is created and rolled back cleanly
- [ ] 9.2 Create the `WebhookEvent` model with the `WebhookEventStatus` cast, the JSON cast for the payload, and a redactor that strips customer email addresses, phone numbers and billing addresses recursively from the payload before it is stored, and verify a Pest test asserts a customer email is absent from the stored payload
- [ ] 9.3 Add a Pest test asserting the Stripe event identifier is unique, that the ledger holds no foreign key to any product table, and that a failed event retains its payload after the configured retention window

## 10. Ownership scopes and cross-cutting model behaviour

- [ ] 10.1 Create `app/Models/Concerns/BelongsToUserThroughSpace.php` with `scopeOwnedBy()` resolving ownership through the space relationship, and apply it to `Testimonial`, `TestimonialValue`, `SpaceField`, `Embed` and `EmbedFieldVisibility`, and verify a Pest test asserts a scoped query for account A returns no record belonging to account B
- [ ] 10.2 Add the `timezone` property and the `spaces` relationship to the `User` model, and the `plan_id`, `current_period_start` and `current_period_end` properties and the `plan` relationship to the `Subscription` model, and verify `php artisan test` passes with both models resolving their new relations
- [ ] 10.3 Verify the model `#[Fillable]` and `#[Hidden]` attribute style is used consistently on every new model, matching the existing `User` model, and that no new model exposes a password or secret field
- [ ] 10.4 Run `vendor/bin/pint --format agent` and `vendor/bin/phpstan analyse` and verify both report no errors across the whole change

## 11. Factories

- [ ] 11.1 Create factories for `Plan`, `PlanStripePrice`, `Space`, `SpaceField`, `Testimonial`, `TestimonialValue`, `Embed`, `EmbedFieldVisibility` and `WebhookEvent`, following the style of the existing `UserFactory`, and verify each factory produces a valid persisted model
- [ ] 11.2 Add factory states for a space's soft-deleted and archived states and a testimonial's consented, withdrawn, hidden and Wall-of-Love-selected states, with the soft-deleted states produced through the native `SoftDeletes` trait so the deletion marker and the query scope agree, and verify a Pest test asserts each state persists the intended column values
- [ ] 11.3 Add a factory state that creates a space with the six predefined field definitions in their documented default modes, and verify a Pest test asserts the created space has exactly those six fields with the documented modes and public-display eligibility

## 12. Verification

- [ ] 12.1 Verify the effective testing database configuration before running any destructive test command, confirm it points at a dedicated disposable MySQL test database rather than the development or production database, and record the confirmation — the default `phpunit.xml` configuration uses SQLite `:memory:`, which cannot demonstrate MySQL composite-foreign-key rejection
- [ ] 12.2 Against that disposable MySQL test database only, run `php artisan migrate` and verify all eleven migrations apply without error, and run `php artisan migrate:rollback --step=11` to verify they revert cleanly
- [ ] 12.3 Against that disposable MySQL test database only, run the migration, foreign-key rejection and database-integrity tests and verify the composite foreign keys reject mismatched cross-space references — a SQLite run SHALL NOT be accepted as evidence that the integrity constraints hold
- [ ] 12.4 Confirm that no `migrate:fresh`, `db:wipe`, destructive rollback or database reset command was run against the development or production database, and that the development database was not migrated
- [ ] 12.5 After the test-database verification above has succeeded, apply the additive migrations to the development database only with explicit approval, and verify they apply without error
- [ ] 12.6 Run `php artisan db:seed --class=PlanSeeder` explicitly and verify the plan catalogue is created, the seeder is safe to run twice, and no demonstration space, embed or testimonial was created
- [ ] 12.7 Run the full test suite with `php artisan test` and verify every test passes
- [ ] 12.8 Run `npm run check` and `npm run types:check` and verify both report no errors
- [ ] 12.9 Verify against `docs/data-model.md` §17 that the planned acceptance tests covering plan enforcement, ownership isolation, the public visibility predicate, cross-space integrity, field handling, deletion and restoration, and the webhook ledger are either implemented here or explicitly deferred to the capability that owns them
- [ ] 12.10 Verify that the deferred capabilities remain deferred — the authorised restoration service, the controlled deletion and asset-cleanup service, the consent-withdrawal endpoint, the public form submission path, embed rendering, Stripe Checkout and webhook processing are NOT implemented by this change
