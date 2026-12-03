import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import SpaceCard from '@/components/spaces/space-card';
import SpaceEmptyState from '@/components/spaces/space-empty-state';
import { Button } from '@/components/ui/button';
import { create, index } from '@/routes/spaces';
import type { SpacesPageProps } from '@/types/spaces';

export default function SpacesIndex({
    spaces,
    archivedCount,
}: SpacesPageProps) {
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
                            <SpaceCard key={space.id} space={space} />
                        ))}
                    </div>
                )}

                {archivedCount > 0 && (
                    <p className="text-sm text-muted-foreground">
                        {archivedCount === 1
                            ? 'You have 1 archived space.'
                            : `You have ${archivedCount} archived spaces.`}
                    </p>
                )}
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
