import { PriorityBadge, StatusBadge } from '@/components/tickets/ticket-badges';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime, formatRelative } from '@/lib/format';
import type { Ticket } from '@/types/models';
import { Link } from '@inertiajs/react';

/**
 * Tickets as staff see them (queue, agent dashboard). Columns that matter
 * least are hidden on small screens so status and priority stay visible.
 */
export function StaffTicketTable({
    tickets,
    showAssignee = true,
    dateColumn = 'updated',
}: {
    tickets: Ticket[];
    showAssignee?: boolean;
    dateColumn?: 'updated' | 'created';
}) {
    return (
        <div className="rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead className="pl-4">Ticket</TableHead>
                        <TableHead>Status</TableHead>
                        <TableHead>Priority</TableHead>
                        <TableHead className="hidden xl:table-cell">
                            Category
                        </TableHead>
                        {showAssignee && (
                            <TableHead className="hidden lg:table-cell">
                                Assignee
                            </TableHead>
                        )}
                        <TableHead className="pr-4 text-right">
                            {dateColumn === 'updated' ? 'Updated' : 'Opened'}
                        </TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {tickets.map((ticket) => {
                        const date =
                            dateColumn === 'updated'
                                ? ticket.updated_at
                                : ticket.created_at;

                        return (
                            <TableRow key={ticket.id}>
                                <TableCell className="max-w-96 pl-4">
                                    <Link
                                        href={route(
                                            'agent.tickets.show',
                                            ticket.id,
                                        )}
                                        className="block truncate font-medium hover:underline"
                                    >
                                        {ticket.subject}
                                    </Link>
                                    <span className="text-muted-foreground block truncate text-xs">
                                        <span className="font-mono">
                                            {ticket.reference}
                                        </span>
                                        {ticket.customer &&
                                            ` · ${ticket.customer.name}`}
                                    </span>
                                </TableCell>
                                <TableCell>
                                    <StatusBadge status={ticket.status} />
                                </TableCell>
                                <TableCell>
                                    <PriorityBadge priority={ticket.priority} />
                                </TableCell>
                                <TableCell className="hidden xl:table-cell">
                                    {ticket.category?.name ?? '—'}
                                </TableCell>
                                {showAssignee && (
                                    <TableCell className="hidden lg:table-cell">
                                        {ticket.assignee?.name ?? (
                                            <span className="text-muted-foreground">
                                                Unassigned
                                            </span>
                                        )}
                                    </TableCell>
                                )}
                                <TableCell
                                    className="text-muted-foreground pr-4 text-right whitespace-nowrap"
                                    title={formatDateTime(date)}
                                >
                                    {formatRelative(date)}
                                </TableCell>
                            </TableRow>
                        );
                    })}
                </TableBody>
            </Table>
        </div>
    );
}
