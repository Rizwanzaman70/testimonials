# testimonial-inbox Specification

## Purpose

Enable space owners to securely browse, moderate, edit, delete and recover testimonial submissions while preserving consent and tenant isolation.

## Requirements

### Requirement: Browse private submissions

The system SHALL provide an active-space owner with a paginated Inbox sorted newest first, searchable by name, email and text, with All, Visible, Hidden, Favourites and Wall of Love filters. It SHALL show respondent details, historical answers, ratings, dates and consent status. Photo access SHALL require ownership.

#### Scenario: Search remains scoped to the space

- **WHEN** an owner searches a space Inbox
- **THEN** only matching submissions in that space and selected filter SHALL appear

### Requirement: Manage submissions

The system SHALL authorize and validate favourite, Wall of Love, hide, edit and withdrawal actions. Editing SHALL permit name, email and text changes while preserving answers and provenance. A dedicated withdrawal action SHALL record withdrawal without rewriting the original grant.

#### Scenario: Consent restricts Wall of Love selection

- **WHEN** an owner newly selects a testimonial without current consent
- **THEN** the operation SHALL be refused

### Requirement: Recover deleted submissions

The system SHALL confirm soft deletion in the Inbox and offer eligible deleted records for recovery. Restoration SHALL enforce the current space quota and recovery deadline while preserving moderation, consent, answers and assets.

#### Scenario: Capacity has been filled

- **WHEN** an owner tries to restore a testimonial into a space at capacity
- **THEN** the system SHALL explain the refusal and keep the testimonial deleted
