# Tenant Ownership Specification

## Purpose

Establishes the single ownership chain that ties every product record to exactly one account, and
the database-level constraints that stop a record from referencing data belonging to another space.

## Requirements

### Requirement: Single ownership chain

The system SHALL record ownership in exactly one place: a space SHALL reference its owning user
directly, and every child record — respondent field definition, testimonial, variable answer,
embed and embed field visibility — SHALL inherit ownership through its associated space. The
system SHALL NOT introduce a separate account or workspace entity, and SHALL NOT store a
duplicated user-ownership column on any child table.

#### Scenario: Ownership is resolvable from any child record

- **WHEN** a testimonial's owning account is resolved
- **THEN** the system SHALL resolve it through the testimonial's space to that space's user

#### Scenario: No duplicated user reference on child tables

- **WHEN** the schema of testimonial, testimonial value, space field and embed tables is inspected
- **THEN** none of them SHALL carry a user-ownership column

### Requirement: Ownership-scoped retrieval

The system SHALL provide a single shared mechanism for restricting a query to records owned by a
given user, and every owner-facing retrieval of a space-scoped record SHALL apply it.

#### Scenario: Scoped retrieval excludes another account's records

- **WHEN** a user-scoped query is executed for account A
- **THEN** no record belonging to account B SHALL be returned

#### Scenario: Ownership check follows the space relationship

- **WHEN** a record that has no direct user reference is scoped to a user
- **THEN** the system SHALL resolve ownership through its associated space

### Requirement: Cross-space reference integrity

The system SHALL reject, at the database level, any row that references a parent record belonging
to a different space. A variable answer SHALL reference a testimonial and a field that both belong
to the same space as the answer, and an embed field visibility row SHALL reference an embed and a
field that both belong to the same space as the row. Each SHALL be bound to both of its parents by
a composite foreign key over the parent identifier and the space reference.

#### Scenario: Answer referencing another space's field is rejected

- **WHEN** a variable answer is written whose field belongs to a different space than its testimonial
- **THEN** the database SHALL reject the write

#### Scenario: Answer referencing another space's testimonial is rejected

- **WHEN** a variable answer is written whose testimonial belongs to a different space than its field definition
- **THEN** the database SHALL reject the write

#### Scenario: Embed visibility referencing another space's field is rejected

- **WHEN** an embed field visibility row is written whose field belongs to a different space than its embed
- **THEN** the database SHALL reject the write

#### Scenario: Embed visibility referencing another space's embed is rejected

- **WHEN** an embed field visibility row is written whose embed belongs to a different space than its field definition
- **THEN** the database SHALL reject the write

#### Scenario: Rejection is enforced by the database, not only by application validation

- **WHEN** a mismatched cross-space reference is written with the integrity column set to disagree with a parent
- **THEN** the write SHALL be rejected by the foreign key constraint and SHALL NOT be merely flagged by application-level validation

#### Scenario: Integrity column is server-derived

- **WHEN** a variable answer or embed field visibility row is written
- **THEN** its space reference SHALL be derived by the server from the trusted parent record and SHALL NOT be accepted from client input

### Requirement: Composite key support

The system SHALL carry a unique index on the combination of a record's primary key and its space
reference for every table that is a parent of a cross-space constrained table.

#### Scenario: Parent tables expose a composite unique index

- **WHEN** the schema is inspected
- **THEN** the testimonial, space field and embed tables SHALL each expose a unique index over their primary key and space reference

### Requirement: Relationship cascades are explicit

The system SHALL define an explicit delete rule for every foreign key. Deleting a space SHALL
cascade to its field definitions, embeds and embed field visibility rows; deleting a testimonial
SHALL cascade to its variable answers. A field definition SHALL NOT be cascade-deleted merely
because a field was retired, and the system SHALL provide a mechanism that deletes a space's
testimonials before the space itself is removed.

#### Scenario: Deleting a space removes its dependent configuration

- **WHEN** a space is permanently deleted
- **THEN** its field definitions, embeds and embed field visibility rows SHALL be removed

#### Scenario: Deleting a testimonial removes its answers

- **WHEN** a testimonial is permanently deleted
- **THEN** its variable answer rows SHALL be removed

#### Scenario: Retiring a field preserves its answers

- **WHEN** a field definition is moved to the retired lifecycle state
- **THEN** its previously collected answers SHALL remain intact and readable by the owner

### Requirement: Delete rules differ by what the child row holds

The delete rules SHALL differ according to what the child row holds. A row holding a respondent's
historical answers SHALL NOT be removed as a side effect of removing a field definition; the
database SHALL refuse to remove a field definition that has been answered. A row holding only a
rendering preference SHALL be removed along with the record it describes.

#### Scenario: Deleting an answered field definition is refused

- **WHEN** a field definition that has collected at least one answer is permanently deleted
- **THEN** the write SHALL be rejected by the database and the field definition and its answers SHALL remain intact

#### Scenario: Deleting an unanswered field definition is permitted

- **WHEN** a field definition that has collected no answers is permanently deleted
- **THEN** the field definition SHALL be removed

#### Scenario: Deleting a field definition removes its visibility preferences

- **WHEN** a field definition is permanently deleted
- **THEN** the embed field visibility rows that describe it SHALL be removed

### Requirement: Soft deletion does not trigger cascades

The system SHALL represent deletion of a space or testimonial through Laravel's native
soft-deletion mechanism, not as a row removal. Records marked as deleted SHALL retain their child
records and their referential integrity throughout the recovery period. Because the soft-deletion
scope applies only to the model that declares it, any query that must respect a deleted parent
SHALL filter on the parent's deleted state explicitly.

#### Scenario: Marking a space as deleted preserves its children

- **WHEN** a space is marked as deleted
- **THEN** its field definitions, testimonials, embeds and their dependent rows SHALL remain in the database

#### Scenario: Marking a testimonial as deleted preserves its answers

- **WHEN** a testimonial is marked as deleted
- **THEN** its variable answer rows SHALL remain in the database

#### Scenario: A deleted parent does not silently filter its children

- **WHEN** a space is marked as deleted and its testimonials are queried directly
- **THEN** the caller SHALL be responsible for excluding the deleted parent's records, and the shared public-visibility mechanism SHALL exclude them on the caller's behalf

### Requirement: Account-level deletion cascade

The system SHALL associate a space's deletion with its owning account's deletion, so that
removing an account removes the spaces it owns.

#### Scenario: Account deletion removes owned spaces

- **WHEN** an account is permanently deleted
- **THEN** the spaces it owns SHALL be removed along with their dependent records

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
