import { EmptyState } from '@/components/empty-state';
import { LogTicketLink as TicketLink } from '@/components/log-ticket-link';
import { Pagination } from '@/components/pagination';
import { Badge } from '@/components/ui/badge';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { formatCount, formatDateTime, formatRelative } from '@/lib/format';
import type { AiUsageLogEntry, Option, Paginated } from '@/types/models';
import { Head, router } from '@inertiajs/react';
import { Bot, CircleAlert, CircleCheck } from 'lucide-react';
import type { ReactNode } from 'react';

interface Filters {
    range: string;
    from: string;
    to: string;
    operation: string;
    status: string;
}

interface AiLogsProps {
    logs: Paginated<AiUsageLogEntry>;
    summary: {
        calls: number;
        errors: number;
        tokens: number;
        average_latency_ms: number | null;
    };
    selected: AiUsageLogEntry | null;
    filters: Filters;
    operations: Option[];
    statuses: Option[];
}

const ranges: Option[] = [
    { value: '7d', label: 'Last 7 days' },
    { value: '30d', label: 'Last 30 days' },
    { value: '90d', label: 'Last 90 days' },
    { value: 'month', label: 'This month' },
];

/**
 * AI usage log (PRD §10 page 16, FR-45). Click a row to read the call's
 * prompt and response in the drawer.
 */
export default function Index({
    logs,
    summary,
    selected,
    filters,
    operations,
    statuses,
}: AiLogsProps) {
    const query = (changes: Record<string, string | number | null>) =>
        Object.fromEntries(
            Object.entries({
                range: filters.range,
                operation: filters.operation,
                status: filters.status,
                ...changes,
            }).filter(([, value]) => value !== '' && value !== null),
        );

    const apply = (changes: Partial<Filters>) =>
        router.get(route('admin.ai-logs.index'), query(changes), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });

    // The drawer loads only the selected call, so the table keeps its place.
    const open = (id: number | null) =>
        router.get(
            route('admin.ai-logs.index'),
            query({
                page:
                    logs.meta.current_page > 1 ? logs.meta.current_page : null,
                log: id,
            }),
            { only: ['selected'], preserveState: true, preserveScroll: true },
        );

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'AI usage log' }]}>
            <Head title="AI usage log" />

            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-col gap-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        AI usage log
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        Every call to the AI provider, newest first.
                    </p>
                </div>

                <div
                    role="search"
                    aria-label="Filter AI calls"
                    className="bg-card flex flex-wrap items-end gap-3 rounded-xl border p-4"
                >
                    <Filter
                        id="log-range"
                        label="Date range"
                        value={filters.range}
                        options={ranges}
                        onChange={(range) => apply({ range })}
                    />
                    <Filter
                        id="log-operation"
                        label="Operation"
                        value={filters.operation}
                        options={operations}
                        any="All operations"
                        onChange={(operation) => apply({ operation })}
                    />
                    <Filter
                        id="log-status"
                        label="Status"
                        value={filters.status}
                        options={statuses}
                        any="Any status"
                        onChange={(status) => apply({ status })}
                    />
                </div>

                <dl
                    aria-label="Totals for these filters"
                    className="grid grid-cols-2 gap-4 sm:grid-cols-4"
                >
                    <Total label="Calls" value={formatCount(summary.calls)} />
                    <Total label="Errors" value={formatCount(summary.errors)} />
                    <Total label="Tokens" value={formatCount(summary.tokens)} />
                    <Total
                        label="Average latency"
                        value={
                            summary.average_latency_ms === null
                                ? '—'
                                : formatLatency(summary.average_latency_ms)
                        }
                    />
                </dl>

                {logs.data.length === 0 ? (
                    <EmptyState
                        icon={Bot}
                        title="No AI calls match these filters"
                        description="Try a longer date range or another operation."
                    />
                ) : (
                    <div className="bg-card overflow-x-auto rounded-xl border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>When</TableHead>
                                    <TableHead>Operation</TableHead>
                                    <TableHead>Ticket</TableHead>
                                    <TableHead>Requested by</TableHead>
                                    <TableHead className="text-right">
                                        Tokens
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Latency
                                    </TableHead>
                                    <TableHead>Status</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {logs.data.map((log) => (
                                    <TableRow
                                        key={log.id}
                                        className="cursor-pointer"
                                        onClick={() => open(log.id)}
                                    >
                                        <TableCell className="whitespace-nowrap">
                                            <button
                                                type="button"
                                                className="focus-visible:ring-ring rounded-sm text-left underline-offset-4 outline-none hover:underline focus-visible:ring-2"
                                                title={formatDateTime(
                                                    log.created_at,
                                                )}
                                                aria-label={`Open the ${log.operation_label} call from ${formatDateTime(log.created_at)}`}
                                                onClick={(event) => {
                                                    event.stopPropagation();
                                                    open(log.id);
                                                }}
                                            >
                                                {formatRelative(log.created_at)}
                                            </button>
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            {log.operation_label}
                                        </TableCell>
                                        <TableCell className="whitespace-nowrap">
                                            <TicketLink ticket={log.ticket} />
                                        </TableCell>
                                        <TableCell className="text-muted-foreground whitespace-nowrap">
                                            {log.user?.name ?? 'System'}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatCount(log.total_tokens)}
                                        </TableCell>
                                        <TableCell className="text-right whitespace-nowrap tabular-nums">
                                            {formatLatency(log.latency_ms)}
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge status={log.status} />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}

                <Pagination links={logs.links} meta={logs.meta} />
            </div>

            <Sheet
                open={selected !== null}
                onOpenChange={(isOpen) => !isOpen && open(null)}
            >
                <SheetContent className="w-full gap-0 overflow-y-auto sm:max-w-2xl">
                    {selected && <LogDetail log={selected} />}
                </SheetContent>
            </Sheet>
        </AuthenticatedLayout>
    );
}

function LogDetail({ log }: { log: AiUsageLogEntry }) {
    return (
        <>
            <SheetHeader>
                <SheetTitle className="flex items-center gap-2">
                    {log.operation_label}
                    <StatusBadge status={log.status} />
                </SheetTitle>
                <SheetDescription>
                    {formatDateTime(log.created_at)} · {log.model}
                </SheetDescription>
            </SheetHeader>

            <div className="flex flex-col gap-6 px-4 pb-6">
                <dl className="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                    <Detail label="Ticket">
                        <TicketLink ticket={log.ticket} />
                    </Detail>
                    <Detail label="Requested by">
                        {log.user?.name ?? 'System'}
                    </Detail>
                    <Detail label="Latency">
                        {formatLatency(log.latency_ms)}
                    </Detail>
                    <Detail label="Prompt tokens">
                        {formatCount(log.prompt_tokens ?? 0)}
                    </Detail>
                    <Detail label="Completion tokens">
                        {formatCount(log.completion_tokens ?? 0)}
                    </Detail>
                    <Detail label="Total tokens">
                        {formatCount(log.total_tokens)}
                    </Detail>
                </dl>

                {log.error && (
                    <div className="border-destructive/40 bg-destructive/5 rounded-md border p-3 text-sm">
                        <p className="text-destructive flex items-center gap-1.5 font-medium">
                            <CircleAlert className="size-4" aria-hidden />
                            Error
                        </p>
                        <p className="mt-1 break-words">{log.error}</p>
                    </div>
                )}

                <Block title="Prompt" text={log.prompt ?? ''} />
                <Block
                    title="Response"
                    text={log.response ?? 'No response was received.'}
                />
            </div>
        </>
    );
}

function Block({ title, text }: { title: string; text: string }) {
    return (
        <section className="flex flex-col gap-2">
            <h3 className="text-sm font-medium">{title}</h3>
            <pre className="bg-muted max-h-96 overflow-auto rounded-md p-3 text-xs leading-relaxed break-words whitespace-pre-wrap">
                {text}
            </pre>
        </section>
    );
}

function Detail({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-0.5">
            <dt className="text-muted-foreground text-xs">{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}

function Total({ label, value }: { label: string; value: string }) {
    return (
        <div className="bg-card flex flex-col gap-1 rounded-xl border p-4">
            <dt className="text-muted-foreground text-xs">{label}</dt>
            <dd className="text-xl font-semibold">{value}</dd>
        </div>
    );
}

function Filter({
    id,
    label,
    value,
    options,
    any,
    onChange,
}: {
    id: string;
    label: string;
    value: string;
    options: Option[];
    any?: string;
    onChange: (value: string) => void;
}) {
    return (
        <div className="flex min-w-40 flex-1 flex-col gap-1.5 sm:flex-none">
            <Label htmlFor={id} className="text-xs">
                {label}
            </Label>
            <NativeSelect
                id={id}
                value={value}
                onChange={(e) => onChange(e.target.value)}
            >
                {any && <option value="">{any}</option>}
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </NativeSelect>
        </div>
    );
}

function StatusBadge({ status }: { status: AiUsageLogEntry['status'] }) {
    return status === 'success' ? (
        <Badge variant="outline">
            <CircleCheck className="text-emerald-600 dark:text-emerald-400" />
            Success
        </Badge>
    ) : (
        <Badge variant="outline" className="border-destructive/40">
            <CircleAlert className="text-destructive" />
            Error
        </Badge>
    );
}

function formatLatency(ms: number): string {
    return ms < 1000 ? `${ms} ms` : `${(ms / 1000).toFixed(1)} s`;
}
