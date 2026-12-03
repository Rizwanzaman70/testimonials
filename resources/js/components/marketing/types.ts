/**
 * A testimonial as presented on the marketing homepage.
 *
 * This is deliberately a plain, structural type rather than the `Testimonial`
 * Eloquent model or a serialised model payload. The marketing homepage shows
 * *illustrative* content — it is not real customer data — and expressing it as
 * a bare type makes it structurally impossible for a sample to be handed to a
 * write path, a seeder or a factory: there is no model behind it, and nothing
 * in the presentation layer knows how to persist one.
 *
 * The fields mirror what the product's own public surfaces display for a
 * testimonial — the quote, the submitter's name, the rating and the optional
 * company or role — so the same card component can render either a real
 * testimonial or an illustrative one.
 */
export type PresentedTestimonial = {
    /** The testimonial text. */
    quote: string;
    /** The submitter's display name. */
    author: string;
    /** The submitter's role or job title. */
    role: string;
    /** The submitter's company or organisation. */
    company: string;
    /** The rating, on the product's 1–5 scale. */
    rating: number;
};
