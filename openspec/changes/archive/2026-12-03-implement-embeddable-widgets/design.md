# Design

Reuse existing Embed and EmbedFieldVisibility models and public testimonial presenter. Lock the parent Space for writes and validate field membership and eligibility. Preview is authenticated and uses the draft settings, not public query parameters. The public endpoint uses only stored settings and the canonical visibility scope. The loader passes only the immutable identifier; it verifies message origin and source before resizing. Public widget pages allow external framing; other application pages restrict framing to the same origin. No new dependencies or schema changes.
