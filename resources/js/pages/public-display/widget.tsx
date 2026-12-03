import { Head } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import {
    TestimonialCard,
    testimonialStyle,
} from '@/components/spaces/public-testimonials';
import type {
    PublicTestimonial,
    PublicTheme,
} from '@/components/spaces/public-testimonials';

export type WidgetSettings = {
    layout: 'masonry' | 'carousel';
    theme_mode: 'light' | 'dark';
    background_color: string;
    animation_enabled: boolean;
    spacing_preset: 'compact' | 'comfortable' | 'spacious';
    card_style: 'flat' | 'elevated' | 'outlined';
};

type Props = {
    settings: WidgetSettings;
    testimonials: PublicTestimonial[];
};

function themeFor(settings: WidgetSettings): PublicTheme {
    const dark = settings.theme_mode === 'dark';
    return {
        background: settings.background_color,
        surface: dark ? '#1e293b' : '#ffffff',
        text: dark ? '#f8fafc' : '#0f172a',
        muted_text: dark ? '#cbd5e1' : '#475569',
        accent: dark ? '#fbbf24' : '#92400e',
        border:
            settings.card_style === 'flat'
                ? 'transparent'
                : dark
                  ? '#475569'
                  : '#cbd5e1',
        font_family: 'ui-sans-serif, system-ui, sans-serif',
        border_radius: '0.75rem',
        shadow:
            settings.card_style === 'elevated'
                ? '0 3px 12px #00000015'
                : 'none',
    };
}

export default function Widget({ settings, testimonials }: Props) {
    const root = useRef<HTMLElement>(null);
    const track = useRef<HTMLDivElement>(null);
    const [position, setPosition] = useState(0);
    const [reducedMotion, setReducedMotion] = useState(true);
    const theme = themeFor(settings);
    const spacing = { compact: 8, comfortable: 16, spacious: 24 }[
        settings.spacing_preset
    ];

    useEffect(() => {
        const media = window.matchMedia('(prefers-reduced-motion: reduce)');
        const update = () => setReducedMotion(media.matches);
        update();
        media.addEventListener('change', update);
        return () => media.removeEventListener('change', update);
    }, []);

    useEffect(() => {
        if (!root.current || window.parent === window || !document.referrer)
            return;

        const parentUrl = new URL(document.referrer);
        if (parentUrl.protocol !== 'https:' && parentUrl.protocol !== 'http:')
            return;

        const parentOrigin = parentUrl.origin;
        const element = root.current;
        const notify = () =>
            window.parent.postMessage(
                {
                    type: 'testimonials:resize',
                    height: Math.ceil(element.getBoundingClientRect().height),
                },
                parentOrigin,
            );
        const observer = new ResizeObserver(notify);
        observer.observe(element);
        notify();
        return () => observer.disconnect();
    }, []);

    const move = (direction: number) => {
        const next = Math.max(
            0,
            Math.min(testimonials.length - 1, position + direction),
        );
        const target = track.current?.children.item(next);
        if (target instanceof HTMLElement && track.current) {
            track.current.scrollTo({
                left: target.offsetLeft - track.current.offsetLeft,
                behavior:
                    settings.animation_enabled && !reducedMotion
                        ? 'smooth'
                        : 'instant',
            });
            setPosition(next);
        }
    };

    return (
        <main ref={root} className="w-full p-3" style={testimonialStyle(theme)}>
            <Head title="Testimonials" />
            {testimonials.length === 0 ? (
                <p
                    className="rounded-xl p-6 text-center"
                    style={{ backgroundColor: theme.surface }}
                >
                    No published testimonials yet.
                </p>
            ) : settings.layout === 'masonry' ? (
                <div
                    className="columns-1 sm:columns-2 lg:columns-3"
                    style={{ columnGap: spacing }}
                >
                    {testimonials.map((testimonial, index) => (
                        <div
                            key={index}
                            className="break-inside-avoid"
                            style={{ marginBottom: spacing }}
                        >
                            <TestimonialCard
                                testimonial={testimonial}
                                theme={theme}
                            />
                        </div>
                    ))}
                </div>
            ) : (
                <section aria-label="Testimonials carousel">
                    <div className="mb-3 flex justify-end gap-2">
                        <button
                            type="button"
                            aria-label="Previous testimonial"
                            onClick={() => move(-1)}
                            className="rounded-md border px-3 py-2"
                            style={{
                                backgroundColor: theme.surface,
                                borderColor: theme.border,
                            }}
                        >
                            Previous
                        </button>
                        <button
                            type="button"
                            aria-label="Next testimonial"
                            onClick={() => move(1)}
                            className="rounded-md border px-3 py-2"
                            style={{
                                backgroundColor: theme.surface,
                                borderColor: theme.border,
                            }}
                        >
                            Next
                        </button>
                    </div>
                    <div
                        ref={track}
                        className="relative flex snap-x snap-mandatory overflow-x-auto pb-2"
                        style={{ gap: spacing }}
                    >
                        {testimonials.map((testimonial, index) => (
                            <div
                                key={index}
                                className="w-full shrink-0 snap-start sm:w-[65%] lg:w-[40%]"
                            >
                                <TestimonialCard
                                    testimonial={testimonial}
                                    theme={theme}
                                />
                            </div>
                        ))}
                    </div>
                </section>
            )}
        </main>
    );
}
