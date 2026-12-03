# Tasks

## 1. Landing and Space routes

- [x] 1.1 Reuse the owner-scoped active Space query for the index and default landing. Route the legacy dashboard through the existing Space controller. Test login and legacy routing, title ties, archived and deleted Spaces, other owners' Spaces, empty fallback and email verification.
- [x] 1.2 Add named Dashboard, Inbox and Embed placeholder endpoints and reuse the edit endpoint for Space. Test each destination and the guest, unverified, foreign-owned and inactive cases for the new endpoints.

## 2. Sidebar and branding

- [x] 2.1 Share the switcher list and authorized Space context through Inertia. Add All Spaces, selected Space and section links using Wayfinder. Verify the shared props are owner-scoped and check switching, direct edit visits and active states.
- [x] 2.2 Remove Repository and Documentation links and use APP_NAME across the shell and browser titles. Check branding and sidebar behavior in both themes at desktop and narrow widths.
