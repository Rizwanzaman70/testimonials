# Tasks

## 0. Pre-flight and scope confirmation

- [x] 0.1 Confirm this worktree is `testimonials-workspaces/landing-page` on branch `feature/landing-page`, and that the main worktree and any other feature worktrees are untouched
- [x] 0.2 Confirm `git status` is clean before starting, and record the baseline so this change's diff is isolable
- [x] 0.3 Confirm `routes/web.php` will NOT be modified by this change, and that no new route, controller, middleware, model, migration, seeder or dependency will be added
- [x] 0.4 Confirm the existing `home` route resolves to `/` with the name `home` and renders the `welcome` component, and that the Wayfinder helpers `login()`, `register()`, `home()` and `dashboard()` are available in `resources/js/routes/index.ts`
- [x] 0.5 Confirm no database command will be run against the development or production database, and that no destructive database command will be run at all

## 1. Font pipeline and design tokens

- [x] 1.1 Add an editorial serif entry to the `fonts` array in `vite.config.ts` alongside the existing `bunny('Instrument Sans', …)` call, using the Bunny Fonts plugin already provided by `laravel-vite-plugin`, and confirm `npm run build` succeeds and emits the font asset
- [x] 1.2 Add a `--font-serif` token to the `@theme` block in `resources/css/app.css` referencing the new serif family, and confirm the existing `--font-sans` token is unchanged
- [x] 1.3 Add a scoped marketing token set to `resources/css/app.css` defining the warm-black surface, the gold accent, and the supporting text, border and muted-text tones, exposed as Tailwind theme utilities so the landing page composes from tokens rather than literal hex values
- [x] 1.4 Confirm the `:root` and `.dark` token blocks in `resources/css/app.css` are byte-for-byte unchanged, and that no shadcn/ui component's appearance is affected by the addition

## 2. Brand components

- [x] 2.1 Create a Testimonials sparkle icon component under `resources/js/components/` that accepts SVG attributes, renders a subtle four-point sparkle mark, and defaults to decorative presentation
- [x] 2.2 Create a Testimonials wordmark component that renders the sparkle icon together with the application's configured name read from the shared Inertia page props, and that exposes the name as real text
- [x] 2.3 Confirm the sparkle mark is hidden from assistive technology while the product name remains announced, and that the wordmark renders identically for guests and authenticated visitors

## 3. Sample testimonial presentation

- [x] 3.1 Define a plain TypeScript type for a presented testimonial — quote, author name, author role and company — that does not import or depend on the `Testimonial` Eloquent model, so illustrative content is structurally incapable of being written to the database
- [x] 3.2 Create a testimonial card component that renders a quote, an attribution, and a rating treatment using the same presentation the product's testimonial cards use, and that accepts the static type from 3.1
- [x] 3.3 Confirm the card component accepts no prop path that could mutate or persist a testimonial record, and that it performs no network or data-layer access

## 4. Navigation

- [x] 4.1 Create a marketing navigation component rendering a `<nav>` landmark with an accessible name, containing Product, Stories, Log in and Start free
- [x] 4.2 Implement Product and Stories as in-page fragment links targeting `#product` and `#stories`, and confirm the rendered `href` values resolve to sections that exist in the same document
- [x] 4.3 Implement Log in and Start free through the Wayfinder `login()` and `register()` helpers rather than string literals, and confirm they point at the live Fortify authentication routes
- [x] 4.4 Branch the navigation on the shared `auth.user` prop so an authenticated visitor is offered a Dashboard link in place of Log in and Start free, following the pattern the current welcome page uses
- [x] 4.5 Confirm the navigation is composed of real anchor elements rendered through Inertia's `Link`, so keyboard operation, middle-click and open-in-new-tab all behave correctly

## 5. Hero section

- [x] 5.1 Create a marketing hero component containing the badge, headline, supporting paragraph, and the two calls to action
- [x] 5.2 Render the badge with the text "The trust layer for your business" in the gold accent, using a restrained pill or bordered treatment consistent with the brand
- [x] 5.3 Render the headline "Trust, beautifully displayed." as the page's single `<h1>`, in the editorial serif, with "beautifully" wrapped in an italic gold `<em>`
- [x] 5.4 Render the supporting paragraph "The simplest way to collect glowing testimonials and let them quietly win over everyone who's still deciding."
- [x] 5.5 Render the primary call to action "Start collecting — free" as a prominent gold button and the secondary call to action "See a live wall" as a lower-emphasis outlined button, and confirm the primary's destination resolves to registration for a guest and to the dashboard for an authenticated visitor
- [x] 5.6 Implement the secondary call to action as an in-page link to `#stories`, and confirm it moves the visitor to the sample wall

## 6. Product section

- [x] 6.1 Create a marketing product section component with the fragment identifier `product`, presented as a section with a level-two heading
- [x] 6.2 Write the section's copy describing the collect, curate and publish flow in terms the implemented product supports, and verify every claim against `docs/PRD.md` and the shipped schema rather than describing unbuilt behaviour
- [x] 6.3 Confirm the section renders substantive content rather than placeholders, and that it is keyboard-focusable as a fragment target

## 7. Sample testimonial wall

- [x] 7.1 Create a marketing sample wall section component with the fragment identifier `stories`, presented as a section with a level-two heading
- [x] 7.2 Define the three sample testimonials as static constants in the presentation layer, and confirm they are never passed to any write path or model
- [x] 7.3 Compose the three cards with distinct, deterministic rotational offsets, using a composed arrangement rather than a uniform grid
- [x] 7.4 Remove the rotational offsets at narrow viewport widths, and confirm the cards reflow to a single column on mobile without horizontal overflow
- [x] 7.5 Add a visible disclosure adjacent to the cards identifying the testimonials as illustrative examples that are not real customer submissions, rendered as real text in the document rather than as a tooltip, pseudo-element or image
- [x] 7.6 Confirm the disclosure meets the AA contrast requirement against the warm-black surface

## 8. Homepage assembly

- [x] 8.1 Replace the contents of `resources/js/pages/welcome.tsx` with the assembled marketing homepage: brand header, navigation, hero, product section, sample wall and footer
- [x] 8.2 Wrap the page content in a `<main>` landmark and maintain a heading hierarchy descending from the single `<h1>` without skipping a level
- [x] 8.3 Set the page's `<Head>` title to a marketing title for the product, and confirm it replaces the framework's "Welcome" title
- [x] 8.4 Apply the warm-black surface as the page's own background so the landing page is dark regardless of the visitor's appearance setting, without altering the global theme
- [x] 8.5 Implement the entrance animation with Tailwind's `motion-safe:` variant so it is suppressed under a reduced-motion preference, and confirm the content renders in its final state when animation is disabled
- [x] 8.6 Add a footer identifying the product and the year, containing no links to surfaces the application does not serve

## 9. Accessibility and responsive verification

- [x] 9.1 Verify every interactive element is reachable by keyboard in a logical order, and that no element requires a pointer to use
- [x] 9.2 Verify each interactive element displays a visible focus indicator against the warm-black surface, and that the focus indicator is not suppressed by the page's own styling
- [x] 9.3 Measure and record the contrast ratio of the body text and the gold accent against the warm-black surface, and confirm body-sized text reaches at least 4.5:1 and large text at least 3:1
- [x] 9.4 Verify the navigation landmark has an accessible name, the main landmark exists, and the heading hierarchy contains exactly one level-one heading
- [x] 9.5 Verify the sparkle mark is not announced and the product name is announced as the brand
- [x] 9.6 Verify the layout at desktop, tablet and mobile widths, confirming no horizontal overflow at any of the three widths
- [x] 9.7 Verify the rotation offsets are static — that the cards do not move or oscillate — and that no animation repeats indefinitely

## 10. Automated verification

- [x] 10.1 Add a Pest feature test asserting the homepage returns a successful response for a guest
- [x] 10.2 Add a Pest feature test asserting the rendered homepage contains the required badge, headline, supporting paragraph, primary call to action and secondary call to action copy
- [x] 10.3 Add a Pest feature test asserting the rendered homepage contains exactly three sample testimonial cards and that the illustrative-content disclosure is present in the response body
- [x] 10.4 Add a Pest feature test asserting the navigation contains Product, Stories, Log in and Start free, that Product and Stories reference the `#product` and `#stories` fragments, and that Log in and Start free reference the application's login and registration paths
- [x] 10.5 Add a Pest feature test asserting the framework welcome content is absent and that the page title is no longer the framework default
- [x] 10.6 Add a Pest feature test asserting the homepage creates no testimonial records and makes no change to the product's data
- [x] 10.7 Run the full Pest suite and confirm no existing test regressed, and confirm the existing `ExampleTest` asserting the home route responds successfully still passes

## 11. Quality gates and final review

- [x] 11.1 Run `npm run types:check` and confirm no type errors are introduced
- [x] 11.2 Run `npm run build` and confirm the production build succeeds and the marketing page's assets are emitted
- [x] 11.3 Run Pint and PHPStan through the project's npm-script channel and confirm no new issues are attributed to this change
- [x] 11.4 Review the final diff and confirm it touches only the files listed in the proposal's Impact section, and that `routes/web.php`, the global theme tokens, the database and the authentication flow are untouched
- [x] 11.5 Confirm the change has not been committed, pushed, merged or archived, and leave that decision to the user

## 12. Final review corrections

- [x] 12.1 Diagnose the `composer ci:check` failure at the 128 MB memory limit: the limit comes from the machine's `php.ini`, and PHPStan's parallel workers exceed it on a _cold_ analysis, so the gate fails on any fresh machine or CI runner while appearing to pass against a warm result cache
- [x] 12.2 Add `--memory-limit=1G` to the `types:check` Composer script so `composer types:check`, `composer test` and `composer ci:check` all pass from a cold cache, matching the flag the CI workflow already uses. The analysis level, the analysed paths and every check are unchanged
- [x] 12.3 Make the marketing renderer independent of the invoking working directory: Vite resolves a relative `configFile` against the current directory, and the Wayfinder plugin resolves `artisan` against it, so the script now derives the project root from its own location and moves to it before starting the server
- [x] 12.4 Verify the renderer, the render entry point and the feature test carry no absolute paths, no globally installed dependencies and no machine-specific assumptions, and that they run unchanged in the GitHub Actions environment
- [x] 12.5 Re-check every marketing claim against the implemented application rather than against the PRD alone, and correct the copy that described the collection page, the inbox, the Wall of Love and the embed widget as though they were already live — the schema exists, but no route serves them
- [x] 12.6 Preserve the instructor's approved hero copy verbatim — the badge, the headline with its italic gold word, the supporting paragraph and both calls to action — and add the availability framing as an additional line rather than by rewriting the approved text
- [x] 12.7 Label the sample testimonials as illustrative in three places: a section-level label above the cards, a per-card "Sample testimonial" marker, and the closing disclosure, which now also states that the quoted people, roles and companies are fictional
- [x] 12.8 Add feature tests covering the illustrative labelling and the availability framing, including that the wall's label precedes the first sample quote
- [x] 12.9 Confirm the development and test databases remain isolated on port 3307, and that the test database guard is unaffected
- [x] 12.10 Re-run the complete test suite, the frontend checks, the build, Pint, PHPStan from a cold cache, and OpenSpec validation after the corrections
