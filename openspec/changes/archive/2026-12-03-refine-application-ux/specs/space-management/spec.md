# Space Navigation Delta

## ADDED Requirements

### Requirement: Default owner landing

The default post-login destination and legacy dashboard SHALL lead to the first active Space the user owns, ordered by title and then ascending Space ID. With no eligible Space, both SHALL lead to the Spaces index. Existing intended destinations and email verification gates SHALL continue to apply.

#### Scenario: Multiple eligible Spaces exist

- **WHEN** a verified user signs in without an intended destination or opens the legacy dashboard
- **THEN** the user SHALL reach the dashboard for the first active owned Space in the specified order

#### Scenario: No active owned Space exists

- **WHEN** the default landing is resolved for a verified user with no active owned Space
- **THEN** the user SHALL reach the Spaces index

### Requirement: Sidebar Space Switcher

The owner sidebar SHALL offer All Spaces and list active owned Spaces in landing order. The selected Space SHALL follow the current authorized Space page.

#### Scenario: Owner switches context

- **WHEN** the owner selects All Spaces or an active Space
- **THEN** the sidebar SHALL lead to the Spaces index or the selected Space dashboard, respectively

#### Scenario: Ineligible Spaces are excluded

- **WHEN** the switcher is displayed
- **THEN** it SHALL omit archived, soft-deleted and foreign-owned Spaces

### Requirement: Per-Space navigation

The sidebar in a Space context SHALL show Dashboard, Inbox, Embed and Space. The first three SHALL open placeholders for that Space. Space SHALL open its existing edit page. The routes SHALL enforce authentication, email verification and ownership.

#### Scenario: Owner opens a section

- **WHEN** a verified owner selects a section for an active Space
- **THEN** the correct page SHALL open and its entry SHALL be marked active

#### Scenario: Another account requests a Space section

- **WHEN** a verified user requests a section for a Space owned by another account
- **THEN** access SHALL be refused

### Requirement: Application shell branding

The application shell SHALL use APP_NAME for its product name, remove the starter-kit logo and omit Repository and Documentation links. The shell SHALL remain usable in light and dark themes and at narrow widths.

#### Scenario: Owner opens the application shell

- **WHEN** the owner opens the shell in either theme
- **THEN** the configured product name and navigation SHALL be legible and both starter-kit links SHALL be absent
