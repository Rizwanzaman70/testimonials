# Design

## Context

The repository is a Laravel 13 application with Inertia v3, React 19, TypeScript, Tailwind CSS v4,
shadcn/ui, Laravel Cashier 16, Laravel Fortify 1.37 and Pest 4, on MySQL 8.4 LTS. The archived
`implement-data-model` change has landed the schema, models and shared scopes.

The page this change replaces is `resources/js/pages/welcome.tsx`, rendered by
`Route::inertia('/', 'welcome')->name('home')` in `routes/web.php`. It is the Laravel starter
kit's welcome screen: two panels, the Laravel logo, the "Let's get started" heading, and outbound
links to laravel.com, laracasts.com and cloud.laravel.com.

Constraints that shape the approach:

- **The application has a working light/dark theme with a user-facing appearance toggle.** The
  landing page must express a warm-black and gold identity, and it must not be a different product
  from the one the visitor signs into. Restyling the global token set would restyle the dashboard,
  the auth screens and the settings screens as a side effect, which is well outside the task.
- **Only `Instrument Sans` is loaded today, through the Bunny Fonts integration inside
  `laravel-vite-plugin`.** An editorial serif needs a second face, and the project already has a
  font pipeline to carry it.
- **Wayfinder generates TypeScript route helpers from the Laravel route table.** `login()`,
  `register()`, `home()` and `dashboard()` already exist in `resources/js/routes/index.ts`. Using
  them keeps the homepage linked to the live authentication flow rather than to a duplicated
  string literal.
- **The product surfaces the marketing copy would naturally advertise — the public collection page
  (`/s/{slug}`), the Wall of Love (`/w/{public_id}`) and the embed widget (`/widget/{public_id}`)
  — have no routes in this repository.** They are specified in `docs/PRD.md` §5.5, §5.7 and §5.8
  and are implemented by later changes. The homepage cannot link to them without shipping 404s.
- **There is no seeding of sample testimonials, and this change must not add any.** The PRD is
  explicit (§10, §8) that test and demo records must not appear in production analytics, and the
  illustrative content must not be mistakable for a real submission.
- **`app.css` uses Tailwind v4's `@theme` block plus `:root` / `.dark` CSS custom properties.**
  `shadcn/ui` components read the `:root` / `.dark` variables, so those must not be repurposed.
- **The `Route::inertia('/', 'welcome')` declaration and the `home` route name are referenced by
  the auth layouts** (`resources/js/layouts/auth/auth-split-layout.tsx` links to `home()`), so the
  route and the `welcome` component name must both survive.

## Goals / Non-Goals

**Goals:**

- Replace the framework splash screen with a homepage that sells the actual product, in a visual
  identity of the quality the PRD's §8 calls for.
- Deliver every piece of copy, layout and interaction the brief specifies: badge, headline with the
  italic gold word, supporting sentence, two calls to action, three rotated sample cards, and the
  four-item navigation.
- Make every link on the page resolve to something real — either a section of the page itself, or
  an existing application route.
- Keep the marketing identity self-contained so the rest of the application is unaffected.
- Meet WCAG 2.1 AA for contrast, focus visibility and keyboard operation on the new surface.
- Keep the animation restrained and fully optional: it must degrade to a static page under
  `prefers-reduced-motion`.

**Non-Goals:**

- No new route, controller, middleware, model, migration, seeder or dependency.
- No change to the Fortify authentication flow, the Cashier billing behaviour, or the existing
  `home` route's path, name or component.
- No restyling of the dashboard, the auth screens, the settings screens or the global light/dark
  token set.
- No product-surface links to unbuilt features, and no "coming soon" placeholders that promise a
  feature that has no planned shape.
- No changes to `routes/web.php`, and no shared route file touched at all.
- No work outside this worktree, and no modification of the OpenSpec change's own commit, push,
  merge or archive status.

## Decisions

### D1 — The marketing identity is scoped to the landing page, not to the global theme

**Decision.** The warm-black and gold palette is defined as a separate, additive set of CSS custom
properties and Tailwind v4 theme utilities. The landing page composes its own surface from those
tokens. The application's existing `:root` and `.dark` blocks in `app.css` are not modified.

**Rationale.** `shadcn/ui` components, the dashboard, the auth screens and the settings screens
all read the existing `--background` / `--foreground` / `--primary` tokens. Rewriting them to a
warm-black palette would restyle five screens this change was not asked to touch, and would break
the appearance toggle's own light mode. Scoping the identity keeps the blast radius to one page.

**Consequence.** The landing page is always dark, regardless of the visitor's appearance setting.
This is a deliberate product statement rather than an oversight, and it is what "sophisticated
warm-black and gold visual identity" implies. The page must therefore not rely on the global
`dark:` variants for its own appearance, and must set its own background colour on its root
element.

### D2 — Navigation destinations are in-page anchors; only authentication links leave the page

**Decision.** The navigation's four items resolve as follows:

| Label      | Destination         | Rationale                          |
| ---------- | ------------------- | ---------------------------------- |
| Product    | `/#product`         | The page's own product section     |
| Stories    | `/#stories`         | The page's own sample wall section |
| Log in     | Fortify `/login`    | Existing authentication route      |
| Start free | Fortify `/register` | Existing authentication route      |

The authentication items are built with the Wayfinder `login()` and `register()` helpers, so they
track the real route table. The two marketing items are same-page anchors.

**Rationale.** The public collection page, Wall of Love and embed widget do not exist yet. Linking
to them would produce 404s, and a marketing page whose primary navigation is broken is worse than
one whose navigation is scoped. Anchoring to the page's own sections gives Product and Stories
real destinations that describe real product behaviour, and leaves the door open for a later
change to repoint them at the built surfaces without restructuring the navigation.

**Consequence.** The page must contain genuinely useful content behind `#product` and `#stories`.
A section that exists only to be an anchor target would be the same defect as a dead link, in a
different form — so the product section describes the collect → curate → publish flow, and the
stories section is the sample wall.

### D3 — The "See a live wall" call to action is a same-page anchor

**Decision.** "See a live wall" scrolls to `#stories`, the sample testimonial wall rendered on the
homepage itself. "Start collecting — free" navigates to the Fortify registration route.

**Rationale.** The Wall of Love route requires a space `public_id`, and no space is guaranteed to
exist in a fresh installation. Linking there would 404 on a clean checkout. The homepage's own wall
_is_ a live, interactive demonstration of what the product renders, so the call to action is
honest about what the visitor will see. Because the wall's testimonials are illustrative, the
section discloses that clearly — see D5.

**Consequence.** The sample wall is a genuine interactive surface rather than a static image: it
renders real testimonial card components, so what the visitor sees is the actual product's card
presentation. It must therefore be visually equivalent to a real wall, while being labelled as
illustrative.

### D4 — Illustrative testimonials live in the view layer, never in the database

**Decision.** The three sample testimonials are static constants in the presentation layer. No
migration, seeder, factory or model is involved, and the sample content is never passed through any
code path that reads or writes `testimonials`.

**Rationale.** `docs/PRD.md` §10 requires that test and seed records be excluded from production
analytics, and §8's data model defines the canonical visibility predicate over real rows. Storing
illustrative content as `testimonials` rows would risk a fabricated quote becoming publicly
visible through a real Wall of Love, entering a real owner's inbox, or inflating a real owner's
analytics. Keeping them out of the database makes that class of mistake impossible rather than
merely unlikely.

**Consequence.** The sample wall renders the same card component the product would use, but from a
local type rather than from an Eloquent collection. The card component's props are therefore
defined by a plain TypeScript type, not by the `Testimonial` model.

### D5 — Sample content is disclosed in the copy, not only in a tooltip or fine print

**Decision.** The sample wall carries a visible, human-readable statement that the testimonials
shown are illustrative examples and not real customer submissions. The disclosure is adjacent to
the cards, in body text, at a contrast ratio that passes AA. The section heading and each card's
attribution are consistent with the disclosure — no card presents itself as a real customer
without qualification. The labelling is layered: a section-level label sits above the cards, every
card carries its own marker, and the closing disclosure states that the quoted people, their roles
and their companies are fictional.

**Rationale.** The brief requires that sample testimonials "must be clearly identified as
illustrative content". A disclosure hidden in a tooltip, an `aria-label`, or low-contrast fine
print is not _clear_ to a sighted visitor. The disclosure must also survive being read aloud or
navigated by screen reader, so it is real text in the DOM, not a CSS `::after` pseudo-element or
an image. Layering it matters because a single disclosure can still be missed: a visitor may land
on the section and read only the cards, or a single card may be screenshotted and shared on its
own. A fictional quote attributed to a named person with a job title and a company is exactly the
shape of a genuine endorsement, so the labelling has to hold at every granularity.

**Consequence.** The disclosure, the per-card markers and the section-level label are each asserted
in the feature test, and the test asserts that the label precedes the first sample quote in the
document order.

### D6 — Marketing copy describes the product's actual availability

**Decision.** The homepage's copy distinguishes what the application serves today from what is
designed but not yet built. The collection page, the testimonial inbox, the Wall of Love and the
embed widget have schema but no routes, so the product section describes the collect → curate →
publish flow prospectively and states plainly that those surfaces are still being built. The hero
carries the same framing as an additional line, leaving the approved hero copy — the badge, the
headline, the supporting paragraph and both calls to action — verbatim.

**Rationale.** The PRD specifies these features, and the schema exists, so copy written from the
PRD alone would read as though they were already usable. The homepage is the first surface a
prospective customer sees; telling them a collection flow exists when no route serves it is the
same class of defect as a dead link, and worse, because it looks like a working product. The
brief's own instruction to write the product section "in terms the implemented product supports"
is the standard to hold the copy to. Framing the hero's approved copy rather than rewriting it
keeps the instructor's design intact while still being honest.

**Consequence.** The availability statements are asserted in the feature test, and the spec records
that the approved hero text is preserved verbatim.

### D7 — The editorial serif is loaded through the existing Bunny Fonts pipeline

**Decision.** A second `bunny()` font entry is added to the `fonts` array in `vite.config.ts`,
alongside the existing `Instrument Sans` entry, and a `--font-serif` token is added to the
`@theme` block in `app.css`. The hero heading uses the serif token.

**Rationale.** `laravel-vite-plugin` already provides the Bunny Fonts integration, so this adds a
font entry and no dependency, and the font is self-hosted by the plugin rather than fetched from a
third-party CDN at runtime. A system serif stack would avoid the request but leaves the editorial
character to the visitor's operating system, which is the one thing this design is trying to
control.

**Consequence.** The `@theme` block gains a `--font-serif` entry. This is additive; the existing
`--font-sans` entry and the `:root` / `.dark` blocks are untouched.

### D8 — Rotations are static composition, not animation

**Decision.** The three sample cards are arranged with small, fixed rotational offsets applied
through Tailwind's `rotate-*` utilities at specific breakpoints. The offsets do not change over
time. The only time-based motion on the page is a restrained, one-shot entrance.

**Rationale.** "Subtle rotations" and "elegantly arranged" describe a composed still image — the
kind of deliberate, slightly imperfect arrangement that reads as hand-placed rather than
grid-generated. Continuously rotating cards would be noise, would fight the "restrained
animations" requirement, and would be a motion-sickness and distraction hazard. Static rotation
also renders identically in a screenshot, in print, and with animation disabled.

**Consequence.** The card offsets are fixed per card rather than randomised, so the composition is
deterministic and testable. On narrow viewports the offsets are removed, because a rotated card
at mobile width collides with the viewport edge.

### D9 — Motion respects `prefers-reduced-motion`

**Decision.** The entrance animation is implemented with Tailwind's `motion-safe:` variant, so it
only applies when the visitor has not asked for reduced motion. The rotation offsets are static
transforms and are therefore unaffected by motion preference, since a static tilt is not motion.

**Rationale.** `docs/PRD.md` §5.8 requires embed animations to respect reduced-motion
preferences; the same standard applies to any surface this product builds. The existing welcome
page already uses the `motion-safe:` convention for its entrance, so this follows the codebase's
established pattern.

### D10 — The page owns its own semantics and focus treatment

**Decision.** The homepage renders a `<main>` landmark with a single `<h1>` (the hero headline),
section headings at `<h2>`, and the navigation in a `<nav>` with an accessible name. All
interactive elements are real `<a>` elements reached via Inertia's `Link`, so keyboard operation,
middle-click, and "open in new tab" behave as a visitor expects. Focus rings use the application's
existing `--ring` token so they are visible against the warm-black surface.

**Rationale.** A marketing page that cannot be tabbed through is not shippable, and building it
from divs with click handlers would break all of the above at once. Using real anchors throughout
means keyboard navigation, focus order, and activation semantics come for free.

**Consequence.** The sparkle mark is decorative and is hidden from assistive technology with
`aria-hidden="true"`; the wordmark that names the product is real text, so the brand is announced
correctly without needing an `aria-label` on the icon.

### D11 — The homepage responds to authentication state

**Decision.** When a visitor is authenticated, the navigation shows a Dashboard link in place of
the Log in and Start free pair, following the pattern the current welcome page already uses. The
hero's primary call to action remains "Start collecting — free" for guests and points at
registration; for an authenticated visitor it points at the dashboard instead.

**Rationale.** Showing "Log in" to someone who is already logged in is a small but real defect,
and the current page already branches on `auth.user`. The page's `auth` prop is shared through
Inertia's `usePage()`, so this requires no new endpoint or prop.

**Consequence.** The page reads `auth.user` from the shared Inertia props, exactly as the current
welcome page does. No new controller or prop is introduced.

## Risks / Trade-offs

- **The two marketing navigation items do not lead to separate pages.** Once the public
  collection page, Wall of Love and embed widget are implemented by later changes, Product and
  Stories become more naturally separate destinations. This change anchors them to the page's own
  sections so that nothing is broken today. Repointing them later is a one-line change per link
  in the navigation component.
- **The sample wall is illustrative, so it demonstrates presentation but not the collection
  flow.** It cannot show a real wall's populated state without seeding real rows, which D4
  deliberately avoids. The disclosure in D5 makes this limitation honest to the visitor.
- **The landing page ignores the appearance setting.** A visitor who has chosen light mode in the
  application will still see a dark landing page. This is the accepted consequence of D1 and is
  resolved by a future design-tokens change if the product decides otherwise.
- **The serif face is a new network request.** It is served by the Bunny Fonts plugin that
  already serves the sans face, and it is loaded with a single weight, so the cost is one small
  subsetted file.
