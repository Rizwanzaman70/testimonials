/**
 * Renders the marketing homepage to static HTML and prints it to stdout.
 *
 * The application's HTTP response carries only the page shell — the React
 * output is produced in the browser, because Inertia's SSR is not running in
 * this repository. This script loads the very same page component through
 * Vite's SSR pipeline and renders it to a string, so the server-side feature
 * test can assert on the markup that actually ships.
 *
 * The renderer runs on Vite's middleware-mode server, which never binds a
 * port and never serves HMR. It uses a dedicated configuration —
 * `vite.marketing-test.config.ts` — because the `laravel-vite-plugin` that
 * backs Laravel's development server refuses to initialise outside a
 * development environment, including under `CI=true`. See that file for the
 * full rationale.
 *
 * Usage:
 *   node tests/Feature/marketing-render.mjs [--authenticated] [--app-name=Name]
 */
import { fileURLToPath } from 'node:url';
import path from 'node:path';

import { createServer } from 'vite';

const args = process.argv.slice(2);
const authenticated = args.includes('--authenticated');
const appNameArg = args.find((arg) => arg.startsWith('--app-name='));
const appName = appNameArg
    ? appNameArg.slice('--app-name='.length)
    : 'Testimonials';

/**
 * The project root, derived from this script's own location.
 *
 * Vite resolves a relative `configFile` against the *current working
 * directory*, not against the script, so the path is made absolute here.
 * That keeps the renderer working no matter which directory it is invoked
 * from — the Pest test runs it with the project root as its working
 * directory, but a developer running it by hand need not.
 */
const projectRoot = path.resolve(
    path.dirname(fileURLToPath(import.meta.url)),
    '..',
    '..',
);

/*
 * The Wayfinder plugin shells out to `php artisan wayfinder:generate`, which
 * resolves `artisan` against the current working directory. Moving to the
 * project root before the server starts keeps that lookup — and every other
 * project-relative path the plugins use — correct regardless of where the
 * renderer was invoked from.
 */
process.chdir(projectRoot);

const server = await createServer({
    configFile: path.join(projectRoot, 'vite.marketing-test.config.ts'),
    root: projectRoot,
    server: { middlewareMode: true },
    appType: 'custom',
    logLevel: 'error',
});

try {
    const module = await server.ssrLoadModule(
        '/resources/js/marketing-render-entry.tsx',
    );
    const html = await module.render({ authenticated, appName });

    process.stdout.write(html);
} finally {
    await server.close();
}
