import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/models';
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

export function Pagination({
    links,
    meta,
}: Pick<Paginated<unknown>, 'links' | 'meta'>) {
    if (meta.last_page <= 1) return null;

    return (
        <nav
            aria-label="Pagination"
            className="flex items-center justify-between gap-4 text-sm"
        >
            <p className="text-muted-foreground">
                {meta.from}–{meta.to} of {meta.total}
            </p>
            <div className="flex items-center gap-2">
                <PageButton href={links.prev} label="Previous">
                    <ChevronLeft />
                </PageButton>
                <span className="text-muted-foreground">
                    Page {meta.current_page} of {meta.last_page}
                </span>
                <PageButton href={links.next} label="Next">
                    <ChevronRight />
                </PageButton>
            </div>
        </nav>
    );
}

function PageButton({
    href,
    label,
    children,
}: {
    href: string | null;
    label: string;
    children: React.ReactNode;
}) {
    if (!href) {
        return (
            <Button variant="outline" size="icon" disabled aria-label={label}>
                {children}
            </Button>
        );
    }

    return (
        <Button variant="outline" size="icon" asChild>
            <Link href={href} preserveScroll aria-label={label}>
                {children}
            </Link>
        </Button>
    );
}
