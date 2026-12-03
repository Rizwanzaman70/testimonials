# Proposal

## Why

The application's front door is still Laravel's stock welcome page — a two-panel Laravel/13 splash
screen with links to the Laravel documentation, Laracasts and Laravel Cloud. It ships the starter
kit's light-and-white identity, and none of the copy has anything to do with the product the
repository actually builds: a multi-tenant testimonial collection SaaS.

This matters because the marketing homepage is the first surface every prospective customer sees,
and it is also the first surface a reviewer sees. Today it advertises the framework rather than
the product, and it demonstrates none of the design language the rest of the PRD calls for: a
minimal, editorial SaaS identity with reusable design tokens and restrained motion
(`docs/PRD.md` §8).

The product data model, authentication, and the space/testimonial/embed schema are already in
place from the archived `implement-data-model` change, and the Fortify authentication routes
(`/login`, `/register`) exist and are wired to real Inertia pages. So the homepage can be built
entirely against existing infrastructure: it needs no new route, no controller, no migration, and
no authentication change.

There is one hard constraint that shapes the whole design. The navigation and calls to action
must point somewhere real. The PRD's product surfaces — public collection pages, the Wall of Love,
embed widgets — are **not implemented in this repository yet**; they are specified in `docs/PRD.md`
§5.5, §5.7 and §5.8 but have no routes. A homepage that linked to them would ship a set of links
that 404, which is exactly the kind of misleading surface this change must not introduce. The
homepage therefore treats its own on-page sections as the destination for the marketing navigation,
and connects its authentication calls to action to the existing Fortify routes.

## What Changes

- **Replace the Laravel welcome page with a marketing homepage** at the existing `home` route
  (`/`), rendered as the existing `welcome` Inertia page component. The route itself, its name,
  and the `Route::inertia('/', 'welcome')` declaration are unchanged, so nothing that links to
  `/` breaks.
- **Introduce the Testimonials visual identity.** A warm-black and gold palette, an editorial
  serif display face for the hero heading, and a subtle sparkle mark for the Testimonials wordmark.
- **Add a marketing navigation bar** containing Product, Stories, Log in and Start free.
    - Product and Stories are **in-page anchors** to the homepage's own `#product` and `#stories`
      sections, so they always resolve to real content on the same page.
    - Log in and Start free are wired to the existing Fortify authentication routes through
      Wayfinder-generated route helpers, so they connect to the live authentication flow rather than
      to a hand-written URL.
- **Add the hero section** carrying the badge "The trust layer for your business", the headline
  "Trust, beautifully displayed." with "beautifully" set in italic gold, the supporting sentence
  "The simplest way to collect glowing testimonials and let them quietly win over everyone who's
  still deciding.", and two calls to action: "Start collecting — free" and "See a live wall".
  Both calls to action resolve within the page (Start collecting goes to registration; See a live
  wall goes to the sample wall section).
- **Add a product section** (`#product`) that explains the collect → curate → publish flow in
  terms the implemented product supports, giving the Product navigation item a real destination.
  The flow is described prospectively and the section states plainly that the collection page, the
  inbox, the Wall of Love and the embed widget are still being built, because the application does
  not serve them yet and the copy must not imply otherwise.
- **Add a sample testimonial wall section** (`#stories`) with three elegantly arranged sample
  testimonial cards with subtle rotations, giving the Stories navigation item and the "See a live
  wall" call to action a real destination.
- **Label all sample testimonials explicitly as illustrative.** The sample wall is not real
  customer data and must never be presented as if it were, so it carries a visible and machine
  readable disclosure. The labelling appears in three places — a section-level label above the
  cards, a per-card marker, and the closing disclosure — so that neither a visitor landing on the
  section nor someone encountering a single card out of context can mistake a sample for a
  genuine endorsement. The disclosure states that the quoted people, their roles and their
  companies are fictional.
- **Add the Testimonials sparkle icon** as a reusable component, alongside a Testimonials wordmark
  that carries the application's configured name rather than a hard-coded string.
- **Add a marketing serif font** to the existing Bunny Fonts pipeline in `vite.config.ts`, and a
  `--font-serif` design token, so the editorial face is loaded through the project's established
  font mechanism rather than a new dependency or a third-party script.
- **Add scoped marketing design tokens** for the warm-black and gold palette, defined as their own
  token set so the application's existing light/dark token set is untouched.
- **Add responsive layouts** for desktop, tablet and mobile breakpoints, with the sample card
  arrangement and the navigation adapting to the available width.
- **Meet accessibility requirements** for the new surface: a semantic heading hierarchy, keyboard
  reachable and visible-focusable interactive elements, sufficient contrast for body and gold text
  on the warm-black surface, and an accessible name for the sparkle mark.
- **Honour reduced-motion preferences** for the entrance and rotation animations, so the restrained
  animation never runs for a visitor who has asked for less motion.

Explicitly **out of scope** for this change:

- The public testimonial collection form, the Wall of Love page, the embed widget, the dashboard,
  the inbox, Spaces, Billing and Account screens. None of these routes exist in the repository yet,
  and this change does not create them.
- Any new route, controller, request, middleware or model. The homepage reuses the existing `home`
  route and the existing Fortify authentication routes.
- Any database migration, model change, seeder or fixture. The sample testimonials are static
  illustrative content in the view layer, not records in the database, so that no fabricated
  testimonial can ever be confused with a real submission or appear in analytics.
- Any change to the application's global light/dark theme, its existing design tokens, the
  dashboard, or the authentication screens' appearance.
- Any new runtime dependency.

## Capabilities

### New Capabilities

- `marketing-homepage`: The marketing homepage's brand identity, navigation, hero, product section,
  sample testimonial wall, calls to action, responsive behaviour, accessibility guarantees and
  illustrative-content labelling.

### Modified Capabilities

None. The existing capabilities (`tenant-ownership`, `plan-catalog`, `spaces`,
`respondent-fields`, `testimonial-storage`, `testimonial-values`, `embed-configuration`,
`webhook-ledger`) are all untouched by this change, and the Fortify authentication and Cashier
subscription behaviour is preserved unchanged and is not re-specified here.

## Impact

- **New files:** the marketing design token set and the `marketing`/`marketing-foreground`
  colour utilities the landing page consumes; a Testimonials sparkle icon component; a Testimonials
  wordmark component; a marketing navigation component; a marketing hero component; a product
  section component; a sample testimonial card component; a sample testimonial wall section
  component; a plain presented-testimonial type that the card consumes; a server-side render
  entry point and the Node renderer that drives it; and a feature test covering the homepage's
  rendered contract.
- **Modified files:**
    - `resources/js/pages/welcome.tsx` — replaced in full with the marketing homepage.
    - `resources/css/app.css` — additive only: a scoped marketing token block and a `--font-serif`
      token are added; the existing `:root` and `.dark` token sets are not modified.
    - `vite.config.ts` — additive only: one additional `bunny()` font entry for the editorial serif.
    - `composer.json` — one line: the `types:check` script gains `--memory-limit=1G` so the
      quality gate passes from a cold PHPStan result cache on any machine, matching the flag the
      CI workflow already uses. The analysis level, the analysed paths and every check are
      unchanged.
- **Routes:** none added, none removed, none renamed. The `home` route keeps its name, its path and
  its `Route::inertia('/', 'welcome')` declaration. `routes/web.php` is not modified.
- **Authentication:** unchanged. The homepage's Log in and Start free links point at the existing
  Fortify routes `/login` and `/register` through the Wayfinder-generated `login()` and
  `register()` helpers.
- **Database:** none. No migration is added or altered, and no database command is run against the
  development or production database.
- **Dependencies:** none added. The serif face is served by the Bunny Fonts plugin that is already
  a `laravel-vite-plugin` feature, so the change adds a font entry and no package. The Node
  renderer uses only the project's declared dependencies.
- **Testing:** one feature test file asserting the homepage renders, carries the required marketing
  copy, exposes the required navigation destinations, marks its sample testimonials as
  illustrative, and states the product's current availability. The application's HTTP response
  carries only the Inertia page shell, so the test renders the same page component through
  Inertia's own server renderer and asserts on that markup. Purely visual properties that a
  server-side test cannot meaningfully assert are covered by manual responsive and accessibility
  review rather than by brittle assertions.
- **Out of scope for implementation:** no application code is written until this change is
  approved, and the change is not committed, pushed, merged or archived without explicit approval.
