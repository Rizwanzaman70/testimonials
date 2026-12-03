import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import {
    CartesianGrid,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { SpaceNavigationItem } from '@/types/spaces';

type Analytics = {
    url: string;
    range: string;
    start: string;
    end: string;
    timezone: string;
    granularity: string;
    total: number;
    unique: number;
    activeSpaces: number;
    heldSpaces: number;
    spaceTestimonials: number | null;
    plan: {
        name: string;
        free: boolean;
        maxSpaces: number;
        maxTestimonialsPerSpace: number;
    } | null;
    billingUrl: string | null;
    series: { date: string; count: number }[];
};

type Props = {
    space: SpaceNavigationItem | null;
    analytics: Analytics;
};

export default function Dashboard({ space, analytics }: Props) {
    const [range, setRange] = useState(analytics.range);
    const [start, setStart] = useState(analytics.start);
    const [end, setEnd] = useState(analytics.end);
    const [error, setError] = useState('');
    const cards = [
        { label: 'Testimonials', value: analytics.total },
        { label: 'Unique submitters', value: analytics.unique },
        { label: 'Active spaces', value: analytics.activeSpaces },
        { label: 'Current plan', value: analytics.plan?.name ?? 'Unavailable' },
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4">
            <Head title="Dashboard" />
            <Heading
                title="Dashboard"
                description="Account-wide testimonial analytics and plan usage."
            />
            <form
                className="flex flex-wrap items-end gap-3"
                onSubmit={(event) => {
                    event.preventDefault();
                    router.get(
                        analytics.url,
                        range === 'custom' ? { range, start, end } : { range },
                        {
                            preserveScroll: true,
                            onStart: () => setError(''),
                            onError: (errors) =>
                                setError(
                                    Object.values(errors).map(String).join(' '),
                                ),
                        },
                    );
                }}
            >
                <label className="flex flex-col gap-1 text-sm font-medium">
                    Date range
                    <select
                        className="h-9 rounded-md border bg-background px-3"
                        value={range}
                        onChange={(event) => setRange(event.target.value)}
                    >
                        <option value="7d">Last 7 days</option>
                        <option value="30d">Last 30 days</option>
                        <option value="90d">Last 90 days</option>
                        <option value="12m">Last 12 months</option>
                        <option value="all">All time</option>
                        <option value="custom">Custom range</option>
                    </select>
                </label>
                {range === 'custom' && (
                    <>
                        <label className="flex flex-col gap-1 text-sm font-medium">
                            From
                            <Input
                                type="date"
                                value={start}
                                max={end}
                                required
                                onChange={(event) =>
                                    setStart(event.target.value)
                                }
                            />
                        </label>
                        <label className="flex flex-col gap-1 text-sm font-medium">
                            To
                            <Input
                                type="date"
                                value={end}
                                min={start}
                                required
                                onChange={(event) => setEnd(event.target.value)}
                            />
                        </label>
                    </>
                )}
                <Button type="submit">Apply</Button>
            </form>
            {error && (
                <p role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
            <p className="text-sm text-muted-foreground">
                {analytics.start} to {analytics.end} · {analytics.timezone}
            </p>
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {cards.map((card) => (
                    <div key={card.label} className="rounded-xl border p-5">
                        <p className="text-sm text-muted-foreground">
                            {card.label}
                        </p>
                        <p className="mt-2 text-2xl font-semibold tabular-nums">
                            {card.value}
                        </p>
                    </div>
                ))}
            </div>
            <section className="min-w-0 rounded-xl border p-4">
                <h2 className="font-semibold">Testimonials collected</h2>
                <p className="mb-4 text-sm text-muted-foreground">
                    {analytics.granularity} totals across your spaces
                </p>
                <div className="h-64 w-full min-w-0">
                    <ResponsiveContainer width="100%" height="100%">
                        <LineChart data={analytics.series}>
                            <CartesianGrid
                                strokeDasharray="3 3"
                                vertical={false}
                            />
                            <XAxis
                                dataKey="date"
                                tick={{ fontSize: 11 }}
                                minTickGap={24}
                            />
                            <YAxis allowDecimals={false} width={42} />
                            <Tooltip />
                            <Line
                                type="monotone"
                                dataKey="count"
                                name="Testimonials"
                                stroke="var(--chart-1)"
                                strokeWidth={2}
                                dot={analytics.series.length <= 31}
                                isAnimationActive={false}
                            />
                        </LineChart>
                    </ResponsiveContainer>
                </div>
                {analytics.total === 0 && (
                    <p className="text-sm text-muted-foreground">
                        No testimonials in this date range.
                    </p>
                )}
                <details className="mt-4 text-sm">
                    <summary className="cursor-pointer">
                        View chart data
                    </summary>
                    <div className="mt-2 max-h-64 overflow-auto">
                        <table className="w-full text-left">
                            <thead>
                                <tr>
                                    <th scope="col">Period</th>
                                    <th scope="col">Count</th>
                                </tr>
                            </thead>
                            <tbody>
                                {analytics.series.map((point) => (
                                    <tr key={point.date}>
                                        <td>{point.date}</td>
                                        <td>{point.count}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>
            {analytics.plan && (
                <section className="rounded-xl border p-5">
                    <h2 className="font-semibold">Plan usage</h2>
                    <p className="mt-2 text-sm">
                        {analytics.heldSpaces} of {analytics.plan.maxSpaces}{' '}
                        spaces used (including archived spaces).
                    </p>
                    <progress
                        className="mt-2 w-full"
                        aria-label="Spaces used"
                        value={Math.min(
                            analytics.heldSpaces,
                            analytics.plan.maxSpaces,
                        )}
                        max={analytics.plan.maxSpaces}
                    />
                    {space && analytics.spaceTestimonials !== null && (
                        <p className="mt-3 text-sm">
                            {space.title}: {analytics.spaceTestimonials} of{' '}
                            {analytics.plan.maxTestimonialsPerSpace}{' '}
                            testimonials
                        </p>
                    )}
                    {analytics.plan.free && (
                        <div className="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-muted p-4">
                            <p className="text-sm">
                                Upgrade for more spaces and testimonials.
                            </p>
                            {analytics.billingUrl && (
                                <Button asChild>
                                    <Link href={analytics.billingUrl}>
                                        View billing
                                    </Link>
                                </Button>
                            )}
                        </div>
                    )}
                </section>
            )}
        </div>
    );
}

Dashboard.layout = ({ space, analytics }: Props) => ({
    breadcrumbs: [
        ...(space ? [{ title: space.title, href: analytics.url }] : []),
        { title: 'Dashboard', href: analytics.url },
    ],
});
