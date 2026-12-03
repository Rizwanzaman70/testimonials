# public-testimonial-collection Specification

## Purpose

Let customers submit testimonials to a Space without an account while keeping accepted submissions private until an explicit owner publication decision.

## Requirements

### Requirement: Public collection page

GET and POST `/s/{slug}` SHALL be accessible to guests for active, non-deleted Spaces. Collection responses SHALL expose only public form configuration, protected disclosure context and submission feedback.

#### Scenario: Guest opens an available Space

- **WHEN** a guest visits an active Space's collection URL
- **THEN** the form SHALL show its configured name, subtitle, prompt and theme in a keyboard-accessible layout that fits mobile screens
- **AND** it SHALL omit testimonial records, private data and internal ownership identifiers

#### Scenario: Space is unavailable

- **WHEN** a GET or POST targets an archived, deleted or nonexistent Space
- **THEN** it SHALL return 404 without accepting a submission

### Requirement: Server-validated respondent data

The server SHALL require name, a valid email and testimonial text. It SHALL require an integer rating from 1 to 5 when enabled and accept no rating when disabled. Enabled predefined and custom fields SHALL follow their configured order, type and mode.

#### Scenario: Field configuration is enforced

- **WHEN** a submission omits a required answer or contains an invalid value
- **THEN** the server SHALL return validation feedback without accepting it
- **AND** optional fields MAY be omitted and disabled, retired, unknown and foreign-Space fields SHALL never be stored

#### Scenario: A configured avatar is supplied

- **WHEN** a valid submission includes an enabled avatar upload
- **THEN** the system SHALL store it privately and retain only a relative storage path in the answer

### Requirement: Consent and private acceptance

The form SHALL show an explicit, optional, unchecked consent checkbox. The server SHALL bind the exact disclosure version shown to the form and retain its historical wording.

#### Scenario: Guest grants or declines consent

- **WHEN** an otherwise valid submission is accepted
- **THEN** the grant timestamp and the version shown SHALL be stored only if consent was granted
- **AND** the testimonial SHALL remain private pending explicit owner publication
- **AND** the guest SHALL see a confirmation without private submission data

#### Scenario: Wording changes after form display

- **WHEN** a guest grants consent using a still-valid form rendered before a disclosure change
- **THEN** the server SHALL record the version shown on that form irrespective of client-supplied version values

### Requirement: Tenant-scoped submission quota

The system SHALL enforce the Space owner's current per-Space entitlement atomically with acceptance. Every accepted, non-deleted submission SHALL count regardless of consent or moderation.

#### Scenario: No capacity remains

- **WHEN** the Space is at or above its limit, including after a downgrade, or a concurrent request takes the final slot
- **THEN** a new submission SHALL receive a friendly unavailable message and leave no persisted submission or uploaded asset

### Requirement: Submission abuse and duplicate protection

The server SHALL enforce configurable per-IP and per-IP-plus-normalised-email submission limits, an empty honeypot and expiring, Space-bound submission tokens.

#### Scenario: Throttled or invalid submission

- **WHEN** a new attempt hits a rate limit, fills the honeypot or presents a missing, malformed, expired or foreign-Space token
- **THEN** it SHALL create no record, consume no quota and leave no asset
- **AND** a throttled attempt SHALL receive a friendly HTTP 429 with retry timing

#### Scenario: Submission is retried

- **WHEN** a successfully processed token is replayed within its validity window for the same Space
- **THEN** the system SHALL return confirmation without creating a duplicate
- **AND** a correctable validation failure or rolled-back write SHALL allow a retry with the still-valid token

### Requirement: Saved settings drive public collection

The public form SHALL render the saved theme, rating setting and ordered active fields in optional or required mode. The server SHALL validate submissions against saved collection settings. Public-display eligibility SHALL govern publication of answers independently of whether the form collects a field.

#### Scenario: Owner saves configuration

- **WHEN** a guest opens the form after an owner saves configuration
- **THEN** the form SHALL use the saved theme, show rating only when enabled and show eligible collection inputs in configured order
- **AND** an active required field with public-display eligibility disabled SHALL still require an answer

#### Scenario: Configuration changes during acceptance

- **WHEN** a relevant settings change makes the configuration used for validation differ from that at acceptance
- **THEN** the submission SHALL fail with reload feedback and leave no testimonial, answer or uploaded asset
