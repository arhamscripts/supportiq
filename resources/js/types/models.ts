import type { Role } from '@/types';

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
    /** The email is only sent to staff. */
    customer?: { id: number; name: string; email?: string } | null;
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

export interface Option<T extends string = string> {
    value: T;
    label: string;
}

/** Select options for the agent queue and workspace. */
export interface StaffOptions {
    statuses: Option<TicketStatusValue>[];
    priorities: Option<TicketPriorityValue>[];
    categories: { id: number; name: string }[];
    agents: { id: number; name: string }[];
}

/** Query-string filters echoed back by the queue (App\Support\TicketFilters). */
export interface TicketFilterValues {
    q: string;
    status: string;
    priority: string;
    category: string;
    assignee: string;
    sort: 'updated' | 'oldest' | 'priority';
}

/** One ticket timeline entry (App\Http\Resources\ActivityResource). */
export interface Activity {
    id: number;
    action: string;
    description: string;
    /** Null for system actions (queued jobs, the AI). */
    actor: { id: number; name: string } | null;
    /** Only on the global activity log. */
    ticket?: LogTicket | null;
    created_at: string;
}

/** A ticket as the admin logs link to it; deleted ones get no link. */
export interface LogTicket {
    id: number;
    reference: string;
    subject: string;
    deleted: boolean;
}

/** One AI call (FR-45); prompt and response only on the selected row. */
export interface AiUsageLogEntry {
    id: number;
    operation: string;
    operation_label: string;
    model: string;
    status: 'success' | 'error';
    total_tokens: number;
    latency_ms: number;
    error: string | null;
    user: { id: number; name: string } | null;
    ticket: LogTicket | null;
    suggestion_id: number | null;
    created_at: string;
    prompt?: string;
    response?: string | null;
    prompt_tokens?: number;
    completion_tokens?: number;
}

export interface AppNotification {
    id: string;
    message: string;
    reference: string | null;
    subject: string | null;
    read: boolean;
    created_at: string;
}

export interface AdminUser {
    id: number;
    name: string;
    email: string;
    role: Option<Role>;
    is_active: boolean;
    tickets_count: number;
    open_assigned_count: number;
    created_at: string;
    can: { change_role: boolean; deactivate: boolean; activate: boolean };
}

export interface CategoryRow {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    tickets_count: number;
    articles_count: number;
}

/** Mirrors App\Enums\KbArticleStatus. */
export type KbArticleStatusValue = 'draft' | 'published' | 'archived';

/** A KB article as staff see it (App\Http\Resources\KbArticleResource). */
export interface KbArticle {
    id: number;
    title: string;
    slug: string;
    /** Only in the editor; the list leaves it out. */
    body?: string;
    status: EnumValue<KbArticleStatusValue>;
    tags: string[];
    category?: { id: number; name: string } | null;
    author?: { id: number; name: string } | null;
    published_at: string | null;
    created_at: string;
    updated_at: string;
}

/** Query-string filters echoed back by the KB list (App\Support\KbArticleFilters). */
export interface KbFilterValues {
    q: string;
    status: 'all' | KbArticleStatusValue;
    category: string;
}

/** A published article in the help centre (App\Http\Resources\HelpArticleResource). */
export interface HelpArticle {
    id: number;
    title: string;
    slug: string;
    excerpt: string;
    tags: string[];
    category?: { name: string; slug: string } | null;
    published_at: string | null;
    updated_at: string;
}

/** The AI triage card (App\Http\Resources\TriageResource). Staff only. */
export interface Triage {
    id: number;
    /** running: queued or in progress; ready: waiting for review. */
    state: 'running' | 'ready' | 'accepted' | 'edited' | 'dismissed' | 'failed';
    category: { id: number; name: string } | null;
    priority: EnumValue<TicketPriorityValue> | null;
    summary: string | null;
    reviewer?: { id: number; name: string } | null;
    reviewed_at: string | null;
    created_at: string;
    can_review: boolean;
}

/** An AI reply draft on the ticket workspace (FR-40–43). */
export interface ReplyDraft {
    id: number;
    /** running: the agent loop is queued or working; ready: waiting for review. */
    state: 'running' | 'ready' | 'failed';
    body: string | null;
    error: string | null;
    /** FR-42; url is null when the article is no longer published. */
    sources?: { id: number; title: string; url: string | null }[];
    requester?: { id: number; name: string } | null;
    can_review: boolean;
    created_at: string;
}

/** Admin analytics (FR-70–74); see AnalyticsService::dashboard(). */
export interface AnalyticsFilters {
    range: string;
    from: string;
    to: string;
}

export interface SuggestionOutcomes {
    accepted: number;
    edited: number;
    rejected: number;
    waiting: number;
    running: number;
    failed: number;
}

export interface AcceptanceStats {
    outcomes: SuggestionOutcomes;
    generated: number;
    approved: number;
    rate: number | null;
}

export interface AnalyticsStats {
    tickets: {
        created: number;
        resolved: number;
        by_status: { value: TicketStatusValue; label: string; count: number }[];
        by_category: { name: string; count: number }[];
        per_day: { date: string; created: number; resolved: number }[];
    };
    first_response: {
        answered: number;
        unanswered: number;
        average_seconds: number | null;
        median_seconds: number | null;
    };
    drafts: AcceptanceStats;
    triage: AcceptanceStats & {
        category_kept: { reviewed: number; kept: number; rate: number | null };
        timing: {
            triaged: number;
            on_time: number;
            target_seconds: number;
            rate: number | null;
        };
    };
}
