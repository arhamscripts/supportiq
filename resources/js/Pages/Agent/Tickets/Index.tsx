import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import { StaffTicketTable } from '@/components/tickets/staff-ticket-table';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import type {
    Paginated,
    StaffOptions,
    Ticket,
    TicketFilterValues,
} from '@/types/models';
import { Head, router } from '@inertiajs/react';
import { SearchX, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface QueueProps {
    tickets: Paginated<Ticket>;
    filters: TicketFilterValues;
    options: StaffOptions;
}

/** Values that need no query-string entry. */
const defaults: TicketFilterValues = {
    q: '',
    status: 'active',
    priority: '',
    category: '',
    assignee: '',
    sort: 'updated',
};

/**
 * Ticket queue (PRD §10 page 9, FR-20): filter, search and paginate.
 */
export default function Index({ tickets, filters, options }: QueueProps) {
    const [search, setSearch] = useState(filters.q);
    // Skips the debounced search: on mount, and after "Clear filters" (which
    // already navigated; a late search apply would restore the old filters).
    const skipSearch = useRef(true);

    const apply = (changes: Partial<TicketFilterValues>) => {
        const next = { ...filters, ...changes };
        const query = Object.fromEntries(
            Object.entries(next).filter(
                ([key, value]) =>
                    value !== '' &&
                    value !== defaults[key as keyof TicketFilterValues],
            ),
        );

        // A new filter starts again at page 1.
        router.get(route('agent.tickets.index'), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    // Search as you type, after a short pause.
    useEffect(() => {
        if (skipSearch.current) {
            skipSearch.current = false;
            return;
        }
        if (search.trim() === filters.q) return;

        const timer = setTimeout(() => apply({ q: search.trim() }), 300);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const filtered = (Object.keys(defaults) as (keyof TicketFilterValues)[])
        .filter((key) => key !== 'sort')
        .some((key) => filters[key] !== defaults[key]);

    const select = (
        id: keyof TicketFilterValues,
        label: string,
        children: React.ReactNode,
    ) => (
        <div className="flex min-w-36 flex-1 flex-col gap-1.5">
            <Label htmlFor={`filter-${id}`} className="text-xs">
                {label}
            </Label>
            <NativeSelect
                id={`filter-${id}`}
                value={filters[id]}
                onChange={(e) => apply({ [id]: e.target.value })}
            >
                {children}
            </NativeSelect>
        </div>
    );

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'Ticket queue' }]}>
            <Head title="Ticket queue" />

            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-wrap items-baseline justify-between gap-2">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Ticket queue
                    </h1>
                    <p
                        className="text-muted-foreground text-sm"
                        aria-live="polite"
                    >
                        {tickets.meta.total}{' '}
                        {tickets.meta.total === 1 ? 'ticket' : 'tickets'}
                    </p>
                </div>

                <div
                    role="search"
                    aria-label="Filter tickets"
                    className="bg-card flex flex-col gap-3 rounded-xl border p-4"
                >
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="filter-q" className="text-xs">
                            Search
                        </Label>
                        <Input
                            id="filter-q"
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Subject, description or reference (SIQ-000123)"
                            maxLength={100}
                        />
                    </div>
                    <div className="flex flex-wrap items-end gap-3">
                        {select(
                            'status',
                            'Status',
                            <>
                                <option value="active">Active</option>
                                <option value="all">All statuses</option>
                                {options.statuses.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </>,
                        )}
                        {select(
                            'priority',
                            'Priority',
                            <>
                                <option value="">Any priority</option>
                                {options.priorities.map((p) => (
                                    <option key={p.value} value={p.value}>
                                        {p.label}
                                    </option>
                                ))}
                            </>,
                        )}
                        {select(
                            'category',
                            'Category',
                            <>
                                <option value="">Any category</option>
                                {options.categories.map((c) => (
                                    <option key={c.id} value={String(c.id)}>
                                        {c.name}
                                    </option>
                                ))}
                            </>,
                        )}
                        {select(
                            'assignee',
                            'Assignee',
                            <>
                                <option value="">Anyone</option>
                                <option value="me">Me</option>
                                <option value="unassigned">Unassigned</option>
                                {options.agents.map((a) => (
                                    <option key={a.id} value={String(a.id)}>
                                        {a.name}
                                    </option>
                                ))}
                            </>,
                        )}
                        {select(
                            'sort',
                            'Sort by',
                            <>
                                <option value="updated">
                                    Recently updated
                                </option>
                                <option value="priority">Most urgent</option>
                                <option value="oldest">Oldest first</option>
                            </>,
                        )}
                        {filtered && (
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    if (search !== '')
                                        skipSearch.current = true;
                                    setSearch('');
                                    apply({ ...defaults, sort: filters.sort });
                                }}
                            >
                                <X /> Clear filters
                            </Button>
                        )}
                    </div>
                </div>

                {tickets.data.length === 0 ? (
                    <EmptyState
                        icon={SearchX}
                        title="No tickets match"
                        description={
                            filtered
                                ? 'Try a different search or clear the filters.'
                                : 'There are no active tickets right now.'
                        }
                    />
                ) : (
                    <>
                        <StaffTicketTable tickets={tickets.data} />
                        <Pagination links={tickets.links} meta={tickets.meta} />
                    </>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
