import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { PriorityBadge, StatusBadge } from '@/components/tickets/ticket-badges';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { formatDateTime, formatRelative } from '@/lib/format';
import type { Paginated, Ticket } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { Inbox, Plus } from 'lucide-react';

/**
 * My tickets (PRD §10 page 4, FR-13).
 */
export default function Index({ tickets }: { tickets: Paginated<Ticket> }) {
    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'My tickets' }]}>
            <Head title="My tickets" />

            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        My tickets
                    </h1>
                    <Button asChild>
                        <Link href={route('tickets.create')}>
                            <Plus /> New ticket
                        </Link>
                    </Button>
                </div>

                {tickets.data.length === 0 ? (
                    <EmptyState
                        icon={Inbox}
                        title="You have no tickets"
                        description="Something not working? Raise a ticket and our team will help."
                        action={
                            <Button asChild variant="outline">
                                <Link href={route('tickets.create')}>
                                    Raise a ticket
                                </Link>
                            </Button>
                        }
                    />
                ) : (
                    <>
                        <div className="rounded-xl border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="pl-4">
                                            Reference
                                        </TableHead>
                                        <TableHead>Subject</TableHead>
                                        <TableHead className="hidden lg:table-cell">
                                            Category
                                        </TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Priority</TableHead>
                                        <TableHead className="pr-4 text-right">
                                            Updated
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {tickets.data.map((ticket) => (
                                        <TableRow key={ticket.id}>
                                            <TableCell className="text-muted-foreground pl-4 font-mono text-xs">
                                                {ticket.reference}
                                            </TableCell>
                                            <TableCell className="max-w-80 truncate">
                                                <Link
                                                    href={route(
                                                        'tickets.show',
                                                        ticket.id,
                                                    )}
                                                    className="font-medium hover:underline"
                                                >
                                                    {ticket.subject}
                                                </Link>
                                            </TableCell>
                                            <TableCell className="hidden lg:table-cell">
                                                {ticket.category?.name ?? '—'}
                                            </TableCell>
                                            <TableCell>
                                                <StatusBadge
                                                    status={ticket.status}
                                                    audience="customer"
                                                />
                                            </TableCell>
                                            <TableCell>
                                                <PriorityBadge
                                                    priority={ticket.priority}
                                                />
                                            </TableCell>
                                            <TableCell
                                                className="text-muted-foreground pr-4 text-right"
                                                title={formatDateTime(
                                                    ticket.updated_at,
                                                )}
                                            >
                                                {formatRelative(
                                                    ticket.updated_at,
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                        <Pagination links={tickets.links} meta={tickets.meta} />
                    </>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
