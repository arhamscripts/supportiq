import { cn } from '@/lib/utils';

/**
 * Article HTML rendered on the server by App\Support\Markdown, which strips
 * raw HTML and unsafe links, so it is safe to insert here.
 */
export function MarkdownContent({
    html,
    className,
}: {
    html: string;
    className?: string;
}) {
    return (
        <div
            className={cn('markdown', className)}
            dangerouslySetInnerHTML={{ __html: html }}
        />
    );
}
