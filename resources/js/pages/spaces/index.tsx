import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import LifecycleControls from '@/components/spaces/lifecycle-controls';
import type { DeletionImpact } from '@/components/spaces/lifecycle-controls';
import SpaceCard from '@/components/spaces/space-card';
import SpaceEmptyState from '@/components/spaces/space-empty-state';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/spaces';
import type { SpacesPageProps } from '@/types/spaces';

export default function SpacesIndex({
    spaces,
    archivedCount,
    archived,
    deleted,
    activeImpacts,
    recoveryDays,
}: SpacesPageProps & {
    archived: { id: number; title: string; impact: DeletionImpact }[];
    deleted: {
        id: number;
        title: string;
        status: 'active' | 'archived';
        deletedAt: string;
        impact: DeletionImpact;
    }[];
    activeImpacts: Record<number, DeletionImpact>;
    recoveryDays: number;
}) {
    return (
        <>
            <Head title="Spaces" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Spaces"
                        description="Public pages where you collect testimonials."
                    />

                    <div className="flex shrink-0 items-center gap-2">
                        <Button asChild>
                            <Link href={create()}>
                                <Plus />
                                Create Space
                            </Link>
                        </Button>
                    </div>
                </div>

                {spaces.length === 0 ? (
                    <SpaceEmptyState />
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {spaces.map((space) => (
                            <SpaceCard
                                key={space.id}
                                space={space}
                                actions={
                                    <LifecycleControls
                                        id={space.id}
                                        title={space.title}
                                        state="active"
                                        impact={activeImpacts[space.id]}
                                        recoveryDays={recoveryDays}
                                    />
                                }
                            />
                        ))}
                    </div>
                )}

                {archivedCount > 0 && (
                    <section className="space-y-3 rounded-xl border p-4">
                        <h2 className="font-semibold">
                            Archived Spaces ({archivedCount})
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Archived Spaces retain their data and count toward
                            your plan limit. Public pages are disabled.
                        </p>
                        {archived.map((space) => (
                            <div
                                key={space.id}
                                className="flex flex-wrap items-center gap-2 border-t pt-3"
                            >
                                <span className="mr-auto font-medium">
                                    {space.title}
                                </span>
                                <LifecycleControls
                                    id={space.id}
                                    title={space.title}
                                    state="archived"
                                    impact={space.impact}
                                    recoveryDays={recoveryDays}
                                />
                            </div>
                        ))}
                    </section>
                )}
                <section className="space-y-3 rounded-xl border p-4">
                    <h2 className="font-semibold">
                        Deleted Spaces ({deleted.length})
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Recover deleted Spaces within {recoveryDays} days,
                        subject to your current plan limits. Expired records are
                        automatically purged.
                    </p>
                    {deleted.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No recoverable Spaces.
                        </p>
                    )}
                    {deleted.map((space) => (
                        <div
                            key={space.id}
                            className="flex flex-wrap items-center gap-2 border-t pt-3"
                        >
                            <div className="mr-auto">
                                <p className="font-medium">{space.title}</p>
                                <p className="text-xs text-muted-foreground">
                                    Previously {space.status} · Deleted{' '}
                                    {new Date(
                                        space.deletedAt,
                                    ).toLocaleDateString()}
                                </p>
                            </div>
                            <LifecycleControls
                                id={space.id}
                                title={space.title}
                                state="deleted"
                                impact={space.impact}
                                recoveryDays={recoveryDays}
                            />
                        </div>
                    ))}
                </section>
            </div>
        </>
    );
}

SpacesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Spaces',
            href: index(),
        },
    ],
};
