# Spec Delta

## Purpose

Provide safe subscription checkout and management with Stripe-confirmed entitlements.

## ADDED Requirements

### Requirement: Billing page and sandbox Checkout

The verified owner SHALL see active plans, the effective plan, subscription state and usage. Checkout SHALL remain disabled until matching test configuration and a verified remote recurring Price are present.

#### Scenario: Unconfigured or mismatched Price

- **WHEN** test billing configuration is absent or the remote Price differs from the plan
- **THEN** the system SHALL refuse Checkout

#### Scenario: Return from Checkout

- **WHEN** a browser returns from a completed Checkout
- **THEN** access SHALL remain derived from verified local subscription state, not the return parameter

### Requirement: Signed idempotent synchronization

The webhook endpoint SHALL verify signatures, reject live events in sandbox mode, persist minimal event identifiers and synchronize current authoritative subscription state under an account lock.

#### Scenario: Duplicate and out-of-order events

- **WHEN** Stripe sends duplicate or out-of-order events
- **THEN** duplicate processed events SHALL not reapply effects and different events SHALL retrieve current subscription state

#### Scenario: Unknown Price or non-qualifying status

- **WHEN** the remote subscription Price is unknown or the subscription does not qualify for paid access
- **THEN** the effective entitlement SHALL fall back to Free without deleting data

### Requirement: Subscription management and maintenance

The system SHALL provide the owner a test Customer Portal path, preserve existing data after downgrade and retry unresolved webhook events with scheduled maintenance.

#### Scenario: Failed processing and recovery

- **WHEN** a verified event cannot be processed
- **THEN** its minimal payload and attempt record SHALL remain available for retry

#### Scenario: Processed payload retention

- **WHEN** a processed payload passes the configured retention age
- **THEN** only its payload SHALL be removed, preserving event identity and outcome
