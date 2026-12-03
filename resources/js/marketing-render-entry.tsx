import { createInertiaApp } from '@inertiajs/react';
import { renderToStaticMarkup } from 'react-dom/server';
import type { ReactElement } from 'react';

import Welcome from '@/pages/welcome';

/**
 * Renders the marketing homepage to static HTML for the server-side feature
 * test.
 *
 * The application does not run Inertia's SSR in production — the HTTP response
 * carries only the page shell and the page props, and the React output is
 * produced in the browser. Rendering the very same page component to a string
 * gives the feature test a genuine assertion on the markup that ships:
 * the copy, the navigation destinations and the illustrative-content
 * disclosure.
 *
 * The page is rendered through Inertia's own `createInertiaApp`, so the shared
 * props (`auth`, `name`) are provided exactly as they are at runtime.
 */
export async function render(options?: {
    authenticated?: boolean;
    appName?: string;
}): Promise<string> {
    const authenticated = options?.authenticated ?? false;
    const appName = options?.appName ?? 'Testimonials';

    const renderPage = await createInertiaApp({
        resolve: () => Welcome,
    });

    if (typeof renderPage !== 'function') {
        throw new Error(
            'Inertia did not return a server render function; the marketing homepage cannot be rendered.',
        );
    }

    const page = {
        component: 'welcome',
        props: {
            errors: {},
            name: appName,
            auth: {
                user: authenticated
                    ? {
                          id: 1,
                          name: 'Test User',
                          email: 'test@example.com',
                      }
                    : null,
            },
            sidebarOpen: true,
        },
        url: '/',
        version: 'test',
        clearHistory: false,
        encryptHistory: false,
        scrollProps: {},
        deferredProps: {},
        mergeProps: {},
        rescuedProps: [],
        rememberedState: {},
        flash: { data: {} },
    } as never;

    const { body } = await renderPage(page, (element: ReactElement) =>
        renderToStaticMarkup(element),
    );

    return body;
}
