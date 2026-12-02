# Spec Delta

## Purpose

Defines the saved embed configurations for a space and the per-embed, per-field visibility rules
that decide which respondent fields a published widget may render.

## ADDED Requirements

### Requirement: Embed configuration storage

The system SHALL store each embed configuration against its parent space, with an immutable
randomly generated globally unique public identifier, an owner-facing name, a layout, a colour
mode, a background colour, an animation toggle, a spacing preset, a card style preset and a bag of
non-field display toggles. A space SHALL be allowed to hold multiple independently configured
embeds.

#### Scenario: Embed is stored against its space

- **WHEN** an embed configuration is created
- **THEN** it SHALL reference its parent space and persist its name, layout, colour mode, background colour, animation toggle, spacing preset, card style and display toggles

#### Scenario: Public identifier is unique

- **WHEN** two embeds are stored with the same public identifier
- **THEN** the second write SHALL be rejected as a uniqueness violation

#### Scenario: Missing public identifier is generated

- **WHEN** an embed is created without a public identifier
- **THEN** the system SHALL generate one and persist it

#### Scenario: Multiple embeds per space are permitted

- **WHEN** two embeds are created against the same space
- **THEN** both SHALL be accepted

### Requirement: Controlled embed vocabularies

The system SHALL restrict the layout to masonry or carousel, the colour mode to light or dark, and
the spacing and card styles to centrally defined preset sets. The system SHALL store the display
toggle bag as a set of validated booleans, and SHALL NOT accept arbitrary markup, styles, scripts
or unknown keys in it.

#### Scenario: Invalid layout is rejected

- **WHEN** an embed is stored with a layout outside masonry and carousel
- **THEN** the write SHALL be rejected

#### Scenario: Invalid colour mode is rejected

- **WHEN** an embed is stored with a colour mode outside light and dark
- **THEN** the write SHALL be rejected

#### Scenario: Invalid preset is rejected

- **WHEN** an embed is stored with a spacing or card style outside the defined preset sets
- **THEN** the write SHALL be rejected

#### Scenario: Unknown display toggle key is rejected

- **WHEN** an embed's display toggle bag contains a key that is not a defined toggle
- **THEN** the write SHALL be rejected

#### Scenario: Non-boolean display toggle value is rejected

- **WHEN** an embed's display toggle bag contains a non-boolean value
- **THEN** the write SHALL be rejected

#### Scenario: Rating toggle is a display toggle

- **WHEN** an embed's display toggle bag is read
- **THEN** it SHALL carry a rating-display toggle independent of field visibility

### Requirement: Server-side configuration only

The system SHALL store the embed configuration on the server and SHALL NOT permit a public
request to override it. The embed's public identifier SHALL resolve its configuration; it SHALL
NOT be a credential and SHALL NOT carry configuration in the URL.

#### Scenario: Query parameters cannot override configuration

- **WHEN** a public widget request carries configuration parameters
- **THEN** the stored configuration SHALL be used and the supplied parameters SHALL be ignored

#### Scenario: Public identifier resolves the configuration

- **WHEN** a public widget request is made for an embed's public identifier
- **THEN** the system SHALL load that embed's configuration from the database

### Requirement: Per-embed field visibility

The system SHALL store, per embed and per field definition, whether that embed displays the
field's answers. A missing row SHALL be treated as not visible, so the system is default-deny.

#### Scenario: Visible row permits display

- **WHEN** a visibility row exists for an embed and a field with the visible flag set
- **THEN** that embed MAY render the field's answers, subject to the field-level guard

#### Scenario: Missing row is treated as not visible

- **WHEN** no visibility row exists for a field on an embed
- **THEN** that embed SHALL NOT render the field's answers

#### Scenario: Visibility pair is unique

- **WHEN** a second visibility row is written for the same embed and field
- **THEN** the write SHALL be rejected as a uniqueness violation

#### Scenario: Visibility defaults to not visible

- **WHEN** a visibility row is created without specifying the visible flag
- **THEN** it SHALL be stored as not visible

### Requirement: Embed visibility cannot cross spaces

The system SHALL reject an embed field visibility row whose field definition belongs to a
different space than the embed, through both server-side validation and composite foreign keys.
The row SHALL be bound to its embed and to its field definition by a composite foreign key each;
both SHALL be present.

#### Scenario: Cross-space reference is rejected

- **WHEN** an embed field visibility row is written whose field belongs to a different space than the embed
- **THEN** the write SHALL be rejected

#### Scenario: Cross-space embed reference is rejected

- **WHEN** an embed field visibility row is written whose embed belongs to a different space than its field definition
- **THEN** the write SHALL be rejected

#### Scenario: Rejection is enforced by the database

- **WHEN** a mismatched cross-space reference is written with the integrity column set to disagree with a parent
- **THEN** the write SHALL be rejected by the foreign key constraint and SHALL NOT be merely flagged by application-level validation

#### Scenario: Space reference is server-derived

- **WHEN** an embed field visibility row is written
- **THEN** its space reference SHALL be derived by the server from the embed and SHALL NOT be accepted from client input

### Requirement: Two-condition field display rule

The system SHALL render a configurable field's answers on an embed only when both conditions
hold: the field is publicly displayable, and the embed's visibility row for that field is set to
visible. A field satisfying only one of the two SHALL NOT be rendered.

#### Scenario: Both conditions met renders the field

- **WHEN** a field is publicly displayable and the embed's visibility row is set to visible
- **THEN** the embed SHALL render that field's answers for eligible testimonials

#### Scenario: Only the eligibility condition met does not render

- **WHEN** a field is publicly displayable but the embed's visibility row is absent or not visible
- **THEN** the embed SHALL NOT render that field's answers

#### Scenario: Only the per-embed condition met does not render

- **WHEN** a field is not publicly displayable but the embed's visibility row is set to visible
- **THEN** the embed SHALL NOT render that field's answers

### Requirement: Always-shown and never-shown content

The system SHALL always display the respondent's name and the testimonial text in an embed, and
SHALL NOT permit any embed configuration to hide them. The system SHALL never display the
respondent's email address or its normalised form in an embed, under any configuration.

#### Scenario: Name and text are always shown

- **WHEN** an embed is configured with every display toggle and field hidden
- **THEN** the respondent's name and the testimonial text SHALL still be rendered

#### Scenario: Email is never shown

- **WHEN** an embed renders a testimonial
- **THEN** neither the respondent's email address nor its normalised form SHALL appear in the output

### Requirement: Embed dependents cascade

The system SHALL remove an embed's field visibility rows when the embed is removed, and SHALL
remove an embed when its parent space is removed.

#### Scenario: Embed removal clears its visibility rows

- **WHEN** an embed is permanently deleted
- **THEN** its field visibility rows SHALL be removed

#### Scenario: Space removal clears its embeds

- **WHEN** a space is permanently deleted
- **THEN** its embeds and their field visibility rows SHALL be removed
