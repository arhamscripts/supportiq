/**
 * Shapes of the API resources in app/Http/Resources (NFR-14).
 */

/** Mirrors App\Enums\TicketStatus. */
export type TicketStatusValue =
    'open' | 'in_progress' | 'waiting_on_customer' | 'resolved' | 'closed';

/** Mirrors App\Enums\TicketPriority. */
export type TicketPriorityValue = 'low' | 'medium' | 'high' | 'urgent';

export interface EnumValue<T extends string> {
    value: T;
    label: string;
}

export interface Attachment {
    id: number;
    name: string;
    mime_type: string;
    size_bytes: number;
    url: string;
}

export interface Comment {
    id: number;
    body: string;
    is_internal: boolean;
    /** Only sent to staff. */
    is_ai_assisted?: boolean;
    author: { id: number; name: string; is_staff: boolean } | null;
    attachments?: Attachment[];
    created_at: string;
}

export interface Ticket {
    id: number;
    reference: string;
    subject: string;
    /** Only on the ticket page. */
    description?: string;
    status: EnumValue<TicketStatusValue>;
    priority: EnumValue<TicketPriorityValue>;
    category?: { id: number; name: string } | null;
    assignee?: { id: number; name: string } | null;
    attachments?: Attachment[];
    comments?: Comment[];
    created_at: string;
    updated_at: string;
    resolved_at: string | null;
    closed_at: string | null;
}

export interface Category {
    id: number;
    name: string;
    description: string | null;
}

/** Laravel paginator wrapped by a resource collection. */
export interface Paginated<T> {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        per_page: number;
        to: number | null;
        total: number;
    };
}

export interface AttachmentLimits {
    max_files: number;
    max_kilobytes: number;
    extensions: string[];
}
