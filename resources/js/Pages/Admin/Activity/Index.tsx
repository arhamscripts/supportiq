import { EmptyState } from '@/components/empty-state';
import { LogTicketLink } from '@/components/log-ticket-link';
import { Pagination } from '@/components/pagination';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { formatDate, formatDateTime } from '@/lib/format';
import type { Activity, Option, Paginated } from '@/types/models';
import { Head, router } from '@inertiajs/react';
import { History } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface Filters {
    range: string;
    from: string;
    to: string;
    type: string;
    actor: string;
    ticket: string;
}

interface ActivityProps {
    activities: Paginated<Activity>;
    filters: Filters;
    types: Option[];
    actors: Option[];
}

const ranges: Option[] = [
    { value: '7d', label: 'Last 7 days' },
    { value: '30d', label: 'Last 30 days' },
    { value: '90d', label: 'Last 90 days' },
    { value: 'month', label: 'This month' },
];

const time = new Intl.DateTimeFormat(undefined, { timeStyle: 'short' });

/**
 * Global activity log (PRD §10 page 17, FR-62): every ticket change, by
 * whom and when, newest first and grouped by day.
 */
export default function Index({
    activities,
    filters,
    types,
    actors,
}: ActivityProps) {
    const [ticket, setTicket] = useState(filters.ticket);
    const firstRender = useRef(true);

    const apply = (changes: Partial<Filters>) => {
        const query = Object.fromEntries(
            Object.entries({
                range: filters.range,
                type: filters.type,
                actor: filters.actor,
                ticket: filters.ticket,
                ...changes,
            }).filter(([, value]) => value !== ''),
        );
        router.get(route('admin.activity.index'), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return;
        }
        if (ticket.trim() === filters.ticket) return;

        const timer = setTimeout(() => apply({ ticket: ticket.trim() }), 300);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [ticket]);

    const days = groupByDay(activities.data);

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'Activity log' }]}>
            <Head title="Activity log" />

            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-wrap items-baseline justify-between gap-2">
                    <div className="flex flex-col gap-1">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Activity log
                        </h1>
                        <p className="text-muted-foreground text-sm">
                            Every change to every ticket, newest first.
                        </p>
                    </div>
                    <p
                        className="text-muted-foreground text-sm"
                        aria-live="polite"
                    >
                        {activities.meta.total}{' '}
                        {activities.meta.total === 1 ? 'entry' : 'entries'}
                    </p>
                </div>

                <div
                    role="search"
                    aria-label="Filter activity"
                    className="bg-card flex flex-wrap items-end gap-3 rounded-xl border p-4"
                >
                    <Select
                        id="activity-range"
                        label="Date range"
                        value={filters.range}
                        options={ranges}
                        onChange={(range) => apply({ range })}
                    />
                    <Select
                        id="activity-type"
                        label="Change"
                        value={filters.type}
                        options={types}
                        any="All changes"
                        onChange={(type) => apply({ type })}
                    />
                    <Select
                        id="activity-actor"
                        label="By"
                        value={filters.actor}
                        options={actors}
                        any="Anyone"
                        onChange={(actor) => apply({ actor })}
                    />
                    <div className="flex min-w-40 flex-1 flex-col gap-1.5">
                        <Label htmlFor="activity-ticket" className="text-xs">
                            Ticket
                        </Label>
                        <Input
                            id="activity-ticket"
                            type="search"
                            value={ticket}
                            onChange={(e) => setTicket(e.target.value)}
                            placeholder="SIQ-000061 or 61"
                            maxLength={20}
                        />
                    </div>
                </div>

                {days.length === 0 ? (
                    <EmptyState
                        icon={History}
                        title="No activity matches these filters"
                        description="Try a longer date range or clear a filter."
                    />
                ) : (
                    <div className="flex flex-col gap-6">
                        {days.map((day) => (
                            <section
                                key={day.key}
                                aria-labelledby={`day-${day.key}`}
                                className="flex flex-col gap-2"
                            >
                                <h2
                                    id={`day-${day.key}`}
                                    className="text-muted-foreground text-sm font-medium"
                                >
                                    {day.label}
                                </h2>
                                <ol className="bg-card divide-y rounded-xl border">
                                    {day.entries.map((entry) => (
                                        <li
                                            key={entry.id}
                                            className="flex flex-col gap-1 px-4 py-3 text-sm sm:flex-row sm:items-baseline sm:gap-4"
                                        >
                                            <time
                                                dateTime={entry.created_at}
                                                title={formatDateTime(
                                                    entry.created_at,
                                                )}
                                                className="text-muted-foreground w-16 shrink-0 tabular-nums"
                                            >
                                                {time.format(
                                                    new Date(entry.created_at),
                                                )}
                                            </time>
                                            <p className="min-w-0 flex-1">
                                                <span className="font-medium">
                                                    {entry.actor?.name ??
                                                        'System'}
                                                </span>{' '}
                                                {entry.description}
                                            </p>
                                            <p className="text-muted-foreground flex min-w-0 shrink-0 items-baseline gap-1.5 sm:max-w-72">
                                                <LogTicketLink
                                                    ticket={entry.ticket}
                                                />
                                                {entry.ticket && (
                                                    <span className="truncate">
                                                        {entry.ticket.subject}
                                                    </span>
                                                )}
                                            </p>
                                        </li>
                                    ))}
                                </ol>
                            </section>
                        ))}
                    </div>
                )}

                <Pagination links={activities.links} meta={activities.meta} />
            </div>
        </AuthenticatedLayout>
    );
}

function Select({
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

/** Entries are newest first, so each day's group keeps that order. */
function groupByDay(entries: Activity[]) {
    const days: { key: string; label: string; entries: Activity[] }[] = [];

    for (const entry of entries) {
        const date = new Date(entry.created_at);
        // Local calendar day; also used in element ids, so no spaces.
        const key = `${date.getFullYear()}-${date.getMonth() + 1}-${date.getDate()}`;
        const last = days[days.length - 1];

        if (last?.key === key) {
            last.entries.push(entry);
        } else {
            days.push({ key, label: dayLabel(date), entries: [entry] });
        }
    }

    return days;
}

function dayLabel(date: Date): string {
    const today = new Date();
    const yesterday = new Date();
    yesterday.setDate(today.getDate() - 1);

    if (date.toDateString() === today.toDateString()) return 'Today';
    if (date.toDateString() === yesterday.toDateString()) return 'Yesterday';

    return formatDate(date.toISOString());
}
