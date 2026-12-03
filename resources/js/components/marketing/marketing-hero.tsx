import { Link, usePage } from '@inertiajs/react';

import TestimonialsSparkle from '@/components/marketing/testimonials-sparkle';
import { dashboard, register } from '@/routes';

/**
 * The marketing homepage's hero.
 *
 * The copy is fixed by the approved design: the badge, the headline with its
 * italic gold word, the supporting sentence and the two calls to action.
 */
export default function MarketingHero() {
    const { auth } = usePage().props;

    return (
        <section
            aria-labelledby="hero-heading"
            className="relative overflow-hidden"
        >
            {/* A restrained warm glow behind the headline. */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 -top-40 h-[32rem] bg-[radial-gradient(60%_60%_at_50%_0%,rgba(233,196,106,0.16),transparent_70%)]"
            />

            <div className="relative mx-auto flex w-full max-w-6xl flex-col items-center px-5 pt-14 pb-20 text-center sm:px-8 sm:pt-20 sm:pb-28 lg:px-10 lg:pt-28">
                <p className="inline-flex items-center gap-2 rounded-full border border-marketing-line bg-marketing-surface-raised/70 px-4 py-1.5 text-xs font-medium tracking-wide text-marketing-gold uppercase sm:text-[13px]">
                    <TestimonialsSparkle className="size-3.5" />
                    The trust layer for your business
                </p>

                <h1
                    id="hero-heading"
                    className="mt-7 max-w-4xl font-serif text-4xl leading-[1.08] font-semibold tracking-tight text-marketing-fg sm:text-5xl lg:text-6xl xl:text-7xl"
                >
                    Trust,{' '}
                    <em className="font-normal text-marketing-gold italic">
                        beautifully
                    </em>{' '}
                    displayed.
                </h1>

                <p className="mt-6 max-w-2xl text-base leading-relaxed text-marketing-fg-muted sm:text-lg sm:leading-relaxed">
                    The simplest way to collect glowing testimonials and let
                    them quietly win over everyone who&rsquo;s still deciding.
                </p>

                <div className="mt-10 flex w-full flex-col items-center gap-3 sm:w-auto sm:flex-row sm:gap-4">
                    <Link
                        href={auth.user ? dashboard() : register()}
                        className="inline-flex h-12 w-full items-center justify-center rounded-full bg-marketing-gold px-8 text-base font-semibold text-marketing-surface shadow-[0_10px_30px_-12px_rgba(233,196,106,0.6)] transition-all duration-200 hover:-translate-y-0.5 hover:bg-marketing-gold-soft focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-marketing-focus sm:w-auto"
                    >
                        Start collecting — free
                    </Link>

                    <Link
                        href="#stories"
                        className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-full border border-marketing-line px-8 text-base font-medium text-marketing-fg transition-all duration-200 hover:-translate-y-0.5 hover:border-marketing-gold hover:text-marketing-gold focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-marketing-focus sm:w-auto"
                    >
                        See a live wall
                        <span className="text-xs font-normal text-marketing-fg-muted">
                            (illustrative demo)
                        </span>
                    </Link>
                </div>

                <p className="mt-4 max-w-md text-xs leading-relaxed text-marketing-fg-muted">
                    The sample wall below is a preview of the product&rsquo;s
                    card design, populated with illustrative examples rather
                    than real customer submissions.
                </p>

                {/*
                    The hero copy above is the approved design and is kept
                    verbatim. This note is the honest framing for it: the
                    product is in build, so a visitor is told what is real
                    today rather than left to infer it from the call to
                    action alone.
                */}
                <p className="mt-2 max-w-md text-xs leading-relaxed text-marketing-fg-muted">
                    <span className="font-medium text-marketing-fg">
                        Still in build.
                    </span>{' '}
                    Accounts and the data behind the product are live; the
                    collection flow itself is on its way.
                </p>
            </div>
        </section>
    );
}
