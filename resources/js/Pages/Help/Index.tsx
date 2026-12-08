import { EmptyState } from '@/components/empty-state';
import { ArticleCard, AskForHelp } from '@/components/kb/help';
import { Pagination } from '@/components/pagination';
import { Input } from '@/components/ui/input';
import HelpLayout from '@/layouts/HelpLayout';
import { cn } from '@/lib/utils';
import type { HelpArticle, Paginated } from '@/types/models';
import { Head, router } from '@inertiajs/react';
import { BookOpen, Search, SearchX } from 'lucide-react';
import { FormEvent, useEffect, useRef, useState } from 'react';

interface HelpIndexProps {
    articles: Paginated<HelpArticle>;
    categories: { name: string; slug: string; count: number }[];
    filters: { q: string; category: string };
}

/**
 * Help centre (PRD §10 page 7, FR-51): search and browse published articles.
 */
export default function Index({
    articles,
    categories,
    filters,
}: HelpIndexProps) {
    const [search, setSearch] = useState(filters.q);
    const skipSearch = useRef(true);

    const apply = (next: { q?: string; category?: string }) => {
        const query = Object.fromEntries(
            Object.entries({ ...filters, ...next }).filter(([, v]) => v !== ''),
        );

        router.get(route('help.index'), query, {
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

    const submit = (e: FormEvent) => {
        e.preventDefault();
        apply({ q: search.trim() });
    };

    const searching = filters.q !== '';
    const total = categories.reduce((sum, c) => sum + c.count, 0);

    return (
        <HelpLayout breadcrumbs={[{ title: 'Help centre' }]}>
            <Head title="Help centre" />

            <div className="flex flex-1 flex-col gap-8 p-4 sm:p-8 sm:pt-6">
                <section className="bg-muted/50 flex flex-col items-center gap-4 rounded-xl border px-4 py-10 text-center">
                    <h1 className="text-3xl font-semibold tracking-tight">
                        How can we help?
                    </h1>
                    <p className="text-muted-foreground max-w-prose">
                        Search our guides for answers to common questions.
                    </p>
                    <form
                        role="search"
                        onSubmit={submit}
                        className="relative w-full max-w-xl"
                    >
                        <label htmlFor="help-search" className="sr-only">
                            Search the help centre
                        </label>
                        <Search
                            className="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                            aria-hidden
                        />
                        <Input
                            id="help-search"
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="e.g. reset password, refund, invoice"
                            maxLength={100}
                            className="bg-background h-11 pl-9 text-base"
                        />
                    </form>
                </section>

                {categories.length > 0 && (
                    <nav
                        aria-label="Categories"
                        className="flex flex-wrap gap-2"
                    >
                        <CategoryChip
                            label="All"
                            count={total}
                            active={filters.category === ''}
                            onClick={() => apply({ category: '' })}
                        />
                        {categories.map((c) => (
                            <CategoryChip
                                key={c.slug}
                                label={c.name}
                                count={c.count}
                                active={filters.category === c.slug}
                                onClick={() => apply({ category: c.slug })}
                            />
                        ))}
                    </nav>
                )}

                <section aria-live="polite" className="flex flex-col gap-4">
                    {searching && (
                        <p className="text-muted-foreground text-sm">
                            {articles.meta.total}{' '}
                            {articles.meta.total === 1 ? 'result' : 'results'}{' '}
                            for “{filters.q}”
                        </p>
                    )}

                    {articles.data.length === 0 ? (
                        searching || filters.category !== '' ? (
                            <EmptyState
                                icon={SearchX}
                                title="No articles found"
                                description="Try other words, or ask our team directly."
                                action={<AskForHelp />}
                            />
                        ) : (
                            <EmptyState
                                icon={BookOpen}
                                title="No articles yet"
                                description="Our team is still writing the guides."
                                action={<AskForHelp />}
                            />
                        )
                    ) : (
                        <>
                            <ul className="grid gap-4 md:grid-cols-2">
                                {articles.data.map((article) => (
                                    <li key={article.id}>
                                        <ArticleCard article={article} />
                                    </li>
                                ))}
                            </ul>
                            <Pagination
                                links={articles.links}
                                meta={articles.meta}
                            />
                        </>
                    )}
                </section>
            </div>
        </HelpLayout>
    );
}

function CategoryChip({
    label,
    count,
    active,
    onClick,
}: {
    label: string;
    count: number;
    active: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'flex items-center gap-2 rounded-full border px-3 py-1 text-sm transition-colors',
                active
                    ? 'bg-primary text-primary-foreground border-primary'
                    : 'hover:bg-muted',
            )}
        >
            {label}
            <span
                className={cn(
                    'text-xs',
                    active
                        ? 'text-primary-foreground/80'
                        : 'text-muted-foreground',
                )}
            >
                {count}
            </span>
        </button>
    );
}
