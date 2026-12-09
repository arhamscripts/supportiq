import { AttachmentList } from '@/components/tickets/attachment-list';
import { ReplyDraftPanel } from '@/components/tickets/reply-draft-panel';
import { PriorityBadge, StatusBadge } from '@/components/tickets/ticket-badges';
import { TriageCard } from '@/components/tickets/triage-card';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import ErrorFeedback from '@/components/ui/error-feedback';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { formatDateTime, formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import { PageProps } from '@/types';
import type {
    Activity,
    Comment,
    ReplyDraft,
    StaffOptions,
    Ticket,
    Triage,
} from '@/types/models';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    LoaderCircle,
    Lock,
    Mail,
    MessageSquare,
    Send,
    Sparkles,
    StickyNote,
    Trash2,
    UserCheck,
} from 'lucide-react';
import { FormEventHandler, useEffect, useState } from 'react';

interface WorkspaceProps {
    ticket: Ticket;
    activity: Activity[];
    options: StaffOptions;
    triage: Triage | null;
    draft: ReplyDraft | null;
    ai: { enabled: boolean };
    can: {
        update: boolean;
        assign: boolean;
        reply: boolean;
        note: boolean;
        delete: boolean;
    };
}

/**
 * Ticket workspace (PRD §10 page 10, FR-21–23, FR-31, FR-40–43, FR-62).
 */
export default function Show({
    ticket,
    activity,
    options,
    triage,
    draft,
    ai,
    can,
}: WorkspaceProps) {
    const comments = ticket.comments ?? [];

    return (
        <AuthenticatedLayout
            breadcrumbs={[
                { title: 'Ticket queue', href: route('agent.tickets.index') },
                { title: ticket.reference },
            ]}
        >
            <Head title={`${ticket.reference} · ${ticket.subject}`} />

            <div className="flex flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <header className="flex flex-col gap-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="text-muted-foreground font-mono text-sm">
                            {ticket.reference}
                        </span>
                        <StatusBadge status={ticket.status} />
                        <PriorityBadge priority={ticket.priority} />
                    </div>
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <h1 className="min-w-0 flex-1 text-2xl font-semibold tracking-tight break-words">
                            {ticket.subject}
                        </h1>
                        {can.delete && <DeleteTicket ticket={ticket} />}
                    </div>
                    <p className="text-muted-foreground text-sm">
                        {ticket.customer?.name ?? 'Deleted customer'} · Opened{' '}
                        <time
                            dateTime={ticket.created_at}
                            title={formatDateTime(ticket.created_at)}
                        >
                            {formatRelative(ticket.created_at)}
                        </time>
                    </p>
                </header>

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Description
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-4">
                                <p className="text-sm break-words whitespace-pre-wrap">
                                    {ticket.description}
                                </p>
                                <AttachmentList
                                    attachments={ticket.attachments}
                                />
                            </CardContent>
                        </Card>

                        <section
                            aria-labelledby="conversation"
                            className="flex flex-col gap-4"
                        >
                            <h2
                                id="conversation"
                                className="text-lg font-semibold"
                            >
                                Conversation
                            </h2>
                            {comments.length === 0 ? (
                                <p className="text-muted-foreground text-sm">
                                    No replies or notes yet.
                                </p>
                            ) : (
                                <ol className="flex flex-col gap-3">
                                    {comments.map((comment) => (
                                        <ThreadItem
                                            key={comment.id}
                                            comment={comment}
                                        />
                                    ))}
                                </ol>
                            )}
                            {can.reply && (ai.enabled || draft) && (
                                <ReplyDraftPanel
                                    draft={draft}
                                    ticket={ticket}
                                />
                            )}
                            {(can.reply || can.note) && (
                                <Composer ticket={ticket} can={can} />
                            )}
                        </section>
                    </div>

                    <aside className="flex flex-col gap-6">
                        <TriageCard
                            triage={triage}
                            aiEnabled={ai.enabled}
                            ticket={ticket}
                            options={options}
                            canUpdate={can.update}
                        />
                        <DetailsCard
                            ticket={ticket}
                            options={options}
                            can={can}
                        />
                        {ticket.customer && (
                            <Card className="gap-3">
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Customer
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="flex flex-col gap-1 text-sm">
                                    <span className="font-medium">
                                        {ticket.customer.name}
                                    </span>
                                    {ticket.customer.email && (
                                        <a
                                            href={`mailto:${ticket.customer.email}`}
                                            className="text-muted-foreground inline-flex items-center gap-1.5 break-all hover:underline"
                                        >
                                            <Mail className="size-3.5 shrink-0" />
                                            {ticket.customer.email}
                                        </a>
                                    )}
                                </CardContent>
                            </Card>
                        )}
                        <ActivityCard activity={activity} />
                    </aside>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function ThreadItem({ comment }: { comment: Comment }) {
    const staff = comment.author?.is_staff ?? false;

    return (
        <li
            className={cn(
                'flex flex-col gap-2 rounded-lg border p-4',
                comment.is_internal
                    ? 'border-amber-300 bg-amber-50 dark:border-amber-800 dark:bg-amber-950/40'
                    : staff
                      ? 'bg-muted/40'
                      : 'bg-background',
            )}
        >
            <div className="flex flex-wrap items-center gap-2">
                <span className="text-sm font-medium">
                    {comment.author?.name ?? 'Deleted user'}
                </span>
                <span className="text-muted-foreground text-xs">
                    {staff ? 'Staff' : 'Customer'}
                </span>
                {comment.is_internal && (
                    <Badge
                        variant="outline"
                        className="border-amber-400 text-amber-800 dark:text-amber-300"
                    >
                        <Lock /> Internal note
                    </Badge>
                )}
                {comment.is_ai_assisted && (
                    <Badge variant="outline">
                        <Sparkles /> AI-assisted
                    </Badge>
                )}
                <time
                    dateTime={comment.created_at}
                    title={formatDateTime(comment.created_at)}
                    className="text-muted-foreground ml-auto text-xs"
                >
                    {formatRelative(comment.created_at)}
                </time>
            </div>
            <p className="text-sm break-words whitespace-pre-wrap">
                {comment.body}
            </p>
            <AttachmentList attachments={comment.attachments} />
        </li>
    );
}

function Composer({
    ticket,
    can,
}: {
    ticket: Ticket;
    can: WorkspaceProps['can'];
}) {
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm({ body: '', internal: !can.reply });

    // Closing the ticket from the details card switches to internal notes.
    useEffect(() => {
        if (!can.reply && !data.internal) setData('internal', true);
    }, [can.reply, data.internal, setData]);

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('agent.tickets.comments.store', ticket.id), {
            preserveScroll: true,
            onSuccess: () => reset('body'),
        });
    };

    const modes = [
        {
            internal: false,
            label: 'Reply to customer',
            icon: MessageSquare,
            allowed: can.reply,
        },
        {
            internal: true,
            label: 'Internal note',
            icon: StickyNote,
            allowed: can.note,
        },
    ];

    return (
        <form
            onSubmit={submit}
            noValidate
            className={cn(
                'flex flex-col gap-3 rounded-lg border p-4',
                data.internal &&
                    'border-amber-300 bg-amber-50/60 dark:border-amber-800 dark:bg-amber-950/30',
            )}
        >
            <div
                role="radiogroup"
                aria-label="Message type"
                className="bg-muted inline-flex w-fit rounded-md p-1"
            >
                {modes.map((mode) => (
                    <button
                        key={mode.label}
                        type="button"
                        role="radio"
                        aria-checked={data.internal === mode.internal}
                        disabled={!mode.allowed}
                        onClick={() => setData('internal', mode.internal)}
                        className={cn(
                            'focus-visible:ring-ring/50 inline-flex items-center gap-1.5 rounded px-3 py-1.5 text-sm font-medium whitespace-nowrap outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50',
                            data.internal === mode.internal
                                ? 'bg-background shadow-sm'
                                : 'text-muted-foreground',
                        )}
                    >
                        <mode.icon className="size-4" aria-hidden />
                        {mode.label}
                    </button>
                ))}
            </div>
            {!can.reply && (
                <p className="text-muted-foreground text-xs">
                    The ticket is closed. Reopen it to reply to the customer.
                </p>
            )}

            <Label htmlFor="composer" className="sr-only">
                {data.internal ? 'Internal note' : 'Reply'}
            </Label>
            <Textarea
                id="composer"
                value={data.body}
                onChange={(e) => {
                    setData('body', e.target.value);
                    clearErrors('body');
                }}
                placeholder={
                    data.internal
                        ? 'Only staff will see this note.'
                        : `Reply to ${ticket.customer?.name ?? 'the customer'}…`
                }
                className="bg-background min-h-28"
                maxLength={10000}
                aria-invalid={!!errors.body}
            />
            <ErrorFeedback message={errors.body} />
            <div className="flex items-center gap-3">
                <Button
                    type="submit"
                    disabled={processing || !data.body.trim()}
                >
                    {processing ? (
                        <LoaderCircle className="animate-spin" />
                    ) : data.internal ? (
                        <StickyNote />
                    ) : (
                        <Send />
                    )}
                    {data.internal ? 'Add note' : 'Send reply'}
                </Button>
                {data.internal && (
                    <span className="text-muted-foreground inline-flex items-center gap-1 text-xs">
                        <Lock className="size-3" /> Not visible to the customer
                    </span>
                )}
            </div>
        </form>
    );
}

function DetailsCard({
    ticket,
    options,
    can,
}: Pick<WorkspaceProps, 'ticket' | 'options' | 'can'>) {
    const { auth, errors } = usePage<PageProps>().props;
    const [saving, setSaving] = useState<string | null>(null);

    const save = (field: string, value: string | number | null) =>
        router.patch(
            route('agent.tickets.update', ticket.id),
            { [field]: value },
            {
                preserveScroll: true,
                onStart: () => setSaving(field),
                onFinish: () => setSaving(null),
            },
        );

    const assignedToMe = ticket.assignee?.id === auth.user.id;

    const field = (
        id: string,
        label: string,
        value: string,
        onChange: (value: string) => void,
        disabled: boolean,
        children: React.ReactNode,
    ) => (
        <div className="flex flex-col gap-1.5">
            <Label htmlFor={id} className="flex items-center gap-2">
                {label}
                {saving === id && (
                    <LoaderCircle
                        className="text-muted-foreground size-3 animate-spin"
                        aria-label="Saving"
                    />
                )}
            </Label>
            <NativeSelect
                id={id}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                disabled={disabled || saving !== null}
                aria-invalid={!!errors[id]}
            >
                {children}
            </NativeSelect>
            <ErrorFeedback message={errors[id]} />
        </div>
    );

    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle className="text-base">Details</CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-4">
                <div className="flex flex-col gap-2">
                    {field(
                        'assigned_to',
                        'Assignee',
                        ticket.assignee ? String(ticket.assignee.id) : '',
                        (v) => save('assigned_to', v === '' ? null : Number(v)),
                        !can.assign,
                        <>
                            <option value="">Unassigned</option>
                            {options.agents.map((agent) => (
                                <option key={agent.id} value={String(agent.id)}>
                                    {agent.name}
                                    {agent.id === auth.user.id ? ' (me)' : ''}
                                </option>
                            ))}
                            {/* A deactivated assignee is not in the options. */}
                            {ticket.assignee &&
                                !options.agents.some(
                                    (a) => a.id === ticket.assignee?.id,
                                ) && (
                                    <option value={String(ticket.assignee.id)}>
                                        {ticket.assignee.name} (inactive)
                                    </option>
                                )}
                        </>,
                    )}
                    {can.assign && !assignedToMe && (
                        <Button
                            variant="outline"
                            size="sm"
                            className="w-fit"
                            disabled={saving !== null}
                            onClick={() => save('assigned_to', auth.user.id)}
                        >
                            <UserCheck /> Assign to me
                        </Button>
                    )}
                </div>
                {field(
                    'status',
                    'Status',
                    ticket.status.value,
                    (v) => save('status', v),
                    !can.update,
                    options.statuses.map((s) => (
                        <option key={s.value} value={s.value}>
                            {s.label}
                        </option>
                    )),
                )}
                {field(
                    'priority',
                    'Priority',
                    ticket.priority.value,
                    (v) => save('priority', v),
                    !can.update,
                    options.priorities.map((p) => (
                        <option key={p.value} value={p.value}>
                            {p.label}
                        </option>
                    )),
                )}
                {field(
                    'category_id',
                    'Category',
                    ticket.category ? String(ticket.category.id) : '',
                    (v) => save('category_id', v === '' ? null : Number(v)),
                    !can.update,
                    <>
                        <option value="">Uncategorised</option>
                        {options.categories.map((c) => (
                            <option key={c.id} value={String(c.id)}>
                                {c.name}
                            </option>
                        ))}
                    </>,
                )}
            </CardContent>
        </Card>
    );
}

function ActivityCard({ activity }: { activity: Activity[] }) {
    return (
        <Card className="gap-4">
            <CardHeader>
                <CardTitle className="text-base">Activity</CardTitle>
            </CardHeader>
            <CardContent>
                {activity.length === 0 ? (
                    <p className="text-muted-foreground text-sm">
                        No changes recorded yet.
                    </p>
                ) : (
                    <ol className="border-border flex flex-col gap-4 border-l pl-4">
                        {activity.map((entry) => (
                            <li key={entry.id} className="relative text-sm">
                                <span
                                    className="bg-border absolute top-1.5 -left-[1.3rem] size-2 rounded-full"
                                    aria-hidden
                                />
                                <span className="font-medium">
                                    {entry.actor?.name ?? 'System'}
                                </span>{' '}
                                {entry.description}
                                <time
                                    dateTime={entry.created_at}
                                    title={formatDateTime(entry.created_at)}
                                    className="text-muted-foreground block text-xs"
                                >
                                    {formatRelative(entry.created_at)}
                                </time>
                            </li>
                        ))}
                    </ol>
                )}
            </CardContent>
        </Card>
    );
}

function DeleteTicket({ ticket }: { ticket: Ticket }) {
    return (
        <AlertDialog>
            <AlertDialogTrigger asChild>
                <Button variant="outline">
                    <Trash2 /> Delete
                </Button>
            </AlertDialogTrigger>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>
                        Delete {ticket.reference}?
                    </AlertDialogTitle>
                    <AlertDialogDescription>
                        The ticket disappears from every list, including the
                        customer's. It is soft-deleted, so it can be restored
                        from the database if needed.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        className="bg-destructive hover:bg-destructive/90 text-white"
                        onClick={() =>
                            router.delete(
                                route('agent.tickets.destroy', ticket.id),
                            )
                        }
                    >
                        Delete ticket
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
