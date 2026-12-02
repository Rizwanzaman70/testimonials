# Spec Delta

## Purpose

Defines the owner's collection space — its identity, configuration, public identifiers, lifecycle
state and recoverable soft-deletion behaviour.

## ADDED Requirements

### Requirement: Space ownership and content

The system SHALL store a space against its owning user, and SHALL allow the owner to configure the
space's title, subtitle and testimonial prompt. The title SHALL be required; the subtitle and
prompt SHALL be optional.

#### Scenario: Space is created against its owner

- **WHEN** a space is created
- **THEN** the space SHALL reference the creating user and SHALL persist its title, subtitle and prompt

#### Scenario: Title is required

- **WHEN** a space is created without a title
- **THEN** the write SHALL be rejected as a validation failure

### Requirement: Dual space identifiers

The system SHALL give each space two identifiers: a globally unique, owner-editable, human-readable
slug used in the public collection URL, and an immutable, randomly generated, globally unique
public identifier used for the public Wall of Love URL. The public identifier SHALL NOT change and
SHALL NOT be reused for a different space.

#### Scenario: Slug is globally unique

- **WHEN** two spaces are stored with the same slug
- **THEN** the second write SHALL be rejected as a uniqueness violation

#### Scenario: Public identifier is globally unique

- **WHEN** two spaces are stored with the same public identifier
- **THEN** the second write SHALL be rejected as a uniqueness violation

#### Scenario: Public identifier is immutable

- **WHEN** a space's public identifier is read after the space has been saved
- **THEN** it SHALL match the value generated when the space was created, regardless of subsequent edits

#### Scenario: Changing the slug preserves the public identifier

- **WHEN** a space's slug is edited
- **THEN** its public identifier SHALL be unchanged

#### Scenario: Missing public identifier is generated

- **WHEN** a space is created without a public identifier
- **THEN** the system SHALL generate one and persist it

### Requirement: Space theme

The system SHALL store the space's theme as a slug identifying one of the centrally defined
themes. An unresolvable stored theme SHALL fall back gracefully to the default theme without
breaking the space, and the resolution failure SHALL be recorded.

#### Scenario: Theme slug is stored

- **WHEN** a space is configured with a theme
- **THEN** the space SHALL persist that theme slug

#### Scenario: Unknown theme falls back

- **WHEN** a space carries a theme slug that no longer resolves
- **THEN** the space SHALL resolve to the default theme and the failure SHALL be recorded

### Requirement: Rating toggle

The system SHALL store, per space, whether rating collection is enabled. The toggle SHALL be
independent of the respondent field configuration.

#### Scenario: Rating is disabled by default

- **WHEN** a space is created without specifying the rating setting
- **THEN** rating collection SHALL be disabled for that space

#### Scenario: Rating toggle is stored independently of fields

- **WHEN** a space enables rating collection
- **THEN** no respondent field definition SHALL be created or modified as a result

### Requirement: Archived and active lifecycle

The system SHALL store a space's lifecycle state as active or archived. An archived space SHALL
stop accepting new submissions while retaining all of its existing data. The lifecycle state
SHALL be independent of the soft-deletion marker.

#### Scenario: Space starts active

- **WHEN** a space is created without specifying a status
- **THEN** its status SHALL be active

#### Scenario: Archiving preserves data

- **WHEN** a space is archived
- **THEN** its testimonials, field definitions and embeds SHALL be retained

#### Scenario: Archived state survives a deletion marker

- **WHEN** a space is marked as deleted
- **THEN** its archived or active status SHALL be recorded independently and SHALL remain distinguishable from the deletion marker

### Requirement: Recoverable soft deletion

The system SHALL represent a space's deletion through Laravel's native soft-deletion mechanism,
so that normal queries exclude a deleted space while the authorised recovery path can reach it by
opting back in. The deletion SHALL preserve the space's record and its dependent records for a
configurable recovery period, and SHALL release the slug while preserving the original separately.
Permanent deletion SHALL pass through the controlled deletion service, which a later change
implements.

#### Scenario: Deletion marker excludes the space from normal listings

- **WHEN** a space is marked as deleted
- **THEN** it SHALL be excluded from normal owner-facing listings and SHALL be identifiable as deleted

#### Scenario: Normal queries exclude deleted spaces by default

- **WHEN** a space is marked as deleted and a normal query retrieves spaces
- **THEN** the deleted space SHALL NOT be returned without any additional filter

#### Scenario: The recovery path can reach a deleted space

- **WHEN** the authorised recovery path queries deleted spaces explicitly
- **THEN** the deleted space SHALL be returned

#### Scenario: Deletion releases the slug

- **WHEN** a space is marked as deleted
- **THEN** its slug SHALL no longer occupy the unique slug index

#### Scenario: Original slug is preserved for restoration

- **WHEN** a space is marked as deleted
- **THEN** the original slug SHALL be retained in a separate field

#### Scenario: Dependent records are retained

- **WHEN** a space is marked as deleted
- **THEN** its testimonials, field definitions and embeds SHALL remain in the database

#### Scenario: Deleting a space does not delete its dependents

- **WHEN** a space is marked as deleted
- **THEN** its testimonials, field definitions and embeds SHALL NOT themselves be marked as deleted, and queries against those records SHALL respect the parent's deleted state explicitly

#### Scenario: Deleted space does not count toward the space limit

- **WHEN** a space's count toward an owner's space limit is computed
- **THEN** a space marked as deleted SHALL be excluded from the count

#### Scenario: Archived space still counts toward the space limit

- **WHEN** a space's count toward an owner's space limit is computed
- **THEN** an archived space that is not deleted SHALL be included in the count

#### Scenario: Public identifier is not reused on restoration

- **WHEN** a deleted space is restored
- **THEN** its public identifier SHALL be unchanged and SHALL not be reassigned to a different space

### Requirement: Recovery period and restoration eligibility

The system SHALL retain deleted records for a configurable recovery period, and SHALL NOT offer a
record for restoration once its recovery deadline has elapsed.

#### Scenario: Recovery period is configurable

- **WHEN** the recovery period is read
- **THEN** it SHALL come from application configuration rather than a hard-coded constant

#### Scenario: Record past its deadline is not offered for restoration

- **WHEN** a deleted record's retention window has elapsed
- **THEN** the system SHALL NOT offer it for restoration

### Requirement: Space lookup performance

The system SHALL index a space by its owner, its slug, its deleted slug and its public identifier,
and by the combination of owner, status and deletion marker, so that owner listings and public
resolution do not require table scans.

#### Scenario: Owner listing is indexed

- **WHEN** a space list is filtered by owner, status and deletion state
- **THEN** a supporting index SHALL exist over those columns

### Requirement: Account timezone

The system SHALL store an account's timezone as an IANA identifier, defaulting to UTC, so that
date-based reporting can bucket on the account owner's local calendar days.

#### Scenario: Timezone defaults to UTC

- **WHEN** an account is created without specifying a timezone
- **THEN** its timezone SHALL be UTC

#### Scenario: Timezone is stored

- **WHEN** an account sets its timezone
- **THEN** the identifier SHALL be persisted against that account
