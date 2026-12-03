# Spec Delta

## Purpose

Establishes the single ownership chain that ties every product record to exactly one account, and
the database-level constraints that stop a record from referencing data belonging to another space.

## ADDED Requirements

### Requirement: Owner-facing space retrieval is scoped

The system SHALL scope every owner-facing retrieval of a space to the requesting account, so that
no space belonging to another account is returned. The scoping SHALL apply to the space itself,
which records its owner directly.

#### Scenario: A scoped listing excludes another account's spaces

- **WHEN** an account lists its spaces
- **THEN** no space belonging to another account SHALL be returned

#### Scenario: A space is reachable only by its owner

- **WHEN** an account requests a space that belongs to another account
- **THEN** the request SHALL be refused

### Requirement: Space management operations are authorised

The system SHALL authorise every space write against the owning account, and SHALL refuse a write
from any other account without altering the space.

#### Scenario: An unauthorised edit does not alter the space

- **WHEN** an account that does not own a space submits an edit for it
- **THEN** the write SHALL be refused and the space SHALL be unchanged

#### Scenario: An unauthorised creation does not create a space

- **WHEN** an account submits a space creation
- **THEN** the space SHALL be created against the submitting account and against no other
