# Spec Delta

## ADDED Requirements

### Requirement: Owner collection settings editor

The system SHALL provide an owner-only collection settings editor with theme selection from the configured catalogue, a rating toggle and controls for predefined and custom respondent fields. Saving SHALL apply the complete valid configuration atomically.

#### Scenario: Owner saves collection settings

- **WHEN** an owner saves valid settings
- **THEN** the selected theme, rating toggle and field changes SHALL be persisted together
- **AND** the public identifier, slug and historical submissions SHALL be preserved

#### Scenario: Settings request is unauthorized or invalid

- **WHEN** a non-owner attempts to read or write settings, or an owner submits invalid settings
- **THEN** the request SHALL be rejected without changing any settings
- **AND** a non-owner SHALL receive no private settings data

### Requirement: Owner collection form preview

The editor SHALL preview the public form using the owner's unsaved configuration, including the selected theme, rating control, ordered active fields, required indicators, mandatory core and consent disclosure. Preview SHALL provide no submission capability.

#### Scenario: Owner previews draft settings

- **WHEN** the owner changes settings in the editor
- **THEN** the preview SHALL reflect the draft
- **AND** the live form SHALL continue using saved settings until a successful save
