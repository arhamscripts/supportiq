import { PriorityBadge } from '@/components/tickets/ticket-badges';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import ErrorFeedback from '@/components/ui/error-feedback';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { formatRelative } from '@/lib/format';
import type { StaffOptions, Ticket, Triage } from '@/types/models';
import { router, useForm, usePage, usePoll } from '@inertiajs/react';
import {
    Check,
    LoaderCircle,
    Pencil,
    RotateCcw,
    Sparkles,
    TriangleAlert,
    X,
} from 'lucide-react';
import { FormEvent, useState } from 'react';

const SUMMARY_MAX = 300;

/**
 * AI triage on the ticket workspace (PRD §10 page 10, FR-31, FR-32).
 * Labelled "AI suggestion" (§6.4 transparency); nothing changes on the
 * ticket until an agent accepts.
 */
export function TriageCard({
    triage,
    aiEnabled,
    ticket,
    options,
    canUpdate,
}: {
    triage: Triage | null;
    aiEnabled: boolean;
    ticket: Ticket;
    options: StaffOptions;
    canUpdate: boolean;
}) {
    const canRun = aiEnabled && canUpdate;

    // No triage yet: the ticket came in while AI was off.
    if (!triage && !canRun) return null;

    return (
        <Card className="gap-4" aria-busy={triage?.state === 'running'}>
            <CardHeader>
                <CardTitle className="flex items-center justify-between gap-2 text-base">
                    <span className="flex items-center gap-2">
                        <Sparkles className="size-4 text-violet-500" />
                        AI triage
                    </span>
                    <Badge
                        variant="outline"
                        className="border-violet-300 text-violet-700 dark:border-violet-800 dark:text-violet-300"
                    >
                        AI suggestion
                    </Badge>
                </CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-3 text-sm">
                {!triage ? (
                    <>
                        <p className="text-muted-foreground">
                            This ticket hasn't been triaged by the AI.
                        </p>
                        <RetryButton ticket={ticket} label="Run AI triage" />
                    </>
                ) : triage.state === 'running' ? (
                    <Running />
                ) : triage.state === 'ready' ? (
                    <Ready triage={triage} ticket={ticket} options={options} />
                ) : triage.state === 'failed' ? (
                    <>
                        <p className="flex items-start gap-2">
                            <TriangleAlert className="mt-0.5 size-4 shrink-0 text-amber-500" />
                            <span>
                                <span className="font-medium">
                                    Triage unavailable.
                                </span>{' '}
                                <span className="text-muted-foreground">
                                    The AI couldn't triage this ticket. Set the
                                    category and priority yourself.
                                </span>
                            </span>
                        </p>
                        {canRun && <RetryButton ticket={ticket} />}
                    </>
                ) : (
                    <Reviewed triage={triage} />
                )}
            </CardContent>
        </Card>
    );
}

/** Checks every 3 seconds until the job has finished. */
function Running() {
    usePoll(3000, { only: ['triage'] });

    return (
        <p className="text-muted-foreground flex items-center gap-2">
            <LoaderCircle className="size-4 animate-spin" />
            The AI is reading this ticket…
        </p>
    );
}

function Ready({
    triage,
    ticket,
    options,
}: {
    triage: Triage;
    ticket: Ticket;
    options: StaffOptions;
}) {
    const [editing, setEditing] = useState(false);
    const form = useForm({
        category_id: triage.category ? String(triage.category.id) : '',
        priority: triage.priority?.value ?? ticket.priority.value,
        summary: triage.summary ?? '',
    });
    // "Already reviewed" comes back as a page error after Dismiss.
    const pageErrors = usePage().props.errors as Record<string, string>;
    const errors = {
        ...pageErrors,
        ...form.errors,
    } as Record<string, string | undefined>;

    const accept = (e?: FormEvent) => {
        e?.preventDefault();
        form.post(route('agent.triage.accept', triage.id), {
            preserveScroll: true,
        });
    };

    const dismiss = () =>
        router.post(
            route('agent.triage.dismiss', triage.id),
            {},
            { preserveScroll: true },
        );

    if (editing) {
        return (
            <form onSubmit={accept} className="flex flex-col gap-3">
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="triage-category" className="text-xs">
                        Category
                    </Label>
                    <NativeSelect
                        id="triage-category"
                        value={form.data.category_id}
                        onChange={(e) =>
                            form.setData('category_id', e.target.value)
                        }
                        required
                    >
                        <option value="" disabled>
                            Choose a category
                        </option>
                        {options.categories.map((c) => (
                            <option key={c.id} value={String(c.id)}>
                                {c.name}
                            </option>
                        ))}
                    </NativeSelect>
                    <ErrorFeedback message={errors.category_id} />
                </div>
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="triage-priority" className="text-xs">
                        Priority
                    </Label>
                    <NativeSelect
                        id="triage-priority"
                        value={form.data.priority}
                        onChange={(e) =>
                            form.setData(
                                'priority',
                                e.target.value as typeof form.data.priority,
                            )
                        }
                    >
                        {options.priorities.map((p) => (
                            <option key={p.value} value={p.value}>
                                {p.label}
                            </option>
                        ))}
                    </NativeSelect>
                </div>
                <div className="flex flex-col gap-1.5">
                    <Label htmlFor="triage-summary" className="text-xs">
                        Summary
                    </Label>
                    <Textarea
                        id="triage-summary"
                        value={form.data.summary}
                        onChange={(e) =>
                            form.setData('summary', e.target.value)
                        }
                        maxLength={SUMMARY_MAX}
                        rows={4}
                        required
                    />
                    <ErrorFeedback message={errors.summary} />
                </div>
                <ErrorFeedback message={errors.triage} />
                <div className="flex gap-2">
                    <Button type="submit" size="sm" disabled={form.processing}>
                        <Check /> Apply
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        onClick={() => {
                            form.reset();
                            form.clearErrors();
                            setEditing(false);
                        }}
                    >
                        Cancel
                    </Button>
                </div>
            </form>
        );
    }

    const categoryChanges =
        triage.category && triage.category.id !== ticket.category?.id;
    const priorityChanges =
        triage.priority && triage.priority.value !== ticket.priority.value;

    return (
        <>
            <dl className="grid grid-cols-[auto_1fr] items-center gap-x-3 gap-y-2">
                <dt className="text-muted-foreground">Category</dt>
                <dd>
                    {triage.category?.name ?? (
                        <span className="text-muted-foreground">
                            No longer exists
                        </span>
                    )}
                    {categoryChanges && (
                        <span className="text-muted-foreground block text-xs">
                            Now: {ticket.category?.name ?? 'none'}
                        </span>
                    )}
                </dd>
                <dt className="text-muted-foreground">Priority</dt>
                <dd>
                    {triage.priority && (
                        <PriorityBadge priority={triage.priority} />
                    )}
                    {priorityChanges && (
                        <span className="text-muted-foreground block text-xs">
                            Now: {ticket.priority.label}
                        </span>
                    )}
                </dd>
            </dl>
            {triage.summary && (
                <p className="bg-muted/50 rounded-md p-3 leading-relaxed">
                    {triage.summary}
                </p>
            )}
            <ErrorFeedback message={errors.triage} />
            {triage.can_review && (
                <div className="flex flex-wrap gap-2">
                    <Button
                        size="sm"
                        onClick={() => accept()}
                        disabled={form.processing || !triage.category}
                    >
                        <Check /> Accept
                    </Button>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => setEditing(true)}
                    >
                        <Pencil /> Edit
                    </Button>
                    <Button size="sm" variant="ghost" onClick={dismiss}>
                        <X /> Dismiss
                    </Button>
                </div>
            )}
        </>
    );
}

function Reviewed({ triage }: { triage: Triage }) {
    const verb = {
        accepted: 'Accepted',
        edited: 'Edited and applied',
        dismissed: 'Dismissed',
    }[triage.state as 'accepted' | 'edited' | 'dismissed'];

    return (
        <>
            {triage.state !== 'dismissed' && triage.summary && (
                <p className="leading-relaxed">{triage.summary}</p>
            )}
            <p className="text-muted-foreground text-xs">
                {verb}
                {triage.reviewer && ` by ${triage.reviewer.name}`}
                {triage.reviewed_at &&
                    ` · ${formatRelative(triage.reviewed_at)}`}
            </p>
        </>
    );
}

function RetryButton({
    ticket,
    label = 'Try again',
}: {
    ticket: Ticket;
    label?: string;
}) {
    const [busy, setBusy] = useState(false);

    return (
        <Button
            size="sm"
            variant="outline"
            className="w-fit"
            disabled={busy}
            onClick={() =>
                router.post(
                    route('agent.tickets.triage.retry', ticket.id),
                    {},
                    {
                        preserveScroll: true,
                        onStart: () => setBusy(true),
                        onFinish: () => setBusy(false),
                    },
                )
            }
        >
            <RotateCcw /> {label}
        </Button>
    );
}
