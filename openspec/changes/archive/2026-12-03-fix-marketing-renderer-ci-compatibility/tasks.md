# Tasks

## 1. Diagnosis

- [x] 1.1 Reproduce the failure locally with `CI=true node tests/Feature/marketing-render.mjs` and confirm the exact error and its origin in `laravel-vite-plugin/dist/index.js:1466`
- [x] 1.2 Confirm the guard fires in the plugin's `config` hook, which runs for every Vite command and therefore before a middleware-mode server can establish what it is doing
- [x] 1.3 Confirm the renderer never binds a port, never serves HMR and never writes the `public/hot` file, so it does not violate the condition the guard protects
- [x] 1.4 Enumerate what the `laravel()` plugin contributes — the `public/hot` file, the development asset URL, the asset manifest, the `@` alias and the Bunny Fonts pipeline — and determine which of them the renderer actually depends on
- [x] 1.5 Confirm the renderer depends on exactly the React compiler, Tailwind, Inertia's server helpers and the Wayfinder route generator, and that none of those carries an environment restriction

## 2. Implementation

- [x] 2.1 Add `vite.marketing-test.config.ts` that omits the `laravel()` plugin and keeps `react({ compiler: true })`, `tailwindcss()`, `inertia()` and `wayfinder({ formVariants: true })`
- [x] 2.2 Declare the `@` → `/resources/js` module alias explicitly in the test-only configuration, since the `laravel()` plugin no longer contributes it, and record in the file's comment where the value comes from
- [x] 2.3 Document in the configuration file why the `laravel()` plugin is absent, why the alternatives — `LARAVEL_BYPASS_ENV_CHECK`, unsetting `CI`, and rendering from a production build — were rejected, and that the production configuration is unaffected
- [x] 2.4 Point `tests/Feature/marketing-render.mjs` at the test-only configuration, leaving the render entry point, the page component and the feature test untouched
- [x] 2.5 Add no dependency, upgrade no package, set no environment variable and add no CI-specific step to the workflow

## 3. Verification

- [x] 3.1 Confirm `CI=true node tests/Feature/marketing-render.mjs` renders the homepage to stdout and exits with status 0
- [x] 3.2 Confirm `CI=true php artisan test tests/Feature/MarketingHomepageTest.php` passes all 23 tests with their assertions unchanged
- [x] 3.3 Confirm `CI=true php artisan test` passes the whole suite
- [x] 3.4 Confirm `npm run build` still succeeds and still builds from `vite.config.ts`, with the `laravel()` plugin and the Bunny Fonts pipeline in force
- [x] 3.5 Confirm `npm run check` and `npm run types:check` pass with the new configuration file present
- [x] 3.6 Confirm `composer ci:check` passes — frontend checks, type checks, Pint, PHPStan and the suite
- [x] 3.7 Confirm `openspec validate --all --strict` passes for every spec
- [x] 3.8 Confirm `git diff --check` reports no whitespace errors
- [x] 3.9 Confirm the renderer leaves no running server, no `public/hot` file and no tracked change behind
- [x] 3.10 Confirm the renderer renders the live component by editing a marketing component, observing the change in the rendered output, and restoring the file
- [x] 3.11 Confirm the renderer still resolves the Wayfinder route helpers against the current route table, and that the regenerated route files are gitignored build artefacts
- [x] 3.12 Confirm the change works with the project root as the working directory and from an unrelated directory
- [x] 3.13 Confirm the development and test databases remain isolated on port 3307, and that the test database guard is unaffected
