import { Head } from '@inertiajs/react';
import {
    TestimonialCard,
    testimonialStyle,
} from '@/components/spaces/public-testimonials';
import type {
    PublicTestimonial,
    PublicTheme,
} from '@/components/spaces/public-testimonials';

type Props = {
    title: string;
    theme: PublicTheme;
    testimonials: PublicTestimonial[];
};

export default function Wall({ title, theme, testimonials }: Props) {
    return (
        <main
            className="min-h-screen px-4 py-14 sm:px-8"
            style={testimonialStyle(theme)}
        >
            <Head title={title + ' · Wall of Love'} />
            <div className="mx-auto max-w-6xl">
                <header className="mb-10 text-center">
                    <p
                        className="text-sm font-semibold tracking-widest uppercase"
                        style={{ color: theme.accent }}
                    >
                        Wall of Love
                    </p>
                    <h1 className="mt-3 text-3xl font-bold sm:text-5xl">
                        {title}
                    </h1>
                    <p className="mt-3" style={{ color: theme.muted_text }}>
                        What people are saying
                    </p>
                </header>
                {testimonials.length ? (
                    <div className="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {testimonials.map((testimonial, index) => (
                            <TestimonialCard
                                key={index}
                                testimonial={testimonial}
                                theme={theme}
                            />
                        ))}
                    </div>
                ) : (
                    <p
                        className="rounded-xl border p-8 text-center"
                        style={{ borderColor: theme.border }}
                    >
                        No published testimonials yet.
                    </p>
                )}
            </div>
        </main>
    );
}
