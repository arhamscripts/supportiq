import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import ErrorFeedback from '@/components/ui/error-feedback';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatRelative } from '@/lib/format';
import type { ReplyDraft, Ticket } from '@/types/models';
import { router, useForm, usePage, usePoll } from '@inertiajs/react';
import {
    BookOpen,
    LoaderCircle,
    RotateCcw,
    Send,
    Sparkles,
    Trash2,
    TriangleAlert,
} from 'lucide-react';
import { FormEvent, useState } from 'react';

const BODY_MAX = 10000;

/**
 * AI reply drafts on the ticket workspace (PRD §6.3, §10 page 10,
 * FR-40–44). A draft is labelled "AI suggestion" and is only sent when an
 * agent clicks "Approve & send".
 */
export function ReplyDraftPanel({
    draft,
    ticket,
}: {
    draft: ReplyDraft | null;
    ticket: Ticket;
}) {
    // Request errors (rate limit, "already has a draft") arrive as page errors.
    const pageErrors = usePage().props.errors as Record<string, string>;

    return (
        <section
            aria-label="AI reply draft"
            aria-busy={draft?.state === 'running'}
            className="flex flex-col gap-3 rounded-lg border border-violet-200 bg-violet-50/50 p-4 dark:border-violet-900 dark:bg-violet-950/20"
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h3 className="flex items-center gap-2 text-sm font-semibold">
                    <Sparkles className="size-4 text-violet-500" />
                    AI reply draft
                </h3>
                <Badge
                    variant="outline"
                    className="border-violet-300 text-violet-700 dark:border-violet-800 dark:text-violet-300"
                >
                    AI suggestion
                </Badge>
            </div>

            {!draft ? (
                <Idle ticket={ticket} />
            ) : draft.state === 'running' ? (
                <Running />
            ) : draft.state === 'ready' ? (
                <Ready key={draft.id} draft={draft} />
            ) : (
                <Failed draft={draft} ticket={ticket} />
            )}

            <ErrorFeedback message={pageErrors.draft} />
        </section>
    );
}

function Idle({ ticket }: { ticket: Ticket }) {
    return (
        <div className="flex flex-wrap items-center gap-3">
            <p className="text-muted-foreground flex-1 text-sm">
                Let the AI write a first draft from the conversation and the
                knowledge base. You review it before anything is sent.
            </p>
            <RequestButton ticket={ticket} label="Draft with AI" />
        </div>
    );
}

function RequestButton({ ticket, label }: { ticket: Ticket; label: string }) {
    const [processing, setProcessing] = useState(false);

    return (
        <Button
            type="button"
            variant="outline"
            disabled={processing}
            onClick={() =>
                router.post(
                    route('agent.tickets.drafts.store', ticket.id),
                    {},
                    {
                        preserveScroll: true,
                        onStart: () => setProcessing(true),
                        onFinish: () => setProcessing(false),
                    },
                )
            }
        >
            {processing ? (
                <LoaderCircle className="animate-spin" />
            ) : (
                <Sparkles />
            )}
            {label}
        </Button>
    );
}

/** Checks every 2 seconds until the job has finished (NFR-10). */
function Running() {
    usePoll(2000, { only: ['draft'] });

    return (
        <p
            role="status"
            className="text-muted-foreground flex items-center gap-2 text-sm"
        >
            <LoaderCircle className="size-4 animate-spin" />
            The AI is reading the ticket and searching the knowledge base…
        </p>
    );
}

function Ready({ draft }: { draft: ReplyDraft }) {
    const [discarding, setDiscarding] = useState(false);
    const [regenerating, setRegenerating] = useState(false);
    const form = useForm({ body: draft.body ?? '' });
    const sources = draft.sources ?? [];

    const approve = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('agent.drafts.approve', draft.id), {
            preserveScroll: true,
        });
    };

    const regenerate = () =>
        router.post(
            route('agent.drafts.regenerate', draft.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setRegenerating(true),
                onFinish: () => setRegenerating(false),
            },
        );

    if (!draft.can_review) {
        return (
            <p className="text-sm break-words whitespace-pre-wrap">
                {draft.body}
            </p>
        );
    }

    return (
        <form onSubmit={approve} noValidate className="flex flex-col gap-3">
            <Label htmlFor="draft-body" className="sr-only">
                AI draft
            </Label>
            <Textarea
                id="draft-body"
                value={form.data.body}
                onChange={(e) => {
                    form.setData('body', e.target.value);
                    form.clearErrors('body');
                }}
                className="bg-background min-h-48"
                maxLength={BODY_MAX}
                aria-invalid={!!form.errors.body}
                aria-describedby="draft-hint"
            />
            <ErrorFeedback message={form.errors.body} />
            <p id="draft-hint" className="text-muted-foreground text-xs">
                Check and edit the draft. It is sent to the customer only when
                you click Approve &amp; send.
                {draft.requester &&
                    ` Requested by ${draft.requester.name} ${formatRelative(draft.created_at)}.`}
            </p>

            {sources.length > 0 && (
                <div className="flex flex-col gap-1.5">
                    <span className="text-xs font-medium">Sources</span>
                    <ul className="flex flex-wrap gap-2">
                        {sources.map((source) => (
                            <li key={source.id}>
                                {source.url ? (
                                    <a
                                        href={source.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="bg-background inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-xs hover:underline"
                                    >
                                        <BookOpen className="size-3.5" />
                                        {source.title}
                                    </a>
                                ) : (
                                    <span className="bg-background text-muted-foreground inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-xs">
                                        <BookOpen className="size-3.5" />
                                        {source.title} (unpublished)
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {discarding ? (
                <DiscardForm
                    draft={draft}
                    onCancel={() => setDiscarding(false)}
                />
            ) : (
                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        type="submit"
                        disabled={
                            form.processing ||
                            regenerating ||
                            form.data.body.trim().length < 2
                        }
                    >
                        {form.processing ? (
                            <LoaderCircle className="animate-spin" />
                        ) : (
                            <Send />
                        )}
                        Approve &amp; send
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        disabled={form.processing || regenerating}
                        onClick={regenerate}
                    >
                        {regenerating ? (
                            <LoaderCircle className="animate-spin" />
                        ) : (
                            <RotateCcw />
                        )}
                        Regenerate
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        disabled={form.processing || regenerating}
                        onClick={() => setDiscarding(true)}
                    >
                        <Trash2 /> Discard
                    </Button>
                </div>
            )}
        </form>
    );
}

/** FR-43: a discarded draft is kept with the agent's reason. */
function DiscardForm({
    draft,
    onCancel,
}: {
    draft: ReplyDraft;
    onCancel: () => void;
}) {
    const form = useForm({ reason: '' });

    const discard = () =>
        form.post(route('agent.drafts.discard', draft.id), {
            preserveScroll: true,
        });

    return (
        <div className="bg-background flex flex-col gap-2 rounded-md border p-3">
            <Label htmlFor="discard-reason">Why are you discarding it?</Label>
            <Input
                id="discard-reason"
                value={form.data.reason}
                onChange={(e) => {
                    form.setData('reason', e.target.value);
                    form.clearErrors('reason');
                }}
                onKeyDown={(e) => {
                    // Enter must not submit the outer "Approve & send" form.
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        if (form.data.reason.trim().length >= 3) discard();
                    }
                }}
                placeholder="e.g. Wrong answer, the customer is on a different plan"
                maxLength={500}
                autoFocus
                aria-invalid={!!form.errors.reason}
            />
            <ErrorFeedback message={form.errors.reason} />
            <div className="flex gap-2">
                <Button
                    type="button"
                    variant="destructive"
                    size="sm"
                    disabled={
                        form.processing || form.data.reason.trim().length < 3
                    }
                    onClick={discard}
                >
                    {form.processing && (
                        <LoaderCircle className="animate-spin" />
                    )}
                    Discard draft
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={onCancel}
                >
                    Cancel
                </Button>
            </div>
        </div>
    );
}

function Failed({ draft, ticket }: { draft: ReplyDraft; ticket: Ticket }) {
    return (
        <div className="flex flex-col gap-3 text-sm">
            <p className="flex items-start gap-2">
                <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-500" />
                <span>
                    <span className="font-medium">
                        The AI couldn't draft a reply.
                    </span>{' '}
                    <span className="text-muted-foreground">
                        {draft.error ?? 'Something went wrong.'} You can write
                        the reply yourself below.
                    </span>
                </span>
            </p>
            <div>
                <RequestButton ticket={ticket} label="Try again" />
            </div>
        </div>
    );
}
