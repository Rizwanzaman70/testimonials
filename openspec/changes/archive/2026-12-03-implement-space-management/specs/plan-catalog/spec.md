# Spec Delta

## Purpose

Defines the centrally configurable subscription tier catalogue, the quota limits each tier
carries, and the historical Stripe Price mapping that keeps existing subscriptions resolvable
after a price change.

## ADDED Requirements

### Requirement: Effective plan derivation

The system SHALL derive an account's effective plan from its stored subscription rows rather than
from a cached flag. A subscription SHALL qualify when its plan reference is not null, its status
is active or trialing, and it has no end date or an end date in the future. A qualifying
subscription SHALL resolve to the plan it references.

#### Scenario: An active subscription resolves to its plan

- **WHEN** an account has a subscription with a resolved plan and a status of active
- **THEN** the account's effective plan SHALL be the plan the subscription references

#### Scenario: A trialing subscription resolves to its plan

- **WHEN** an account has a subscription with a resolved plan and a status of trialing
- **THEN** the account's effective plan SHALL be the plan the subscription references

#### Scenario: A subscription with no end date resolves to its plan

- **WHEN** an account has a subscription with a resolved plan, a qualifying status and no end date
- **THEN** the account's effective plan SHALL be the plan the subscription references

#### Scenario: A cancelled subscription retains access through its paid period

- **WHEN** an account has a subscription whose status is active and whose end date lies in the
  future
- **THEN** the account's effective plan SHALL be the plan the subscription references

#### Scenario: Derivation reads only local records

- **WHEN** an account's effective plan is derived
- **THEN** the derivation SHALL read the stored subscription and plan rows and SHALL NOT contact
  any external payment service

#### Scenario: No client-supplied value influences the derivation

- **WHEN** an account's effective plan is derived
- **THEN** no submitted form field, query parameter or request header SHALL influence the result

### Requirement: Fallback to the Free plan

When no subscription qualifies, the system SHALL resolve to the Free plan and SHALL NOT grant a
paid entitlement.

#### Scenario: An account with no subscription resolves to the Free plan

- **WHEN** an account has no subscription row
- **THEN** the account's effective plan SHALL be the Free plan

#### Scenario: A subscription with no resolved plan grants no paid entitlement

- **WHEN** an account has a subscription whose plan reference is null
- **THEN** the account's effective plan SHALL be the Free plan

#### Scenario: A past-due subscription grants no paid entitlement

- **WHEN** an account's only subscription has a status of past_due
- **THEN** the account's effective plan SHALL be the Free plan

#### Scenario: An unpaid subscription grants no paid entitlement

- **WHEN** an account's only subscription has a status of unpaid
- **THEN** the account's effective plan SHALL be the Free plan

#### Scenario: An incomplete subscription grants no paid entitlement

- **WHEN** an account's only subscription has a status of incomplete
- **THEN** the account's effective plan SHALL be the Free plan

#### Scenario: A cancelled subscription grants no paid entitlement

- **WHEN** an account's only subscription has a status of canceled
- **THEN** the account's effective plan SHALL be the Free plan

#### Scenario: An expired subscription grants no paid entitlement

- **WHEN** an account's only qualifying subscription has an end date in the past
- **THEN** the account's effective plan SHALL be the Free plan

#### Scenario: An unresolvable plan reference grants no paid entitlement

- **WHEN** a subscription's plan reference points at no plan row
- **THEN** the account's effective plan SHALL be the Free plan

#### Scenario: A missing Free plan is reported as a failure

- **WHEN** the plan catalogue holds no Free plan
- **THEN** the derivation SHALL fail with a dedicated error rather than permitting an unlimited
  space count

### Requirement: Conservative resolution of several qualifying subscriptions

Where more than one subscription qualifies, the system SHALL resolve to the most restrictive of
the qualifying plans, and SHALL NOT combine or accumulate the entitlements of the qualifying
subscriptions. The enforced limits SHALL be the limits of the single resolved plan, never a sum of
the limits of several plans.

#### Scenario: Several qualifying subscriptions resolve to the most restrictive plan

- **WHEN** an account holds more than one qualifying subscription
- **THEN** the account's effective plan SHALL be the qualifying plan carrying the smallest space
  limit

#### Scenario: Entitlements of several qualifying subscriptions are never combined

- **WHEN** an account holds more than one qualifying subscription
- **THEN** the enforced space limit and per-space testimonial limit SHALL be those of the single
  resolved plan, and SHALL NOT be the sum of the limits of the qualifying plans

#### Scenario: An ambiguous additional subscription cannot increase the entitlement

- **WHEN** an account holds a qualifying subscription and also holds another subscription that the
  billing layer has not yet reconciled
- **THEN** the additional subscription SHALL NOT increase the space limit that is enforced

#### Scenario: Resolution among equally permissive plans is deterministic

- **WHEN** two qualifying plans carry the same space limit and the same per-space testimonial
  limit
- **THEN** the resolution SHALL always select the same one of them, so that the same set of
  subscription rows always resolves to the same plan

### Requirement: Effective plan limits are the enforced limits

The system SHALL enforce the limits of the derived effective plan, and SHALL present those same
limits to the owner. The enforced limit and the presented limit SHALL come from the same source,
so they cannot disagree.

#### Scenario: The enforced limit follows the effective plan

- **WHEN** a space is created for an account
- **THEN** the limit applied SHALL be the space limit of the account's effective plan

#### Scenario: The Free plan's limit is used when no paid entitlement exists

- **WHEN** a space is created for an account with no qualifying subscription
- **THEN** the Free plan's space limit SHALL be applied
