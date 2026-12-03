# data-lifecycle Specification

## Purpose

Allow owners to archive, recover and permanently remove their data with enforced quotas and durable asset cleanup.

## Requirements

### Requirement: Space lifecycle

The system SHALL allow the verified owner to archive, unarchive, soft-delete and recover a Space within the configured retention period, preserving immutable identifiers and resolving slug conflicts safely.

#### Scenario: Restore after slug reuse

- **WHEN** a deleted Space is restored within the recovery period and its original slug is taken
- **THEN** the system SHALL assign an available slug without restoring individually deleted testimonials

#### Scenario: Insufficient quota

- **WHEN** restoration exceeds current plan limits
- **THEN** the system SHALL refuse restoration without deleting existing data

### Requirement: Confirmed permanent removal

The owner SHALL confirm the affected record and asset counts before permanent deletion of recoverable Spaces or testimonials.

#### Scenario: Stale confirmation

- **WHEN** the confirmed impact differs from the current impact
- **THEN** the deletion SHALL be refused

### Requirement: Scheduled expiration and asset cleanup

The system SHALL purge expired records without further confirmation, persist cleanup tasks atomically with relational deletion, and retry failed tasks independently with backoff.

#### Scenario: Cleanup failure

- **WHEN** private asset removal fails after relational deletion
- **THEN** the cleanup task SHALL remain pending and be retried
- **AND** repeated failures SHALL be surfaced for manual attention
