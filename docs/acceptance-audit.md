# MVP acceptance audit

Date: 2026-12-04 (updated following local sandbox verification). Basis: reconciled PRD v2.0, merged feature branches, the current repository and reported local verification. This is an implementation-level audit, not a claim of production readiness or an independent exhaustive security audit.

## Requirements traceability

| PRD section                | Implementation and evidence                                                                                                                  | Status                                                                                     |
| -------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| 5.1 Authentication/account | Fortify, verified owner routes, email normalization; final timezone setting and validation tests                                             | Implemented; timezone regression passed                                                    |
| 5.2 Dashboard              | Account overview and per-Space dashboard, date ranges, unique normalized email count, chart, plan/usage, upgrade link                        | Implemented; DashboardAnalyticsTest                                                        |
| 5.3 Spaces                 | Create/edit, unique collection slug, public link, archive/unarchive, recoverable deletion, quota-safe restore                                | Implemented; Space Management and DataLifecycleTest                                        |
| 5.4 Fields                 | Six predefined fields, custom short/long text and URL, rating, order, modes, theme preview, field retirement and visibility guards           | Implemented; collection settings and field integrity tests                                 |
| 5.5 Collection             | Guest form, validation, quota, optional consent, replay protection, honeypot, rate limits and private avatar storage                         | Implemented; public collection regression suite                                            |
| 5.6 Inbox                  | Search/filter, favourite, selection, hide, edit, consent withdrawal, pagination, deletion and restoration                                    | Implemented; inbox and lifecycle tests                                                     |
| 5.7 Wall of Love           | Owner settings, independent field selection, guest display and scoped image endpoint                                                         | Implemented; WallOfLoveTest                                                                |
| 5.8 Embeds                 | Multiple widgets, masonry/carousel, live preview, style options, iframe loader, per-widget field visibility and public image checks          | Implemented; EmbeddableWidgetsTest and reported external embed check                       |
| 5.9 Consent                | Optional versioned disclosure, server-issued token, public eligibility predicate and withdrawal                                              | Implemented; collection and public display tests                                           |
| 5.10 Retention             | Configurable 30-day window, scoped restore, permanent-delete confirmation, relational deletion order, durable cleanup tasks, hourly schedule | Implemented; nine lifecycle tests passed                                                   |
| 5.11 Billing               | Billing page, plan catalogue, test Checkout/portal, signed webhook ledger, subscription sync, retry/prune schedule                           | Implemented; synthetic tests and real sandbox Checkout, portal and Pro activation verified |
| 6 Business rules           | Free and Pro quotas, ownership, derived entitlement, shared public visibility predicate, no deletion on downgrade                            | Implemented; entitlement/ownership/quota suites                                            |
| 8 UX                       | Responsive layouts, themes, labels, validation and confirmations                                                                             | Implemented; complete cross-browser/accessibility audit not performed                      |
| 9 Security                 | Server-side checks, composite FKs, private assets, event redaction, environment secrets, scoped public data                                  | Implemented; tests and CI; independent penetration test not performed                      |
| 10 Analytics               | Derived counts, date-filtered charts and account timezone                                                                                    | Implemented; timezone setting verified locally                                             |
| 13 Setup                   | Environment example, database and sandbox setup, scheduler instructions                                                                      | Documented; production infrastructure not provisioned                                      |

## Verification evidence

| Pull request | Feature                       |
| ------------ | ----------------------------- |
| #1           | Marketing homepage            |
| #2           | Space Management              |
| #3           | Space navigation and switcher |
| #4           | Public testimonial collection |
| #5           | Collection settings           |
| #6           | Testimonial Inbox             |
| #7           | Dashboard analytics           |
| #8           | Wall of Love                  |
| #9           | Embeddable widgets            |
| #10          | Data lifecycle and retention  |
| #11          | Stripe billing                |

PR #11 merged at commit `0adecead7186e7e508a7f49445caa39ce6064ff5`. GitHub Actions tests and SonarQube Quality Gate were confirmed passed for its head `8a6a15e`. The owner reported 9 Stripe tests with 77 assertions, zero PHPStan errors, 17 strict OpenSpec validations, and both scheduler registrations. The billing UI was visually checked with Checkout disabled. The final integration regression results are recorded below.

## Open items and deployment boundaries

- Real sandbox Checkout, Customer Portal access, external event delivery and local Pro activation were verified on 2026-12-04. OpenSpec billing task 2.2 is complete for this scope. The owner reported completing the remaining local checks, but detailed cancellation, period-end downgrade and data-retention evidence was not captured. Live billing is intentionally disabled. USD 9.99/month is provisional, not the confirmed commercial price.
- Before production activation, verify subscription cancellation or reconciliation during account deletion (including open Checkout sessions), operational recovery from webhook outages, and any account/price changes. Local deletion does not itself cancel a remote Stripe subscription.
- The private local filesystem is the implemented storage backend. Production object storage and multi-instance deployment require their own integration work and tests.
- The full guarded MySQL regression suite has passed. The owner reported completion of the local integrated browser checks. Capture demonstration evidence and complete any remaining cross-browser review. No production load test or independent accessibility/security certification is claimed.
- PRD v2.0 reconciles the instructor's reference design. Its optional consent, recovery-window and pricing assumptions remain documented; do not treat a provisional choice as instructor approval.

## Final verification record

- Final integration: archived OpenSpec checklist confirmed complete on the feature branch.
- Local full Pest suite: 529 passed, zero failed, 2,034 assertions in 165.85 seconds. Four initial image-test failures were resolved by enabling PHP GD in the local PHP configuration; no application code changes were required.
- Formatting, build, TypeScript and PHPStan passed before the full suite. Strict OpenSpec validation passed 18 of 18 items before archival.
- Browser timezone and integrated workflow verification: reported complete by the owner and recorded in the archived checklist.
- Final integration PR #12 merged at `9be5bf1cc1af88fd6c9530d8cf40e6dd3e9d137b`; GitHub Actions `ci` and SonarCloud Code Analysis checks succeeded for head `dc50164f3f9a52af738d142d8c9cc71af3c04d18`.
- Real Stripe sandbox flow: verified as described below. The previous automated regression result is retained; the full suite was not rerun for local configuration changes.

## Local browser and Stripe verification — 2026-12-04

| Check                           | Observed result                                                                                                        |
| ------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| Public collection profile photo | Owner confirmed successful upload after configuring a writable PHP temporary directory.                                |
| Submission throttling           | Repeated attempts triggered the existing rate limit; isolated local cache reset enabled further testing.               |
| Sandbox Checkout                | Pro Checkout enabled after configuring sandbox keys, signing secret and matching monthly Price.                        |
| Test payment                    | Stripe portal showed a paid USD 9.99 invoice and active Testimonials Pro subscription.                                 |
| Customer Portal                 | Opened successfully from the application.                                                                              |
| External webhook                | Stripe CLI forwarded `customer.subscription.updated` to `/stripe/webhook`; Laravel returned HTTP 200.                  |
| Local subscription              | Billing page displayed Pro, active, and the billing period end after synchronization.                                  |
| Plan limits and cancellation    | Owner reported completing the remaining checks; no separate detailed cancellation/downgrade evidence is recorded here. |

The original upload error occurred before Laravel could process the file. The original listener event list was misparsed in Windows PowerShell; `stripe listen --all-snapshot --forward-to http://localhost:8000/stripe/webhook` resolved the warning. A harmless metadata update on the existing sandbox subscription triggered synchronization without a second purchase. These were local configuration fixes, not application source changes. No secrets or personal billing identifiers are recorded.
