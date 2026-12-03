# Spec Delta

## Purpose

Defines the owner's collection space — its identity, configuration, public identifiers, lifecycle
state and recoverable soft-deletion behaviour.

## ADDED Requirements

### Requirement: Owner-facing space management

The system SHALL provide the owning account with the management operations for a space — listing,
creating and editing — and SHALL scope every one of them to the owning account. The operations
SHALL be reachable only by an authenticated account whose email address has been verified.

#### Scenario: The owner's spaces are listed

- **WHEN** an authenticated owner lists their spaces
- **THEN** the result SHALL contain the owner's active spaces and no space belonging to another
  account

#### Scenario: A space is created through the management capability

- **WHEN** an authenticated owner creates a space
- **THEN** the space SHALL be stored against the owning account with the submitted title, subtitle
  and prompt, and with a slug assigned to it

#### Scenario: A space is edited through the management capability

- **WHEN** an authenticated owner edits a space they own
- **THEN** the space's title, subtitle, prompt and slug SHALL be updated and its public identifier
  SHALL be unchanged

#### Scenario: An unverified account is refused

- **WHEN** an authenticated account whose email address is not verified attempts any owner-facing
  space operation
- **THEN** the request SHALL be refused and redirected to the email verification notice

### Requirement: Space creation is bounded by the owner's plan limit

The system SHALL refuse to create a space when the owning account already holds as many spaces as
its effective plan permits. The refusal SHALL occur before the space is written, so that no space
and no dependent record is left behind by the refusal.

#### Scenario: Creation is refused at the limit

- **WHEN** an owner at its effective plan's space limit requests a space creation
- **THEN** the write SHALL be rejected and no space SHALL be stored

#### Scenario: The refusal explains that existing data is unaffected

- **WHEN** a space creation is refused for exceeding the plan limit
- **THEN** the explanation SHALL state that the owner's existing spaces and testimonials are not
  affected
