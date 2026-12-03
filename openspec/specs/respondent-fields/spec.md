# Respondent Fields Specification

## Purpose

Defines the respondent field catalogue for a space — the mandatory core held as typed columns,
the six predefined variable fields, owner-defined custom fields, and the configuration rules that
govern how a field is collected, displayed and preserved.

## Requirements

### Requirement: Mandatory core is not a field definition

The system SHALL treat a respondent's name, email address and testimonial text as the mandatory
core of every collection form. These SHALL be stored as typed columns on the testimonial record
and SHALL NOT be represented as field definitions. The core SHALL always be collected, always be
required, and SHALL NOT be configurable — it cannot be turned off, made optional, renamed or
reordered.

#### Scenario: No field definition exists for the core

- **WHEN** a space's field definitions are listed
- **THEN** no definition SHALL exist for name, email or testimonial text

#### Scenario: Core fields are always required

- **WHEN** a collection form for any space is rendered
- **THEN** name, email address and testimonial text SHALL be present and required

### Requirement: Predefined variable fields

The system SHALL provide six predefined configurable fields per space, each carrying a fixed
stable key: company name, profile photo, website address, LinkedIn address, X/Twitter address and
other social profile addresses. Their labels and collection modes SHALL be owner-configurable, and
their answers SHALL be stored as variable answers rather than as columns.

#### Scenario: Predefined field keys are fixed

- **WHEN** a space's predefined fields are created
- **THEN** their keys SHALL be company, avatar, website, linkedin, twitter and other_social

#### Scenario: Predefined fields are marked as predefined

- **WHEN** a space's predefined fields are listed
- **THEN** each SHALL be flagged as predefined

#### Scenario: Predefined field type is fixed

- **WHEN** a space's predefined fields are listed
- **THEN** company SHALL be a short-text field, avatar SHALL be an image field, website, linkedin and twitter SHALL be URL fields, and other_social SHALL be a social-profile field

#### Scenario: Predefined fields default to publicly displayable

- **WHEN** a predefined field is created
- **THEN** its public-display eligibility SHALL be enabled

### Requirement: Custom fields

The system SHALL allow an owner to define additional respondent fields. Custom fields SHALL
support short-text, long-text and URL types. A custom field SHALL be assigned a generated stable
key that does not change when the owner renames the label, and SHALL default to not being publicly
displayable.

#### Scenario: Custom field is created with a generated key

- **WHEN** an owner creates a custom field
- **THEN** a row SHALL be stored with a generated stable key and a flag marking it as not predefined

#### Scenario: Renaming preserves the key

- **WHEN** the owner renames a custom field's label
- **THEN** the field's stable key SHALL be unchanged and its collected answers SHALL remain linked to it

#### Scenario: Custom field is not publicly displayable by default

- **WHEN** a custom field is created
- **THEN** its public-display eligibility SHALL be disabled

#### Scenario: Custom field type is restricted

- **WHEN** an owner attempts to create a custom field with a type outside short text, long text and URL
- **THEN** the write SHALL be rejected

### Requirement: Single collection mode

The system SHALL store a field's collection mode as one of off, optional or required. The system
SHALL NOT store an enabled flag and a required flag as two independent booleans, so that the
contradictory combination of enabled-but-not-required cannot be represented.

#### Scenario: Field defaults to off

- **WHEN** a field definition is created without specifying a mode
- **THEN** its mode SHALL be off

#### Scenario: Mode is a single value

- **WHEN** a field's mode is set to optional
- **THEN** the stored mode SHALL be optional and SHALL NOT be expressible as a separate enabled and required pair

#### Scenario: Mode is one of the three allowed values

- **WHEN** a field's mode is set to a value outside off, optional and required
- **THEN** the write SHALL be rejected

### Requirement: Public-display eligibility is a hard guard

The system SHALL store per field whether its answers may ever be rendered on a public surface. A
field whose public-display eligibility is disabled SHALL NOT be rendered on any public surface,
regardless of any per-embed or per-surface display setting. A per-surface switch SHALL only
decide which eligible fields a given surface shows.

#### Scenario: Ineligible field is not rendered

- **WHEN** a field's public-display eligibility is disabled
- **THEN** the system SHALL NOT render that field's answers on any public surface, whatever per-surface settings say

#### Scenario: Eligibility and per-surface switch are independent

- **WHEN** a field is publicly displayable but disabled for a given embed
- **THEN** that embed SHALL NOT render the field's answers

#### Scenario: Per-surface switch cannot override the guard

- **WHEN** a field's public-display eligibility is disabled and a surface enables it
- **THEN** the surface SHALL NOT render the field's answers

### Requirement: Display order

The system SHALL store a field's position on the collection form and SHALL allow the owner to
reorder fields without altering any collected answer.

#### Scenario: Reordering preserves answers

- **WHEN** the owner reorders a space's fields
- **THEN** the display order SHALL be updated and no collected answer SHALL be altered

### Requirement: Retirement preserves history

The system SHALL allow a field's lifecycle state to move from active to retired. Retiring a field
SHALL stop collection and stop public display but SHALL preserve previously collected answers,
which SHALL remain readable by the owner.

#### Scenario: Retirement stops collection

- **WHEN** a field is retired
- **THEN** it SHALL no longer be collected on the public form

#### Scenario: Retirement preserves answers

- **WHEN** a field is retired
- **THEN** its previously collected answers SHALL remain stored and readable by the owner

#### Scenario: Disabling preserves answers

- **WHEN** a field's mode is set to off
- **THEN** its previously collected answers SHALL remain stored

### Requirement: Field type change policy

The system SHALL permit a field's type to change only where the change cannot lose or corrupt
existing answers. Widening a text field to long text, widening a URL field to text, and widening an
email field to text SHALL be permitted. Narrowing long text to short text, converting text to URL,
converting any type to an image, and converting any type to a social profile SHALL be rejected
once answers exist.

#### Scenario: Widening short text to long text is permitted

- **WHEN** a short-text field with existing answers is changed to long text
- **THEN** the change SHALL be accepted and the existing answers SHALL remain intact

#### Scenario: Narrowing long text to short text is rejected

- **WHEN** a long-text field with existing answers is changed to short text
- **THEN** the change SHALL be rejected

#### Scenario: Converting text to a URL is rejected

- **WHEN** a text field with existing answers is changed to a URL type
- **THEN** the change SHALL be rejected

#### Scenario: Converting to an image is rejected

- **WHEN** a field with existing answers is changed to an image type
- **THEN** the change SHALL be rejected

#### Scenario: Destructive change requires a replacement field

- **WHEN** an owner requires a destructive type change
- **THEN** the system SHALL require a new field definition with a new stable key, and the old field SHALL be retired rather than deleted

### Requirement: Configurable field limits

The system SHALL centrally configure the maximum number of custom fields per space, the maximum
label length, the maximum answer length for long text, the maximum answer length for short text
and the maximum number of predefined fields, and SHALL enforce them on write.

#### Scenario: Custom field count limit is enforced

- **WHEN** a space already holds the configured maximum number of custom fields
- **THEN** adding another SHALL be rejected

#### Scenario: Label length limit is enforced

- **WHEN** a field label exceeds the configured maximum length
- **THEN** the write SHALL be rejected

#### Scenario: Limits come from configuration

- **WHEN** the field limits are read
- **THEN** they SHALL come from application configuration rather than hard-coded constants

### Requirement: Reserved field keys

The system SHALL NOT allow a field definition to claim a key that the application already uses or
reserves for the six predefined fields, for the mandatory core, or for a core testimonial column.

#### Scenario: A predefined field key is rejected for a custom field

- **WHEN** an owner attempts to create a field with a key that belongs to one of the six predefined fields
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: A core column name is rejected

- **WHEN** an owner attempts to create a field with a key that names a core testimonial column
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: A reserved key is rejected regardless of case

- **WHEN** an owner attempts to create a field with a reserved key in a different letter case
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: An ordinary key is accepted

- **WHEN** an owner attempts to create a field with a key that is not reserved
- **THEN** the write SHALL be accepted

### Requirement: Reserved field keys come from one configuration source

The reserved keys SHALL be held in a single configuration source, and the validation rule that
enforces them SHALL read that source rather than carrying its own copy of the list.

#### Scenario: The rule reads a single configuration source

- **WHEN** the reserved field key rule is inspected
- **THEN** it SHALL read the reserved keys from application configuration rather than carrying its own list

### Requirement: Custom field identifiers are server-generated

The system SHALL preserve server-generated identifiers for custom fields, so that a reserved key can
never be reached by supplying one.

#### Scenario: A supplied custom key is replaced by a generated one

- **WHEN** a custom field is created with a key supplied in the payload
- **THEN** the stored key SHALL be the server-generated identifier and SHALL NOT be the supplied value

### Requirement: Field key uniqueness

The system SHALL enforce that a field's stable key is unique within its space, so that two
definitions in the same space cannot collide on the key that answers are linked by.

#### Scenario: Duplicate key within a space is rejected

- **WHEN** a second field is stored with a key that already exists in the same space
- **THEN** the write SHALL be rejected as a uniqueness violation

#### Scenario: Same key in a different space is permitted

- **WHEN** a field is stored with a key that already exists in a different space
- **THEN** the write SHALL be accepted

### Requirement: Field lookup performance

The system SHALL index a field definition by its space, by the combination of its space and stable
key, and by the combination of its space and display order.

#### Scenario: Field listing by space is indexed

- **WHEN** a space's fields are listed in display order
- **THEN** a supporting index SHALL exist over the space and display order columns

### Requirement: Predefined fields exist for every space

The system SHALL create the six predefined variable field definitions for a space when the space
is created, within the same transaction as the space. The predefined keys, their field types and
their public-display eligibility SHALL be the canonical ones, and their collection mode SHALL
default to off. No field definition SHALL be created for the mandatory testimonial core.

#### Scenario: A new space carries the predefined fields

- **WHEN** a space is created
- **THEN** the space SHALL hold six predefined respondent field definitions

#### Scenario: The predefined keys are the canonical ones

- **WHEN** a space's predefined fields are listed
- **THEN** their keys SHALL be company, avatar, website, linkedin, twitter and other_social

#### Scenario: The predefined field types are the canonical ones

- **WHEN** a space's predefined fields are listed
- **THEN** company SHALL be a short-text field, avatar SHALL be an image field, website, linkedin
  and twitter SHALL be URL fields, and other_social SHALL be a social-profile field

#### Scenario: The predefined fields are publicly displayable by default

- **WHEN** a space is created
- **THEN** each of its predefined fields SHALL have public-display eligibility enabled

#### Scenario: The predefined fields are not collected by default

- **WHEN** a space is created
- **THEN** each of its predefined fields SHALL have its collection mode set to off

#### Scenario: The mandatory core has no field definition

- **WHEN** a space's field definitions are listed
- **THEN** no definition SHALL exist for name, email or testimonial text

#### Scenario: The space and its fields are created together

- **WHEN** the creation of a space fails
- **THEN** neither the space nor any of its field definitions SHALL be stored

### Requirement: Predefined field definitions come from one source

The canonical set of predefined field definitions SHALL be held in a single place, so that the
definition used when creating a space and the definition asserted against it cannot drift apart.
That source SHALL be part of the application code, and SHALL NOT depend on testing code, so that
the definitions remain available in a production installation.

#### Scenario: The definition set is defined once

- **WHEN** the predefined field definitions are read
- **THEN** they SHALL come from a single source and SHALL NOT be repeated in the write path

#### Scenario: Production code does not depend on testing code

- **WHEN** the predefined field definitions are read by the application
- **THEN** they SHALL come from application code and SHALL NOT be read from a test factory or any
  other testing-only class

#### Scenario: The test fixtures use the same definitions

- **WHEN** a test builds a space with the predefined field definitions
- **THEN** it SHALL consume the same application-side catalogue the write path consumes

### Requirement: Owner field configuration writes

The owner SHALL be able to edit the label, mode, order and public-display eligibility of each of the six predefined fields and create or edit custom short-text, long-text and URL fields within configured limits. The system SHALL preserve field identity and enforce the existing type-change policy. All references SHALL belong to the selected space.

#### Scenario: Owner edits predefined and custom fields

- **WHEN** the owner saves valid field settings
- **THEN** the ordering and editable attributes SHALL be persisted
- **AND** predefined keys, types and classifications SHALL be preserved
- **AND** custom field keys SHALL be generated on creation and preserved on edit

#### Scenario: Owner submits an invalid field edit

- **WHEN** the owner submits a foreign or duplicate field reference, exceeds a configured limit, or requests an incompatible type change
- **THEN** the save SHALL fail without changing any field or answer

### Requirement: Retirement and public answer eligibility

The editor SHALL retire custom fields by changing their lifecycle state. Public answer eligibility SHALL require an active field, a collection mode other than off, and enabled public-display eligibility. Retirement and disabling SHALL preserve field definitions and historical answers.

#### Scenario: Owner retires a custom field

- **WHEN** the owner explicitly retires a custom field
- **THEN** it SHALL be excluded from collection and public answer display
- **AND** its definition and historical answers SHALL remain available to the owner

#### Scenario: Owner disables a predefined field

- **WHEN** the owner sets a predefined field to off
- **THEN** it SHALL be excluded from collection and public answer display
- **AND** the owner SHALL be able to enable it again with its original identity
