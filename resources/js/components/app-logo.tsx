import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo({ selectedSpace }: { selectedSpace?: string }) {
    const { name } = usePage().props;

    return (
        <>
            <div className="flex size-8 shrink-0 items-center justify-center rounded-md bg-primary text-primary-foreground">
                <AppLogoIcon className="size-5" />
            </div>
            <div className="grid min-w-0 flex-1 text-left text-sm leading-tight">
                <span className="truncate font-semibold">
                    {selectedSpace ?? name}
                </span>
                {selectedSpace && (
                    <span className="truncate text-xs text-muted-foreground">
                        {name}
                    </span>
                )}
            </div>
        </>
    );
}
