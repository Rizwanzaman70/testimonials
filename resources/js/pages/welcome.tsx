import { Head, usePage } from '@inertiajs/react';

import MarketingHero from '@/components/marketing/marketing-hero';
import MarketingNav from '@/components/marketing/marketing-nav';
import MarketingProduct from '@/components/marketing/marketing-product';
import MarketingWall from '@/components/marketing/marketing-wall';
import TestimonialsWordmark from '@/components/marketing/testimonials-wordmark';

export default function Welcome() {
    const { name } = usePage().props;

    return (
        <>
            {/*
                The Inertia title template appends the application name, so the
                page title carries only the marketing line.
            */}
            <Head title="Collect social proof your customers trust" />

            {/*
                The marketing identity is scoped to this page. The warm-black
                surface is set here rather than inherited from the global
                theme, so the landing page reads the same regardless of the
                visitor's light/dark appearance preference.
            */}
            <div className="marketing-surface flex min-h-screen flex-col bg-marketing-surface">
                <header className="sticky top-0 z-40 border-b border-marketing-line-soft bg-marketing-surface/85 backdrop-blur-md">
                    <MarketingNav />
                </header>

                <main className="flex-1">
                    {/*
                        A single, non-repeating entrance. `motion-safe:` scopes it
                        to visitors who have not asked for reduced motion; under
                        that preference the content renders in its final state.
                    */}
                    <div className="motion-safe:animate-in motion-safe:duration-700 motion-safe:fade-in-0 motion-safe:fill-mode-both motion-safe:slide-in-from-bottom-2">
                        <MarketingHero />
                    </div>

                    <MarketingProduct />

                    <MarketingWall />
                </main>

                <footer className="border-t border-marketing-line-soft">
                    <div className="mx-auto flex w-full max-w-6xl flex-col gap-4 px-5 py-10 sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-10">
                        <TestimonialsWordmark className="text-sm text-marketing-fg-muted" />

                        <p className="text-sm text-marketing-fg-muted">
                            &copy; {new Date().getFullYear()}{' '}
                            <span className="text-marketing-fg">{name}</span>.
                            All rights reserved.
                        </p>
                    </div>
                </footer>
            </div>
        </>
    );
}
