# Design

Retain the existing Space dashboard entry point and login redirect; expose a separate account overview reachable even with no active Spaces. Both show account-wide aggregates and the selected Space's lifetime usage when applicable.

Use the existing soft-deletion scopes and entitlement resolver. Date boundaries are calculated in the owner's timezone and converted to UTC for query filtering. Chart buckets are grouped in that same timezone and empty buckets filled with zero. Date-filtered testimonial and distinct email counts include hidden and archived-space submissions, while deleted testimonials and Spaces are excluded. Capacity metrics are lifetime values. Missing plan catalogue grants no entitlement. Use the installed Recharts dependency and provide an accessible data table.
