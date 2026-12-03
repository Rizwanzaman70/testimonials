import { Link } from '@inertiajs/react';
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
import type { SpaceSummary } from '@/types/spaces';

export default function SpaceCard({ space }: { space: SpaceSummary }) {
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

                    <Button
                        variant="outline"
                        size="sm"
                        disabled={!space.can_visit}
                        title={
                            space.can_visit
                                ? 'Open the collection page'
                                : 'The collection page is not yet available'
                        }
                    >
                        <ExternalLink />
                        Visit
                    </Button>

                    {!space.can_visit && (
                        <p className="text-xs text-muted-foreground">
                            The collection page is not yet available.
                        </p>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
