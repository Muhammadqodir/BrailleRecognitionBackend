import { Link, usePage } from '@inertiajs/react';
import { CreditCard, Database, LayoutGrid, Mail, Newspaper, ScanText, SquareDashedMousePointer, Users } from 'lucide-react';
import * as React from 'react';

import { Logo } from '@/components/logo';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarSeparator,
} from '@/components/ui/sidebar';
import type { SharedProps } from '@/types';

export function AppSidebar({ ...props }: React.ComponentProps<typeof Sidebar>) {
    const { url, props: pageProps } = usePage<SharedProps>();
    const { routes, newMessages } = pageProps;
    const isActive = (href: string) => url.split('?')[0] === new URL(href).pathname;

    const navItems = [
        {
            title: 'Dashboard',
            href: routes.dashboard,
            icon: LayoutGrid,
        },
        {
            title: 'Users',
            href: routes.users,
            icon: Users,
        },
        {
            title: 'Translations',
            href: routes.translations,
            icon: ScanText,
        },
        {
            title: 'Subscriptions',
            href: routes.subscriptions,
            icon: CreditCard,
        },
        {
            title: 'Labeling',
            href: routes.labeling,
            icon: SquareDashedMousePointer,
        },
        {
            title: 'Dataset',
            href: routes.dataset,
            icon: Database,
        },
    ];

    // The public website: home page stories and contact page messages.
    const siteItems = [
        { title: 'Stories', href: routes.stories, icon: Newspaper, badge: 0 },
        { title: 'Messages', href: routes.messages, icon: Mail, badge: newMessages },
    ];

    return (
        <Sidebar collapsible="icon" {...props}>
            <SidebarHeader className="h-14 justify-center p-0">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild className="h-14">
                            <Link href={routes.dashboard}>
                                <Logo className="size-8" />
                                <div className="grid flex-1 text-left text-sm leading-tight">
                                    <span className="truncate font-semibold">Braille Recognition</span>
                                    <span className="truncate text-xs text-muted-foreground">Admin dashboard</span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarSeparator className="mx-0" />
            <SidebarContent>
                <SidebarGroup>
                    <SidebarGroupContent>
                        <SidebarMenu>
                            {navItems.map((item) => (
                                <SidebarMenuItem key={item.href}>
                                    <SidebarMenuButton asChild isActive={isActive(item.href)} tooltip={item.title}>
                                        <Link href={item.href}>
                                            <item.icon />
                                            <span>{item.title}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            ))}
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
                <SidebarGroup>
                    <SidebarGroupLabel>Website</SidebarGroupLabel>
                    <SidebarGroupContent>
                        <SidebarMenu>
                            {siteItems.map((item) => (
                                <SidebarMenuItem key={item.href}>
                                    <SidebarMenuButton asChild isActive={isActive(item.href)} tooltip={item.title}>
                                        <Link href={item.href}>
                                            <item.icon />
                                            <span>{item.title}</span>
                                        </Link>
                                    </SidebarMenuButton>
                                    {item.badge > 0 && <SidebarMenuBadge>{item.badge}</SidebarMenuBadge>}
                                </SidebarMenuItem>
                            ))}
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
            </SidebarContent>
            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
