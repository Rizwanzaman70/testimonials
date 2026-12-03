import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import { dashboard, embed, inbox } from '@/routes/spaces';
import type { SpaceNavigationItem } from '@/types/spaces';

const sectionRoutes = { Dashboard: dashboard, Inbox: inbox, Embed: embed };

type SpaceSectionProps = {
    space: SpaceNavigationItem;
    section: keyof typeof sectionRoutes;
};

export default function SpaceSection({ space, section }: SpaceSectionProps) {
    return (
        <div className="flex flex-1 flex-col gap-4 p-4">
            <Head title={`${section} · ${space.title}`} />
            <Heading
                title={section}
                description={
                    section === 'Dashboard'
                        ? "An overview of this Space's testimonials is coming soon."
                        : space.title
                }
            />
            {section !== 'Dashboard' && (
                <div className="rounded-xl border border-dashed p-6 text-sm text-muted-foreground">
                    {section} is coming soon.
                </div>
            )}
        </div>
    );
}

SpaceSection.layout = ({ space, section }: SpaceSectionProps) => ({
    breadcrumbs: [
        { title: space.title, href: dashboard(space.id) },
        { title: section, href: sectionRoutes[section](space.id) },
    ],
});
