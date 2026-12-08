import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/format';
import type { PageProps, User } from '@/types';
import type { HelpArticle } from '@/types/models';
import { Link, usePage } from '@inertiajs/react';

/** An article in the help centre list and the "Related articles" list. */
export function ArticleCard({ article }: { article: HelpArticle }) {
    return (
        <Link
            href={route('help.show', article.slug)}
            className="hover:bg-muted/50 focus-visible:ring-ring flex h-full flex-col gap-2 rounded-xl border p-5 transition-colors focus-visible:ring-2 focus-visible:outline-none"
        >
            {article.category && (
                <span className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                    {article.category.name}
                </span>
            )}
            <h2 className="font-semibold">{article.title}</h2>
            <p className="text-muted-foreground line-clamp-2 text-sm">
                {article.excerpt}
            </p>
            <span className="text-muted-foreground mt-auto pt-1 text-xs">
                Updated {formatDate(article.updated_at)}
            </span>
        </Link>
    );
}

/**
 * Link to open a ticket. Guests are sent to log in first (the route needs
 * an account); staff don't open tickets here, so they see nothing.
 */
export function AskForHelp() {
    if (!useCanAskForHelp()) return null;

    return (
        <Button asChild size="sm">
            <Link href={route('tickets.create')}>Contact support</Link>
        </Button>
    );
}

/** Guests and customers can open tickets; staff can't. */
export function useCanAskForHelp(): boolean {
    const user = usePage<PageProps>().props.auth.user as User | null;

    return !user || user.role === 'customer';
}
