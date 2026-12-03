# Design

## Context

The public controller already reads theme tokens, rating state and `Space::collectionFields()`. `StoreTestimonialRequest` builds rules from that same relationship. `AcceptTestimonialAction` locks the space and rechecks the validated configuration before writing. Space creation already initializes the six predefined definitions.

## Goals / Non-Goals

**Goals.** Give owners a single settings save and an accurate preview using the existing collection interface. Preserve the general space edit flow and the public acceptance contract.

**Non-Goals.** Wall of Love, widgets, owner inbox and bulk answer migration are separate MVP work. This change defines the answer visibility guard those public surfaces must honor.

## Decisions

- **Separate configuration screen.** Add a Collection Settings link in the existing space navigation. Use authenticated, verified, policy-authorized Inertia routes, a Form Request, a typed Action and Wayfinder. Keep the existing general edit endpoint focused on space metadata.
- **One transactional save.** Lock the parent space first, as acceptance already does. Resolve field references through the locked space relationship and recheck field limits, duplicate references and type compatibility inside the transaction. Persist ordered positions deterministically. Existing fields omitted from a request are never implicitly retired or deleted.
- **Reuse stored configuration.** Validate theme slugs against `config/testimonials.php` and use the existing Minimal fallback for unresolved values, with logging as specified. Preserve predefined keys and types. Use the current server-generated custom keys and configured count and label limits. Count retained custom definitions toward the configured limit, including retired fields, per the existing maximum on definitions.
- **Preserve historical answers.** Set predefined fields to off to hide them from collection. Retire custom fields explicitly by updating lifecycle. Allow supported type changes before answers exist and the documented widening conversions afterward, subject to the configured target limits. For incompatible types, use a new definition and explicitly retire the old one. Use active lifecycle, non-off mode and public-display eligibility for the reusable answer visibility check.
- **Share the form renderer.** Extract reusable presentation from the existing collection page and project draft settings to the same view shape locally. Preview has no submit transport or token. Keep the existing public submission workflow, active-space checks, consent versioning, throttling, quota, private storage and confirmation behavior.

## Risks / Trade-offs

- A settings save could race with acceptance. Use the same space-first ordering and retain the final configuration check and asset cleanup.
- Draft and public form behavior could drift. Share the theme and field rendering and exercise both with a focused manual check.

## Migration Plan

The current schema and defaults support the editor. Existing settings, identifiers and linked answers carry forward without backfill. Rolling back the editor leaves saved configuration in place for the existing public collection flow.
