# Testimonials

A multi-tenant testimonial collection and management SaaS developed for the Agentic Engineering course. Businesses create shareable collection forms, receive customer feedback, moderate submissions and publish selected testimonials on external websites.

## Features

- Account registration, login, password reset and email verification.
- Space creation, editing, archiving, recovery and confirmed permanent deletion.
- Public collection forms with three themes, configurable predefined/custom fields, ratings and optional versioned consent.
- Private testimonial inbox with search, filters, pagination, favourites, editing, visibility and recovery.
- Account analytics with date ranges, unique submitters, timezone and plan usage.
- Public Wall of Love and independent masonry/carousel widgets, live preview and copyable iframe loader.
- Free/Pro quota enforcement, billing page, sandbox Checkout and Customer Portal integration.
- Durable private asset cleanup, signed Stripe webhook processing, retries and payload retention.

**Status:** all planned feature groups are implemented, including account timezone settings. Final local regression: 529 tests passed, zero failed, 2,034 assertions. Final integration PR #12 is merged; GitHub Actions and SonarCloud checks passed. On 2026-12-04, the owner verified browser profile-photo uploads, real Stripe sandbox Checkout, a paid test invoice, Customer Portal access, signed webhook delivery (HTTP 200), and local Pro activation. Production payments are disabled.

## Technology stack

Laravel 13, PHP, MySQL 8.4, Inertia 3, React 19, TypeScript, Tailwind CSS 4, shadcn/ui, Laravel Fortify, Cashier, Wayfinder, Pest, Pint, PHPStan/Larastan and OpenSpec.

## Run locally (Windows PowerShell)

Requirements: PHP 8.3+ compatible with the Composer lockfile (including PDO MySQL, GD, cURL and mbstring), Composer, compatible Node.js 22+ and npm, and MySQL 8.4. Use a current supported Node 22 or newer LTS release.

```powershell
git clone https://github.com/Rizwanzaman70/testimonials.git
cd testimonials
composer install
npm ci
Copy-Item .env.example .env
php artisan key:generate
```

Only copy the environment file and generate the key on a fresh installation. Do not overwrite an existing environment or rotate an existing application key. The private repository requires granted GitHub access.

Create a development MySQL database named `testimonials`, then edit the local ignored `.env`:

```dotenv
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=testimonials
DB_USERNAME=your_local_database_user
DB_PASSWORD=your_local_database_password
```

```powershell
php artisan migrate
php artisan db:seed --class=PlanSeeder
php artisan wayfinder:generate --with-form
npm run build
composer dev
```

Open http://localhost:8000. Keep the terminal running. If the development runner is unavailable, use `php artisan serve --host=127.0.0.1 --port=8000` after building assets. Register an account and use the verification link from your local mail setup. The default development mailer writes messages to the Laravel log; never share verification tokens or log files publicly.

Private avatar files are served by authorized application endpoints; no public storage symlink is required for these files. If PHP reports `File upload error - unable to create a temporary file`, create a writable private temporary directory outside the web root and set `upload_tmp_dir` and `sys_temp_dir` in the active `php.ini`, then restart the PHP server. Keep GD enabled. The application accepts JPEG, PNG and WebP photos up to 2 MB and 2048 × 2048 pixels. Local failed attempts also count toward submission rate limits; refresh the form after clearing the cache only in an isolated local environment.

## Plans and Stripe sandbox

| Plan | Monthly development price | Spaces | Testimonials per Space |
| ---- | ------------------------: | -----: | ---------------------: |
| Free |                     USD 0 |      3 |                    100 |
| Pro  |                  USD 9.99 |     25 |                  1,000 |

Archived Spaces count toward usage; soft-deleted records do not. Downgrades retain existing data and restrict new writes when applicable limits are reached. USD pricing is provisional, not confirmed for production.

Checkout is disabled by default. Follow [Stripe sandbox setup](docs/stripe-testing.md) to configure a matching test Price and credentials. Never commit real secrets. Sandbox Checkout, portal access and subscription synchronization were verified on 2026-12-04. The owner reported completing the remaining local checks; detailed cancellation/downgrade evidence was not captured in this record. Live billing is intentionally unsupported.

## Scheduled maintenance

In local development run `php artisan schedule:work` in a separate terminal; in deployment configure the Laravel scheduler and supervise it.

- Hourly: `testimonials:purge-expired` removes expired recoverable records and retries durable private asset cleanup.
- Every 15 minutes: `testimonials:maintain-webhooks` retries unresolved Stripe events and prunes old processed payloads.

Check `php artisan schedule:list` to confirm both registrations. Do not run purge commands against valuable data just for demonstration. The default recovery period is 30 days.

## Quality checks

Create a separate disposable MySQL database named exactly `testimonials_test`. Set the `DB_TEST_*` variables in your local environment to credentials for that database. The test database guard rejects an incorrect connection or database before destructive test setup. Never point the tests at development or production data.

```powershell
php artisan config:clear
php artisan wayfinder:generate --with-form
npm run build
composer ci:check
openspec.cmd validate --all --strict
```

OpenSpec must be installed for the final command; on other platforms use `openspec validate --all --strict`. CI runs regression and code quality checks on pull requests. The Stripe tests do not make real payments.

## Agentic engineering workflow

| Tool / technique                   | Use in this project                                                                  |
| ---------------------------------- | ------------------------------------------------------------------------------------ |
| PUKU CLI                           | Primary course development agent; repository analysis and feature implementation     |
| Agent skills                       | Laravel development and OpenSpec workflows in the project skill configuration        |
| OpenSpec                           | Proposals, designs, requirement deltas, task checklists and archived feature history |
| Laravel Boost MCP                  | Framework context and development guidance                                           |
| Git worktrees                      | Parallel homepage and Space Management work on isolated branches                     |
| GitHub                             | Feature branches, review, merge history and subsequent implementation assistance     |
| GitHub Actions and SonarQube Cloud | Automated quality gates, testing and security/duplication feedback                   |

The project uses incremental plan → implement → verify cycles. Local verification and human review precede merges. See [PRD audit](docs/acceptance-audit.md) for evidence and limitations, and [submission checklist](docs/submission-checklist.md) for the demonstration.

## Documentation

- [Reconciled PRD](docs/PRD.md) and [instructor alignment](docs/instructor-alignment.md) — design baseline and assumptions.
- [Data model](docs/data-model.md) and [ERD](docs/ERD.md) — architecture and current schema additions.
- [Acceptance audit](docs/acceptance-audit.md) — implementation status and remaining verification.
- [Stripe sandbox guide](docs/stripe-testing.md) — optional external setup.
- [Submission checklist](docs/submission-checklist.md) — evidence and recording plan.
- [Agent rules](AGENTS.md) and [course rules](CLAUDE.md) — development constraints.
- [OpenSpec](openspec/) — active specifications and implementation history.
