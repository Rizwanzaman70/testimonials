import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { create } from '@/routes/spaces';

export default function SpaceEmptyState() {
    return (
        <div className="flex flex-col items-center justify-center gap-4 rounded-xl border border-dashed border-border px-6 py-16 text-center">
            <div className="space-y-1">
                <h2 className="text-lg font-semibold tracking-tight">
                    No Spaces yet
                </h2>

                <p className="text-sm text-muted-foreground">
                    Create your first Space to start collecting testimonials
                    from your customers.
                </p>
            </div>

            <Button asChild>
                <Link href={create()}>
                    <Plus />
                    Create Space
                </Link>
            </Button>
        </div>
    );
}
