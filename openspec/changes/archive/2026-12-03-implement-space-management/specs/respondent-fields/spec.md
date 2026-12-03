# Spec Delta

## Purpose

Defines the respondent field catalogue for a space — the mandatory core held as typed columns,
the six predefined variable fields, owner-defined custom fields, and the configuration rules that
govern how a field is collected, displayed and preserved.

## ADDED Requirements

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
