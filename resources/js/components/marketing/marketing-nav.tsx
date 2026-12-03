import { Link, usePage } from '@inertiajs/react';

import TestimonialsWordmark from '@/components/marketing/testimonials-wordmark';
import { dashboard, login, register } from '@/routes';

/**
 * The marketing homepage's navigation.
 *
 * Every item resolves to something that actually exists:
 *
 *   Product    → `#product`, this page's product section
 *   Stories    → `#stories`, this page's sample testimonial wall
 *   Log in     → the Fortify login route, via the Wayfinder helper
 *   Start free → the Fortify registration route, via the Wayfinder helper
 *
 * The product surfaces the marketing copy would naturally advertise — the
 * public collection page, the Wall of Love and the embed widget — are not
 * served by this application yet, so nothing here links to them.
 */
export default function MarketingNav() {
    const { auth } = usePage().props;

    return (
        <nav aria-label="Main" className="w-full">
            <div className="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-5 py-5 sm:px-8 lg:px-10">
                <Link
                    href="/"
                    className="rounded-md text-lg text-marketing-fg transition-colors hover:text-marketing-gold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-marketing-focus"
                >
                    <TestimonialsWordmark />
                </Link>

                <div className="flex items-center gap-1 sm:gap-2">
                    <Link
                        href="#product"
                        className="hidden rounded-md px-3 py-2 text-sm font-medium text-marketing-fg-muted transition-colors hover:text-marketing-fg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-marketing-focus sm:inline-flex"
                    >
                        Product
                    </Link>
                    <Link
                        href="#stories"
                        className="hidden rounded-md px-3 py-2 text-sm font-medium text-marketing-fg-muted transition-colors hover:text-marketing-fg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-marketing-focus sm:inline-flex"
                    >
                        Stories
                    </Link>

                    {auth.user ? (
                        <Link
                            href={dashboard()}
                            className="inline-flex h-9 items-center rounded-md border border-marketing-line px-4 text-sm font-medium text-marketing-fg transition-colors hover:border-marketing-gold hover:text-marketing-gold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-marketing-focus"
                        >
                            Dashboard
                        </Link>
                    ) : (
                        <>
                            <Link
                                href={login()}
                                className="inline-flex h-9 items-center rounded-md px-3 text-sm font-medium text-marketing-fg-muted transition-colors hover:text-marketing-fg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-marketing-focus"
                            >
                                Log in
                            </Link>
                            <Link
                                href={register()}
                                className="inline-flex h-9 items-center rounded-md bg-marketing-gold px-4 text-sm font-semibold text-marketing-surface transition-colors hover:bg-marketing-gold-soft focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-marketing-focus"
                            >
                                Start free
                            </Link>
                        </>
                    )}
                </div>
            </div>
        </nav>
    );
}
