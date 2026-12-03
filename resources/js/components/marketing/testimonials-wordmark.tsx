import { usePage } from '@inertiajs/react';

import TestimonialsSparkle from '@/components/marketing/testimonials-sparkle';
import { cn } from '@/lib/utils';

/**
 * The product wordmark: a subtle sparkle mark beside the application's
 * configured name.
 *
 * The name is read from the shared Inertia props rather than hard-coded, so
 * the brand follows `config('app.name')`. The name is real text, so it is
 * announced correctly; the sparkle beside it is decorative and is hidden from
 * assistive technology.
 */
export default function TestimonialsWordmark({
    className,
    iconClassName,
}: {
    className?: string;
    iconClassName?: string;
}) {
    const { name } = usePage().props;

    return (
        <span className={cn('inline-flex items-center gap-2', className)}>
            <TestimonialsSparkle
                className={cn(
                    'size-5 shrink-0 text-marketing-gold',
                    iconClassName,
                )}
            />
            <span className="font-semibold tracking-tight">{name}</span>
        </span>
    );
}
