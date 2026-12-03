import { Head, Link, router, useForm } from '@inertiajs/react';
import { useId, useState } from 'react';
import Heading from '@/components/heading';
import type { DeletionImpact } from '@/components/spaces/lifecycle-controls';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard, inbox } from '@/routes/spaces';
import { update } from '@/routes/spaces/inbox';
import type { SpaceNavigationItem } from '@/types/spaces';

const filters = [
    ['all', 'All'],
    ['visible', 'Visible'],
    ['hidden', 'Hidden'],
    ['favourites', 'Favourites'],
    ['wall-of-love', 'Wall of Love'],
    ['deleted', 'Deleted'],
] as const;

type Filter = (typeof filters)[number][0];

type Testimonial = {
    id: number;
    name: string;
    email: string;
    text: string;
    rating: number | null;
    is_favourite: boolean;
    is_wall_of_love: boolean;
    is_hidden: boolean;
    created_at: string | null;
    updated_at: string | null;
    deleted_at: string | null;
    purgeImpact: DeletionImpact | null;
    consented_at: string | null;
    consent_withdrawn_at: string | null;
    answers: {
        id: number;
        label: string | null;
        text: string | null;
        image_url: string | null;
    }[];
};

type InboxProps = {
    space: SpaceNavigationItem;
    filter: Filter;
    search: string;
    testimonials: {
        data: Testimonial[];
        current_page: number;
        last_page: number;
        total: number;
    };
};

const dateFormatter = new Intl.DateTimeFormat('en', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'UTC',
});

function DateValue({ date }: { date: string }) {
    return (
        <time dateTime={date}>{dateFormatter.format(new Date(date))} UTC</time>
    );
}

function EditTestimonial({
    spaceId,
    item,
}: {
    spaceId: number;
    item: Testimonial;
}) {
    const [open, setOpen] = useState(false);
    const fieldId = useId();
    const form = useForm({
        operation: 'edit',
        name: item.name,
        email: item.email,
        text: item.text,
    });

    return (
        <Dialog
            open={open}
            onOpenChange={(nextOpen) => {
                if (nextOpen) {
                    form.setData({
                        operation: 'edit',
                        name: item.name,
                        email: item.email,
                        text: item.text,
                    });
                    form.clearErrors();
                }
                setOpen(nextOpen);
            }}
        >
            <DialogTrigger asChild>
                <Button size="sm" variant="outline">
                    Edit
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[85dvh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Edit testimonial</DialogTitle>
                    <DialogDescription>
                        Update the respondent details and testimonial text.
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.submit(update([spaceId, item.id]), {
                            preserveScroll: true,
                            onSuccess: () => setOpen(false),
                        });
                    }}
                >
                    <div className="grid gap-2">
                        <Label htmlFor={fieldId + '-name'}>Name</Label>
                        <Input
                            id={fieldId + '-name'}
                            required
                            maxLength={160}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                        />
                        <InputError role="alert" message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor={fieldId + '-email'}>Email</Label>
                        <Input
                            id={fieldId + '-email'}
                            required
                            type="email"
                            maxLength={255}
                            value={form.data.email}
                            onChange={(event) =>
                                form.setData('email', event.target.value)
                            }
                        />
                        <InputError role="alert" message={form.errors.email} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor={fieldId + '-text'}>Testimonial</Label>
                        <Textarea
                            id={fieldId + '-text'}
                            required
                            rows={5}
                            value={form.data.text}
                            onChange={(event) =>
                                form.setData('text', event.target.value)
                            }
                        />
                        <InputError role="alert" message={form.errors.text} />
                    </div>
                    <InputError role="alert" message={form.errors.operation} />
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Cancel
                        </Button>
                        <Button disabled={form.processing}>Save changes</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function TestimonialCard({
    spaceId,
    item,
}: {
    spaceId: number;
    item: Testimonial;
}) {
    const [confirmation, setConfirmation] = useState<
        'delete' | 'withdraw' | 'purge' | null
    >(null);
    const form = useForm<{
        operation: string;
        enabled?: boolean;
        confirmed?: boolean;
        impact?: DeletionImpact;
    }>({
        operation: '',
    });
    const canSelect = Boolean(item.consented_at && !item.consent_withdrawn_at);

    function manage(operation: string, enabled?: boolean) {
        form.clearErrors();
        form.transform(() =>
            operation === 'purge' && item.purgeImpact
                ? { operation, confirmed: true, impact: item.purgeImpact }
                : enabled === undefined
                  ? { operation }
                  : { operation, enabled },
        );
        form.submit(update([spaceId, item.id]), {
            preserveScroll: true,
            onSuccess: () => setConfirmation(null),
        });
    }

    return (
        <article className="grid min-w-0 gap-4 rounded-xl border bg-card p-4 text-card-foreground sm:p-5">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                    <h2 className="font-semibold wrap-anywhere">{item.name}</h2>
                    <p className="text-sm wrap-anywhere text-muted-foreground">
                        {item.email}
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Badge variant="secondary">
                        {item.is_hidden ? 'Hidden' : 'Visible'}
                    </Badge>
                    {item.is_favourite && (
                        <Badge variant="outline">Favourite</Badge>
                    )}
                    {item.is_wall_of_love && (
                        <Badge variant="outline">Wall of Love</Badge>
                    )}
                    {item.rating !== null && (
                        <Badge variant="outline">{item.rating}/5</Badge>
                    )}
                </div>
            </div>

            <p className="text-sm leading-relaxed wrap-anywhere whitespace-pre-wrap">
                {item.text}
            </p>

            {item.answers.length > 0 && (
                <dl className="grid gap-3 border-t pt-4 text-sm sm:grid-cols-2">
                    {item.answers.map((answer) => (
                        <div key={answer.id} className="min-w-0">
                            <dt className="font-medium wrap-anywhere">
                                {answer.label ?? 'Respondent field'}
                            </dt>
                            <dd className="wrap-anywhere whitespace-pre-wrap text-muted-foreground">
                                {answer.image_url ? (
                                    <img
                                        className="mt-1 size-16 rounded-md object-cover"
                                        src={answer.image_url}
                                        alt={answer.label ?? 'Respondent photo'}
                                        loading="lazy"
                                    />
                                ) : (
                                    answer.text
                                )}
                            </dd>
                        </div>
                    ))}
                </dl>
            )}

            <div className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                {item.created_at && (
                    <span>
                        Submitted <DateValue date={item.created_at} />
                    </span>
                )}
                {item.updated_at && item.updated_at !== item.created_at && (
                    <span>
                        Updated <DateValue date={item.updated_at} />
                    </span>
                )}
                {item.deleted_at && (
                    <span>
                        Deleted <DateValue date={item.deleted_at} />
                    </span>
                )}
                <span>
                    {item.consent_withdrawn_at ? (
                        <>
                            Consent withdrawn{' '}
                            <DateValue date={item.consent_withdrawn_at} />
                        </>
                    ) : item.consented_at ? (
                        <>
                            Consent granted{' '}
                            <DateValue date={item.consented_at} />
                        </>
                    ) : (
                        'Public consent withheld'
                    )}
                </span>
            </div>

            <div className="flex flex-wrap gap-2 border-t pt-4">
                {item.deleted_at ? (
                    <>
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={form.processing}
                            onClick={() => manage('restore')}
                        >
                            Restore
                        </Button>
                        <Button
                            size="sm"
                            variant="destructive"
                            disabled={form.processing || !item.purgeImpact}
                            onClick={() => setConfirmation('purge')}
                        >
                            Delete permanently
                        </Button>
                    </>
                ) : (
                    <>
                        <EditTestimonial spaceId={spaceId} item={item} />
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={form.processing}
                            onClick={() =>
                                manage('favourite', !item.is_favourite)
                            }
                        >
                            {item.is_favourite ? 'Unfavourite' : 'Favourite'}
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={
                                form.processing ||
                                (!canSelect && !item.is_wall_of_love)
                            }
                            onClick={() =>
                                manage('wall-of-love', !item.is_wall_of_love)
                            }
                        >
                            {item.is_wall_of_love
                                ? 'Remove from Wall of Love'
                                : 'Add to Wall of Love'}
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            disabled={form.processing}
                            onClick={() => manage('hide', !item.is_hidden)}
                        >
                            {item.is_hidden ? 'Show' : 'Hide'}
                        </Button>
                        <Button
                            size="sm"
                            variant="ghost"
                            disabled={form.processing}
                            onClick={() => setConfirmation('delete')}
                        >
                            Delete
                        </Button>
                    </>
                )}
                {canSelect && (
                    <Button
                        size="sm"
                        variant="ghost"
                        disabled={form.processing}
                        onClick={() => setConfirmation('withdraw')}
                    >
                        Withdraw consent
                    </Button>
                )}
            </div>
            {!confirmation && (
                <InputError role="alert" message={form.errors.operation} />
            )}

            <Dialog
                open={confirmation !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setConfirmation(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {confirmation === 'delete'
                                ? 'Delete testimonial?'
                                : confirmation === 'purge'
                                  ? 'Permanently delete testimonial?'
                                  : 'Withdraw public consent?'}
                        </DialogTitle>
                        <DialogDescription>
                            {confirmation === 'delete'
                                ? 'This moves the testimonial to Deleted, where you can restore it during the recovery period.'
                                : confirmation === 'purge'
                                  ? `Permanently remove 1 testimonial, ${item.purgeImpact?.answers ?? 0} answers and ${item.purgeImpact?.assets ?? 0} private assets. This cannot be undone.`
                                  : 'This removes public permission for this testimonial and keeps the original consent record.'}
                        </DialogDescription>
                    </DialogHeader>
                    <InputError role="alert" message={form.errors.operation} />
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setConfirmation(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="destructive"
                            disabled={form.processing || !confirmation}
                            onClick={() => {
                                if (confirmation) {
                                    manage(confirmation);
                                }
                            }}
                        >
                            {confirmation === 'delete'
                                ? 'Delete testimonial'
                                : confirmation === 'purge'
                                  ? 'Delete permanently'
                                  : 'Withdraw consent'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </article>
    );
}

export default function Inbox({
    space,
    filter,
    search,
    testimonials,
}: InboxProps) {
    const [searchInput, setSearchInput] = useState(search);
    const pageUrl = (nextFilter: Filter, page = 1, term = search) =>
        inbox(space.id, {
            query: {
                filter: nextFilter,
                search: term || undefined,
                page: page === 1 ? undefined : page,
            },
        });

    return (
        <div className="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 sm:p-6">
            <Head title={'Inbox · ' + space.title} />
            <Heading title="Inbox" description={space.title} />
            <form
                className="flex flex-wrap items-center gap-2"
                onSubmit={(event) => {
                    event.preventDefault();
                    router.visit(pageUrl(filter, 1, searchInput.trim()));
                }}
            >
                <Label htmlFor="inbox-search" className="sr-only">
                    Search testimonials
                </Label>
                <Input
                    id="inbox-search"
                    type="search"
                    className="min-w-0 flex-1 sm:max-w-md"
                    maxLength={255}
                    value={searchInput}
                    placeholder="Search by name, email or text"
                    onChange={(event) => setSearchInput(event.target.value)}
                />
                <Button>Search</Button>
                {search && (
                    <Button variant="ghost" asChild>
                        <Link href={pageUrl(filter, 1, '')}>Clear</Link>
                    </Button>
                )}
            </form>

            <nav
                aria-label="Filter testimonials"
                className="flex flex-wrap gap-2"
            >
                {filters.map(([value, label]) => (
                    <Button
                        key={value}
                        size="sm"
                        variant={filter === value ? 'secondary' : 'ghost'}
                        asChild
                    >
                        <Link
                            href={pageUrl(value)}
                            aria-current={filter === value ? 'page' : undefined}
                        >
                            {label}
                        </Link>
                    </Button>
                ))}
            </nav>

            {testimonials.data.length ? (
                <div className="grid gap-3">
                    {testimonials.data.map((item) => (
                        <TestimonialCard
                            key={item.id}
                            spaceId={space.id}
                            item={item}
                        />
                    ))}
                </div>
            ) : (
                <div className="rounded-xl border border-dashed p-8 text-center">
                    <h2 className="font-medium">
                        {search
                            ? 'No matching testimonials'
                            : filter === 'deleted'
                              ? 'No recoverable testimonials'
                              : filter === 'all'
                                ? 'No testimonials yet'
                                : 'No testimonials in this view'}
                    </h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        {search
                            ? 'Try a different search or clear the current search.'
                            : filter === 'all'
                              ? 'New submissions will appear here.'
                              : filter === 'deleted'
                                ? 'Recently deleted testimonials will appear here during their recovery period.'
                                : 'Choose another filter to see more testimonials.'}
                    </p>
                </div>
            )}

            {testimonials.last_page > 1 && (
                <nav
                    aria-label="Inbox pagination"
                    className="flex flex-wrap items-center justify-between gap-2"
                >
                    <span className="text-sm text-muted-foreground">
                        Page {testimonials.current_page} of{' '}
                        {testimonials.last_page} · {testimonials.total}{' '}
                        testimonials
                    </span>
                    <div className="flex gap-2">
                        {testimonials.current_page > 1 && (
                            <Button size="sm" variant="outline" asChild>
                                <Link
                                    href={pageUrl(
                                        filter,
                                        testimonials.current_page - 1,
                                    )}
                                >
                                    Previous
                                </Link>
                            </Button>
                        )}
                        {testimonials.current_page < testimonials.last_page && (
                            <Button size="sm" variant="outline" asChild>
                                <Link
                                    href={pageUrl(
                                        filter,
                                        testimonials.current_page + 1,
                                    )}
                                >
                                    Next
                                </Link>
                            </Button>
                        )}
                    </div>
                </nav>
            )}
        </div>
    );
}

Inbox.layout = ({ space }: InboxProps) => ({
    breadcrumbs: [
        { title: space.title, href: dashboard(space.id) },
        { title: 'Inbox', href: inbox(space.id) },
    ],
});
