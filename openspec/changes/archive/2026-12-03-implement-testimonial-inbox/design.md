## Context

Space ownership and the active-space requirement already protect the Inbox. Submission intake locks the parent space when checking capacity.

## Goals / Non-Goals

Implement private management and recovery. Public rendering and permanent purging are outside this change.

## Decisions

- Resolve all records through the authorized space. Use a private owner route for stored photos.
- Interpret Visible as the inverse of Hidden and Wall of Love as the selection flag. Display consent separately.
- Allow edits to name, email and testimonial text. Keep historical answers, rating and original consent evidence intact.
- Use a dedicated withdrawal command. Serialize moderation and recovery with the parent space lock used by intake. Apply the configured recovery deadline and current quota.
