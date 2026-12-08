import { EmptyState } from '@/components/empty-state';
import { KbStatusBadge } from '@/components/kb/kb-status-badge';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { formatDateTime, formatRelative } from '@/lib/format';
import { cn } from '@/lib/utils';
import type {
    KbArticle,
    KbArticleStatusValue,
    KbFilterValues,
    Paginated,
} from '@/types/models';
import { Head, Link, router } from '@inertiajs/react';
import { BookOpen, Plus, SearchX, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface KbIndexProps {
    articles: Paginated<KbArticle>;
    filters: KbFilterValues;
    counts: Record<KbArticleStatusValue, number>;
    categories: { id: number; name: string }[];
}

const defaults: KbFilterValues = { q: '', status: 'all', category: '' };

const tabs: { value: KbFilterValues['status']; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'published', label: 'Published' },
    { value: 'draft', label: 'Drafts' },
    { value: 'archived', label: 'Archived' },
];

/**
 * Knowledge base list for agents and admins (PRD §10 page 11, FR-50).
 */
export default function Index({
    articles,
    filters,
    counts,
    categories,
}: KbIndexProps) {
    const [search, setSearch] = useState(filters.q);
    // Same as the ticket queue: skip the debounced search on mount and
    // after "Clear filters", which has already navigated.
    const skipSearch = useRef(true);

    const apply = (changes: Partial<KbFilterValues>) => {
        const next = { ...filters, ...changes };
        const query = Object.fromEntries(
            Object.entries(next).filter(
                ([key, value]) =>
                    value !== '' &&
                    value !== defaults[key as keyof KbFilterValues],
            ),
        );

        router.get(route('kb.index'), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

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

    const total = Object.values(counts).reduce((sum, n) => sum + n, 0);
    const filtered = filters.q !== '' || filters.category !== '';

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'Knowledge base' }]}>
            <Head title="Knowledge base" />

            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Knowledge base
                        </h1>
                        <p className="text-muted-foreground text-sm">
                            Published articles appear in the help centre.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={route('kb.create')}>
                            <Plus /> New article
                        </Link>
                    </Button>
                </div>

                <div
                    role="tablist"
                    aria-label="Article status"
                    className="flex flex-wrap gap-1 border-b"
                >
                    {tabs.map((tab) => {
                        const count =
                            tab.value === 'all' ? total : counts[tab.value];
                        const active = filters.status === tab.value;

                        return (
                            <button
                                key={tab.value}
                                type="button"
                                role="tab"
                                aria-selected={active}
                                onClick={() => apply({ status: tab.value })}
                                className={cn(
                                    '-mb-px flex items-center gap-2 border-b-2 px-3 py-2 text-sm font-medium transition-colors',
                                    active
                                        ? 'border-primary text-foreground'
                                        : 'text-muted-foreground hover:text-foreground border-transparent',
                                )}
                            >
                                {tab.label}
                                <span className="bg-muted text-muted-foreground rounded-full px-2 py-0.5 text-xs">
                                    {count}
                                </span>
                            </button>
                        );
                    })}
                </div>

                <div
                    role="search"
                    aria-label="Filter articles"
                    className="flex flex-wrap items-end gap-3"
                >
                    <div className="flex min-w-60 flex-[3] flex-col gap-1.5">
                        <Label htmlFor="filter-q" className="text-xs">
                            Search
                        </Label>
                        <Input
                            id="filter-q"
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Title or text"
                            maxLength={100}
                        />
                    </div>
                    <div className="flex min-w-44 flex-1 flex-col gap-1.5">
                        <Label htmlFor="filter-category" className="text-xs">
                            Category
                        </Label>
                        <NativeSelect
                            id="filter-category"
                            value={filters.category}
                            onChange={(e) =>
                                apply({ category: e.target.value })
                            }
                        >
                            <option value="">Any category</option>
                            {categories.map((c) => (
                                <option key={c.id} value={String(c.id)}>
                                    {c.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </div>
                    {filtered && (
                        <Button
                            variant="ghost"
                            onClick={() => {
                                if (search !== '') skipSearch.current = true;
                                setSearch('');
                                apply({ q: '', category: '' });
                            }}
                        >
                            <X /> Clear filters
                        </Button>
                    )}
                </div>

                {articles.data.length === 0 ? (
                    filtered || filters.status !== 'all' ? (
                        <EmptyState
                            icon={SearchX}
                            title="No articles match"
                            description="Try a different search, status or category."
                        />
                    ) : (
                        <EmptyState
                            icon={BookOpen}
                            title="No articles yet"
                            description="Write the first article to start the help centre."
                            action={
                                <Button asChild size="sm">
                                    <Link href={route('kb.create')}>
                                        <Plus /> New article
                                    </Link>
                                </Button>
                            }
                        />
                    )
                ) : (
                    <>
                        <div className="rounded-xl border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="pl-4">
                                            Article
                                        </TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead className="hidden lg:table-cell">
                                            Category
                                        </TableHead>
                                        <TableHead className="hidden xl:table-cell">
                                            Author
                                        </TableHead>
                                        <TableHead className="pr-4 text-right">
                                            Updated
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {articles.data.map((article) => (
                                        <TableRow key={article.id}>
                                            <TableCell className="max-w-96 pl-4">
                                                <Link
                                                    href={route(
                                                        'kb.edit',
                                                        article.id,
                                                    )}
                                                    className="block truncate font-medium hover:underline"
                                                >
                                                    {article.title}
                                                </Link>
                                                {article.tags.length > 0 && (
                                                    <span className="text-muted-foreground block truncate text-xs">
                                                        {article.tags.join(
                                                            ' · ',
                                                        )}
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <KbStatusBadge
                                                    status={article.status}
                                                />
                                            </TableCell>
                                            <TableCell className="hidden lg:table-cell">
                                                {article.category?.name ?? '—'}
                                            </TableCell>
                                            <TableCell className="hidden xl:table-cell">
                                                {article.author?.name ?? (
                                                    <span className="text-muted-foreground">
                                                        Deleted user
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground pr-4 text-right whitespace-nowrap">
                                                <time
                                                    dateTime={
                                                        article.updated_at
                                                    }
                                                    title={formatDateTime(
                                                        article.updated_at,
                                                    )}
                                                >
                                                    {formatRelative(
                                                        article.updated_at,
                                                    )}
                                                </time>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                        <Pagination
                            links={articles.links}
                            meta={articles.meta}
                        />
                    </>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
