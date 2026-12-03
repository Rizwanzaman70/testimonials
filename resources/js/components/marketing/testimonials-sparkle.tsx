import type { SVGProps } from 'react';

/**
 * The Testimonials sparkle mark.
 *
 * The mark is decorative by default: it is hidden from assistive technology
 * and carries no accessible name, because the wordmark beside it already
 * announces the product name. Callers that need the mark to be announced can
 * override `aria-hidden` and supply their own `aria-label`.
 */
export default function TestimonialsSparkle({
    className,
    ...props
}: SVGProps<SVGSVGElement>) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            focusable="false"
            className={className}
            {...props}
        >
            <path
                d="M12 1.5c.53 4.87 3.13 7.47 8 8-4.87.53-7.47 3.13-8 8-.53-4.87-3.13-7.47-8-8 4.87-.53 7.47-3.13 8-8Z"
                fill="currentColor"
            />
            <path
                d="M19 13.5c.24 2.19 1.31 3.26 3.5 3.5-2.19.24-3.26 1.31-3.5 3.5-.24-2.19-1.31-3.26-3.5-3.5 2.19-.24 3.26-1.31 3.5-3.5Z"
                fill="currentColor"
                opacity="0.55"
            />
        </svg>
    );
}
