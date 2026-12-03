## Why

Owners need a direct path to their Spaces after signing in and a consistent way to switch between them. Starter-kit branding and links distract from that navigation.

## What Changes

- Add a sidebar Space Switcher with All Spaces and active owned Spaces.
- Send default sign-ins and legacy dashboard visits to the first active owned Space or the Spaces index.
- Add per-Space Dashboard, Inbox and Embed placeholders and link Space to the existing edit page.
- Remove Repository and Documentation links and use APP_NAME for application branding.

## Capabilities

### New Capabilities

### Modified Capabilities

- `space-management` gains owner navigation, landing behavior and application shell requirements.

## Impact

Touches authenticated routes, Space queries and controllers, the Inertia sidebar, and shared branding.
