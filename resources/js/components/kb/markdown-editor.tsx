import { MarkdownContent } from '@/components/kb/markdown-content';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import axios from 'axios';
import { LoaderCircle } from 'lucide-react';
import { useState } from 'react';

type Mode = 'write' | 'preview';

/**
 * Markdown body with Write / Preview tabs (PRD §10 page 12). The preview is
 * rendered by the server, with the same renderer as the help centre.
 */
export function MarkdownEditor({
    id,
    value,
    onChange,
    invalid = false,
}: {
    id: string;
    value: string;
    onChange: (value: string) => void;
    invalid?: boolean;
}) {
    const [mode, setMode] = useState<Mode>('write');
    const [html, setHtml] = useState('');
    const [loading, setLoading] = useState(false);
    const [failed, setFailed] = useState(false);

    const showPreview = async () => {
        setMode('preview');
        setLoading(true);
        setFailed(false);
        try {
            const { data } = await axios.post<{ html: string }>(
                route('kb.preview'),
                { body: value },
            );
            setHtml(data.html);
        } catch {
            setFailed(true);
        } finally {
            setLoading(false);
        }
    };

    const tab = (target: Mode, label: string, onClick: () => void) => (
        <button
            type="button"
            role="tab"
            aria-selected={mode === target}
            aria-controls={target === 'write' ? id : `${id}-preview`}
            onClick={onClick}
            className={cn(
                'rounded-md px-3 py-1 text-sm font-medium transition-colors',
                mode === target
                    ? 'bg-background shadow-xs'
                    : 'text-muted-foreground hover:text-foreground',
            )}
        >
            {label}
        </button>
    );

    return (
        <div
            className={cn('rounded-md border', invalid && 'border-destructive')}
        >
            <div
                role="tablist"
                aria-label="Editor mode"
                className="bg-muted flex items-center justify-between gap-2 rounded-t-md border-b p-1"
            >
                <div className="flex gap-1">
                    {tab('write', 'Write', () => setMode('write'))}
                    {tab('preview', 'Preview', showPreview)}
                </div>
                <span className="text-muted-foreground hidden px-2 text-xs sm:inline">
                    Markdown: **bold**, # heading, - list, [link](url)
                </span>
            </div>

            {mode === 'write' ? (
                <Textarea
                    id={id}
                    role="tabpanel"
                    value={value}
                    onChange={(e) => onChange(e.target.value)}
                    rows={18}
                    className="min-h-80 rounded-t-none border-0 font-mono text-sm shadow-none focus-visible:ring-0"
                    aria-invalid={invalid}
                />
            ) : (
                <div
                    id={`${id}-preview`}
                    role="tabpanel"
                    aria-busy={loading}
                    className="min-h-80 p-4"
                >
                    {loading ? (
                        <p className="text-muted-foreground flex items-center gap-2 text-sm">
                            <LoaderCircle className="size-4 animate-spin" />
                            Rendering preview…
                        </p>
                    ) : failed ? (
                        <p className="text-destructive text-sm">
                            The preview could not be loaded. Try again.
                        </p>
                    ) : html.trim() === '' ? (
                        <p className="text-muted-foreground text-sm">
                            Nothing to preview yet.
                        </p>
                    ) : (
                        <MarkdownContent html={html} />
                    )}
                </div>
            )}
        </div>
    );
}
