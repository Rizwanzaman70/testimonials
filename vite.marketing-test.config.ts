import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { defineConfig, lazyPlugins } from 'vite-plus';

/**
 * The Vite configuration used by the marketing homepage's server-side
 * renderer (`tests/Feature/marketing-render.mjs`).
 *
 * It differs from `vite.config.ts` in exactly one respect: the
 * `laravel-vite-plugin` is absent.
 *
 * That plugin exists to back Laravel's development HMR server — it writes the
 * `public/hot` file, rewrites the development asset URL in served modules, and
 * owns the asset manifest. None of that is needed to render a React page to a
 * string. What the plugin *does* also own is a guard that refuses to start
 * outside a development environment:
 *
 *     "You should not run the Vite HMR server in CI environments."
 *
 * The guard runs in the plugin's `config` hook, which fires for every Vite
 * command — including a middleware-mode server that never binds a port and
 * never serves HMR. The renderer is exactly that kind of server, so under
 * `CI=true` the guard aborts it before a single line of the homepage is
 * rendered.
 *
 * Rather than disabling the guard globally — which would also disable it for
 * the `vp dev` command it exists to protect, and would need a CI-only
 * environment variable that is easy to leak into other tooling — the renderer
 * gets its own configuration that simply does not include the plugin whose job
 * it is to refuse to run.
 *
 * Everything the renderer actually depends on is preserved:
 *
 *   - `react()` compiles the JSX of the homepage components.
 *   - `tailwindcss()` resolves the utility classes and the page-scoped
 *     marketing tokens the components reference.
 *   - `inertia()` supplies Inertia's server-side render helpers.
 *   - `wayfinder()` regenerates `resources/js/routes` and
 *     `resources/js/actions`, so the navigation's route helpers resolve
 *     against the current application routes rather than a stale copy.
 *
 * The `laravel()` plugin also contributed the `@` → `resources/js` module
 * alias. Without the plugin the alias has to be declared here, so it is.
 *
 * The production build is unaffected: `vite.config.ts` remains the
 * configuration `npm run build` and `npm run dev` use.
 */
export default defineConfig({
    plugins: lazyPlugins(() => [
        inertia(),
        react({ compiler: true }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
    ]),
    resolve: {
        alias: {
            '@': '/resources/js',
        },
    },
    server: {
        watch: {
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/.puku-cli/**',
                '**/vendor/**',
            ],
        },
    },
});
