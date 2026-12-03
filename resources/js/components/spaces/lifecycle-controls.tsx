import { router } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { lifecycle } from '@/routes/spaces';

export type DeletionImpact = {
    testimonials: number;
    answers: number;
    embeds: number;
    fields: number;
    assets: number;
};

export default function LifecycleControls({
    id,
    title,
    state,
    impact,
    recoveryDays,
}: {
    id: number;
    title: string;
    state: 'active' | 'archived' | 'deleted';
    impact?: DeletionImpact;
    recoveryDays: number;
}) {
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);

    const change = (operation: string) => {
        if (operation === 'purge' && !impact) return;
        const counts = impact
            ? `${impact.testimonials} testimonials, ${impact.answers} answers, ${impact.embeds} widgets, ${impact.fields} field definitions and ${impact.assets} private assets`
            : 'All associated records';
        const messages: Record<string, string> = {
            archive: `Archive "${title}"? Public pages and widgets will become unavailable. Data and quota usage remain.`,
            delete: `Move "${title}" to Deleted? ${counts} will become unavailable. Recovery is possible for ${recoveryDays} days.`,
            purge: `Permanently delete "${title}" and ${counts}? This cannot be undone.`,
        };
        if (messages[operation] && !window.confirm(messages[operation])) return;
        setError('');
        setBusy(true);
        router.patch(
            lifecycle.url(id),
            {
                operation,
                ...(operation === 'purge' ? { confirmed: true, impact } : {}),
            },
            {
                preserveScroll: true,
                onError: (errors) =>
                    setError(
                        String(
                            errors.operation ??
                                Object.values(errors)[0] ??
                                'The operation could not be completed.',
                        ),
                    ),
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <>
            {state === 'deleted' ? (
                <>
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={busy}
                        onClick={() => change('restore')}
                    >
                        Restore
                    </Button>
                    <Button
                        size="sm"
                        variant="destructive"
                        disabled={busy || !impact}
                        onClick={() => change('purge')}
                    >
                        Delete permanently
                    </Button>
                </>
            ) : (
                <>
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={busy}
                        onClick={() =>
                            change(state === 'active' ? 'archive' : 'unarchive')
                        }
                    >
                        {state === 'active' ? 'Archive' : 'Unarchive'}
                    </Button>
                    <Button
                        size="sm"
                        variant="ghost"
                        disabled={busy}
                        onClick={() => change('delete')}
                    >
                        Delete
                    </Button>
                </>
            )}
            {error && (
                <p role="alert" className="w-full text-sm text-destructive">
                    {error}
                </p>
            )}
        </>
    );
}
