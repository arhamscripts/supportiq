import {
    Command,
    CommandDialog,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
    CommandSeparator,
} from '@/components/ui/command';
import { navigationFor } from '@/lib/navigation';
import { PageProps } from '@/types';
import { router, usePage } from '@inertiajs/react';
import { BadgeCheck, Lock, Moon, Sun } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTheme } from './theme-provider';

interface NavigationItem {
    title: string;
    href: string;
    icon: React.ReactNode;
}

const accountItems: NavigationItem[] = [
    {
        title: 'Profile',
        href: '/account/profile',
        icon: <BadgeCheck />,
    },
    {
        title: 'Security',
        href: '/account/security',
        icon: <Lock />,
    },
];

export function AppCommand() {
    const [isOpen, setIsOpen] = useState(false);
    const { auth } = usePage<PageProps>().props;

    const navigationItems: NavigationItem[] = [
        ...navigationFor(auth.user.role).flatMap((group) =>
            group.items.map((item) => ({
                title: item.title,
                href: route(item.route),
                icon: <item.icon />,
            })),
        ),
        ...accountItems,
    ];

    const { setTheme } = useTheme();

    useEffect(() => {
        const down = (e: KeyboardEvent) => {
            if (e.key === 'k' && (e.metaKey || e.ctrlKey)) {
                e.preventDefault();
                setIsOpen((open) => !open);
            }
        };

        document.addEventListener('keydown', down);
        return () => document.removeEventListener('keydown', down);
    }, []);

    const goToRoute = (href: string) => {
        setIsOpen(false);
        router.visit(href);
    };

    const setMode = (mode: 'dark' | 'light') => {
        setIsOpen(false);
        setTheme(mode);
    };

    return (
        <CommandDialog open={isOpen} onOpenChange={setIsOpen}>
            <Command>
                <CommandInput placeholder="Search commands..." />
                <CommandList>
                    <CommandEmpty>No results found.</CommandEmpty>
                    <CommandGroup heading="Go to...">
                        {navigationItems.map((item) => (
                            <CommandItem
                                key={item.href}
                                onSelect={() => goToRoute(item.href)}
                            >
                                {item.icon}
                                <span>{item.title}</span>
                            </CommandItem>
                        ))}
                    </CommandGroup>
                    <CommandSeparator />
                    <CommandGroup heading="Theme">
                        <CommandItem onSelect={() => setMode('dark')}>
                            <Moon />
                            <span>Dark Mode</span>
                        </CommandItem>
                        <CommandItem onSelect={() => setMode('light')}>
                            <Sun />
                            <span>Light Mode</span>
                        </CommandItem>
                    </CommandGroup>
                </CommandList>
            </Command>
        </CommandDialog>
    );
}
