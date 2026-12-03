import TestimonialCard from '@/components/marketing/testimonial-card';
import TestimonialsSparkle from '@/components/marketing/testimonials-sparkle';
import type { PresentedTestimonial } from '@/components/marketing/types';

/**
 * The sample testimonials shown on the marketing homepage.
 *
 * These are illustrative examples, not real customer submissions. They live
 * here — in the presentation layer — and are deliberately never persisted as
 * `testimonials` rows, so a fabricated quote can never surface on a real Wall
 * of Love, reach a real owner's inbox or inflate real analytics.
 *
 * The arrangement is composed rather than gridded: each card carries a fixed,
 * deterministic rotational offset that is removed at narrow widths.
 */
const sampleTestimonials: PresentedTestimonial[] = [
    {
        quote: 'We stopped guessing what people thought of us. Three days after switching, the same question that used to need a week of follow-up emails was already answered on our homepage.',
        author: 'Maya Okonkwo',
        role: 'Founder',
        company: 'Lantern & Co.',
        rating: 5,
    },
    {
        quote: 'The part that sold us was the consent record. When a customer asked how we handled their words, the answer was in front of us, dated and exact — not a promise.',
        author: 'Daniel Reyes',
        role: 'Head of Growth',
        company: 'Meridian Studio',
        rating: 5,
    },
    {
        quote: 'Our old form asked people to sign up before they would say anything. This one just asks the question, and people answer it. We collect twice as much and it shows.',
        author: 'Priya Raman',
        role: 'Marketing Director',
        company: 'Northfield',
        rating: 4,
    },
];

/**
 * Fixed, per-card rotational offsets.
 *
 * These are static compositions rather than an animation: the cards are
 * deliberately, slightly imperfectly arranged the way a hand-placed set of
 * cards would be. Nothing here moves or oscillates over time.
 */
const rotations = [
    'lg:-rotate-2',
    'lg:rotate-1',
    'lg:-rotate-1 lg:translate-y-4',
];

export default function MarketingWall() {
    return (
        <section
            id="stories"
            aria-labelledby="stories-heading"
            tabIndex={-1}
            className="scroll-mt-24 border-t border-marketing-line-soft"
        >
            <div className="mx-auto w-full max-w-6xl px-5 py-20 sm:px-8 sm:py-28 lg:px-10">
                {/*
                    The illustrative-content label sits *above* the cards as
                    well as below them. A visitor who lands on the section and
                    reads only the top sees the disclosure before any sample
                    quote, rather than having to scroll past three fictional
                    testimonials to find out they are fictional.
                */}
                <p className="mb-10 flex items-center justify-center gap-2 text-center text-xs font-medium tracking-wide text-marketing-gold uppercase">
                    <TestimonialsSparkle className="size-3.5" />
                    Illustrative examples — not real submissions
                </p>

                <div className="mx-auto max-w-2xl text-center">
                    <h2
                        id="stories-heading"
                        className="font-serif text-3xl leading-tight font-semibold tracking-tight text-marketing-fg sm:text-4xl lg:text-5xl"
                    >
                        A wall, quietly doing its job
                    </h2>
                    <p className="mt-5 text-base leading-relaxed text-marketing-fg-muted sm:text-lg">
                        This is what the wall will look like — the same card
                        component your own testimonials will be rendered with.
                    </p>
                </div>

                <div className="mt-14 grid gap-6 sm:gap-8 lg:grid-cols-3 lg:items-start">
                    {sampleTestimonials.map((testimonial, index) => (
                        <TestimonialCard
                            key={testimonial.author}
                            {...testimonial}
                            illustrative
                            className={rotations[index]}
                        />
                    ))}
                </div>

                <p className="mt-12 text-center text-sm leading-relaxed text-marketing-fg-muted">
                    <span className="font-medium text-marketing-fg">
                        Illustrative content.
                    </span>{' '}
                    The testimonials shown above are illustrative examples used
                    to demonstrate the card design. The people quoted, their
                    roles and their companies are{' '}
                    <span className="font-medium text-marketing-fg">
                        fictional
                    </span>{' '}
                    — these are{' '}
                    <span className="font-medium text-marketing-fg">
                        not real customer submissions
                    </span>
                    , and no customer data is stored or displayed here.
                </p>
            </div>
        </section>
    );
}
