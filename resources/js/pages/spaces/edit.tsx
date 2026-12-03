import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import SpaceForm from '@/components/spaces/space-form';
import { dashboard, edit, update } from '@/routes/spaces';
import type { SpaceNavigationItem } from '@/types/spaces';

type Space = {
    id: number;
    title: string;
    subtitle: string | null;
    prompt: string | null;
    slug: string | null;
};

export default function SpacesEdit({ space }: { space: Space }) {
    return (
        <>
            <Head title="Edit Space" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <Heading
                    title="Edit Space"
                    description="Public pages where you collect testimonials."
                />

                <div className="max-w-2xl">
                    <SpaceForm
                        submitLabel="Save changes"
                        defaults={{
                            title: space.title,
                            subtitle: space.subtitle ?? '',
                            prompt: space.prompt ?? '',
                            slug: space.slug ?? '',
                        }}
                        {...update.form(space.id)}
                    />
                </div>
            </div>
        </>
    );
}

SpacesEdit.layout = ({
    space,
    switcherSpaces,
}: {
    space: Space;
    switcherSpaces: SpaceNavigationItem[];
}) => ({
    breadcrumbs: [
        {
            title: space.title,
            href: switcherSpaces.some((option) => option.id === space.id)
                ? dashboard(space.id)
                : edit(space.id),
        },
        { title: 'Space', href: edit(space.id) },
    ],
});
