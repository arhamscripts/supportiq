import {
    ArticleCard,
    AskForHelp,
    useCanAskForHelp,
} from '@/components/kb/help';
import { MarkdownContent } from '@/components/kb/markdown-content';
import { Badge } from '@/components/ui/badge';
import HelpLayout from '@/layouts/HelpLayout';
import { formatDate } from '@/lib/format';
import type { HelpArticle } from '@/types/models';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

interface HelpShowProps {
    article: HelpArticle;
    /** Rendered and sanitised by App\Support\Markdown. */
    html: string;
    related: HelpArticle[];
}

/**
 * A published help centre article (PRD §10 page 7, FR-51).
 */
export default function Show({ article, html, related }: HelpShowProps) {
    const canAskForHelp = useCanAskForHelp();

    return (
        <HelpLayout
            breadcrumbs={[
                { title: 'Help centre', href: route('help.index') },
                { title: article.title },
            ]}
        >
            <Head title={article.title} />

            <div className="flex flex-1 flex-col gap-10 p-4 sm:p-8 sm:pt-6">
                <article className="mx-auto flex w-full max-w-3xl flex-col gap-6">
                    <Link
                        href={route('help.index')}
                        className="text-muted-foreground hover:text-foreground flex w-fit items-center gap-1 text-sm"
                    >
                        <ArrowLeft className="size-4" /> All articles
                    </Link>

                    <header className="flex flex-col gap-2 border-b pb-6">
                        {article.category && (
                            <Link
                                href={route('help.index', {
                                    category: article.category.slug,
                                })}
                                className="text-muted-foreground hover:text-foreground w-fit text-xs font-medium tracking-wide uppercase"
                            >
                                {article.category.name}
                            </Link>
                        )}
                        <h1 className="text-3xl font-semibold tracking-tight">
                            {article.title}
                        </h1>
                        <p className="text-muted-foreground text-sm">
                            Updated {formatDate(article.updated_at)}
                        </p>
                    </header>

                    <MarkdownContent html={html} />

                    {article.tags.length > 0 && (
                        <ul
                            aria-label="Tags"
                            className="flex flex-wrap gap-1.5"
                        >
                            {article.tags.map((tag) => (
                                <li key={tag}>
                                    <Badge variant="secondary">{tag}</Badge>
                                </li>
                            ))}
                        </ul>
                    )}

                    {canAskForHelp && (
                        <aside className="bg-muted/50 flex flex-wrap items-center justify-between gap-3 rounded-xl border p-5">
                            <div>
                                <p className="font-medium">Still need help?</p>
                                <p className="text-muted-foreground text-sm">
                                    Open a ticket and our support team will get
                                    back to you.
                                </p>
                            </div>
                            <AskForHelp />
                        </aside>
                    )}
                </article>

                {related.length > 0 && (
                    <section
                        aria-labelledby="related-heading"
                        className="mx-auto flex w-full max-w-3xl flex-col gap-4"
                    >
                        <h2
                            id="related-heading"
                            className="text-lg font-semibold"
                        >
                            Related articles
                        </h2>
                        <ul className="grid gap-4 sm:grid-cols-2">
                            {related.map((item) => (
                                <li key={item.id}>
                                    <ArticleCard article={item} />
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </HelpLayout>
    );
}
