import { Star } from 'lucide-react';

import type { PresentedTestimonial } from '@/components/marketing/types';
import { cn } from '@/lib/utils';

/**
 * The testimonial card used by the product's public surfaces.
 *
 * It accepts a plain {@link PresentedTestimonial} rather than a model, so it
 * performs no data access of any kind: nothing here can read, mutate or
 * persist a testimonial record.
 */
export default function TestimonialCard({
    quote,
    author,
    role,
    company,
    rating,
    className,
    illustrative = false,
}: PresentedTestimonial & {
    className?: string;
    /**
     * Marks the card as an illustrative example rather than a real
     * submission.
     *
     * The section-level disclosure covers the wall as a whole, but a card
     * can be read — or screenshotted — on its own. Opting a card in
     * explicitly means a single card never presents itself as a genuine
     * endorsement.
     */
    illustrative?: boolean;
}) {
    const stars = Math.max(0, Math.min(5, Math.round(rating)));

    return (
        <figure
            className={cn(
                'flex h-full flex-col gap-5 rounded-2xl border border-marketing-line-soft bg-marketing-surface-raised p-6 shadow-[0_18px_40px_-24px_rgba(0,0,0,0.85)] transition-shadow duration-300 sm:p-7',
                className,
            )}
        >
            {illustrative && (
                <p className="-mt-1 text-[11px] font-medium tracking-wide text-marketing-gold uppercase">
                    Sample testimonial
                </p>
            )}

            <div
                className="flex items-center gap-0.5"
                role="img"
                aria-label={`Rated ${stars} out of 5`}
            >
                {Array.from({ length: 5 }, (_, index) => (
                    <Star
                        key={index}
                        aria-hidden="true"
                        className={cn(
                            'size-4',
                            index < stars
                                ? 'fill-marketing-gold text-marketing-gold'
                                : 'fill-transparent text-marketing-line',
                        )}
                    />
                ))}
            </div>

            <blockquote className="flex-1">
                <p className="font-serif text-lg leading-relaxed text-marketing-fg sm:text-xl">
                    &ldquo;{quote}&rdquo;
                </p>
            </blockquote>

            <figcaption className="flex items-center gap-3 border-t border-marketing-line-soft pt-5">
                <span
                    aria-hidden="true"
                    className="flex size-9 shrink-0 items-center justify-center rounded-full border border-marketing-line bg-marketing-surface text-sm font-semibold text-marketing-gold"
                >
                    {author.charAt(0)}
                </span>
                <span className="min-w-0">
                    <span className="block truncate text-sm font-medium text-marketing-fg">
                        {author}
                    </span>
                    <span className="block truncate text-xs text-marketing-fg-muted">
                        {role} · {company}
                    </span>
                </span>
            </figcaption>
        </figure>
    );
}
