import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { X } from 'lucide-react';
import { useState } from 'react';

/**
 * Tags as chips. Enter or comma adds the typed tag; Backspace in an empty
 * field removes the last one. The server lower-cases and de-duplicates too.
 */
export function TagInput({
    id,
    value,
    onChange,
    max = 10,
    invalid = false,
}: {
    id: string;
    value: string[];
    onChange: (tags: string[]) => void;
    max?: number;
    invalid?: boolean;
}) {
    const [draft, setDraft] = useState('');
    const full = value.length >= max;

    const add = (raw: string) => {
        const tag = raw.trim().toLowerCase().slice(0, 30);
        if (tag !== '' && !value.includes(tag) && !full) {
            onChange([...value, tag]);
        }
        setDraft('');
    };

    return (
        <div
            className={cn(
                'border-input focus-within:ring-ring flex min-h-9 flex-wrap items-center gap-1.5 rounded-md border bg-transparent px-2 py-1.5 shadow-xs focus-within:ring-1',
                invalid && 'border-destructive',
            )}
        >
            {value.map((tag) => (
                <Badge key={tag} variant="secondary" className="gap-1 pr-1">
                    {tag}
                    <button
                        type="button"
                        onClick={() => onChange(value.filter((t) => t !== tag))}
                        className="hover:bg-muted-foreground/20 rounded-sm"
                        aria-label={`Remove tag ${tag}`}
                    >
                        <X className="size-3" />
                    </button>
                </Badge>
            ))}
            <input
                id={id}
                value={draft}
                disabled={full}
                onChange={(e) => {
                    const text = e.target.value;
                    // Pasting "a, b, c" adds three tags.
                    if (text.includes(',')) {
                        const parts = text.split(',');
                        const rest = parts.pop() ?? '';
                        const next = [...value];
                        parts.forEach((part) => {
                            const tag = part.trim().toLowerCase().slice(0, 30);
                            if (tag && !next.includes(tag) && next.length < max)
                                next.push(tag);
                        });
                        onChange(next);
                        setDraft(rest);
                    } else {
                        setDraft(text);
                    }
                }}
                onKeyDown={(e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        add(draft);
                    } else if (
                        e.key === 'Backspace' &&
                        draft === '' &&
                        value.length > 0
                    ) {
                        onChange(value.slice(0, -1));
                    }
                }}
                onBlur={() => add(draft)}
                placeholder={
                    full
                        ? `${max} tags maximum`
                        : value.length === 0
                          ? 'Type a tag and press Enter'
                          : ''
                }
                className="min-w-32 flex-1 border-0 bg-transparent p-0 text-sm outline-none focus:ring-0 disabled:cursor-not-allowed"
                aria-describedby={`${id}-hint`}
            />
        </div>
    );
}
