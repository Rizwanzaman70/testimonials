# dashboard-analytics Specification

## Purpose

Provide account-wide testimonial analytics and subscription usage with timezone-aware date filtering.

## Requirements

### Requirement: Account analytics

The authenticated and verified owner SHALL see counts of accepted non-deleted testimonials and distinct normalized emails across their own non-deleted Spaces, including hidden testimonials and archived Spaces.

#### Scenario: Tenant scoped aggregates

- **WHEN** an owner opens the dashboard
- **THEN** other accounts and deleted Spaces or testimonials SHALL be excluded
- **AND** the selected date range SHALL apply to testimonial counts and the chart

### Requirement: Date filters

The dashboard SHALL support 7, 30, 90 days, 12 months, all time and custom inclusive date ranges, grouped in the owner's timezone.

#### Scenario: Local day boundaries

- **WHEN** a timestamp falls on a different local day than UTC
- **THEN** the account timezone SHALL determine its chart bucket and date-range inclusion

### Requirement: Plan usage

The dashboard SHALL display the effective plan and lifetime Space usage, including archived Spaces for quota purposes.

#### Scenario: Free plan

- **WHEN** the effective entitlement is Free
- **THEN** an upgrade banner SHALL be displayed
- **AND** a Billing link SHALL be displayed when that authenticated route is available
