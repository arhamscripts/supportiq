import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { formatDateTime, formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import { PageProps } from '@/types';
import type { AppNotification, Paginated } from '@/types/models';
import { Head, router, usePage } from '@inertiajs/react';
import { BellOff, CheckCheck } from 'lucide-react';

/**
 * Notifications (PRD §10 page 18, FR-61).
 */
export default function Index({
    items,
}: {
    items: Paginated<AppNotification>;
}) {
    const unread = usePage<PageProps>().props.notifications?.unread ?? 0;

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'Notifications' }]}>
            <Head title="Notifications" />

            <div className="flex max-w-3xl flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Notifications
                        </h1>
                        <p className="text-muted-foreground text-sm">
                            {unread > 0
                                ? `${unread} unread`
                                : "You're all caught up."}
                        </p>
                    </div>
                    {unread > 0 && (
                        <Button
                            variant="outline"
                            onClick={() =>
                                router.post(
                                    route('notifications.read-all'),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <CheckCheck /> Mark all as read
                        </Button>
                    )}
                </div>

                {items.data.length === 0 ? (
                    <EmptyState
                        icon={BellOff}
                        title="No notifications yet"
                        description="Replies, assignments and status changes on your tickets will show up here."
                    />
                ) : (
                    <>
                        <ul className="divide-y rounded-xl border">
                            {items.data.map((item) => (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(
                                                route(
                                                    'notifications.open',
                                                    item.id,
                                                ),
                                            )
                                        }
                                        className="hover:bg-muted/50 focus-visible:ring-ring/50 flex w-full items-start gap-3 px-4 py-3 text-left outline-none focus-visible:ring-[3px]"
                                    >
                                        <span
                                            className={cn(
                                                'mt-1.5 size-2 shrink-0 rounded-full',
                                                item.read
                                                    ? 'bg-transparent'
                                                    : 'bg-primary',
                                            )}
                                            aria-hidden
                                        />
                                        <span className="flex min-w-0 flex-1 flex-col gap-0.5">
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
                                            {item.subject && (
                                                <span className="text-muted-foreground truncate text-xs">
                                                    {item.subject}
                                                </span>
                                            )}
                                        </span>
                                        <time
                                            dateTime={item.created_at}
                                            title={formatDateTime(
                                                item.created_at,
                                            )}
                                            className="text-muted-foreground shrink-0 text-xs"
                                        >
                                            {formatRelative(item.created_at)}
                                        </time>
                                    </button>
                                </li>
                            ))}
                        </ul>
                        <Pagination links={items.links} meta={items.meta} />
                    </>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
