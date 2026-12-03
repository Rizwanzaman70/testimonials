# space-management Specification

## Purpose

Defines the owner's authenticated management of their spaces — the index of the spaces they own,
the create and edit write paths, the authorisation that keeps those paths within one account, the
slug rules, the server-generated public identifier, the predefined respondent field
initialisation, and the plan limit that bounds how many spaces an account may own.

## Requirements

### Requirement: Owner spaces index

The system SHALL provide the authenticated owner with an index of the spaces they own. The index
SHALL list the owner's active spaces, SHALL exclude spaces that are marked as deleted, and SHALL
exclude spaces owned by any other account.

#### Scenario: The owner's spaces are listed

- **WHEN** an authenticated owner visits the spaces index
- **THEN** the page SHALL render a card for each active space the owner owns

#### Scenario: A deleted space is not listed

- **WHEN** an owner has a space that is marked as deleted
- **THEN** that space SHALL NOT appear in the index

#### Scenario: Another account's space is not listed

- **WHEN** an owner visits the spaces index
- **THEN** no space belonging to another account SHALL appear in the index

#### Scenario: The archived count is reported

- **WHEN** an owner has archived spaces that are not marked as deleted
- **THEN** the page SHALL report how many archived spaces the owner has, and SHALL NOT list them as
  active spaces

### Requirement: Index access requires an authenticated, verified account

The spaces index SHALL be reachable only by an authenticated account whose email address has been
verified, and the same requirement SHALL apply to every other owner-facing space route.

#### Scenario: A guest is redirected

- **WHEN** an unauthenticated visitor requests the spaces index
- **THEN** the request SHALL be redirected to the login page

#### Scenario: An unverified account is redirected

- **WHEN** an authenticated account whose email address is not verified requests the spaces index
- **THEN** the request SHALL be redirected to the email verification notice

### Requirement: Space creation

The system SHALL allow an authenticated owner to create a space. The create write SHALL persist the
space's title, subtitle and prompt against the creating owner, SHALL assign the space a slug, and
SHALL leave the space's public identifier to the server.

#### Scenario: A space is created against its owner

- **WHEN** an owner creates a space with a title, a subtitle and a prompt
- **THEN** the space SHALL reference the creating user and SHALL persist the title, subtitle and prompt

#### Scenario: The subtitle and prompt are optional

- **WHEN** an owner creates a space without a subtitle or a prompt
- **THEN** the space SHALL be created with those values absent

#### Scenario: A title is required

- **WHEN** an owner creates a space without a title
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: The created space's public identifier is generated

- **WHEN** a space is created
- **THEN** the system SHALL generate a public identifier for it and persist it

#### Scenario: A supplied public identifier is discarded

- **WHEN** a space is created with a public identifier supplied in the payload
- **THEN** the supplied value SHALL be discarded and the generated identifier SHALL be retained

#### Scenario: The owner lands on the new space's edit form

- **WHEN** a space is created successfully
- **THEN** the owner SHALL be redirected to that space's edit form

A newly created space carries only a title, an optional slug and nothing else: its respondent
fields, its theme and its public-facing wording are all configured afterwards. The edit form is
therefore the one screen where the rest of the space can be set up, so it is the destination
rather than the space list. The space's public page is not the destination either, because a
newly created space has no published content and its public page would show an empty collection.
This destination is intentional and is asserted by the acceptance tests.

### Requirement: Space editing

The system SHALL allow an authenticated owner to edit the title, subtitle, prompt and slug of a
space they own. The edit write SHALL NOT change the space's public identifier, and SHALL NOT alter
the space's respondent field definitions.

#### Scenario: The editable attributes are updated

- **WHEN** an owner edits a space's title, subtitle, prompt and slug
- **THEN** those values SHALL be persisted against the space

#### Scenario: Editing preserves the public identifier

- **WHEN** an owner edits a space
- **THEN** its public identifier SHALL be unchanged

#### Scenario: Editing does not duplicate the respondent fields

- **WHEN** an owner edits a space
- **THEN** the space's respondent field definitions SHALL be unchanged

#### Scenario: The title remains required

- **WHEN** an owner edits a space and removes its title
- **THEN** the write SHALL be rejected as a validation failure

### Requirement: Space ownership authorisation

The system SHALL authorise every owner-facing space operation against the space's owning user.
An account SHALL be authorised to view, edit and manage a space only when it owns that space.

#### Scenario: The owner may edit their own space

- **WHEN** the owning account requests the edit form for a space
- **THEN** the request SHALL be authorised

#### Scenario: Another account may not edit the space

- **WHEN** an account that does not own a space requests the edit form for it
- **THEN** the request SHALL be refused with a forbidden response

#### Scenario: Another account may not submit an edit

- **WHEN** an account that does not own a space submits an edit for it
- **THEN** the write SHALL be refused with a forbidden response and the space SHALL be unchanged

#### Scenario: Another account may not delete the space

- **WHEN** an account that does not own a space attempts to delete it
- **THEN** the write SHALL be refused with a forbidden response

### Requirement: Slug derivation

The system SHALL derive a space's slug from its title when the owner does not supply one. The
derived slug SHALL be lowercase, SHALL consist of letters, digits and single hyphens only, and
SHALL NOT begin or end with a hyphen. A title that yields an empty derived slug SHALL be rejected
as a validation failure.

#### Scenario: A slug is derived from the title

- **WHEN** an owner creates a space without supplying a slug
- **THEN** the space SHALL be given a slug derived from its title

#### Scenario: The derived slug is normalised

- **WHEN** an owner creates a space whose title contains capitals, spaces and punctuation
- **THEN** the derived slug SHALL be lowercase and SHALL contain no punctuation other than hyphens

#### Scenario: A title that derives no slug is rejected

- **WHEN** an owner creates a space whose title yields an empty derived slug and supplies no slug
- **THEN** the write SHALL be rejected as a validation failure

### Requirement: Derived slug uniqueness

A derived slug that is already in use SHALL be made unique by appending a numeric suffix, and the
suggestion SHALL NOT reveal who holds the existing slug. The suffix SHALL be added without
exceeding the stored maximum slug length, and the base SHALL be shortened on a hyphen boundary
where necessary.

#### Scenario: A taken derived slug is made unique

- **WHEN** the slug derived from a title is already in use
- **THEN** the space SHALL be given a different slug and the write SHALL succeed

#### Scenario: A suffixed slug stays within the stored maximum length

- **WHEN** a derived slug is already in use and the suffix must be appended
- **THEN** the resulting slug SHALL NOT exceed the stored maximum slug length

### Requirement: Slug validation

The system SHALL validate a supplied slug against the shape of a slug, against global uniqueness,
and against the slugs the application reserves for itself. The reserved list SHALL be read from a
single configuration source, and the uniqueness check SHALL ignore the space being edited. A slug
the owner supplies explicitly that is already in use SHALL be reported as a validation failure,
and SHALL NOT be silently changed.

#### Scenario: A slug with an invalid shape is rejected

- **WHEN** a slug contains characters other than lowercase letters, digits and hyphens
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: A slug that is already taken is rejected

- **WHEN** a slug is already used by another space
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: A supplied duplicate slug is not silently changed

- **WHEN** an owner supplies a slug that is already in use
- **THEN** the write SHALL be rejected with a validation failure naming the slug field, and the
  owner's requested slug SHALL NOT be replaced by a different one

#### Scenario: A slug held by another account is still rejected

- **WHEN** a slug is already used by a space belonging to a different account
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: A reserved slug is rejected

- **WHEN** a slug is one the application serves or reserves
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: A reserved slug is rejected regardless of case

- **WHEN** a slug is a reserved slug in a different letter case
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: A space keeps its own slug when edited

- **WHEN** an owner edits a space and does not change its slug
- **THEN** the edit SHALL be accepted and the slug SHALL be unchanged

#### Scenario: A concurrent slug collision is reported cleanly

- **WHEN** two space creations claim the same slug at the same time
- **THEN** one SHALL be stored, and the other SHALL be rejected with a validation failure naming
  the slug field, rather than failing with an unhandled database error

#### Scenario: A concurrent slug collision on an edit is reported cleanly

- **WHEN** an edit claims a slug that another write takes between the uniqueness check and
  the write
- **THEN** the edit SHALL be rejected with a validation failure naming the slug field, and the
  space's slug SHALL be unchanged

### Requirement: Plan space limit

The system SHALL enforce the effective plan's space limit when a space is created. The limit SHALL
be checked and the space created within a single transaction that holds a lock on the owner's
record, so that concurrent creations for one account cannot exceed the limit. The effective plan
SHALL be resolved inside that same transaction, so that the limit applied cannot disagree with the
plan resolved. The count SHALL exclude spaces marked as deleted and SHALL include archived spaces.

#### Scenario: A space is created within the limit

- **WHEN** an owner below their plan's space limit creates a space
- **THEN** the space SHALL be created

#### Scenario: A space is created at exactly the limit

- **WHEN** an owner who already holds exactly their plan's space limit creates one more space
- **THEN** the write SHALL be accepted

#### Scenario: A space beyond the limit is rejected

- **WHEN** an owner who already holds their plan's space limit creates a further space
- **THEN** the write SHALL be rejected with an explanation and no space SHALL be created

#### Scenario: The rejection states that existing data is safe

- **WHEN** a space creation is rejected for exceeding the limit
- **THEN** the explanation SHALL state that the owner's existing spaces and testimonials are unaffected

#### Scenario: A deleted space does not count toward the limit

- **WHEN** an owner has a space that is marked as deleted and creates a new space
- **THEN** the deleted space SHALL NOT count toward the limit

#### Scenario: An archived space counts toward the limit

- **WHEN** an owner has an archived space and creates a new space
- **THEN** the archived space SHALL count toward the limit

#### Scenario: Concurrent creations do not exceed the limit

- **WHEN** two space creations for the same owner run concurrently on independent database
  connections
- **THEN** the owner's total number of spaces SHALL NOT exceed the limit

#### Scenario: A concurrent creation beyond the limit is refused cleanly

- **WHEN** concurrent space creations for one owner contend for the limit
- **THEN** every creation SHALL either be stored or refused with the limit explanation, and no
  space SHALL be left in a partially written state

### Requirement: Predefined respondent field initialisation

The system SHALL create the six predefined respondent field definitions for every space at the
moment the space is created, within the same transaction as the space itself. Their stable keys,
their field types and their public-display eligibility SHALL be the canonical ones, and no field
definition SHALL be created for the mandatory testimonial core.

#### Scenario: The predefined fields are created with the space

- **WHEN** an owner creates a space
- **THEN** the space SHALL hold the six predefined respondent field definitions

#### Scenario: The predefined keys are fixed

- **WHEN** the predefined fields are listed
- **THEN** their keys SHALL be company, avatar, website, linkedin, twitter and other_social

#### Scenario: The predefined field types are fixed

- **WHEN** the predefined fields are listed
- **THEN** company SHALL be a short-text field, avatar SHALL be an image field, website, linkedin
  and twitter SHALL be URL fields, and other_social SHALL be a social-profile field

#### Scenario: The predefined fields are marked as predefined

- **WHEN** the predefined fields are listed
- **THEN** each SHALL be flagged as predefined

#### Scenario: The predefined fields default to publicly displayable

- **WHEN** a space is created
- **THEN** each of its predefined fields SHALL have public-display eligibility enabled

#### Scenario: The predefined fields default to not collected

- **WHEN** a space is created
- **THEN** each of its predefined fields SHALL have its collection mode set to off

#### Scenario: No field definition exists for the mandatory core

- **WHEN** a newly created space's field definitions are listed
- **THEN** no definition SHALL exist for name, email or testimonial text

#### Scenario: A space is never created without its fields

- **WHEN** the creation of a space fails
- **THEN** neither the space nor any of its field definitions SHALL exist

### Requirement: Public collection URL

The system SHALL display the public collection URL of a space in the owner's space management
interface, derived from the space's slug, and SHALL offer a copy action for it.

#### Scenario: The public URL is displayed

- **WHEN** an owner views their spaces index
- **THEN** each space's card SHALL display the public collection URL for that space

#### Scenario: The public URL follows the slug

- **WHEN** a space's slug is edited
- **THEN** the displayed public URL SHALL reflect the new slug

### Requirement: Visit action availability

The system SHALL offer a visit action for a space only when a valid public collection route exists
for that space. When no such route exists, the system SHALL clearly indicate that the collection
page is not yet available.

#### Scenario: The visit action is unavailable without a collection route

- **WHEN** no public collection route exists for the space
- **THEN** the visit action SHALL be disabled and the interface SHALL indicate that the collection
  page is not yet available

#### Scenario: The visit action is offered when a collection route exists

- **WHEN** a public collection route exists for the space
- **THEN** the visit action SHALL be enabled and SHALL lead to the space's collection page

### Requirement: Spaces interface

The system SHALL present the owner's spaces through an interface that carries the heading `Spaces`,
the description `Public pages where you collect testimonials.`, a Create Space action in the
top-right corner, and, when the owner holds no active space, an empty state with the heading
`No Spaces yet`, the description `Create your first Space to start collecting testimonials from
your customers.`, and a Create Space action of its own.

#### Scenario: The heading and description are present

- **WHEN** an owner visits the spaces index
- **THEN** the page SHALL show the heading `Spaces` and the description `Public pages where you
  collect testimonials.`

#### Scenario: The create action is in the top-right corner

- **WHEN** an owner visits the spaces index
- **THEN** a Create Space action SHALL be presented in the top-right corner of the page

#### Scenario: The empty state is shown

- **WHEN** an owner holds no active space
- **THEN** the page SHALL show the heading `No Spaces yet` and the description `Create your first
  Space to start collecting testimonials from your customers.`

#### Scenario: The empty state offers a create action

- **WHEN** an owner holds no active space
- **THEN** the empty state SHALL contain a Create Space action

#### Scenario: A space card shows the space's details

- **WHEN** an owner holds an active space
- **THEN** the page SHALL show a card carrying the space's name, its public URL and the available
  actions

### Requirement: Interface theming and responsiveness

The spaces interface SHALL render in both the light and the dark application theme, and SHALL
remain usable on narrow viewports.

#### Scenario: The interface follows the application theme

- **WHEN** the application theme is switched between light and dark
- **THEN** the spaces pages SHALL remain legible in both, without a theme-specific colour

#### Scenario: The interface is usable on a narrow viewport

- **WHEN** the spaces index is viewed on a narrow viewport
- **THEN** the page heading, the create action and the space cards SHALL remain reachable without
  horizontal scrolling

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
