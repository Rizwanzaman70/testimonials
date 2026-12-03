# Spec Delta

## ADDED Requirements

### Requirement: Saved settings drive public collection

The public form SHALL render the saved theme, rating setting and ordered active fields in optional or required mode. The server SHALL validate submissions against saved collection settings. Public-display eligibility SHALL govern publication of answers independently of whether the form collects a field.

#### Scenario: Owner saves configuration

- **WHEN** a guest opens the form after an owner saves configuration
- **THEN** the form SHALL use the saved theme, show rating only when enabled and show eligible collection inputs in configured order
- **AND** an active required field with public-display eligibility disabled SHALL still require an answer

#### Scenario: Configuration changes during acceptance

- **WHEN** a relevant settings change makes the configuration used for validation differ from that at acceptance
- **THEN** the submission SHALL fail with reload feedback and leave no testimonial, answer or uploaded asset
