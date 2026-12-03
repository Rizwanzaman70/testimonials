import { Link, usePage } from '@inertiajs/react';
import {
    Check,
    ChevronsUpDown,
    Code2,
    CreditCard,
    Inbox,
    Heart,
    LayoutGrid,
    ListChecks,
    Settings2,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { overview } from '@/routes/analytics';
import { index as billing } from '@/routes/billing';
import { dashboard, edit, embed, inbox, index } from '@/routes/spaces';
import { edit as editCollectionSettings } from '@/routes/spaces/collection-settings';
import { index as wallOfLove } from '@/routes/spaces/wall-of-love';
import type { NavItem } from '@/types';
import type { SpaceNavigationItem } from '@/types/spaces';

export function AppSidebar() {
    const { space, switcherSpaces } = usePage<{ space?: SpaceNavigationItem }>()
        .props;
    const { isMobile, state } = useSidebar();
    const selectedSpace = space?.title ?? 'All Spaces';
    const items: NavItem[] = [
        { title: 'Account overview', href: overview(), icon: LayoutGrid },
        { title: 'Billing', href: billing(), icon: CreditCard },
    ];

    if (space && switcherSpaces.some((option) => option.id === space.id)) {
        items.push(
            { title: 'Dashboard', href: dashboard(space.id), icon: LayoutGrid },
            { title: 'Inbox', href: inbox(space.id), icon: Inbox },
            { title: 'Wall of Love', href: wallOfLove(space.id), icon: Heart },
            { title: 'Embed', href: embed(space.id), icon: Code2 },
        );
    }

    if (space) {
        items.push(
            {
                title: 'Collection settings',
                href: editCollectionSettings(space.id),
                icon: ListChecks,
            },
            { title: 'Space', href: edit(space.id), icon: Settings2 },
        );
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <SidebarMenuButton
                                    size="lg"
                                    aria-label={`Switch Space (${selectedSpace})`}
                                    tooltip={selectedSpace}
                                >
                                    <AppLogo selectedSpace={selectedSpace} />
                                    <ChevronsUpDown className="ml-auto group-data-[collapsible=icon]:hidden" />
                                </SidebarMenuButton>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                align="start"
                                side={
                                    !isMobile && state === 'collapsed'
                                        ? 'right'
                                        : 'bottom'
                                }
                                className="max-h-(--radix-dropdown-menu-content-available-height) min-w-48 overflow-y-auto"
                            >
                                <DropdownMenuItem asChild>
                                    <Link href={index()}>
                                        <span>All Spaces</span>
                                        {!space && (
                                            <Check className="ml-auto" />
                                        )}
                                    </Link>
                                </DropdownMenuItem>
                                {switcherSpaces.map((option) => (
                                    <DropdownMenuItem key={option.id} asChild>
                                        <Link href={dashboard(option.id)}>
                                            <span className="max-w-56 truncate">
                                                {option.title}
                                            </span>
                                            {space?.id === option.id && (
                                                <Check className="ml-auto" />
                                            )}
                                        </Link>
                                    </DropdownMenuItem>
                                ))}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {items.length > 0 && <NavMain items={items} />}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
