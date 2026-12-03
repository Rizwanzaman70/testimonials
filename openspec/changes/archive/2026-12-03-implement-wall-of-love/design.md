# Design

Add `space_fields.show_on_wall` as a default-false independent switch. The public presenter uses the canonical `publiclyVisible` scope, explicit content allowlist, and the intersection of eligible fields and surface-selected field IDs. Private photo storage is accessed only via a per-request visibility check. Public pages omit private shared Inertia props and disable caching. Owner changes lock the Space and validate every selected field belongs to it. Reuse the public presenter and card component for widgets later. Public photo URLs cannot revoke copies previously downloaded.
