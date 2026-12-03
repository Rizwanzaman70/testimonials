# Design

The existing authenticated profile update validates an optional IANA timezone and persists it on the account. The profile page exposes the server-provided supported timezone list. Existing email verification and profile behavior remain unchanged. No schema change or new dependency is needed. Documentation distinguishes automated verification from actual sandbox transactions.
