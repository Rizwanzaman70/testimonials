import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { ExternalLink, Pencil } from 'lucide-react';
import PublicUrlField from '@/components/spaces/public-url-field';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { edit } from '@/routes/spaces';
import { show } from '@/routes/collection';
import type { SpaceSummary } from '@/types/spaces';

export default function SpaceCard({
    space,
    actions,
}: {
    space: SpaceSummary;
    actions?: ReactNode;
}) {
    return (
        <Card className="flex flex-col">
            <CardHeader>
                <CardTitle className="text-lg">{space.title}</CardTitle>

                {space.subtitle && (
                    <CardDescription>{space.subtitle}</CardDescription>
                )}
            </CardHeader>

            <CardContent className="flex flex-1 flex-col gap-4">
                <PublicUrlField url={space.public_url} />

                <div className="mt-auto flex flex-wrap items-center gap-2">
                    <Button asChild variant="outline" size="sm">
                        <Link href={edit(space.id)}>
                            <Pencil />
                            Edit
                        </Link>
                    </Button>

                    {space.can_visit && space.slug && (
                        <Button asChild variant="outline" size="sm">
                            <Link href={show(space.slug)}>
                                <ExternalLink />
                                Visit
                            </Link>
                        </Button>
                    )}
                    {actions}
                </div>
            </CardContent>
        </Card>
    );
}
