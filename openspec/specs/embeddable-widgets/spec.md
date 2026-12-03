# embeddable-widgets Specification

## Purpose

Publish independently configured responsive testimonial widgets on external websites with safe owner editing and preview.

## Requirements

### Requirement: Owner widget management

The verified owner SHALL create, edit and delete multiple independently configured widgets with validated settings and eligible per-field selections.

#### Scenario: Foreign field selection

- **WHEN** an owner supplies a field from another Space
- **THEN** the write SHALL be rejected

### Requirement: Preview and published rendering

The system SHALL use the same rendering component for an authenticated draft preview and the published responsive masonry or carousel widget, respecting reduced-motion preferences.

#### Scenario: Public override attempt

- **WHEN** a public visitor supplies configuration query parameters
- **THEN** the stored widget configuration SHALL be used instead

### Requirement: External embedding

The system SHALL provide copyable JavaScript that creates an iframe using only the immutable widget identifier and verifies resize message origin and source.

#### Scenario: Guest widget access

- **WHEN** a visitor loads the public widget without a session
- **THEN** only eligible testimonials and the widget's permitted answers SHALL be rendered
- **AND** the widget SHALL allow cross-origin framing while other application pages restrict it

### Requirement: Widget asset revocation

The public photo endpoint SHALL verify current widget, Space, field and testimonial eligibility on every request.

#### Scenario: Field removed

- **WHEN** the widget owner disables an image field
- **THEN** its old public widget image URL SHALL return 404
