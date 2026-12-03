import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { checkout, index, portal } from '@/routes/billing';

type Plan = {
    slug: string;
    name: string;
    priceAmount: number;
    currency: string;
    interval: string;
    maxSpaces: number;
    maxTestimonials: number;
};

type Props = {
    currentPlan: string;
    plans: Plan[];
    subscription: {
        status: string;
        periodEnd: string | null;
        endsAt: string | null;
    } | null;
    usage: {
        spaces: number;
        maxSpaces: number;
        maxTestimonials: number;
        perSpace: { id: number; title: string; count: number }[];
    };
    checkoutEnabled: boolean;
    portalEnabled: boolean;
    checkoutResult: 'returned' | 'cancelled' | null;
};

function price(plan: Plan): string {
    const format = new Intl.NumberFormat('en', {
        style: 'currency',
        currency: plan.currency.toUpperCase(),
    });
    return format.format(
        plan.priceAmount /
            10 ** (format.resolvedOptions().maximumFractionDigits ?? 2),
    );
}

function date(value: string): string {
    return new Date(value).toLocaleDateString();
}

export default function Billing({
    currentPlan,
    plans,
    subscription,
    usage,
    checkoutEnabled,
    portalEnabled,
    checkoutResult,
}: Props) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const submit = (url: string) => {
        setBusy(true);
        setError('');
        router.post(
            url,
            {},
            {
                onError: (errors) =>
                    setError(
                        String(
                            errors.billing ??
                                Object.values(errors)[0] ??
                                'Billing is unavailable.',
                        ),
                    ),
                onFinish: () => setBusy(false),
            },
        );
    };

    const subscriptionOpen =
        subscription !== null &&
        !['canceled', 'incomplete_expired'].includes(subscription.status);
    return (
        <>
            <Head title="Billing" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="Billing"
                    description="Manage your plan, subscription and usage."
                />
                <div className="rounded-xl border p-4 text-sm">
                    <p className="font-medium">Stripe test mode</p>
                    <p className="text-muted-foreground">
                        Payments are simulated. No real charges will be made.
                    </p>
                    {!checkoutEnabled && (
                        <p className="mt-2 text-muted-foreground">
                            Test Checkout is disabled until a matching Stripe
                            Price and sandbox credentials are configured.
                        </p>
                    )}
                </div>
                {checkoutResult === 'returned' && (
                    <div
                        role="status"
                        className="rounded-xl border p-4 text-sm"
                    >
                        <p className="font-medium">
                            {currentPlan === 'pro'
                                ? 'Your Pro subscription is confirmed.'
                                : 'Returned from Checkout. Your subscription may still be processing.'}
                        </p>
                        <p>
                            Access changes only after Stripe confirms the
                            subscription. Refresh to check the status.
                        </p>
                        <Button
                            variant="outline"
                            size="sm"
                            className="mt-2"
                            onClick={() => router.reload()}
                        >
                            Refresh status
                        </Button>
                    </div>
                )}
                {checkoutResult === 'cancelled' && (
                    <p role="status" className="rounded-xl border p-4 text-sm">
                        Checkout was cancelled. Your existing plan is unchanged.
                    </p>
                )}
                {error && (
                    <p role="alert" className="text-sm text-destructive">
                        {error}
                    </p>
                )}
                <section className="grid gap-3 rounded-xl border p-4">
                    <h2 className="font-semibold">Current subscription</h2>
                    <div className="flex flex-wrap gap-2">
                        <Badge>
                            {plans.find((plan) => plan.slug === currentPlan)
                                ?.name ?? currentPlan}
                        </Badge>
                        <Badge variant="outline">
                            {subscription?.status.replaceAll('_', ' ') ??
                                'No subscription'}
                        </Badge>
                    </div>
                    {subscription?.periodEnd && (
                        <p className="text-sm">
                            Billing period ends: {date(subscription.periodEnd)}
                        </p>
                    )}
                    {subscription?.endsAt && (
                        <p className="text-sm">
                            Subscription ends: {date(subscription.endsAt)}
                        </p>
                    )}
                    {subscription &&
                        ['past_due', 'unpaid', 'incomplete', 'paused'].includes(
                            subscription.status,
                        ) && (
                            <p className="text-sm text-destructive">
                                Paid access is not currently available. Update
                                your payment details through Stripe. Existing
                                data remains safe.
                            </p>
                        )}
                    {portalEnabled && (
                        <Button
                            variant="outline"
                            className="w-fit"
                            disabled={busy}
                            onClick={() => submit(portal.url())}
                        >
                            Manage subscription
                        </Button>
                    )}
                </section>
                <section className="grid gap-4 md:grid-cols-2">
                    {plans.map((plan) => (
                        <article
                            key={plan.slug}
                            className="grid gap-4 rounded-xl border bg-card p-5"
                        >
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-lg font-semibold">
                                    {plan.name}
                                </h2>
                                {currentPlan === plan.slug && (
                                    <Badge variant="secondary">
                                        Current plan
                                    </Badge>
                                )}
                            </div>
                            <p className="text-3xl font-semibold">
                                {price(plan)}{' '}
                                <span className="text-sm font-normal text-muted-foreground">
                                    / {plan.interval}
                                </span>
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {plan.currency.toUpperCase()} · Development
                                pricing
                            </p>
                            <div className="space-y-2 text-sm">
                                <p>{plan.maxSpaces} Spaces</p>
                                <p>
                                    {plan.maxTestimonials.toLocaleString()}{' '}
                                    testimonials per Space
                                </p>
                                <p>
                                    Collection forms, Wall of Love and
                                    embeddable widgets
                                </p>
                            </div>
                            {plan.slug === 'pro' && currentPlan !== 'pro' && (
                                <Button
                                    disabled={
                                        busy ||
                                        !checkoutEnabled ||
                                        subscriptionOpen
                                    }
                                    onClick={() => submit(checkout.url())}
                                >
                                    Upgrade to Pro (test)
                                </Button>
                            )}
                        </article>
                    ))}
                </section>
                <section className="grid gap-3 rounded-xl border p-4">
                    <h2 className="font-semibold">Plan usage</h2>
                    <p className="text-sm">
                        {usage.spaces} / {usage.maxSpaces} Spaces (including
                        archived)
                    </p>
                    <progress
                        aria-label="Space usage"
                        value={Math.min(usage.spaces, usage.maxSpaces)}
                        max={usage.maxSpaces}
                        className="h-2 w-full"
                    />
                    {usage.spaces > usage.maxSpaces && (
                        <p className="text-sm text-destructive">
                            Above the current Space limit. Existing data is
                            retained; new Space creation is blocked.
                        </p>
                    )}
                    {usage.perSpace.map((space) => (
                        <div
                            key={space.id}
                            className="grid gap-2 border-t pt-3 text-sm"
                        >
                            <p className="flex justify-between gap-2">
                                <span>{space.title}</span>
                                <span>
                                    {space.count} / {usage.maxTestimonials}
                                </span>
                            </p>
                            <progress
                                aria-label={space.title + ' testimonial usage'}
                                value={Math.min(
                                    space.count,
                                    usage.maxTestimonials,
                                )}
                                max={usage.maxTestimonials}
                                className="h-2 w-full"
                            />
                            {space.count > usage.maxTestimonials && (
                                <p className="text-destructive">
                                    Above limit — new submissions are blocked.
                                </p>
                            )}
                        </div>
                    ))}
                    <p className="text-xs text-muted-foreground">
                        Deleted records do not count. Downgrading does not
                        delete your data.
                    </p>
                </section>
            </div>
        </>
    );
}

Billing.layout = { breadcrumbs: [{ title: 'Billing', href: index() }] };
