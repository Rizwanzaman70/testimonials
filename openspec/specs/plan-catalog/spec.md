# Plan Catalog Specification

## Purpose

Defines the centrally configurable subscription tier catalogue, the quota limits each tier
carries, and the historical Stripe Price mapping that keeps existing subscriptions resolvable
after a price change.

## Requirements

### Requirement: Plan catalogue

The system SHALL store subscription tiers in a dedicated plan catalogue. Each plan SHALL carry a
product-facing name, a unique slug, a price amount expressed in the smallest currency unit, an
ISO 4217 currency code, a billing interval, a maximum number of spaces, a maximum number of
testimonials per space, an optional active Stripe Price identifier and an availability flag.

#### Scenario: Plan records store limits and pricing

- **WHEN** a plan is stored
- **THEN** the system SHALL persist its space limit, per-space testimonial limit, price amount in minor units, currency and billing interval

#### Scenario: Plan slug is unique

- **WHEN** two plans are stored with the same slug
- **THEN** the second write SHALL be rejected as a uniqueness violation

### Requirement: Free and Pro tiers

The system SHALL provide two seeded tiers: a free tier with no charge, a space limit of 3 and a
per-space testimonial limit of 100; and a paid tier named "Pro" with an internal slug of `pro`,
a space limit of 25, a per-space testimonial limit of 1,000 and a monthly billing interval.

#### Scenario: Free tier is seeded

- **WHEN** the plan catalogue is seeded
- **THEN** a plan with slug `free`, a price amount of 0, a space limit of 3 and a per-space testimonial limit of 100 SHALL exist

#### Scenario: Pro tier is seeded

- **WHEN** the plan catalogue is seeded
- **THEN** a plan with slug `pro`, a space limit of 25 and a per-space testimonial limit of 1000 SHALL exist

#### Scenario: Pro price is expressed in minor units

- **WHEN** the Pro plan is configured at 9.99 in a two-decimal currency
- **THEN** its price amount SHALL be stored as 999

#### Scenario: Free tier has no Stripe Price

- **WHEN** the free plan is seeded
- **THEN** its Stripe Price identifier SHALL be null

### Requirement: Seeding is idempotent and production-safe

The system SHALL seed the plan catalogue idempotently, keyed on the plan slug, so that running
the seeder repeatedly produces no duplicate plans and no unintended change to existing pricing
configuration. The seeder SHALL create a plan only when the slug does not already exist, and on an
existing plan it SHALL NOT overwrite its price, currency, active Stripe Price identifier or
limits. It SHALL NOT delete or repoint historical Stripe Price mappings.

#### Scenario: Re-running the seeder changes nothing

- **WHEN** the plan seeder runs a second time
- **THEN** the plan catalogue SHALL be unchanged

#### Scenario: Seeding preserves an existing Price mapping

- **WHEN** the plan seeder runs against a catalogue that already maps a Price identifier to a plan
- **THEN** that mapping SHALL be left intact

#### Scenario: Seeding does not reprice an existing plan

- **WHEN** the plan seeder runs against a catalogue whose Pro plan already carries a price amount, a currency and an active Stripe Price identifier
- **THEN** those values SHALL be unchanged

#### Scenario: Seeding does not repoint an active Price identifier

- **WHEN** the plan seeder runs against a catalogue whose Pro plan already carries an active Stripe Price identifier
- **THEN** that identifier SHALL NOT be replaced with a different one

#### Scenario: Seeding does not overwrite a plan's limits

- **WHEN** the plan seeder runs against a catalogue whose plan already carries configured limits
- **THEN** those limits SHALL be unchanged

### Requirement: Historical Stripe Price mapping

The system SHALL store the mapping between a verified Stripe Price identifier and a plan in a
separate table, so that a plan's current price can change without orphaning existing
subscriptions. Each Price identifier SHALL be unique across the mapping table, and a mapping
SHALL carry the price amount and currency recorded when it was created.

#### Scenario: Price identifier is unique

- **WHEN** two mappings are stored with the same Stripe Price identifier
- **THEN** the second write SHALL be rejected as a uniqueness violation

#### Scenario: Mapping retains its own price snapshot

- **WHEN** a mapping is stored
- **THEN** it SHALL retain the price amount and currency that were current when the mapping was created

#### Scenario: Historical mapping survives a price change

- **WHEN** a plan's active price changes and a new mapping is recorded
- **THEN** the previous mapping SHALL still resolve to that plan

### Requirement: Plan retirement preserves history

The system SHALL NOT hard-delete a plan that is referenced by a subscription or by a historical
Price mapping. A retired plan SHALL be deactivated instead, so that existing subscriptions and
mappings continue to resolve.

#### Scenario: Referenced plan is deactivated rather than deleted

- **WHEN** a plan that is referenced by a subscription or a Price mapping is retired
- **THEN** the plan row SHALL remain, its availability flag SHALL be cleared, and the referencing subscription and mappings SHALL still resolve

#### Scenario: Mapping referencing a retired plan is retained

- **WHEN** a plan is retired
- **THEN** the Price mappings pointing at it SHALL be retained rather than cascade-deleted

#### Scenario: Mapping deletion is restricted

- **WHEN** a mapping that points at an existing plan is deleted
- **THEN** the delete SHALL be rejected

### Requirement: Subscription plan linkage

The system SHALL associate a subscription with the plan its Stripe Price maps to. The linkage
SHALL be nullable, and a subscription with no resolved plan SHALL grant no paid entitlement.

#### Scenario: Subscription records its resolved plan

- **WHEN** a subscription's Price is resolved to a plan
- **THEN** the subscription SHALL store that plan's reference

#### Scenario: Unresolved Price grants no entitlement

- **WHEN** a subscription's Price identifier matches no known mapping
- **THEN** the subscription SHALL carry no plan reference and SHALL grant no paid entitlement

### Requirement: Subscription billing period recording

The system SHALL record the start and end of a subscription's current billing period on the
subscription row, sourced from verified subscription data rather than inferred.

#### Scenario: Billing period is stored

- **WHEN** a subscription's period boundaries are synchronised from verified subscription data
- **THEN** the subscription SHALL store both period start and period end timestamps

### Requirement: Configuration centralisation

The system SHALL keep pricing, quota defaults and the Stripe configuration in version-controlled
application configuration rather than hard-coding them in business logic or the interface, so
that changing the price or the limits requires no code change.

#### Scenario: Price and limits are read from configuration

- **WHEN** the plan catalogue is seeded
- **THEN** the price, currency, billing interval and limits SHALL be read from configuration rather than hard-coded values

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
