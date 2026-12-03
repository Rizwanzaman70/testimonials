# Design

## Context

Fortify uses `/dashboard` as its default destination. The Spaces index lists active Spaces by title, the edit controller authorizes updates, and Inertia already shares the configured application name.

## Goals / Non-Goals

Reuse the Space ownership model and application layout. Dashboard, Inbox and Embed are view-only shells for this change.

## Decisions

- Keep Fortify's dashboard destination and use the existing Space controller for the legacy redirect. This preserves intended destinations, registration and verification behavior. Carry the verification success indicator through the redirect.
- Use one active-Space query based on the user's Spaces relationship, ordered by title and ID. Share it across the index, switcher and landing lookup. Preserve the archived count and let Eloquent exclude soft-deleted rows.
- Add named placeholder routes within the existing authenticated and verified group. Reuse the existing Space controller and `SpacePolicy::view`, and require an active Space for the new placeholder endpoints. Keep the edit controller, update policy and create/update Actions. Resolve sidebar context from the authorized page props, including on a directly opened edit page.
- Reuse the Inertia sidebar, dropdown and theme tokens with Wayfinder links. Make All Spaces the account-level option and display the four section links in a Space context. Use the configured name in shell and browser titles, and replace the starter-kit icon and favicon with product-neutral branding.

## Risks / Trade-offs

- Switching and landing share the same owner-scoped query to prevent cross-tenant disclosure and inconsistent ordering.
- Login may take one redirect hop through the existing dashboard route. This keeps the Fortify flow intact.
- Verify archived edit behavior through the existing edit route and gate the new placeholders separately.
