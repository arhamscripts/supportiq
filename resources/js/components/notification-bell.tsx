import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import { PageProps } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { Bell, LoaderCircle } from 'lucide-react';
import { useState } from 'react';

/**
 * FR-61: unread count in the header; opening the menu loads the latest
 * notifications with a partial reload, so other pages never pay for them.
 */
export function NotificationBell() {
    const { notifications, notificationsPreview } = usePage<PageProps>().props;
    const [loading, setLoading] = useState(false);

    if (!notifications) return null;

    const unread = notifications.unread;

    const load = (open: boolean) => {
        if (!open) return;

        router.reload({
            only: ['notifications', 'notificationsPreview'],
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });
    };

    const label =
        unread > 0
            ? `Notifications, ${unread} unread`
            : 'Notifications, none unread';

    return (
        <DropdownMenu onOpenChange={load}>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="relative"
                    aria-label={label}
                >
                    <Bell />
                    {unread > 0 && (
                        <span className="bg-destructive absolute top-1 right-1 flex h-4 min-w-4 items-center justify-center rounded-full px-1 text-[10px] leading-none font-semibold text-white">
                            {unread > 99 ? '99+' : unread}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <DropdownMenuLabel className="flex items-center justify-between">
                    Notifications
                    {loading && (
                        <LoaderCircle
                            className="text-muted-foreground size-4 animate-spin"
                            aria-label="Loading"
                        />
                    )}
                </DropdownMenuLabel>
                <DropdownMenuSeparator />

                {notificationsPreview === undefined ? (
                    <p className="text-muted-foreground px-2 py-6 text-center text-sm">
                        Loading…
                    </p>
                ) : notificationsPreview.length === 0 ? (
                    <p className="text-muted-foreground px-2 py-6 text-center text-sm">
                        You're all caught up.
                    </p>
                ) : (
                    notificationsPreview.map((item) => (
                        <DropdownMenuItem
                            key={item.id}
                            className="items-start gap-2 py-2"
                            onSelect={() =>
                                router.post(
                                    route('notifications.open', item.id),
                                )
                            }
                        >
                            <span
                                className={cn(
                                    'mt-1.5 size-2 shrink-0 rounded-full',
                                    item.read ? 'bg-transparent' : 'bg-primary',
                                )}
                                aria-hidden
                            />
                            <span className="flex min-w-0 flex-col gap-0.5">
                                <span
                                    className={cn(
                                        'text-sm',
                                        !item.read && 'font-medium',
                                    )}
                                >
                                    {item.message}
                                    {!item.read && (
                                        <span className="sr-only">
                                            {' '}
                                            (unread)
                                        </span>
                                    )}
                                </span>
                                <span className="text-muted-foreground text-xs">
                                    {formatRelative(item.created_at)}
                                </span>
                            </span>
                        </DropdownMenuItem>
                    ))
                )}

                <DropdownMenuSeparator />
                <div className="flex items-center justify-between px-1 py-1">
                    <Button variant="ghost" size="sm" asChild>
                        <Link href={route('notifications.index')}>
                            View all
                        </Link>
                    </Button>
                    {unread > 0 && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    route('notifications.read-all'),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Mark all as read
                        </Button>
                    )}
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
