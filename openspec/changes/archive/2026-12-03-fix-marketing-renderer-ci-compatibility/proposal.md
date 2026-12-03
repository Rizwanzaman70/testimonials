# Proposal

## Why

The marketing homepage's rendered markup is verified by a server-side feature test. The
application serves only the Inertia page shell, so `tests/Feature/marketing-render.mjs` loads the
same `welcome` page component through Vite's SSR pipeline and renders it to a string. That
renderer was built on the project's normal `vite.config.ts`, which includes
`laravel-vite-plugin`. The plugin backs Laravel's development HMR server and carries a guard
that refuses to initialise outside a development environment:

> You should not run the Vite HMR server in CI environments. You should build your assets for
> production instead.

The guard runs in the plugin's `config` hook, so it fires for every Vite command — including the
middleware-mode server the renderer uses, which never binds a port, never serves HMR and never
writes the `public/hot` file. The full diagnosis is in `design.md`.

So the homepage's 23 tests all fail in GitHub Actions, where `CI` is set, and pass on a
developer machine where it is not. The failure is in the harness that renders the homepage, not
in the homepage itself — contradicting the archived `marketing-homepage` change, whose
specification requires the rendered markup to be verifiable by a test that runs in continuous
integration.

## What Changes

- **Give the renderer its own Vite configuration**, `vite.marketing-test.config.ts`, which omits
  the `laravel()` plugin and keeps everything the renderer actually depends on: the React
  compiler, Tailwind, Inertia's server helpers and the Wayfinder route generator. The `@` →
  `resources/js` module alias, which the `laravel()` plugin also contributed, is declared
  explicitly.
- **Point `tests/Feature/marketing-render.mjs` at that configuration.** The renderer still loads
  the same `resources/js/marketing-render-entry.tsx`, which still renders the same `welcome` page
  component. No markup, assertion, test or component changes.
- **Extend the `marketing-homepage` specification** with the requirement that the rendering
  mechanism runs in a continuous integration environment, and with the scenarios that pin that
  behaviour down.

## What Does Not Change

- `vite.config.ts` — the production build and the development server are untouched.
- `resources/js/marketing-render-entry.tsx` — the render entry point is untouched.
- `resources/js/pages/welcome.tsx` and every marketing component — the homepage is untouched.
- `tests/Feature/MarketingHomepageTest.php` — no test is added, removed, skipped or weakened.
- `routes/web.php`, the theme tokens, the database and the authentication flow — untouched.

## Impact

| File                                        | Change                                                                |
| ------------------------------------------- | --------------------------------------------------------------------- |
| `vite.marketing-test.config.ts`             | **New.** Test-only Vite configuration without the Laravel HMR plugin. |
| `tests/Feature/marketing-render.mjs`        | Loads the test-only configuration instead of `vite.config.ts`.        |
| `openspec/specs/marketing-homepage/spec.md` | Gains a requirement and scenarios for CI compatibility.               |

No dependency is added, removed or upgraded. No environment variable is set to bypass a safety
check. The application's own safety checks remain in force for the commands they were written to
protect.
