import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import SpaceForm from '@/components/spaces/space-form';
import { store } from '@/routes/spaces';

export default function SpacesCreate() {
    return (
        <>
            <Head title="Create Space" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <Heading
                    title="Create Space"
                    description="Public pages where you collect testimonials."
                />

                <div className="max-w-2xl">
                    <SpaceForm submitLabel="Create Space" {...store.form()} />
                </div>
            </div>
        </>
    );
}

SpacesCreate.layout = {
    breadcrumbs: [
        {
            title: 'Spaces',
            href: '/spaces',
        },
    ],
};
