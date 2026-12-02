# Webhook Ledger Specification

## Purpose

Defines the durable Stripe webhook event ledger that makes event processing idempotent, and the
separate operational log channel used to troubleshoot Stripe activity.

## Requirements

### Requirement: Independent event ledger

The system SHALL store Stripe webhook events in a ledger that holds no foreign key to any product
table. The ledger SHALL carry the Stripe event identifier, the event type, the redacted payload,
a processing status, the time the event arrived, the time it finished processing, an attempt
counter and a sanitised last error.

#### Scenario: Event is recorded on arrival

- **WHEN** a Stripe webhook event arrives
- **THEN** the system SHALL store a ledger row carrying the event identifier, type, redacted payload, status and arrival time

#### Scenario: Ledger is not tied to product tables

- **WHEN** the ledger schema is inspected
- **THEN** it SHALL carry no foreign key to spaces, testimonials, subscriptions or users

### Requirement: Event identifier uniqueness

The system SHALL enforce uniqueness of the Stripe event identifier across the ledger, so that the
same event cannot be recorded twice.

#### Scenario: Duplicate delivery is recorded once

- **WHEN** the same Stripe event is delivered a second time
- **THEN** the second write SHALL be rejected as a uniqueness violation and no second ledger row SHALL exist

### Requirement: Processing status lifecycle

The system SHALL track each event's progress through a status lifecycle of pending, processing,
processed and failed. An event SHALL be marked processed only after the associated data updates
have committed, and a previously failed event SHALL remain retryable.

#### Scenario: New event starts pending

- **WHEN** a ledger row is created
- **THEN** its status SHALL be pending and its attempt count SHALL be zero

#### Scenario: Processing increments the attempt count

- **WHEN** a worker claims an event for processing
- **THEN** its status SHALL become processing and its attempt count SHALL increase by one

#### Scenario: Processed is set after commit

- **WHEN** an event's associated updates have committed successfully
- **THEN** its status SHALL become processed and its processed timestamp SHALL be set

#### Scenario: Failure is recorded

- **WHEN** processing an event fails
- **THEN** its status SHALL become failed and the sanitised error SHALL be recorded

#### Scenario: Failed event remains retryable

- **WHEN** a previously failed event is claimed again
- **THEN** it SHALL be reprocessable and its attempt count SHALL increase

### Requirement: Payload redaction

The system SHALL redact stored webhook payloads so that customer email addresses, phone numbers
and billing addresses are absent, and so that payment credentials, API keys and signing secrets
are never stored.

#### Scenario: Customer email is absent from the stored payload

- **WHEN** a webhook event containing a customer email address is stored
- **THEN** the stored payload SHALL NOT contain that address

#### Scenario: Payment credentials are never stored

- **WHEN** a webhook event containing payment credential data is stored
- **THEN** the stored payload SHALL NOT contain it

### Requirement: Payload retention

The system SHALL apply a configurable retention window to successfully processed payloads, after
which the payload SHALL be cleared while the event's identifiers and processing records are
retained. Failed and unresolved events SHALL NOT be pruned automatically.

#### Scenario: Processed payload is pruned after the window

- **WHEN** a processed event is older than the configured retention window
- **THEN** its payload SHALL be cleared and its identifiers and status SHALL remain

#### Scenario: Failed event is not auto-pruned

- **WHEN** a failed event is older than the configured retention window
- **THEN** its payload SHALL be retained

#### Scenario: Retention window is configurable

- **WHEN** the payload retention window is read
- **THEN** it SHALL come from application configuration rather than a hard-coded constant

### Requirement: Claim recovery

The system SHALL support recovering an event whose processing claim was abandoned by a failed
worker, so that such an event is eventually processed rather than stranded.

#### Scenario: Abandoned claim is recoverable

- **WHEN** an event has been in the processing state beyond the configured claim age
- **THEN** the system SHALL treat it as claimable again

#### Scenario: Claim age is configurable

- **WHEN** the claim age is read
- **THEN** it SHALL come from application configuration rather than a hard-coded constant

### Requirement: Dedicated Stripe log channel

The system SHALL provide a dedicated operational log channel, separate from the application log,
for Stripe activity, with configurable driver, path and retention. Each recorded entry SHALL
carry the Stripe event identifier, the event type, the processing attempt and the outcome, and a
sanitised error category where one applies.

#### Scenario: Event outcome is logged

- **WHEN** a Stripe event finishes processing
- **THEN** the dedicated channel SHALL record the event identifier, type, attempt and outcome

#### Scenario: Error category is logged without personal data

- **WHEN** a Stripe event fails with an error
- **THEN** the dedicated channel SHALL record a sanitised error category and SHALL NOT record the raw error text containing personal data

#### Scenario: Customer email is not logged

- **WHEN** a Stripe event is logged
- **THEN** the log entry SHALL NOT contain the customer's email address

#### Scenario: Secrets are never logged

- **WHEN** a Stripe event is logged
- **THEN** the log entry SHALL NOT contain a signing secret or an API key

#### Scenario: Log retention is configurable

- **WHEN** the Stripe log channel's retention is read
- **THEN** it SHALL come from application configuration rather than a hard-coded constant

### Requirement: Ledger indexing

The system SHALL index the ledger by its event identifier and by the combination of status and
arrival time, so that duplicate detection and pruning do not require table scans.

#### Scenario: Duplicate detection is indexed

- **WHEN** an existing event identifier is looked up
- **THEN** a supporting index SHALL exist over the event identifier

#### Scenario: Pruning scan is indexed

- **WHEN** processed events are selected for pruning
- **THEN** a supporting index SHALL exist over the status and arrival time columns
