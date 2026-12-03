import type { CSSProperties } from 'react';

export type PublicTestimonial = {
    name: string;
    text: string;
    rating: number | null;
    answers: {
        label: string;
        text: string | null;
        imageUrl: string | null;
    }[];
};

export type PublicTheme = {
    background: string;
    surface: string;
    text: string;
    muted_text: string;
    accent: string;
    border: string;
    font_family: string;
    border_radius: string;
    shadow: string;
};

export function testimonialStyle(theme: PublicTheme): CSSProperties {
    return {
        backgroundColor: theme.background,
        color: theme.text,
        fontFamily: theme.font_family,
    };
}

export function TestimonialCard({
    testimonial,
    theme,
}: {
    testimonial: PublicTestimonial;
    theme: PublicTheme;
}) {
    return (
        <article
            className="flex min-w-0 flex-col gap-3 p-5 break-words"
            style={{
                backgroundColor: theme.surface,
                border: '1px solid ' + theme.border,
                borderRadius: theme.border_radius,
                boxShadow: theme.shadow,
            }}
        >
            {testimonial.rating !== null && (
                <div
                    aria-label={testimonial.rating + ' out of 5 stars'}
                    style={{ color: theme.accent }}
                >
                    {'★'.repeat(testimonial.rating)}
                    {'☆'.repeat(5 - testimonial.rating)}
                </div>
            )}
            <blockquote className="text-base leading-relaxed whitespace-pre-wrap">
                {testimonial.text}
            </blockquote>
            <p className="font-semibold">{testimonial.name}</p>
            {testimonial.answers.map((answer, index) => (
                <div
                    key={index}
                    className="text-sm"
                    style={{ color: theme.muted_text }}
                >
                    {answer.imageUrl ? (
                        <img
                            src={answer.imageUrl}
                            alt={answer.label}
                            loading="lazy"
                            className="h-14 w-14 rounded-full object-cover"
                        />
                    ) : (
                        <p className="whitespace-pre-wrap">
                            <span className="font-medium">
                                {answer.label}:{' '}
                            </span>
                            {answer.text}
                        </p>
                    )}
                </div>
            ))}
        </article>
    );
}
