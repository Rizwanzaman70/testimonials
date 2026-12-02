# Tasks

## 0. Testing environment safety

- [x] 0.1 Establish a dedicated, disposable MySQL test database for this change and verify the effective testing database configuration resolves to it — the default `phpunit.xml` configuration uses SQLite `:memory:`, which cannot demonstrate MySQL composite-foreign-key rejection
- [x] 0.2 Confirm that no `migrate:fresh`, `db:wipe`, destructive rollback or database reset command will be run against the development or production database, and that every migration and rollback command in this change targets the disposable test database only
- [x] 0.3 Confirm that the development database is migrated only after the test-database verification has succeeded, and only with explicit approval

## 1. Configuration and shared enums

- [x] 1.1 Create `config/testimonials.php` with the `themes` key (Minimal, Bold, Classic and their token sets) and verify `php artisan config:show testimonials.themes` lists all three theme slugs
- [x] 1.2 Add the `fields` key to `config/testimonials.php` (max custom fields per space, max label length, max short and long answer lengths, max predefined fields) and verify each limit is readable via `config('testimonials.fields.*')`
- [x] 1.3 Add the `plans`, `retention`, `analytics`, `rate_limits`, `disclosure` and `stripe` keys to `config/testimonials.php`, including a `disclosure.versions` map holding the version key `2026-11` and its wording, and verify `php artisan config:show testimonials.disclosure.versions` resolves the wording
- [x] 1.4 Create the backed enums `SpaceStatus`, `FieldType`, `FieldMode`, `FieldLifecycle`, `EmbedLayout`, `EmbedThemeMode`, `WebhookEventStatus` and `BillingInterval` under `app/Enums/` with the exact allowed values from `docs/data-model.md` §7.3, and verify a Pest unit test asserts each enum's cases match that list
- [x] 1.5 Add a dedicated `stripe` channel to `config/logging.php` with driver, path and retention driven by environment variables, and verify `php artisan config:show logging.channels.stripe` resolves without error
- [x] 1.6 Run `vendor/bin/pint --format agent` and `vendor/bin/phpstan analyse` and verify both report no errors for the files added in this group

## 2. Plan catalogue schema

- [x] 2.1 Create the `plans` migration with the columns, defaults, unique slug index, indexed Stripe Price identifier and availability flag from `docs/data-model.md` §4.2, and verify against the disposable test database that `php artisan migrate` creates the table and `php artisan migrate:rollback` removes it
- [x] 2.2 Create the `plan_stripe_prices` migration with the plan reference, unique Stripe Price identifier, price snapshot, currency and availability flag, and the RESTRICT delete rule from §4.3, and verify against the disposable test database that a migration rollback removes the table cleanly
- [x] 2.3 Create the `add_plan_and_period_columns_to_subscriptions_table` migration adding a nullable `plan_id` reference with SET NULL, plus nullable `current_period_start` and `current_period_end`, and verify every pre-existing Cashier column still exists afterwards
- [x] 2.4 Add a Pest test asserting the `plans` table's columns, defaults and indexes, and asserting `plan_stripe_prices` rejects a duplicate Stripe Price identifier and refuses to delete a mapping whose plan still exists

## 3. Plan models, seeder and entitlement data

- [x] 3.1 Create the `Plan` model with the `#[Fillable]` attribute style used by the existing `User` model, the enum casts, and the `planStripePrices` and `subscriptions` relationships, and verify `php artisan test` passes with the model resolving a seeded plan
- [x] 3.2 Create the `PlanStripePrice` model with its casts and relationships, and verify a Pest test asserts a mapping resolves back to its plan and that its stored price snapshot is independent of the plan's current price
- [x] 3.3 Create `Database\Seeders\PlanSeeder` keyed on slug, reading the Free tier (0, 3 spaces, 100 per space) and the Pro tier (999 minor units, 25 spaces, 1000 per space) from `config/testimonials.php`, creating a plan only when the slug does not already exist, and verify a Pest test asserts both rows exist with the expected values after seeding
- [x] 3.4 Add a Pest test asserting the seeder is idempotent — running it twice leaves exactly two plans — and asserting it does not overwrite an existing Pro Stripe Price mapping with a different identifier, does not reprice an existing plan, does not repoint an active Stripe Price identifier, and does not overwrite an existing plan's limits
- [x] 3.5 Inspect the existing `DatabaseSeeder` before changing it, then wire `PlanSeeder` into it only if appropriate, preserving its existing behaviour, and verify the plan catalogue with an explicit `php artisan db:seed --class=PlanSeeder` rather than running unrelated seeders

## 4. Spaces schema and model

- [x] 4.1 Create the `add_timezone_to_users_table` migration adding a `timezone` string column defaulting to `UTC`, and verify a newly created account stores `UTC` and an explicitly set IANA identifier persists
- [x] 4.2 Create the `spaces` migration with the title, subtitle, prompt, unique slug, `deleted_slug`, unique `char(26)` public identifier, theme, rating toggle, status, deletion marker and timestamps from `docs/data-model.md` §4.5, including the indexes on owner, slug, deleted slug, public identifier and the owner/status/deletion composite, and verify against the disposable test database that the table is created and rolled back cleanly
- [x] 4.3 Create the `Space` model with the `#[Fillable]` attribute, the `SpaceStatus` cast, Laravel's native `SoftDeletes` trait, the `owner`, `spaceFields`, `testimonials`, `embeds` and `testimonialValues` relationships, and a ULID-based `public_id` generated on create, and verify a Pest test asserts a created space has a 26-character public identifier and a unique slug
- [x] 4.4 Add a Pest test asserting the slug is globally unique, the public identifier is globally unique and unchanged after a slug edit, and that marking a space as deleted releases the slug while preserving it in `deleted_slug`
- [x] 4.5 Add a Pest test asserting the owner's space count excludes spaces marked as deleted but includes archived spaces, that normal queries exclude deleted spaces by default, that the authorised recovery path reaches them by opting back in, and that soft-deleting a space does not mark its testimonials, fields or embeds as deleted

## 5. Respondent field schema and model

- [x] 5.1 Create the `space_fields` migration with the stable key, label, field type, predefined flag, single `mode` column, display order, public-display eligibility, lifecycle state and timestamps from §4.6, including the unique `(space_id, field_key)` index, the `(space_id, display_order)` index and the `UNIQUE (id, space_id)` index required by the composite foreign keys, and verify against the disposable test database that the table is created and rolled back cleanly
- [x] 5.2 Create the `SpaceField` model with the `FieldType`, `FieldMode` and `FieldLifecycle` casts, the `space` relationship, and a `field_key` that is generated on create for custom fields and never changes, and verify a Pest test asserts a renamed label leaves the key untouched
- [x] 5.3 Add a Pest test asserting a duplicate `(space_id, field_key)` pair is rejected while the same key in a different space is accepted
- [x] 5.4 Add a Pest test asserting the predefined field set exposes the six fixed keys with their fixed types, and that a custom field defaults to not publicly displayable and to a generated key

## 6. Testimonials schema and model

- [x] 6.1 Create the `testimonials` migration with the typed core columns, the original email and the normalised email, rating, consent evidence, withdrawal timestamp, the three moderation flags, timestamps and the `deleted_at` deletion marker from §4.7, including the composite indexes on the predicate columns, the favourite ordering columns, the creation timestamp and the normalised email, plus the `UNIQUE (id, space_id)` index, and verify against the disposable test database that the table is created and rolled back cleanly
- [x] 6.2 Create the `Testimonial` model with the `#[Fillable]` attribute, Laravel's native `SoftDeletes` trait, the datetime and boolean casts, the `space` and `testimonialValues` relationships, and an email handling rule in which `email` preserves the respondent's original representation subject only to input validation while `email_normalized` holds the trimmed, lowercase derivation, kept in step on create and on update, and verify a Pest test asserts the original representation is preserved, the normalised form is derived, and the normalised form is recomputed when the owner corrects the address
- [x] 6.3 Verify that neither the model nor the migration applies provider-specific dot removal or plus-address stripping, and that user account email normalisation remains governed by the existing authentication design
- [x] 6.4 Create `app/Models/Concerns/PubliclyVisible.php` with `scopePubliclyVisible()` applying all six canonical conditions including the parent-space condition via `whereHas('space', …)` and checking `consent_withdrawn_at IS NULL` explicitly, and verify a Pest test asserts a fully eligible testimonial is returned and each of the six failing conditions excludes it
- [x] 6.5 Add a Pest test asserting the scope excludes a testimonial whose parent space is archived or deleted without any additional space filter being applied, and that the scope still excludes deleted testimonials when the query explicitly requests soft-deleted rows
- [x] 6.6 Add a Pest test asserting the model rejects an attempt to change the consent timestamp, the disclosure version, the withdrawal timestamp, the parent space reference or the creation timestamp, that the consent evidence and the creation timestamp are also immune to ordinary mass assignment, that an explicitly authorised withdrawal operation is nevertheless able to set the withdrawal timestamp, and that an edit to the text updates the updated timestamp and leaves the creation timestamp unchanged
- [x] 6.7 Add a Pest test asserting two testimonials may share an email address, that a deleted testimonial is excluded from the owner's space count, and that its answers remain stored

## 7. Variable answer store

- [x] 7.1 Create the `testimonial_values` migration with the testimonial, field and integrity space references, the nullable value and timestamps from §4.8, including the unique `(testimonial_id, space_field_id)` index, the `UNIQUE (id, space_id)` index, the indexes on the field and space references, and the two composite foreign keys to `testimonials (id, space_id)` and `space_fields (id, space_id)`, and verify against the disposable test database that the table is created and rolled back cleanly
- [x] 7.2 Create the `TestimonialValue` model with its casts and its `testimonial` and `spaceField` relationships, and verify a Pest test asserts the space reference on a created value is derived from the trusted parent testimonial's space rather than any value supplied in the request
- [x] 7.3 Add a database-level Pest test asserting the composite foreign keys reject an answer whose field belongs to another space, reject an answer whose testimonial belongs to another space, and reject an answer whose space reference disagrees with either parent — proving rejection comes from the constraint, not only from application validation
- [x] 7.4 Add a Pest test asserting a duplicate answer for the same testimonial and field is rejected, and that a null value is accepted

## 8. Embeds schema and models

- [x] 8.1 Create the `embeds` migration with the space reference, unique `char(26)` public identifier, name, layout, colour mode, background colour, animation toggle, spacing and card presets, the display-options JSON and timestamps from §4.9, including the `UNIQUE (id, space_id)` index, and verify against the disposable test database that the table is created and rolled back cleanly
- [x] 8.2 Create the `Embed` model with the `EmbedLayout` and `EmbedThemeMode` casts, the JSON cast for the display toggles, the `space` and `embedFieldVisibility` relationships, and a ULID-based `public_id` generated on create, and verify a Pest test asserts a created embed has a unique 26-character public identifier
- [x] 8.3 Create the `embed_field_visibility` migration with the embed, field and integrity space references, the visible flag defaulting to false and timestamps from §4.10, including the unique `(embed_id, space_field_id)` index and **both** composite foreign keys — `(embed_id, space_id)` → `embeds (id, space_id)` and `(space_field_id, space_id)` → `space_fields (id, space_id)` — and verify against the disposable test database that the table is created and rolled back cleanly
- [x] 8.4 Create the `EmbedFieldVisibility` model with its casts and relationships, and verify a Pest test asserts a missing row is treated as not visible and a created row defaults to not visible
- [x] 8.5 Add a database-level Pest test asserting the composite foreign keys reject an embed field visibility row whose field belongs to another space, reject a row whose embed belongs to another space, and reject a row whose space reference disagrees with either parent — proving rejection comes from the constraint, not only from application validation — and that the space reference is derived from the embed rather than accepted from client input

## 9. Webhook ledger schema and model

- [x] 9.1 Create the `webhook_events` migration with the unique Stripe event identifier, event type, redacted payload, status, arrival and processing timestamps, attempt counter and sanitised last error from §4.11, including the composite index on status and arrival time, and verify against the disposable test database that the table is created and rolled back cleanly
- [x] 9.2 Create the `WebhookEvent` model with the `WebhookEventStatus` cast, the JSON cast for the payload, and a redactor that strips customer email addresses, phone numbers and billing addresses recursively from the payload before it is stored, and verify a Pest test asserts a customer email is absent from the stored payload
- [x] 9.3 Add a Pest test asserting the Stripe event identifier is unique, that the ledger holds no foreign key to any product table, and that a failed event retains its payload after the configured retention window

## 10. Ownership scopes and cross-cutting model behaviour

- [x] 10.1 Create `app/Models/Concerns/BelongsToUserThroughSpace.php` with `scopeOwnedBy()` resolving ownership through the space relationship, and apply it to `Testimonial`, `TestimonialValue`, `SpaceField`, `Embed` and `EmbedFieldVisibility`, and verify a Pest test asserts a scoped query for account A returns no record belonging to account B
- [x] 10.2 Add the `timezone` property and the `spaces` relationship to the `User` model, and the `plan_id`, `current_period_start` and `current_period_end` properties and the `plan` relationship to the `Subscription` model, and verify `php artisan test` passes with both models resolving their new relations
- [x] 10.3 Verify the model `#[Fillable]` and `#[Hidden]` attribute style is used consistently on every new model, matching the existing `User` model, and that no new model exposes a password or secret field
- [x] 10.4 Run `vendor/bin/pint --format agent` and `vendor/bin/phpstan analyse` and verify both report no errors across the whole change

## 11. Factories

- [x] 11.1 Create factories for `Plan`, `PlanStripePrice`, `Space`, `SpaceField`, `Testimonial`, `TestimonialValue`, `Embed`, `EmbedFieldVisibility` and `WebhookEvent`, following the style of the existing `UserFactory`, and verify each factory produces a valid persisted model
- [x] 11.2 Add factory states for a space's soft-deleted and archived states and a testimonial's consented, withdrawn, hidden and Wall-of-Love-selected states, with the soft-deleted states produced through the native `SoftDeletes` trait so the deletion marker and the query scope agree, and verify a Pest test asserts each state persists the intended column values
- [x] 11.3 Add a factory state that creates a space with the six predefined field definitions in their documented default modes, and verify a Pest test asserts the created space has exactly those six fields with the documented modes and public-display eligibility

## 12. Verification

- [x] 12.1 Verify the effective testing database configuration before running any destructive test command, confirm it points at a dedicated disposable MySQL test database rather than the development or production database, and record the confirmation — the default `phpunit.xml` configuration uses SQLite `:memory:`, which cannot demonstrate MySQL composite-foreign-key rejection
- [x] 12.2 Against that disposable MySQL test database only, run `php artisan migrate` and verify all eleven migrations apply without error, and run `php artisan migrate:rollback --step=11` to verify they revert cleanly
- [x] 12.3 Against that disposable MySQL test database only, run the migration, foreign-key rejection and database-integrity tests and verify the composite foreign keys reject mismatched cross-space references — a SQLite run SHALL NOT be accepted as evidence that the integrity constraints hold
- [x] 12.4 Confirm that no `migrate:fresh`, `db:wipe`, destructive rollback or database reset command was run against the development or production database, and that the development database was not migrated
- [x] 12.5 After the test-database verification above has succeeded, apply the additive migrations to the development database only with explicit approval, and verify they apply without error
- [x] 12.6 Run `php artisan db:seed --class=PlanSeeder` explicitly and verify the plan catalogue is created, the seeder is safe to run twice, and no demonstration space, embed or testimonial was created
- [x] 12.7 Run the full test suite with `php artisan test` and verify every test passes
- [x] 12.8 Run `npm run check` and `npm run types:check` and verify both report no errors
- [x] 12.9 Verify against `docs/data-model.md` §17 that the planned acceptance tests covering plan enforcement, ownership isolation, the public visibility predicate, cross-space integrity, field handling, deletion and restoration, and the webhook ledger are either implemented here or explicitly deferred to the capability that owns them
- [x] 12.10 Verify that the deferred capabilities remain deferred — the authorised restoration service, the controlled deletion and asset-cleanup service, the consent-withdrawal endpoint, the public form submission path, embed rendering, Stripe Checkout and webhook processing are NOT implemented by this change

### 13.0 Verification results

The verification below was run exclusively against the disposable MySQL database
`testimonials_test`, on the `mysql_testing` connection. The development database `Testimonials`
was not migrated, seeded, or reset at any point.

#### 13.0.1 Test-database verification (disposable `testimonials_test`)

| Check                                                           | Result                                                                                                                                                                                              |
| --------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `php artisan test`                                              | **324 passed, 746 assertions, 0 failures** (16.86s)                                                                                                                                                 |
| `php artisan migrate` on `testimonials_test`                    | 11 product migrations applied without error                                                                                                                                                         |
| `php artisan migrate:rollback --step=11` on `testimonials_test` | 11 migrations reverted cleanly, in reverse dependency order                                                                                                                                         |
| `php artisan migrate` re-run on `testimonials_test`             | 11 migrations re-applied without error                                                                                                                                                              |
| Composite foreign keys                                          | `testimonial_values` → `testimonials (id, space_id)` and → `space_fields (id, space_id)`; `embed_field_visibility` → `embeds (id, space_id)` and → `space_fields (id, space_id)` — all four present |
| Delete rules                                                    | `testimonial_values.space_field_id` **RESTRICT**; `testimonial_values.testimonial_id` CASCADE; `embed_field_visibility.*` CASCADE (unchanged)                                                       |
| `CHECK` constraints                                             | `testimonials_rating_range_check` = `((`rating` is null) or (`rating` between 1 and 5))`; `embeds_item_limit_range_check` = (`item_limit` between 1 and 50)                                         |
| `embeds.item_limit`                                             | `smallint unsigned`, `NOT NULL`, default `12`                                                                                                                                                       |
| Composite unique indexes                                        | `testimonials (id, space_id)`, `space_fields (id, space_id)`, `embeds (id, space_id)` — all present                                                                                                 |
| `vendor/bin/pint --test`                                        | **PASS** — 129 files, 0 style issues                                                                                                                                                                |
| `vendor/bin/phpstan analyse`                                    | **No errors**                                                                                                                                                                                       |
| `npm run types:check`                                           | **No errors** (`tsc --noEmit`)                                                                                                                                                                      |
| `npm run check`                                                 | **All 86 files correctly formatted**; no warnings or lint errors in 64 files                                                                                                                        |
| `npm run build`                                                 | **Built successfully** in 2.06s                                                                                                                                                                     |
| `openspec validate implement-data-model --strict`               | **"Change 'implement-data-model' is valid"** — no warnings, no errors                                                                                                                               |
| Product migration count                                         | **11** (unchanged)                                                                                                                                                                                  |
| Development database                                            | 11 product migrations still `Pending`; **0** product tables present; 12 tables total (starter kit only) — untouched                                                                                 |

#### 13.0.2 Development-database verification (`Testimonials`, run 2026-12-02)

Task 12.5 was executed separately, after the disposable test-database verification above had
succeeded and with explicit approval. The development database is the MySQL database
`Testimonials` on `127.0.0.1:3306`, resolved as `database.default = mysql` through
`config/database.php` and the `DB_*` environment values. No `migrate:fresh`, `db:wipe`,
destructive rollback or database reset was run against it; only the additive `php artisan migrate`
was applied.

| Check                                             | Result                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| ------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Effective development connection                  | `mysql` → `Testimonials` @ `127.0.0.1:3306` (confirmed via `config/database.php` and `DB::select('SELECT DATABASE()')`)                                                                                                                                                                                                                                                                                                                                                                                                  |
| Pending product migrations before the run         | **11** (`migrate:status` reported every product migration as `Pending`; the 10 starter-kit and Cashier migrations were already `Ran`)                                                                                                                                                                                                                                                                                                                                                                                    |
| Backup before migrating                           | `mysqldump --single-transaction --routines --triggers --events` of `Testimonials` → `testimonials-dev-pre-migrate-20261202-171525.sql` (590 KiB, 12 tables, "Dump completed" marker)                                                                                                                                                                                                                                                                                                                                     |
| Backup location and credential handling           | Written **outside the repository** to the session scratchpad `db-backups/` directory, so it is unreachable by Git; the password was passed through a temporary `--defaults-extra-file` (mode 600) that was deleted afterwards, and a grep confirms the dump contains no credential string                                                                                                                                                                                                                                |
| Backup restorability                              | Restored into a throwaway `testimonials_backup_verify` database: 12 tables recreated with matching row counts (users 0, sessions 20, cache 5, migrations 10); the verify database was then dropped                                                                                                                                                                                                                                                                                                                       |
| `php artisan migrate` against `Testimonials`      | **11 product migrations applied without error**, recorded in batch 3                                                                                                                                                                                                                                                                                                                                                                                                                                                     |
| `php artisan migrate:status` after the run        | All 21 migrations `Ran`; **0** pending                                                                                                                                                                                                                                                                                                                                                                                                                                                                                   |
| Development table count                           | 12 → **21** (9 new product tables added: `plans`, `plan_stripe_prices`, `spaces`, `space_fields`, `testimonials`, `testimonial_values`, `embeds`, `embed_field_visibility`, `webhook_events`). The remaining 2 of the 11 product migrations are `ALTER`-based column changes (`users.timezone`, `subscriptions.plan_id`/period columns) and add no table. Verified by read-only query against `information_schema.TABLES`: 21 base tables present, and the pre-migration dump contains 12 `CREATE TABLE` statements                                                                                                                                            |
| `php artisan db:seed --class=PlanSeeder`          | **Ran successfully**; exactly 2 plans created                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| Plan catalogue — Free                             | `slug=free`, `name=Free`, `price_amount=0`, `currency=usd`, `billing_interval=month`, `max_spaces=3`, `max_testimonials_per_space=100`, `is_active=1`                                                                                                                                                                                                                                                                                                                                                                    |
| Plan catalogue — Pro                              | `slug=pro`, `name=Pro`, `price_amount=999` (provisional, minor units), `currency=usd`, `billing_interval=month`, `max_spaces=25`, `max_testimonials_per_space=1000`, `is_active=1`                                                                                                                                                                                                                                                                                                                                       |
| Plan catalogue matches `config/testimonials.php`  | Both rows match the configured Free and Pro tiers exactly                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| Seeder idempotency on the development database    | Ran `PlanSeeder` a second time: still exactly **2** plans, limits and pricing unchanged, `plan_stripe_prices` still empty (no `STRIPE_PRO_PRICE_ID` is configured, so no Stripe mapping is created)                                                                                                                                                                                                                                                                                                                      |
| No demonstration data                             | `spaces` 0, `space_fields` 0, `testimonials` 0, `testimonial_values` 0, `embeds` 0, `embed_field_visibility` 0, `webhook_events` 0, `users` 0, `plan_stripe_prices` 0 — **only** the 2 catalogue plans exist                                                                                                                                                                                                                                                                                                             |
| Composite foreign keys                            | All four present: `testimonial_values` → `testimonials (id, space_id)` and → `space_fields (id, space_id)`; `embed_field_visibility` → `embeds (id, space_id)` and → `space_fields (id, space_id)`                                                                                                                                                                                                                                                                                                                       |
| Delete rules                                      | `testimonial_values.space_field_id` **RESTRICT**; `testimonial_values.testimonial_id` CASCADE; `embed_field_visibility.*` CASCADE (unchanged); `plan_stripe_prices.plan_id` RESTRICT; `subscriptions.plan_id` SET NULL                                                                                                                                                                                                                                                                                                   |
| `CHECK` constraints                               | `testimonials_rating_range_check` = `((`rating` is null) or (`rating` between 1 and 5))`; `embeds_item_limit_range_check` = (`item_limit` between 1 and 50)                                                                                                                                                                                                                                                                                                                                                              |
| `embeds.item_limit`                               | `smallint unsigned`, `NOT NULL`, default `12`                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| Composite unique indexes                          | `testimonials (id, space_id)`, `space_fields (id, space_id)`, `embeds (id, space_id)` — all present                                                                                                                                                                                                                                                                                                                                                                                                                      |
| Runtime constraint probes                         | Six transactional probes against the development database: `rating=9` and `rating=0` **rejected** by `testimonials_rating_range_check`; `item_limit=99` and `item_limit=0` **rejected** by `embeds_item_limit_range_check`; a `testimonial_values` row pointing at a field in another space, and one whose `space_id` disagreed with its parents, **rejected** by the composite foreign keys — every probe rolled back, leaving no residue                                                                               |
| `RESTRICT` behaviour                              | Deleting a field definition that already holds an answer is **rejected** (FK 1451); retiring the field instead preserves its collected answer; deleting the parent testimonial **cascades** its answers away                                                                                                                                                                                                                                                                                                             |
| Pre-existing authentication tables and records    | Intact — `users`, `password_reset_tokens`, `sessions` (20 rows), `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `passkeys` all present with their row counts preserved; `users` retains `id`, `name`, `email`, `password`, `timezone`, `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`; `subscriptions` retains every pre-existing Cashier column (`stripe_id`, `stripe_status`, `stripe_price`, …) alongside the new `plan_id`, `current_period_start`, `current_period_end` |
| External API calls                                | **None** — Stripe Checkout was not activated and no Stripe API call was made; `plan_stripe_prices` remains empty                                                                                                                                                                                                                                                                                                                                                                                                         |
| `openspec validate implement-data-model --strict` | **"Change 'implement-data-model' is valid"** — no warnings, no errors (re-run after the development-database migration)                                                                                                                                                                                                                                                                                                                                                                                                  |

The development-database verification surfaced an intermittent failure in the suite: the Faker
unique slug generator exceeded the `plans.slug` `varchar(64)` column in roughly 4.5% of draws.
Task 13.10 corrects the generator. The suite was then run **six consecutive times**, each
returning **324 passed, 746 assertions, 0 failures**.

All implementation tasks in this change are now complete. Task 12.5 is the last of them.

The capabilities deferred to their owning changes remain deferred and are **not** counted as
implementation tasks: the authorised restoration service, the controlled deletion and
asset-cleanup service, the consent-withdrawal endpoint, the public form submission path, embed
rendering, Stripe Checkout and webhook processing.

## 13. Instructor compatibility corrections

### 13.1 Historical answer protection

- [x] 13.1.1 Change the `testimonial_values.space_field_id` foreign key to `ON DELETE RESTRICT`, keeping both composite foreign keys and every cross-space guarantee, and keeping `testimonial_values.testimonial_id` on `ON DELETE CASCADE`
- [x] 13.1.2 Review `embed_field_visibility` deletion behaviour independently and retain its `ON DELETE CASCADE`, documenting that the two rules differ because the rows they govern differ in kind — the visibility table holds rendering preferences, not respondent data
- [x] 13.1.3 Correct the deferred permanent Space purge ordering in `docs/data-model.md` §5 and §12 so that testimonials are deleted before the space, since the restrict rule refuses to remove an answered field definition
- [x] 13.1.4 Add a database-level Pest test proving an answered field definition cannot be permanently deleted and that retiring a field preserves its collected answers

### 13.2 Rating constraint

- [x] 13.2.1 Add a MySQL `CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)` constraint to `testimonials`, declared with an explicit `ALTER TABLE` statement because the schema builder in this framework version offers no `check()` helper
- [x] 13.2.2 Add database-level Pest tests proving that `NULL`, `1` and `5` are accepted and that `0`, `6` and `200` are rejected

### 13.3 Embed configuration

- [x] 13.3.1 Add an `item_limit` column to `embeds` defaulting to 12, with a MySQL `CHECK (item_limit BETWEEN 1 AND 50)` constraint
- [x] 13.3.2 Update the `Embed` model, the `EmbedFactory` and `config/testimonials.php` to carry the item limit's default, minimum and maximum
- [x] 13.3.3 Add a reusable `HexColor` validation rule accepting only a six-digit `#RRGGBB` value
- [x] 13.3.4 Verify that embed rendering is NOT implemented by this change

### 13.4 Immutable public identifiers

- [x] 13.4.1 Create `app/Models/Concerns/HasImmutablePublicId.php` and apply it to `Space` and `Embed`, generating the identifier server-side on create and restoring the original value on save when the model already exists
- [x] 13.4.2 Remove `public_id` from the `#[Fillable]` attribute of both models so it is not writable through ordinary mass assignment
- [x] 13.4.3 Handle a uniqueness collision safely by generating a fresh identifier, and document the enforcement boundary honestly — mass-assignment guards and model events do not protect against raw database updates
- [x] 13.4.4 Add Pest tests covering mass assignment, direct attribute assignment followed by a save, and an ordinary slug or name change

### 13.5 Reserved slugs and field keys

- [x] 13.5.1 Hold the instructor's reserved Space slugs — `s`, `api`, `admin`, `login`, `register`, `dashboard`, `billing`, `embed`, `assets`, `up` — together with the internal route namespaces `w` and `widget`, in a single configuration source
- [x] 13.5.2 Create reusable `ReservedSlug` and `ReservedFieldKey` validation rules that read that configuration source rather than carrying their own lists
- [x] 13.5.3 Protect the core testimonial column names and the six predefined field keys against a custom field collision, while preserving the server-generated identifier for custom fields
- [x] 13.5.4 Add validation tests only — no controller, route or frontend page is added by this change

### 13.6 Publication consent protection

- [x] 13.6.1 Keep the existing six-condition `publiclyVisible` scope unchanged in substance
- [x] 13.6.2 Add a write-time guard that prevents an ordinary application operation from newly selecting a testimonial for the Wall of Love unless consent was granted and has not been withdrawn, without preventing a legitimate withdrawal, hiding or deletion of an already selected testimonial
- [x] 13.6.3 Verify that the public read scope remains independently protective even when inconsistent data is inserted directly into the database
- [x] 13.6.4 Add a Pest test for the write-time guard and a separate test for the read-time guarantee

### 13.7 Restoration and visibility tests

- [x] 13.7.1 Correct the audit's inaccurate restoration assumption — Laravel's `restore()` clears `deleted_at` only, and does not reset consent or moderation attributes — and record the corrected behaviour in the specifications and `docs/data-model.md`
- [x] 13.7.2 Add Pest tests covering: an eligible testimonial that is hidden leaves public results; unhiding restores it; soft deletion removes visibility; restoration restores visibility only when all six conditions hold; a non-consented, withdrawn or hidden testimonial remains excluded after restoration; and a deleted or archived parent Space still prevents public visibility
- [x] 13.7.3 Add a `published()` factory convenience state, and verify that the authorised restoration service is NOT implemented by this change

### 13.8 Test database safety

- [x] 13.8.1 Inspect the existing testing bootstrap and database configuration, and check the effective connection and database name **before** any destructive refresh or migration operation begins, rather than only in a test that runs after database setup
- [x] 13.8.2 Create `app/Testing/TestDatabaseGuard.php` and wire it into the `beforeRefreshingDatabase()` hook so the guard fails closed before `migrate:fresh` runs
- [x] 13.8.3 Verify that the guard refuses to operate on the development database, on any other database, on a non-testing connection, and on a driver that cannot demonstrate MySQL constraints
- [x] 13.8.4 Leave MySQL account privileges and server configuration unchanged, and record the lower-privilege dedicated account as a deferred operational recommendation

### 13.9 Documentation synchronisation

- [x] 13.9.1 Update the affected OpenSpec requirements and design decisions to reflect the corrected delete rules, the immutable public identifiers, the range constraints, the embed item limit, the reserved identifiers, the publication consent guard and the corrected restoration behaviour
- [x] 13.9.2 Update `docs/data-model.md` so that no migration instruction contradicts the implemented schema, and confirm the migration count remains eleven
- [x] 13.9.3 Correct the three existing Markdown formatting failures without altering unrelated requirements

### 13.10 Deterministic factory identifiers

- [x] 13.10.1 Replace `fake()->unique()->slug()` in `PlanFactory` with a bounded generator, because the Faker unique slug is built from a growing word pool and exceeds the `plans.slug` `varchar(64)` column in roughly 4.5% of draws (up to 95 characters), making the suite intermittently fail with `Data too long for column 'slug'`
- [x] 13.10.2 Apply the same correction to `SpaceFactory`, whose `spaces.slug` `varchar(120)` column tolerated the longest generated slug only narrowly
- [x] 13.10.3 Verify the replacement generator stays within the column limit and keeps its uniqueness guarantee, and confirm the suite passes across repeated consecutive runs

## 14. Deferred capabilities

The following capabilities are deliberately **not** implemented by this change. They are recorded here
as documentation, not as outstanding tasks, so that a later OpenSpec change does not silently omit
them. Nothing in this section is claimed as implemented by this change.

- The entitlement resolver and the subscription-state logic — deferred to the billing capability
- Transactional quota enforcement — deferred to the entitlement capability
- The Space creation service and the automatic creation of the six predefined fields — deferred to the space-management capability
- The field reactivation service — deferred to the field-management capability
- Dashboard analytics and the distinct-respondent aggregation — deferred to the analytics capability
- Representative MySQL `EXPLAIN` verification of the declared indexes — deferred to the performance-verification capability
- The public submission path — deferred to the collection capability
- Embed rendering — deferred to the widget capability
- The complete authorised restoration service and the permanent deletion service — deferred to the lifecycle capability
- Stripe Checkout and webhook processing — deferred to the billing capability
- The demonstration dataset execution — deferred to the seeding capability (see §15)

## 15. Demonstration dataset plan (corrected)

The instructor's reference dataset is retained for a subsequent change. This change does **not**
implement or execute a demonstration seeder. The corrections below are the plan of record for
that later change; they are documentation, not outstanding tasks of this change.

- Maya owns **two** Spaces, not three
- Dev has 152 testimonials across two Spaces, giving **151** distinct respondents before soft-delete exclusions, because Priya appears in both spaces' counts
- State explicitly whether the 140 and 12 counts include soft-deleted testimonials; the later change must fix and document one interpretation
- Ana belongs in the deleted-items view, not the normal inbox
- Job Title is required on `shiplog-reviews` only
- Maya derives the Free entitlement from the **absence** of a qualifying paid subscription
- Determine the Stripe identifiers from Cashier's actual schema before proposing any value; do not propose null Stripe identifiers without checking
- The seeder must use isolated fixtures, deterministic identifiers and collision checks
