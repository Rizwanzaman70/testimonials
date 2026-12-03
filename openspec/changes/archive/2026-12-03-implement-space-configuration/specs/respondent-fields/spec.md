# Spec Delta

## ADDED Requirements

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
