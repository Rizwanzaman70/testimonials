# Proposal

## Why

Space owners can configure and share a collection URL, but customers cannot yet use it to leave a testimonial.

## What Changes

- Serve a mobile-friendly collection form at `/s/{slug}` for active Spaces. Accept guest submissions and show a confirmation.
- Collect the mandatory core, enabled rating, configured respondent answers and optional publication consent. Validate submissions, enforce abuse and quota limits, and store accepted submissions privately.
- Enable the existing Visit action for eligible Spaces.

## Capabilities

### New Capabilities

- `public-testimonial-collection` covers the guest form, submission and confirmation.

### Modified Capabilities

## Impact

Adds public Laravel routes and an Inertia React page, and connects the existing Spaces card action. Reuses current models, schema and entitlement resolution. Inbox management, Wall of Love, embeds and Stripe billing are out of scope.
