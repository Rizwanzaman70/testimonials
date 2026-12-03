import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { dashboard, inbox } from '@/routes/spaces';
import { index, update } from '@/routes/spaces/wall-of-love';
import type { SpaceNavigationItem } from '@/types/spaces';

type Props = {
    space: SpaceNavigationItem;
    publicUrl: string;
    fields: { id: number; label: string; selected: boolean }[];
    selected: { name: string; text: string; public: boolean }[];
};

export default function WallOfLove({
    space,
    publicUrl,
    fields,
    selected,
}: Props) {
    const form = useForm({
        fields: fields
            .filter((field) => field.selected)
            .map((field) => field.id),
    });
    const [copied, setCopied] = useState(false);

    return (
        <div className="flex flex-1 flex-col gap-6 p-4">
            <Head title="Wall of Love" />
            <Heading
                title="Wall of Love"
                description="Curate and share your published testimonials."
            />
            <section className="rounded-xl border p-5">
                <h2 className="font-semibold">Public page</h2>
                <p className="mt-2 text-sm break-all text-muted-foreground">
                    {publicUrl}
                </p>
                <div className="mt-4 flex flex-wrap gap-2">
                    <Button asChild>
                        <a href={publicUrl} target="_blank" rel="noreferrer">
                            View public page
                        </a>
                    </Button>
                    <Button
                        variant="outline"
                        onClick={async () => {
                            try {
                                await navigator.clipboard.writeText(publicUrl);
                                setCopied(true);
                            } catch {
                                setCopied(false);
                            }
                        }}
                    >
                        {copied ? 'Copied' : 'Copy link'}
                    </Button>
                </div>
            </section>
            <form
                className="rounded-xl border p-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.patch(update.url(space.id), { preserveScroll: true });
                }}
            >
                <h2 className="font-semibold">Public fields</h2>
                <p className="mt-2 text-sm text-muted-foreground">
                    Name and testimonial are always shown. Only eligible fields
                    can be selected; settings are independent of embeds.
                </p>
                <div className="mt-4 grid gap-3 sm:grid-cols-2">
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
                </div>
                {fields.length === 0 && (
                    <p className="mt-4 text-sm text-muted-foreground">
                        Enable public field eligibility in Collection settings
                        first.
                    </p>
                )}
                {form.errors.fields && (
                    <p role="alert" className="mt-2 text-sm text-destructive">
                        {form.errors.fields}
                    </p>
                )}
                <Button
                    className="mt-4"
                    type="submit"
                    disabled={form.processing}
                >
                    Save fields
                </Button>
            </form>
            <section className="rounded-xl border p-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="font-semibold">
                        Selected testimonials ({selected.length})
                    </h2>
                    <Button asChild variant="outline">
                        <Link
                            href={inbox.url(space.id, {
                                query: { filter: 'wall-of-love' },
                            })}
                        >
                            Manage in Inbox
                        </Link>
                    </Button>
                </div>
                <div className="mt-4 grid gap-3 sm:grid-cols-2">
                    {selected.map((testimonial, i) => (
                        <article
                            key={i}
                            className="min-w-0 rounded-lg border p-4 break-words"
                        >
                            <p className="font-medium">{testimonial.name}</p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {testimonial.public
                                    ? 'Published'
                                    : 'Not publicly visible'}
                            </p>
                            <p className="mt-3 text-sm whitespace-pre-wrap">
                                {testimonial.text}
                            </p>
                        </article>
                    ))}
                </div>
                {!selected.length && (
                    <p className="mt-3 text-sm text-muted-foreground">
                        Select consenting testimonials in the Inbox to publish
                        them here.
                    </p>
                )}
            </section>
        </div>
    );
}

WallOfLove.layout = ({ space }: Props) => ({
    breadcrumbs: [
        { title: space.title, href: dashboard(space.id) },
        { title: 'Wall of Love', href: index(space.id) },
    ],
});
