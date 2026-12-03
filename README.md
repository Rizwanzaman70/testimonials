# Testimonials

A testimonial management application developed as part of the Agentic Engineering course using Laravel, React, TypeScript, Tailwind CSS and MySQL.

## Installation

**Requirements:** PHP 8.3+, Composer, Node.js 22+ and MySQL 8.4.

1. Clone the repository.
2. Run `composer install` and `npm ci`.
3. Copy `.env.example` to `.env`.
4. Create a MySQL database and configure the database credentials in `.env`, using `DB_CONNECTION=mysql`.
5. Run the following commands:

- `php artisan key:generate`
- `php artisan migrate`
- `php artisan db:seed --class=PlanSeeder`
- `npm run build`
- `composer dev`

Access the application at http://localhost:8000. Email verification messages are logged by default.

## Implemented Features

- User authentication and email verification.
- Marketing homepage.
- Space creation and management.
- Space Switcher and per-Space navigation.
- Database architecture, ownership protection and subscription plan limits.
- Automated testing and CI quality checks.

## Incomplete Features

- Public testimonial collection (currently under development).
- Testimonial Inbox management.
- Wall of Love.
- Embeddable testimonial widgets.
- Stripe payment integration.

## Agentic Engineering Tools

| Tool              | Usage                                               |
| ----------------- | --------------------------------------------------- |
| PUKU CLI          | Primary AI development agent                        |
| OpenSpec          | Feature planning, specifications and implementation |
| Agent Skills      | Laravel development, OpenSpec and code quality      |
| Laravel Boost MCP | Framework development guidance                      |
| Git Worktrees     | Parallel homepage and Space Management development  |
| GitHub Actions    | Automated testing and validation                    |
| SonarCloud        | Code quality and duplication analysis               |

## Testing

Configure a separate disposable MySQL database named `testimonials_test` using the `DB_TEST_*` environment variables, then run `composer ci:check`.

## Documentation

- `docs/PRD.md` — Product requirements
- `docs/data-model.md` — Database architecture
- `openspec/` — Specifications and implementation history
