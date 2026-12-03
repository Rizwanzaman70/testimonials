# Proposal

## Why

The MVP requires owners to configure the public collection form. The form already reads stored configuration, but owners need an editor and a preview to control what respondents see.

## What Changes

- Add owner controls for the space theme, ratings, all six predefined fields and custom short-text, long-text and URL fields.
- Support field labels, modes, ordering, public-display eligibility and retirement with answer retention.
- Preview unsaved changes and apply saved settings to public rendering and submission validation.

## Capabilities

### New Capabilities

### Modified Capabilities

- `space-management` gains an owner-only collection settings editor and preview.
- `respondent-fields` gains explicit owner write and historical answer guarantees.
- `public-testimonial-collection` specifies how saved configuration controls rendering and submission.

## Impact

Owner space navigation and settings, public collection rendering and validation, and their feature tests. Reuse the current schema, theme catalogue, field models and frontend components. No dependencies or migrations are planned.
