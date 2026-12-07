import { EmptyState } from '@/components/empty-state';
import { StaffTicketTable } from '@/components/tickets/staff-ticket-table';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import type { Ticket, TicketStatusValue } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Inbox,
    MessageCircleReply,
    PartyPopper,
} from 'lucide-react';

type AgentDashboardProps = PageProps<{
    counts: Record<TicketStatusValue, number>;
    unassignedCount: number;
    unassigned: Ticket[];
    mine: Ticket[];
}>;

/**
 * Agent dashboard (PRD §10 page 8, FR-20).
 */
export default function Dashboard({
    auth,
    counts,
    unassignedCount,
    unassigned,
    mine,
}: AgentDashboardProps) {
    const stats = [
        {
            label: 'My open tickets',
            value: counts.open + counts.in_progress,
            icon: Clock,
            href: route('agent.tickets.index', { assignee: 'me' }),
        },
        {
            label: 'Waiting on customer',
            value: counts.waiting_on_customer,
            icon: MessageCircleReply,
            href: route('agent.tickets.index', {
                assignee: 'me',
                status: 'waiting_on_customer',
            }),
        },
        {
            label: 'Unassigned',
            value: unassignedCount,
            icon: Inbox,
            href: route('agent.tickets.index', {
                assignee: 'unassigned',
                sort: 'priority',
            }),
        },
        {
            label: 'My resolved',
            value: counts.resolved,
            icon: CheckCircle2,
            href: route('agent.tickets.index', {
                assignee: 'me',
                status: 'resolved',
            }),
        },
    ];

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'Agent dashboard' }]}>
            <Head title="Agent dashboard" />

            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Hi {auth.user.name.split(' ')[0]}
                        </h1>
                        <p className="text-muted-foreground text-sm">
                            Your queue at a glance.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={route('agent.tickets.index')}>
                            Open ticket queue
                        </Link>
                    </Button>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {stats.map((stat) => (
                        <Link
                            key={stat.label}
                            href={stat.href}
                            className="focus-visible:ring-ring/50 rounded-xl outline-none focus-visible:ring-[3px]"
                        >
                            <Card className="hover:bg-muted/40 h-full gap-2 transition-colors">
                                <CardHeader className="flex-row items-center justify-between">
                                    <CardDescription>
                                        {stat.label}
                                    </CardDescription>
                                    <stat.icon
                                        className="text-muted-foreground size-4"
                                        aria-hidden
                                    />
                                </CardHeader>
                                <CardContent>
                                    <p className="text-3xl font-semibold">
                                        {stat.value}
                                    </p>
                                </CardContent>
                            </Card>
                        </Link>
                    ))}
                </div>

                <section
                    aria-labelledby="unassigned"
                    className="flex flex-col gap-3"
                >
                    <div className="flex items-center justify-between">
                        <h2 id="unassigned" className="text-lg font-semibold">
                            Waiting for an owner
                        </h2>
                        {unassignedCount > unassigned.length && (
                            <Button
                                variant="link"
                                asChild
                                className="h-auto p-0"
                            >
                                <Link
                                    href={route('agent.tickets.index', {
                                        assignee: 'unassigned',
                                        sort: 'priority',
                                    })}
                                >
                                    All {unassignedCount} unassigned
                                </Link>
                            </Button>
                        )}
                    </div>
                    {unassigned.length === 0 ? (
                        <EmptyState
                            icon={PartyPopper}
                            title="Every ticket has an owner"
                            description="New tickets will appear here until someone picks them up."
                        />
                    ) : (
                        <StaffTicketTable
                            tickets={unassigned}
                            showAssignee={false}
                            dateColumn="created"
                        />
                    )}
                </section>

                <section aria-labelledby="mine" className="flex flex-col gap-3">
                    <h2 id="mine" className="text-lg font-semibold">
                        My active tickets
                    </h2>
                    {mine.length === 0 ? (
                        <EmptyState
                            icon={Inbox}
                            title="Nothing assigned to you"
                            description="Pick a ticket from the list above to get started."
                        />
                    ) : (
                        <StaffTicketTable tickets={mine} showAssignee={false} />
                    )}
                </section>
            </div>
        </AuthenticatedLayout>
    );
}
