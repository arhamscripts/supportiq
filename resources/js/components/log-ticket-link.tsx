import type { LogTicket } from '@/types/models';
import { Link } from '@inertiajs/react';

/** A ticket reference in the admin logs; a deleted ticket gets no link. */
export function LogTicketLink({
    ticket,
}: {
    ticket: LogTicket | null | undefined;
}) {
    if (!ticket) return <span className="text-muted-foreground">—</span>;

    if (ticket.deleted) {
        return (
            <span
                className="text-muted-foreground whitespace-nowrap"
                title={ticket.subject}
            >
                {ticket.reference} (deleted)
            </span>
        );
    }

    return (
        <Link
            href={route('agent.tickets.show', ticket.id)}
            className="font-medium whitespace-nowrap underline-offset-4 hover:underline"
            title={ticket.subject}
            onClick={(event) => event.stopPropagation()}
        >
            {ticket.reference}
        </Link>
    );
}
