# Design

## Context

The marketing homepage's feature test asserts on rendered HTML. Because the application does not
run Inertia's SSR, the HTML has to be produced outside the request cycle. The mechanism is
`tests/Feature/marketing-render.mjs`, invoked by `tests/Feature/MarketingHomepageTest.php` through
`proc_open`, which renders the homepage to a string and prints it to stdout.

The renderer starts a Vite server in middleware mode and loads
`resources/js/marketing-render-entry.tsx` through `ssrLoadModule`. The entry point calls
Inertia's own `createInertiaApp` with the real `welcome` page component and renders it with
`react-dom/server`.

The failure under `CI=true`:

```
Error: You should not run the Vite HMR server in CI environments.
You should build your assets for production instead.
To disable this ENV check you may set LARAVEL_BYPASS_ENV_CHECK=1.

    at ensureCommandShouldRunInEnvironment (laravel-vite-plugin/dist/index.js:1466:11)
    at BasicMinimalPluginContext.config (laravel-vite-plugin/dist/index.js:1329:7)
    at marketing-render.mjs:49:16
```

### Why the guard fires even though the renderer is not a dev server

`laravel-vite-plugin`'s `laravel()` plugin installs a `config` hook. The hook calls
`ensureCommandShouldRunInEnvironment(command, env)`, which throws when `CI` is defined and the
command is not `build`:

```js
function ensureCommandShouldRunInEnvironment(command, env) {
    if (command === "build" || env.LARAVEL_BYPASS_ENV_CHECK === "1") {
        return;
    }
    ...
    if (typeof env.CI !== "undefined") {
        throw Error("You should not run the Vite HMR server in CI environments. ...");
    }
}
```

Two properties of this guard shape the solution:

1. **It runs in `config`, not in `configureServer`.** Every Vite command loads the config, so the
   guard fires before the server has any chance to establish what it is going to do. The renderer
   cannot opt out by asking for middleware mode — by then the throw has already happened.
2. **It fires for commands that serve nothing.** The renderer binds no port, serves no HMR
   client and writes no `public/hot` file. The guard's intent — do not run a development asset
   server on a deployment target — is not violated by it. The guard simply cannot see the
   difference.

### What the `laravel()` plugin actually contributes

Reading the plugin's `config` hook, it contributes:

| Contribution                                                                 | Needed by the renderer?                                                                        |
| ---------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| `public/hot` file, development asset URL rewriting, HMR server configuration | No — the renderer serves no assets and no HMR                                                  |
| The `base` and asset manifest configuration                                  | No — the renderer renders React to a string, not assets                                        |
| The `resolve.alias` mapping `@` → `/resources/js`                            | **Yes** — the marketing components import through `@/components/...` and `@/routes`            |
| The Bunny Fonts pipeline                                                     | No — fonts are a CSS concern; the markup references them only through Tailwind utility classes |

The alias is the one contribution the renderer genuinely depends on, so the test-only
configuration declares it explicitly.

### What the renderer genuinely depends on

- **`react({ compiler: true })`** — compiles the JSX of the page and its components.
- **`tailwindcss()`** — resolves the utility classes and the page-scoped marketing tokens the
  components reference.
- **`inertia()`** — supplies Inertia's server-side render helpers.
- **`wayfinder({ formVariants: true })`** — regenerates `resources/js/routes` and
  `resources/js/actions` through `php artisan wayfinder:generate`, so the navigation's `login()`,
  `register()` and `dashboard()` helpers resolve against the current route table rather than a
  stale copy. The plugin runs its generator in `buildStart`, which fires for a middleware-mode
  server exactly as it does for a build. It carries no environment restriction.

## Goals / Non-Goals

**Goals:**

- Make the marketing homepage's rendered-markup tests pass in a continuous integration
  environment, without changing the homepage, the tests or the assertions.
- Keep the guard in force for the commands it was written to protect — in particular
  `npm run dev` on a deployment target.
- Keep the renderer rendering the real component. A snapshot, a fixture or a duplicated string
  would satisfy the tests while abandoning the point of the mechanism.
- Keep the correction portable across Windows, Linux and Node 22, and free of machine-specific
  assumptions.

**Non-Goals:**

- Changing the homepage, its copy, its layout or its components.
- Changing, adding, removing or weakening any test or assertion.
- Changing the production build, the development server, or the asset pipeline.
- Making the application serve server-rendered HTML.

## Decisions

### Decision 1 — Give the renderer its own Vite configuration

**Decision.** Add `vite.marketing-test.config.ts`, used only by the renderer, that omits the
`laravel()` plugin and declares the `@` alias explicitly.

**Alternatives considered.**

_Set `LARAVEL_BYPASS_ENV_CHECK=1` for the renderer._ The plugin offers this escape hatch, and it
is the smallest possible change. It was rejected for three reasons. It is a global environment
variable, so it has to be set for the child process or leaked into the rest of the environment. It
disables the guard for _every_ Vite command in that environment, not just the renderer — so a
mis-set variable would also silence the check on a deployment target, which is exactly the
condition the guard exists to catch. And it works around a restriction the renderer does not
actually violate: the renderer is not a development asset server.

_Unset `CI` for the renderer._ Rejected for the same reason, and worse: it would make the
renderer's behaviour depend on an ambient variable that the test runner sets for entirely
unrelated reasons, so the renderer would be testing a different environment from the one it ships
in.

_Build the assets for production and render from the build output._ Viable, but it changes what
is being tested: the assertions are about the React tree's markup, and a production bundle
minifies it. It also couples the test to a build artefact that must exist before the suite runs,
adding a build step to a test run that currently has none.

_Have the renderer construct its plugin list inline._ Rejected in favour of a config file: a
separate config file is what Vite's own `configFile` option is for, it keeps the renderer
readable, and it makes the difference between the two configurations reviewable as a diff rather
than as a runtime conditional.

**Why this is the right boundary.** The `laravel()` plugin and the renderer have disjoint
responsibilities. The plugin owns Laravel's development server, the `public/hot` file and the
asset manifest. The renderer owns React-to-string. Sharing a configuration forced the renderer's
requirements through the development server's environment guard. Splitting the configuration
removes the collision without weakening anything.

### Decision 2 — Declare the alias explicitly rather than importing the plugin's constant

`laravel-vite-plugin` does not export its default alias map. The value is `/resources/js`, and it
is declared literally in the test-only configuration with a comment recording where it comes
from. The alternative — importing the plugin and filtering its `laravel()` entry out of the
returned array — was rejected: it would keep the plugin's `config` hook in the plugin list, and
the hook is precisely what throws.

### Decision 3 — Keep the production configuration untouched

`vite.config.ts` remains the configuration for `npm run build` and `npm run dev`. The build still
uses the `laravel()` plugin, still emits the asset manifest, and still runs the Bunny Fonts
pipeline. The plugin's environment guard remains in force exactly where it was.

### Decision 4 — Regenerate Wayfinder routes from the renderer

The renderer keeps the Wayfinder plugin, so `php artisan wayfinder:generate` runs at server
start and the navigation's route helpers resolve against the current route table. The generated
output lives in `resources/js/routes` and `resources/js/actions`, both of which are gitignored
build artefacts. Regenerating them is idempotent and leaves no tracked change.

## Risks / Trade-offs

- **The test configuration can drift from the production one.** A plugin added to
  `vite.config.ts` would not automatically reach the renderer. This is accepted: the two
  configurations have genuinely different jobs, and the renderer's dependencies are enumerated in
  the configuration file's own comment. The risk is caught by the renderer's own failure mode —
  a missing plugin produces a resolution error at render time, not a silently wrong page.
- **The renderer is slower than a static fixture.** Each of the 23 tests spawns a fresh Node
  process that starts a Vite server. This is unchanged by this correction and is the price of
  asserting on the real component.
- **`LARAVEL_BYPASS_ENV_CHECK` remains unset.** The project's environment safety checks are
  untouched, and no CI-specific environment variable is introduced into the workflow.

## Migration Plan

None. The change is confined to the test harness. The production build, the development server
and the application itself are unaffected, and the correction applies to the next CI run on the
branch.

## Verification

1. `CI=true node tests/Feature/marketing-render.mjs` — renders the homepage to stdout with no
   error.
2. `CI=true php artisan test tests/Feature/MarketingHomepageTest.php` — 23 passed.
3. `CI=true php artisan test` — the whole suite passes.
4. `npm run build` — the production build still succeeds and still uses `vite.config.ts`.
5. `composer ci:check` — frontend checks, type checks, Pint, PHPStan and the suite pass.
6. `openspec validate --all --strict` — every spec validates.
7. `git diff --check` — no whitespace errors.
8. The renderer leaves no running server, no `public/hot` file and no tracked change behind.
9. A deliberate edit to a marketing component is reflected in the renderer's output, confirming
   the renderer renders the live component rather than a fixed document.
