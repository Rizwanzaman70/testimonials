# Testimonial Storage Specification

## Purpose

Defines how a submitted testimonial is stored — the mandatory core as typed columns, consent
evidence, moderation state, email normalisation — and the single canonical predicate that decides
whether a testimonial may appear on a public surface.

## Requirements

### Requirement: Typed mandatory core

The system SHALL store a testimonial's respondent name, email address, normalised email address
and testimonial text as typed columns on the testimonial record. Name, email and text SHALL each
be required. The rating SHALL be stored as a nullable column that is required only when the
parent space enables rating collection.

#### Scenario: Core columns are required

- **WHEN** a testimonial is stored without a name, email address or text
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: Rating is nullable by default

- **WHEN** a testimonial is stored into a space that does not enable rating
- **THEN** its rating SHALL be null

#### Scenario: Rating is required when the space enables it

- **WHEN** a testimonial is stored into a space that enables rating without a rating value
- **THEN** the write SHALL be rejected as a validation failure

#### Scenario: Rating range is constrained

- **WHEN** a testimonial is stored with a rating outside the range 1 to 5
- **THEN** the write SHALL be rejected

#### Scenario: Rating range is constrained by the database

- **WHEN** a rating of 0, 6 or 200 is written directly to the database
- **THEN** the write SHALL be rejected by the database constraint

#### Scenario: A null rating is accepted

- **WHEN** a rating of null is written directly to the database
- **THEN** the write SHALL be accepted

#### Scenario: The boundary ratings are accepted

- **WHEN** a rating of 1 or 5 is written directly to the database
- **THEN** the write SHALL be accepted

### Requirement: Original email is preserved

The system SHALL store the respondent's email address in an original column that preserves the
representation as submitted, subject only to ordinary input validation. The system SHALL NOT
rewrite or lowercase that column, and SHALL NOT alter the address beyond trimming and lowercasing
in the separate normalised column.

#### Scenario: Original representation is preserved

- **WHEN** a testimonial is stored with an email address containing uppercase characters
- **THEN** the original column SHALL retain that representation unchanged

#### Scenario: Duplicate emails are permitted

- **WHEN** two testimonials are stored with the same email address
- **THEN** both SHALL be accepted

### Requirement: Email normalisation

The system SHALL store a normalised form of the respondent's email address, derived by trimming
and lowercasing the original, and SHALL use it for analytics and for comparing addresses. The
normalised form SHALL be kept in step with the original on create and on update. The system SHALL
NOT enforce uniqueness on the email address.

#### Scenario: Normalised form is derived

- **WHEN** a testimonial is stored with an email address containing surrounding whitespace and uppercase characters
- **THEN** the normalised column SHALL contain the trimmed and lowercased form

#### Scenario: Normalised form is recomputed on update

- **WHEN** the owner corrects a testimonial's email address
- **THEN** the original column SHALL hold the corrected representation and the normalised column SHALL be recomputed from it

### Requirement: Consent evidence

The system SHALL record consent as two fields: a timestamp recording when public-display consent
was granted, and a version key identifying the disclosure wording shown at submission time. Both
SHALL be nullable, and a null consent timestamp SHALL mean consent was not granted. The system
SHALL NOT store a boolean consent flag in place of them. Once written, the consent timestamp, the
disclosure version and the submission timestamp SHALL be immutable to ordinary owner editing and
mass assignment.

#### Scenario: Consent granted is timestamped

- **WHEN** a testimonial is stored with consent granted
- **THEN** the consent timestamp SHALL be populated

#### Scenario: Consent withheld leaves the timestamp null

- **WHEN** a testimonial is stored without consent
- **THEN** the consent timestamp SHALL be null

#### Scenario: Disclosure version is recorded

- **WHEN** a testimonial is stored
- **THEN** the disclosure version key SHALL be recorded against it

#### Scenario: Consent evidence is immutable to the owner

- **WHEN** an owner attempts to change a testimonial's consent timestamp or disclosure version
- **THEN** the change SHALL be rejected and the original evidence SHALL be preserved

#### Scenario: Consent evidence is immutable to mass assignment

- **WHEN** a testimonial is saved with the consent timestamp, disclosure version or creation timestamp present in the assigned attributes
- **THEN** the stored consent evidence and creation timestamp SHALL be unchanged

### Requirement: Consent withdrawal

The system SHALL record consent withdrawal as a separate timestamp from the original grant.
Withdrawal SHALL NOT overwrite the consent timestamp, so the historical fact that consent was
originally given remains intact. Withdrawal SHALL NOT be modifiable by the owner through an
ordinary edit or ordinary mass assignment, but the system SHALL NOT make it impossible to set: an
explicitly authorised withdrawal operation SHALL be able to write it.

#### Scenario: Withdrawal preserves the original grant

- **WHEN** a testimonial's consent is withdrawn
- **THEN** the original consent timestamp SHALL remain populated and the withdrawal timestamp SHALL be set

#### Scenario: Owner cannot set withdrawal

- **WHEN** an owner attempts to set the consent withdrawal timestamp through an ordinary edit
- **THEN** the change SHALL be rejected

#### Scenario: Withdrawal is not globally impossible

- **WHEN** an explicitly authorised withdrawal operation sets the consent withdrawal timestamp
- **THEN** the change SHALL be accepted

#### Scenario: Withdrawn testimonial leaves public surfaces

- **WHEN** a testimonial's consent has been withdrawn
- **THEN** it SHALL NOT appear on any public surface while remaining in the owner's inbox

### Requirement: Moderation state

The system SHALL store three independent moderation flags on a testimonial: a favourite flag that
affects ordering only, a Wall of Love selection flag that represents owner curation, and a hidden
flag that excludes the testimonial from public surfaces. A newly submitted testimonial SHALL start
with all three flags unset.

#### Scenario: New submissions start uncurated

- **WHEN** a testimonial is created
- **THEN** its favourite, Wall of Love and hidden flags SHALL all be unset

#### Scenario: Favourite does not affect visibility

- **WHEN** a testimonial is marked as a favourite
- **THEN** its visibility on public surfaces SHALL be unchanged

#### Scenario: Hidden excludes from public surfaces

- **WHEN** a testimonial is hidden
- **THEN** it SHALL be excluded from all public surfaces while remaining in the owner's inbox

### Requirement: Publication requires consent at write time

The system SHALL prevent an ordinary application operation from _newly_ selecting a testimonial
for the Wall of Love unless consent was granted and has not been withdrawn. An explicitly
authorised operation SHALL be able to select a testimonial on the owner's behalf.

#### Scenario: Selection without consent is refused

- **WHEN** a testimonial without a consent timestamp is selected for the Wall of Love
- **THEN** the selection SHALL NOT be applied

#### Scenario: Selection with withdrawn consent is refused

- **WHEN** a testimonial whose consent has been withdrawn is selected for the Wall of Love
- **THEN** the selection SHALL NOT be applied

#### Scenario: Selection with granted consent is applied

- **WHEN** a testimonial with granted, unwithdrawn consent is selected for the Wall of Love
- **THEN** the selection SHALL be applied

### Requirement: The publication guard does not block legitimate operations

This guard SHALL NOT prevent a legitimate withdrawal, a legitimate hiding, or a legitimate deletion
of a testimonial that was already selected, and it SHALL NOT prevent the consent evidence from
being set at the same time as the selection it depends on.

#### Scenario: Withdrawal is not blocked

- **WHEN** a testimonial's consent is withdrawn
- **THEN** the withdrawal SHALL be recorded and the testimonial SHALL leave public surfaces

#### Scenario: Hiding and deletion are not blocked

- **WHEN** a selected testimonial is hidden or marked as deleted
- **THEN** the change SHALL be applied

#### Scenario: An already selected testimonial keeps its selection

- **WHEN** a selected testimonial is edited without changing its selection
- **THEN** its selection SHALL be preserved and the write SHALL NOT be rejected

### Requirement: Canonical public visibility predicate

The system SHALL expose a single shared mechanism that returns only publicly visible
testimonials. A testimonial SHALL be publicly visible only when consent was granted, consent has
not been withdrawn, the testimonial is marked for the Wall of Love, the testimonial is not hidden,
the testimonial is not deleted, and its parent space is active and not deleted. The mechanism
SHALL enforce the parent-space and consent-withdrawal conditions itself, and SHALL hold even
when trashed rows are requested.

#### Scenario: Fully eligible testimonial is visible

- **WHEN** a testimonial satisfies every condition of the predicate
- **THEN** the shared mechanism SHALL return it

#### Scenario: Without consent it is not visible

- **WHEN** a testimonial has no consent timestamp but is selected for the Wall of Love
- **THEN** the shared mechanism SHALL NOT return it

#### Scenario: Withdrawn consent hides it

- **WHEN** a testimonial's consent has been withdrawn
- **THEN** the shared mechanism SHALL NOT return it

#### Scenario: Not selected it is not visible

- **WHEN** a testimonial has consent but is not selected for the Wall of Love
- **THEN** the shared mechanism SHALL NOT return it

#### Scenario: Hidden it is not visible

- **WHEN** a testimonial is hidden
- **THEN** the shared mechanism SHALL NOT return it

#### Scenario: Deleted it is not visible

- **WHEN** a testimonial is marked as deleted
- **THEN** the shared mechanism SHALL NOT return it

#### Scenario: Archived parent space excludes it

- **WHEN** a testimonial belongs to an archived space
- **THEN** the shared mechanism SHALL NOT return it

#### Scenario: Deleted parent space excludes it

- **WHEN** a testimonial belongs to a space marked as deleted
- **THEN** the shared mechanism SHALL NOT return it

#### Scenario: The mechanism holds even when deleted rows are requested

- **WHEN** the shared mechanism is applied on a query that also requests soft-deleted rows
- **THEN** a deleted testimonial SHALL still NOT be returned

#### Scenario: Parent-space condition applies without an extra filter

- **WHEN** the shared mechanism is applied without any additional space filter
- **THEN** testimonials belonging to archived or deleted spaces SHALL still be excluded

#### Scenario: The read-time guarantee is independently protective

- **WHEN** a testimonial that violates the predicate is inserted directly into the database, bypassing the application layer
- **THEN** the shared mechanism SHALL NOT return it

### Requirement: Owner protection of provenance columns

The system SHALL protect a testimonial's parent space reference and its original creation
timestamp from owner modification, alongside the consent evidence, so that provenance cannot be
rewritten through an ordinary edit.

#### Scenario: Space reference cannot be changed

- **WHEN** an owner attempts to move a testimonial to a different space
- **THEN** the change SHALL be rejected

#### Scenario: Creation timestamp cannot be changed

- **WHEN** an owner attempts to change a testimonial's original creation timestamp
- **THEN** the change SHALL be rejected

#### Scenario: Edit retains an updated timestamp

- **WHEN** the owner edits a testimonial's text
- **THEN** the record's updated timestamp SHALL change while its creation timestamp SHALL not

### Requirement: Recoverable soft deletion

The system SHALL represent a testimonial's deletion through Laravel's native soft-deletion
mechanism, so that normal queries exclude a deleted testimonial while an authorised recovery path
can reach it by opting back in. A deleted testimonial SHALL be excluded from the owner inbox, from
every public surface, from quota counting and from analytics, while its answers remain
recoverable. Permanent deletion SHALL pass through the controlled deletion service, which a later
change implements.

#### Scenario: Deletion marker excludes it from the inbox

- **WHEN** a testimonial is marked as deleted
- **THEN** it SHALL be absent from the normal inbox listing

#### Scenario: Normal queries exclude deleted testimonials by default

- **WHEN** a testimonial is marked as deleted and a normal query retrieves testimonials
- **THEN** the deleted testimonial SHALL NOT be returned without any additional filter

#### Scenario: The recovery path can reach a deleted testimonial

- **WHEN** the authorised recovery path queries deleted testimonials explicitly
- **THEN** the deleted testimonial SHALL be returned

#### Scenario: Deletion marker excludes it from quotas

- **WHEN** a space's testimonial count is computed
- **THEN** testimonials marked as deleted SHALL be excluded from the count

#### Scenario: Deletion marker excludes it from analytics

- **WHEN** analytics counts are computed
- **THEN** testimonials marked as deleted SHALL be excluded

#### Scenario: Deletion retains answers and assets

- **WHEN** a testimonial is marked as deleted
- **THEN** its variable answers SHALL remain stored and its associated files SHALL remain retained

### Requirement: Restoration preserves moderation evidence

The system SHALL restore a soft-deleted testimonial to its prior moderation and consent state
rather than resetting it, and SHALL restore it only when it is authorised, within the recovery
deadline, within the parent space's current quota, and into an eligible parent space.

#### Scenario: Restoration retains consent evidence

- **WHEN** a soft-deleted testimonial is restored
- **THEN** its consent timestamp, disclosure version and withdrawal timestamp SHALL be unchanged

#### Scenario: Restoration retains moderation state

- **WHEN** a soft-deleted testimonial is restored
- **THEN** its favourite, Wall of Love and hidden flags SHALL be unchanged

#### Scenario: Restoration does not broaden visibility

- **WHEN** a soft-deleted testimonial that was not selected for the Wall of Love is restored
- **THEN** it SHALL NOT become publicly visible

#### Scenario: Restoration beyond the quota is refused

- **WHEN** restoring a testimonial would exceed the parent space's current testimonial limit
- **THEN** the restore SHALL be refused with an explanation and no over-quota state SHALL be created

#### Scenario: Restoration into an ineligible space is refused

- **WHEN** a testimonial is restored into a space that is archived or deleted
- **THEN** the restore SHALL be refused

#### Scenario: Individually deleted testimonials are not restored with the space

- **WHEN** a space is restored
- **THEN** testimonials that had already been individually deleted SHALL NOT be restored

#### Scenario: Restoration clears only the deletion marker

- **WHEN** a soft-deleted testimonial is restored
- **THEN** the system SHALL clear the deletion marker and SHALL NOT reset the consent, moderation or visibility attributes

#### Scenario: Restoring a non-consented testimonial does not publish it

- **WHEN** a soft-deleted testimonial without a consent timestamp is restored
- **THEN** it SHALL NOT become publicly visible

#### Scenario: Restoring a withdrawn-consent testimonial does not publish it

- **WHEN** a soft-deleted testimonial whose consent has been withdrawn is restored
- **THEN** it SHALL NOT become publicly visible

#### Scenario: Restoring a hidden testimonial does not publish it

- **WHEN** a soft-deleted testimonial that was hidden is restored
- **THEN** it SHALL NOT become publicly visible

#### Scenario: Restoration republishes only a fully eligible testimonial

- **WHEN** a soft-deleted testimonial is restored that satisfies every condition of the public visibility predicate
- **THEN** it SHALL become publicly visible again

#### Scenario: A deleted parent space still blocks visibility after restoration

- **WHEN** a testimonial is restored into a space that is marked as deleted
- **THEN** the shared visibility mechanism SHALL NOT return it

#### Scenario: An archived parent space still blocks visibility after restoration

- **WHEN** a testimonial is restored into a space that is archived
- **THEN** the shared visibility mechanism SHALL NOT return it

### Requirement: Testimonial lookup performance

The system SHALL index a testimonial by its parent space, by its normalised email address, by its
creation timestamp, by the combination of space and moderation flags used by the visibility
predicate, and by the combination of space and favourite flag used by favourite-first ordering.

#### Scenario: Predicate columns are indexed

- **WHEN** the schema is inspected
- **THEN** a composite index SHALL exist over the space, Wall of Love, hidden and deletion-marker columns

#### Scenario: Favourite ordering columns are indexed

- **WHEN** the schema is inspected
- **THEN** a composite index SHALL exist over the space and favourite columns
