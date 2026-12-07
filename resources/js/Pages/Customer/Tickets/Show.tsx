import { AttachmentList } from '@/components/tickets/attachment-list';
import { PriorityBadge, StatusBadge } from '@/components/tickets/ticket-badges';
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
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import ErrorFeedback from '@/components/ui/error-feedback';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { formatDateTime, formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Comment, Ticket } from '@/types/models';
import { Head, router, useForm } from '@inertiajs/react';
import { LoaderCircle, Lock, RotateCcw, Send } from 'lucide-react';
import { FormEventHandler, useState } from 'react';

interface ShowProps {
    ticket: Ticket;
    can: { reply: boolean; close: boolean; reopen: boolean };
}

/**
 * Ticket detail for customers (PRD §10 page 6, FR-12, FR-14, FR-15).
 */
export default function Show({ ticket, can }: ShowProps) {
    const comments = ticket.comments ?? [];

    return (
        <AuthenticatedLayout
            breadcrumbs={[
                { title: 'My tickets', href: route('tickets.index') },
                { title: ticket.reference },
            ]}
        >
            <Head title={`${ticket.reference} · ${ticket.subject}`} />

            <div className="flex max-w-4xl flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <header className="flex flex-col gap-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="text-muted-foreground font-mono text-sm">
                            {ticket.reference}
                        </span>
                        <StatusBadge
                            status={ticket.status}
                            audience="customer"
                        />
                        <PriorityBadge priority={ticket.priority} />
                    </div>
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <h1 className="min-w-0 flex-1 text-2xl font-semibold tracking-tight break-words">
                            {ticket.subject}
                        </h1>
                        <TicketActions ticket={ticket} can={can} />
                    </div>
                    <p className="text-muted-foreground text-sm">
                        {ticket.category?.name ?? 'Uncategorised'} · Opened{' '}
                        <time
                            dateTime={ticket.created_at}
                            title={formatDateTime(ticket.created_at)}
                        >
                            {formatRelative(ticket.created_at)}
                        </time>
                        {ticket.assignee && (
                            <> · Handled by {ticket.assignee.name}</>
                        )}
                    </p>
                </header>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Description</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <p className="text-sm break-words whitespace-pre-wrap">
                            {ticket.description}
                        </p>
                        <AttachmentList attachments={ticket.attachments} />
                    </CardContent>
                </Card>

                <section
                    aria-labelledby="conversation"
                    className="flex flex-col gap-4"
                >
                    <h2 id="conversation" className="text-lg font-semibold">
                        Conversation
                    </h2>

                    {comments.length === 0 ? (
                        <p className="text-muted-foreground text-sm">
                            No replies yet. Our team will get back to you here.
                        </p>
                    ) : (
                        <ol className="flex flex-col gap-3">
                            {comments.map((comment) => (
                                <CommentBubble
                                    key={comment.id}
                                    comment={comment}
                                />
                            ))}
                        </ol>
                    )}

                    {can.reply ? (
                        <ReplyForm ticket={ticket} />
                    ) : (
                        ticket.status.value === 'closed' && (
                            <div className="text-muted-foreground flex items-center gap-2 rounded-lg border border-dashed p-4 text-sm">
                                <Lock className="size-4" aria-hidden />
                                This ticket is closed. Reopen it if you need
                                more help.
                            </div>
                        )
                    )}
                </section>
            </div>
        </AuthenticatedLayout>
    );
}

function CommentBubble({ comment }: { comment: Comment }) {
    const fromSupport = comment.author?.is_staff ?? false;
    const name = comment.author
        ? fromSupport
            ? `${comment.author.name} (Support)`
            : 'You'
        : 'Deleted user';

    return (
        <li
            className={cn(
                'flex flex-col gap-2 rounded-lg border p-4',
                fromSupport ? 'bg-muted/40' : 'bg-background',
            )}
        >
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <span className="text-sm font-medium">{name}</span>
                <time
                    dateTime={comment.created_at}
                    title={formatDateTime(comment.created_at)}
                    className="text-muted-foreground text-xs"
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

function ReplyForm({ ticket }: { ticket: Ticket }) {
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm({
            body: '',
        });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('tickets.comments.store', ticket.id), {
            preserveScroll: true,
            onSuccess: () => reset('body'),
        });
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-2" noValidate>
            <Label htmlFor="body">Your reply</Label>
            <Textarea
                id="body"
                value={data.body}
                onChange={(e) => {
                    setData('body', e.target.value);
                    clearErrors('body');
                }}
                placeholder="Add more detail or answer the agent's question…"
                className="min-h-28"
                maxLength={10000}
                aria-invalid={!!errors.body}
                required
            />
            <ErrorFeedback message={errors.body} />
            <div>
                <Button
                    type="submit"
                    disabled={processing || !data.body.trim()}
                >
                    {processing ? (
                        <LoaderCircle className="animate-spin" />
                    ) : (
                        <Send />
                    )}
                    Send reply
                </Button>
            </div>
        </form>
    );
}

function TicketActions({ ticket, can }: ShowProps) {
    const [busy, setBusy] = useState(false);

    const send = (name: 'tickets.close' | 'tickets.reopen') =>
        router.post(
            route(name, ticket.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setBusy(true),
                onFinish: () => setBusy(false),
            },
        );

    if (can.reopen) {
        return (
            <Button
                variant="outline"
                onClick={() => send('tickets.reopen')}
                disabled={busy}
            >
                <RotateCcw /> Reopen ticket
            </Button>
        );
    }

    if (!can.close) return null;

    return (
        <AlertDialog>
            <AlertDialogTrigger asChild>
                <Button variant="outline" disabled={busy}>
                    Close ticket
                </Button>
            </AlertDialogTrigger>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Close this ticket?</AlertDialogTitle>
                    <AlertDialogDescription>
                        Close it if your issue is sorted. You can reopen it
                        later if you need more help.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Keep open</AlertDialogCancel>
                    <AlertDialogAction onClick={() => send('tickets.close')}>
                        Close ticket
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
