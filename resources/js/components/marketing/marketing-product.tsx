import TestimonialsSparkle from '@/components/marketing/testimonials-sparkle';

/**
 * The product's planned flow.
 *
 * These are the three steps the product is designed around, and the copy
 * describes the *design* — not behaviour that ships today. The collection
 * page, the inbox, the Wall of Love and the embed widget are all still to be
 * built; the data model that backs them exists, but no public surface serves
 * them yet. Each step therefore says what it will do, and the section makes
 * the availability explicit, so a visitor is never told they can use a
 * feature that is not there.
 */
const steps = [
    {
        id: 'collect',
        title: 'Collect',
        body: 'Give each project its own space, choose the questions you want asked, and share one public link. Respondents will be able to submit a testimonial without creating an account — no sign-up walls, no friction, no drop-off.',
    },
    {
        id: 'curate',
        title: 'Curate',
        body: 'Submissions will land in one inbox, newest first. Favourite the winners, hide the noise, edit a wording, and pick the testimonials you are happy to stand behind. Consent will be recorded with every submission, so publication is always on your terms.',
    },
    {
        id: 'publish',
        title: 'Publish',
        body: 'Turn your favourites into a Wall of Love, or embed them straight onto your own site. You will decide which fields appear, whether the rating shows, and whether the animation plays — then copy the snippet and you are done.',
    },
];

export default function MarketingProduct() {
    return (
        <section
            id="product"
            aria-labelledby="product-heading"
            tabIndex={-1}
            className="scroll-mt-24 border-t border-marketing-line-soft bg-marketing-surface-sunken"
        >
            <div className="mx-auto w-full max-w-6xl px-5 py-20 sm:px-8 sm:py-28 lg:px-10">
                <div className="max-w-2xl">
                    <p className="inline-flex items-center gap-2 text-xs font-medium tracking-wide text-marketing-gold uppercase">
                        <TestimonialsSparkle className="size-3.5" />
                        How it will work
                    </p>
                    <h2
                        id="product-heading"
                        className="mt-4 font-serif text-3xl leading-tight font-semibold tracking-tight text-marketing-fg sm:text-4xl lg:text-5xl"
                    >
                        Collect it. Curate it. Publish it.
                    </h2>
                    <p className="mt-5 text-base leading-relaxed text-marketing-fg-muted sm:text-lg">
                        One calm, repeatable loop for gathering social proof and
                        putting it where it does work — with the deliberate
                        control that real testimonials deserve.
                    </p>
                </div>

                <ol className="mt-14 grid gap-6 md:grid-cols-3 md:gap-8">
                    {steps.map((step, index) => (
                        <li
                            key={step.id}
                            className="group relative flex flex-col gap-4 rounded-2xl border border-marketing-line-soft bg-marketing-surface-raised p-7 transition-colors duration-300 hover:border-marketing-line"
                        >
                            <span className="flex size-9 items-center justify-center rounded-full border border-marketing-gold/40 font-serif text-sm font-semibold text-marketing-gold">
                                {index + 1}
                            </span>
                            <h3 className="font-serif text-xl font-semibold text-marketing-fg">
                                {step.title}
                            </h3>
                            <p className="text-sm leading-relaxed text-marketing-fg-muted">
                                {step.body}
                            </p>
                        </li>
                    ))}
                </ol>

                <p className="mt-12 max-w-3xl text-sm leading-relaxed text-marketing-fg-muted">
                    <span className="font-medium text-marketing-fg">
                        Not yet live.
                    </span>{' '}
                    The collection page, the inbox, the Wall of Love and the
                    embed widget are still being built. What exists today is the
                    design and the database behind them — accounts, spaces,
                    respondent fields, testimonials, consent and billing — so
                    the groundwork is real, and the surfaces above are the next
                    thing to arrive.
                </p>

                <p className="mt-4 max-w-3xl text-sm leading-relaxed text-marketing-fg-muted">
                    Every space will be yours alone: submissions, responses and
                    embeds are scoped to the account that created them, and a
                    respondent&rsquo;s email address is never published.
                </p>
            </div>
        </section>
    );
}
