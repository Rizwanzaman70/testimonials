# account-timezone Specification

## Purpose

Allow owners to configure their analytics timezone through authenticated profile settings.

## Requirements

### Requirement: Account timezone preference

The authenticated account owner SHALL be able to select a supported IANA timezone and persist it without altering email verification when the email remains unchanged. The analytics dashboard SHALL use the stored timezone.

#### Scenario: Valid timezone update

- **WHEN** the owner saves a supported timezone in profile settings
- **THEN** the account SHALL retain the new timezone for analytics

#### Scenario: Invalid timezone update

- **WHEN** the submitted timezone is unsupported
- **THEN** validation SHALL reject the update and retain the existing preference
