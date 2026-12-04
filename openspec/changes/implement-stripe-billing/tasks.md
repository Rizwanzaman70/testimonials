# Tasks

- [x] 1.1 Implement billing page, verified sandbox Checkout and Customer Portal.
- [x] 1.2 Implement signed webhook ingestion, authoritative synchronization, retries and pruning.
- [x] 2.1 Run automated regression tests, static analysis and build.
- [x] 2.2 Verify billing UI and real Stripe sandbox checkout/portal/webhooks; document any unavailable external credentials before archive.

Verification (2026-12-04): paid sandbox Checkout, Customer Portal access, `customer.subscription.updated` delivery (HTTP 200), and local active Pro plan confirmed. See `docs/stripe-testing.md` and `docs/acceptance-audit.md` for evidence and remaining production/cancellation boundaries.
