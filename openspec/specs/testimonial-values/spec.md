# Testimonial Values Specification

## Purpose

Defines the variable-answer store that holds every respondent field answer other than the
mandatory core, and the integrity rules that keep an answer tied to a field in its own space.

## Requirements

### Requirement: Variable answers are stored as rows

The system SHALL store every respondent field answer other than the mandatory core as a row
linking a testimonial to a field definition. The system SHALL NOT store a variable answer as a
column on the testimonial record, so that adding a field type never requires a schema change and
no answer is stored in two places.

#### Scenario: Company answer is a row

- **WHEN** a respondent supplies a company name
- **THEN** the answer SHALL be stored as a row linking the testimonial to the company field definition

#### Scenario: No variable answer column exists on the testimonial

- **WHEN** the testimonial schema is inspected
- **THEN** it SHALL NOT carry columns for company, avatar or social profile addresses

### Requirement: One answer per field per testimonial

The system SHALL enforce that a testimonial may hold at most one answer for any given field
definition.

#### Scenario: Duplicate answer is rejected

- **WHEN** a second answer is written for the same testimonial and field
- **THEN** the write SHALL be rejected as a uniqueness violation

### Requirement: Cross-space answer integrity

The system SHALL reject any answer whose testimonial and field definition do not belong to the
same space. The system SHALL enforce this through composite foreign keys that bind the answer to
**both** of its parents by their space reference — one binding the answer to its testimonial and
one binding it to its field definition — in addition to any server-side validation. Both
composite foreign keys SHALL be present; either one alone would leave a cross-space hole open.

#### Scenario: Answer referencing another space's field is rejected

- **WHEN** an answer is written whose field definition belongs to a different space than its testimonial
- **THEN** the write SHALL be rejected

#### Scenario: Answer referencing another space's testimonial is rejected

- **WHEN** an answer is written whose testimonial belongs to a different space than its field definition
- **THEN** the write SHALL be rejected

#### Scenario: Answer whose space disagrees with its testimonial is rejected

- **WHEN** an answer is written whose space reference does not match its testimonial's space
- **THEN** the write SHALL be rejected

#### Scenario: Answer whose space disagrees with its field is rejected

- **WHEN** an answer is written whose space reference does not match its field's space
- **THEN** the write SHALL be rejected

#### Scenario: Rejection is enforced by the database, not only by application validation

- **WHEN** a mismatched cross-space reference is written with the integrity column set to disagree with a parent
- **THEN** the write SHALL be rejected by the foreign key constraint and SHALL NOT be merely flagged by application-level validation

### Requirement: Historical answers are protected from field deletion

The system SHALL NOT remove a field definition that has collected an answer. The database SHALL
refuse the deletion of an answered field definition, so that a historical answer cannot be
destroyed as a side effect of removing the field it was collected for. The answers of an answered
field SHALL therefore only be removed by removing the testimonial that holds them.

#### Scenario: An answered field definition cannot be permanently deleted

- **WHEN** a field definition that has collected at least one answer is permanently deleted
- **THEN** the write SHALL be rejected and the field definition and its answers SHALL remain intact

#### Scenario: Removing a testimonial removes its answers

- **WHEN** a testimonial that holds answers is permanently deleted
- **THEN** its answer rows SHALL be removed and its field definitions SHALL remain

#### Scenario: Removing a field definition removes only the preferences that describe it

- **WHEN** a field definition is permanently deleted
- **THEN** the embed field visibility rows that describe it SHALL be removed and the respondent's answers SHALL be unaffected

### Requirement: Space reference is server-derived

The system SHALL derive an answer's space reference from its testimonial when the answer is
written, and SHALL NOT accept a client-supplied space reference.

#### Scenario: Client-supplied space reference is ignored

- **WHEN** an answer is written with a space reference supplied in the request
- **THEN** the system SHALL use the testimonial's space instead

### Requirement: Value representation by field type

The system SHALL represent an answer according to its field's type: short-text and long-text
fields as length-limited plain text, URL fields as a validated absolute URL, email fields as a
validated email address, image fields as a relative managed-storage path, and social-profile
fields as a validated encoded list of labelled URLs.

#### Scenario: Short text is stored as plain text

- **WHEN** a short-text field is answered
- **THEN** the answer SHALL be stored as plain text within the configured short-answer length limit

#### Scenario: Long text is stored as plain text

- **WHEN** a long-text field is answered
- **THEN** the answer SHALL be stored as plain text within the configured long-answer length limit

#### Scenario: URL is stored as a validated address

- **WHEN** a URL field is answered
- **THEN** the answer SHALL be stored as a validated absolute URL

#### Scenario: Email is stored as a validated address

- **WHEN** an email field is answered
- **THEN** the answer SHALL be stored as a validated email address

#### Scenario: Image is stored as a relative path

- **WHEN** an image field is answered
- **THEN** the answer SHALL be stored as a relative managed-storage path and SHALL NOT contain an absolute URL

#### Scenario: Social profile is stored as a validated labelled list

- **WHEN** a social-profile field is answered
- **THEN** the answer SHALL be stored as a validated encoded list of labelled URL entries

### Requirement: Empty answers are permitted

The system SHALL allow an answer row to exist with no value, so that an optional field can be
recorded as unanswered without deleting the row.

#### Scenario: Null value is accepted

- **WHEN** an answer row is written with no value
- **THEN** the write SHALL be accepted and the value SHALL be null

### Requirement: Answer lookup performance

The system SHALL index answers by the field they answer, by their space, and by their space and
field combination, so that per-field reporting and bulk space-scoped operations do not require
table scans.

#### Scenario: Field answer lookup is indexed

- **WHEN** all answers for a field definition are retrieved
- **THEN** a supporting index SHALL exist over the field reference
