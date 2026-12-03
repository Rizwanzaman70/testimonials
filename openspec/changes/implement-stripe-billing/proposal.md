# Proposal

## Why

Complete subscription billing and expose the existing entitlement and usage limits in the owner UI.

## Changes

- Add a billing page, sandbox Stripe Checkout and Customer Portal.
- Verify webhook signatures, persist minimal event identifiers, reconcile authoritative subscription state and retry failures.
- Enforce verified historical price mapping and retain data during downgrades.
- Keep live payments disabled until a separate verified production activation.
