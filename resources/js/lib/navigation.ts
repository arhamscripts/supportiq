import type { Role } from '@/types';
import {
    Activity,
    BarChart3,
    BookOpen,
    Bot,
    FolderTree,
    Inbox,
    LayoutDashboard,
    LifeBuoy,
    ListTodo,
    type LucideIcon,
    PlusCircle,
    Users,
} from 'lucide-react';

export interface NavItem {
    title: string;
    /** Ziggy route name. Items whose route is not registered yet are hidden. */
    route: string;
    icon: LucideIcon;
    roles: Role[];
}

export interface NavGroup {
    label: string;
    items: NavItem[];
}

/**
 * Sidebar and command-palette menu, by role (PRD §10).
 * The server enforces access with `role` middleware and Policies; this
 * list only decides which links to show.
 */
const groups: NavGroup[] = [
    {
        label: 'Support',
        items: [
            {
                title: 'Dashboard',
                route: 'dashboard',
                icon: LayoutDashboard,
                roles: ['customer'],
            },
            {
                title: 'My tickets',
                route: 'tickets.index',
                icon: Inbox,
                roles: ['customer'],
            },
            {
                title: 'New ticket',
                route: 'tickets.create',
                icon: PlusCircle,
                roles: ['customer'],
            },
            {
                title: 'Help centre',
                route: 'help.index',
                icon: LifeBuoy,
                roles: ['customer'],
            },
        ],
    },
    {
        label: 'Helpdesk',
        items: [
            {
                title: 'Agent dashboard',
                route: 'agent.dashboard',
                icon: LayoutDashboard,
                roles: ['agent'],
            },
            {
                title: 'Ticket queue',
                route: 'agent.tickets.index',
                icon: ListTodo,
                roles: ['agent', 'admin'],
            },
            {
                title: 'Knowledge base',
                route: 'kb.index',
                icon: BookOpen,
                roles: ['agent', 'admin'],
            },
        ],
    },
    {
        label: 'Administration',
        items: [
            {
                title: 'Analytics',
                route: 'admin.analytics',
                icon: BarChart3,
                roles: ['admin'],
            },
            {
                title: 'Users',
                route: 'admin.users.index',
                icon: Users,
                roles: ['admin'],
            },
            {
                title: 'Categories',
                route: 'admin.categories.index',
                icon: FolderTree,
                roles: ['admin'],
            },
            {
                title: 'AI usage log',
                route: 'admin.ai-logs.index',
                icon: Bot,
                roles: ['admin'],
            },
            {
                title: 'Activity log',
                route: 'admin.activity.index',
                icon: Activity,
                roles: ['admin'],
            },
        ],
    },
];

export function navigationFor(role: Role): NavGroup[] {
    return groups
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) => item.roles.includes(role) && route().has(item.route),
            ),
        }))
        .filter((group) => group.items.length > 0);
}

export const roleLabels: Record<Role, string> = {
    customer: 'Customer',
    agent: 'Support Agent',
    admin: 'Admin',
};
