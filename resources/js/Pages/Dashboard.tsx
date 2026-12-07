import { EmptyState } from '@/components/empty-state';
import { StatusBadge } from '@/components/tickets/ticket-badges';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { formatRelative } from '@/lib/format';
import { PageProps } from '@/types';
import type { Ticket, TicketStatusValue } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Inbox,
    MessageCircleReply,
    Plus,
} from 'lucide-react';

type DashboardProps = PageProps<{
    counts: Record<TicketStatusValue, number>;
    recent: Ticket[];
}>;

/**
 * Customer dashboard (PRD §10 page 3).
 */
export default function Dashboard({ auth, counts, recent }: DashboardProps) {
    const stats = [
        {
            label: 'In progress',
            hint: 'Open or being worked on',
            value: counts.open + counts.in_progress,
            icon: Clock,
        },
        {
            label: 'Waiting on you',
            hint: 'An agent needs your reply',
            value: counts.waiting_on_customer,
            icon: MessageCircleReply,
        },
        {
            label: 'Resolved',
            hint: 'Resolved or closed',
            value: counts.resolved + counts.closed,
            icon: CheckCircle2,
        },
    ];

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'Dashboard' }]}>
            <Head title="Dashboard" />

            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Hi {auth.user.name.split(' ')[0]}
                        </h1>
                        <p className="text-muted-foreground text-sm">
                            Here is where your support requests stand.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={route('tickets.create')}>
                            <Plus /> New ticket
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    {stats.map((stat) => (
                        <Card key={stat.label} className="gap-2">
                            <CardHeader className="flex-row items-center justify-between">
                                <CardDescription>{stat.label}</CardDescription>
                                <stat.icon
                                    className="text-muted-foreground size-4"
                                    aria-hidden
                                />
                            </CardHeader>
                            <CardContent>
                                <p className="text-3xl font-semibold">
                                    {stat.value}
                                </p>
                                <p className="text-muted-foreground text-xs">
                                    {stat.hint}
                                </p>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card>
                    <CardHeader className="flex-row items-center justify-between">
                        <CardTitle>Recent activity</CardTitle>
                        {recent.length > 0 && (
                            <Button
                                variant="link"
                                asChild
                                className="h-auto p-0"
                            >
                                <Link href={route('tickets.index')}>
                                    All tickets
                                </Link>
                            </Button>
                        )}
                    </CardHeader>
                    <CardContent>
                        {recent.length === 0 ? (
                            <EmptyState
                                icon={Inbox}
                                title="No tickets yet"
                                description="When you raise a ticket, its progress shows up here."
                            />
                        ) : (
                            <ul className="divide-y">
                                {recent.map((ticket) => (
                                    <li key={ticket.id}>
                                        <Link
                                            href={route(
                                                'tickets.show',
                                                ticket.id,
                                            )}
                                            className="hover:bg-muted/50 focus-visible:ring-ring/50 -mx-2 flex flex-wrap items-center gap-x-3 gap-y-1 rounded-md px-2 py-3 outline-none focus-visible:ring-[3px]"
                                        >
                                            <span className="text-muted-foreground font-mono text-xs">
                                                {ticket.reference}
                                            </span>
                                            <span className="min-w-0 flex-1 truncate font-medium">
                                                {ticket.subject}
                                            </span>
                                            <StatusBadge
                                                status={ticket.status}
                                                audience="customer"
                                            />
                                            <span className="text-muted-foreground w-28 text-right text-xs">
                                                {formatRelative(
                                                    ticket.updated_at,
                                                )}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}
