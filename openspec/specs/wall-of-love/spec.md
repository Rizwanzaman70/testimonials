# wall-of-love Specification

## Purpose

Allow owners to publish curated consenting testimonials in a themed, stable public gallery without disclosing private data.

## Requirements

### Requirement: Public gallery

The system SHALL serve an active Space's Wall of Love by immutable public identifier using its theme and the canonical public visibility predicate, with favourites first.

#### Scenario: Ineligible submission

- **WHEN** a submission is hidden, unselected, deleted, non-consenting or consent-withdrawn
- **THEN** it SHALL not appear in the public gallery

### Requirement: Independent field selection

The owner SHALL select eligible fields for the Wall of Love independently of embed settings; the public payload SHALL omit private email and consent data.

#### Scenario: Field guard

- **WHEN** a selected field becomes ineligible for public display
- **THEN** its answers SHALL be absent from the public gallery

### Requirement: Controlled image delivery

Public photos SHALL be served from private storage only after checking testimonial, Space and surface field eligibility on each request.

#### Scenario: Revoked visibility

- **WHEN** a published photo loses eligibility
- **THEN** its previous URL SHALL return 404
