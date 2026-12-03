import { Head, router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard, embed } from '@/routes/spaces';
import type { SpaceNavigationItem } from '@/types/spaces';
import type { WidgetSettings } from '@/pages/public-display/widget';

type Settings = WidgetSettings & {
    name: string;
    show_rating: boolean;
    item_limit: number;
    fields: number[];
};
type Saved = Settings & {
    id: number;
    publicUrl: string;
    code: string;
    updateUrl: string;
    deleteUrl: string;
};
type Props = {
    space: SpaceNavigationItem;
    embeds: Saved[];
    fields: { id: number; label: string }[];
    storeUrl: string;
    previewUrl: string;
    defaults: Settings;
};

function Editor({
    saved,
    fields,
    defaults,
    storeUrl,
    previewUrl,
}: Omit<Props, 'space' | 'embeds'> & { saved?: Saved }) {
    const initial = saved ?? defaults;
    const form = useForm<Settings>({
        name: initial.name,
        layout: initial.layout,
        theme_mode: initial.theme_mode,
        background_color: initial.background_color,
        animation_enabled: initial.animation_enabled,
        spacing_preset: initial.spacing_preset,
        card_style: initial.card_style,
        item_limit: initial.item_limit,
        show_rating: initial.show_rating,
        fields: initial.fields.filter((id) =>
            fields.some((field) => field.id === id),
        ),
    });
    const [preview, setPreview] = useState('');
    const [copied, setCopied] = useState(false);

    useEffect(() => {
        const timer = window.setTimeout(() => {
            const query = new URLSearchParams();
            Object.entries(form.data).forEach(([key, value]) => {
                if (Array.isArray(value)) {
                    value.forEach((id) => query.append('fields[]', String(id)));
                } else {
                    query.set(
                        key,
                        typeof value === 'boolean'
                            ? value
                                ? '1'
                                : '0'
                            : String(value),
                    );
                }
            });
            if (
                form.data.name.trim() &&
                form.data.item_limit >= 1 &&
                form.data.item_limit <= 50 &&
                /^#[0-9a-f]{6}$/i.test(form.data.background_color)
            ) {
                setPreview(previewUrl + '?' + query.toString());
            }
        }, 250);
        return () => window.clearTimeout(timer);
    }, [form.data, previewUrl]);

    return (
        <div className="grid gap-6 xl:grid-cols-2">
            <form
                className="space-y-4 rounded-xl border p-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    if (saved)
                        form.patch(saved.updateUrl, { preserveScroll: true });
                    else form.post(storeUrl, { preserveScroll: true });
                }}
            >
                <label className="block space-y-1 text-sm font-medium">
                    Widget name
                    <Input
                        value={form.data.name}
                        required
                        maxLength={120}
                        onChange={(event) =>
                            form.setData('name', event.target.value)
                        }
                    />
                </label>
                <div className="grid gap-3 sm:grid-cols-2">
                    <label className="block space-y-1 text-sm font-medium">
                        Layout
                        <select
                            className="block h-9 w-full rounded-md border bg-background px-2"
                            value={form.data.layout}
                            onChange={(event) =>
                                form.setData(
                                    'layout',
                                    event.target
                                        .value as WidgetSettings['layout'],
                                )
                            }
                        >
                            <option value="masonry">Masonry</option>
                            <option value="carousel">Carousel</option>
                        </select>
                    </label>
                    <label className="block space-y-1 text-sm font-medium">
                        Theme
                        <select
                            className="block h-9 w-full rounded-md border bg-background px-2"
                            value={form.data.theme_mode}
                            onChange={(event) => {
                                const mode = event.target
                                    .value as WidgetSettings['theme_mode'];
                                form.setData({
                                    ...form.data,
                                    theme_mode: mode,
                                    background_color:
                                        mode === 'dark' ? '#0f172a' : '#ffffff',
                                });
                            }}
                        >
                            <option value="light">Light</option>
                            <option value="dark">Dark</option>
                        </select>
                    </label>
                    <label className="block space-y-1 text-sm font-medium">
                        Background
                        <Input
                            type="color"
                            value={form.data.background_color}
                            onChange={(event) =>
                                form.setData(
                                    'background_color',
                                    event.target.value,
                                )
                            }
                        />
                    </label>
                    <label className="block space-y-1 text-sm font-medium">
                        Item limit
                        <Input
                            type="number"
                            min={1}
                            max={50}
                            required
                            value={form.data.item_limit}
                            onChange={(event) =>
                                form.setData(
                                    'item_limit',
                                    Number(event.target.value),
                                )
                            }
                        />
                    </label>
                    <label className="block space-y-1 text-sm font-medium">
                        Spacing
                        <select
                            className="block h-9 w-full rounded-md border bg-background px-2"
                            value={form.data.spacing_preset}
                            onChange={(event) =>
                                form.setData(
                                    'spacing_preset',
                                    event.target
                                        .value as WidgetSettings['spacing_preset'],
                                )
                            }
                        >
                            <option value="compact">Compact</option>
                            <option value="comfortable">Comfortable</option>
                            <option value="spacious">Spacious</option>
                        </select>
                    </label>
                    <label className="block space-y-1 text-sm font-medium">
                        Card style
                        <select
                            className="block h-9 w-full rounded-md border bg-background px-2"
                            value={form.data.card_style}
                            onChange={(event) =>
                                form.setData(
                                    'card_style',
                                    event.target
                                        .value as WidgetSettings['card_style'],
                                )
                            }
                        >
                            <option value="flat">Flat</option>
                            <option value="elevated">Elevated</option>
                            <option value="outlined">Outlined</option>
                        </select>
                    </label>
                </div>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={form.data.animation_enabled}
                        onChange={(event) =>
                            form.setData(
                                'animation_enabled',
                                event.target.checked,
                            )
                        }
                    />{' '}
                    Animate carousel movement
                </label>
                <label className="flex items-center gap-2 text-sm">
                    <input
                        type="checkbox"
                        checked={form.data.show_rating}
                        onChange={(event) =>
                            form.setData('show_rating', event.target.checked)
                        }
                    />{' '}
                    Show rating
                </label>
                <fieldset className="space-y-2 border-t pt-4">
                    <legend className="text-sm font-medium">
                        Public fields
                    </legend>
                    <p className="text-sm text-muted-foreground">
                        Name and testimonial text are always shown. Email is
                        never shown.
                    </p>
                    {fields.map((field) => (
                        <label
                            key={field.id}
                            className="flex items-center gap-2 text-sm"
                        >
                            <input
                                type="checkbox"
                                checked={form.data.fields.includes(field.id)}
                                onChange={(event) =>
                                    form.setData(
                                        'fields',
                                        event.target.checked
                                            ? [...form.data.fields, field.id]
                                            : form.data.fields.filter(
                                                  (id) => id !== field.id,
                                              ),
                                    )
                                }
                            />
                            {field.label}
                        </label>
                    ))}
                </fieldset>
                {Object.entries(form.errors).map(([key, error]) => (
                    <p
                        key={key}
                        role="alert"
                        className="text-sm text-destructive"
                    >
                        {String(error)}
                    </p>
                ))}
                <div className="flex flex-wrap gap-2">
                    <Button disabled={form.processing} type="submit">
                        {saved ? 'Save widget' : 'Create widget'}
                    </Button>
                    {saved && (
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={() => {
                                if (
                                    window.confirm(
                                        'Delete this widget? Its public URL will stop working.',
                                    )
                                )
                                    router.delete(saved.deleteUrl);
                            }}
                        >
                            Delete widget
                        </Button>
                    )}
                </div>
            </form>
            <div className="min-w-0 space-y-4">
                <section className="rounded-xl border p-4">
                    <h2 className="font-semibold">Live preview</h2>
                    <p className="mb-3 text-sm text-muted-foreground">
                        Unsaved changes affect this preview only.
                    </p>
                    {preview && (
                        <iframe
                            title="Widget live preview"
                            src={preview}
                            className="h-[420px] w-full rounded-lg border"
                        />
                    )}
                </section>
                {saved && (
                    <section className="space-y-3 rounded-xl border p-4">
                        <h2 className="font-semibold">Embed code</h2>
                        <p className="text-sm text-muted-foreground">
                            Paste this script into the HTML of your website. The
                            saved configuration is loaded automatically.
                        </p>
                        <textarea
                            aria-label="Embed code"
                            readOnly
                            value={saved.code}
                            className="w-full rounded-md border bg-muted p-3 text-xs"
                            rows={4}
                        />
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                onClick={async () => {
                                    try {
                                        await navigator.clipboard.writeText(
                                            saved.code,
                                        );
                                        setCopied(true);
                                    } catch {
                                        setCopied(false);
                                    }
                                }}
                            >
                                {copied ? 'Copied' : 'Copy code'}
                            </Button>
                            <Button asChild variant="outline">
                                <a
                                    href={saved.publicUrl}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Open widget
                                </a>
                            </Button>
                        </div>
                    </section>
                )}
            </div>
        </div>
    );
}

export default function EmbedPage(props: Props) {
    const [selection, setSelection] = useState<number | null>(
        props.embeds[0]?.id ?? null,
    );
    const saved = props.embeds.find((item) => item.id === selection);
    return (
        <div className="flex flex-1 flex-col gap-6 p-4">
            <Head title="Embeds" />
            <Heading
                title="Embeddable widgets"
                description="Create and customise independent testimonial widgets."
            />
            <div className="flex flex-wrap items-center gap-2">
                {props.embeds.map((item) => (
                    <Button
                        key={item.id}
                        variant={saved?.id === item.id ? 'default' : 'outline'}
                        onClick={() => setSelection(item.id)}
                    >
                        {item.name}
                    </Button>
                ))}
                <Button
                    variant={!saved ? 'default' : 'outline'}
                    onClick={() => setSelection(null)}
                >
                    New widget
                </Button>
            </div>
            <Editor
                key={saved?.id ?? 'new'}
                saved={saved}
                fields={props.fields}
                defaults={props.defaults}
                storeUrl={props.storeUrl}
                previewUrl={props.previewUrl}
            />
        </div>
    );
}

EmbedPage.layout = ({ space }: Props) => ({
    breadcrumbs: [
        { title: space.title, href: dashboard(space.id) },
        { title: 'Embeds', href: embed(space.id) },
    ],
});
