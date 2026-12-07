import { Button } from '@/components/ui/button';
import { formatBytes } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { AttachmentLimits } from '@/types/models';
import { Paperclip, Upload, X } from 'lucide-react';
import { useId, useRef, useState } from 'react';

interface FilePickerProps {
    files: File[];
    onChange: (files: File[]) => void;
    limits: AttachmentLimits;
    invalid?: boolean;
}

/**
 * Drag-and-drop or browse for attachments. Checks count, size and type in the
 * browser for quick feedback; the server re-validates everything (FR-10).
 */
export function FilePicker({
    files,
    onChange,
    limits,
    invalid,
}: FilePickerProps) {
    const inputId = useId();
    const inputRef = useRef<HTMLInputElement>(null);
    const [dragging, setDragging] = useState(false);
    const [problem, setProblem] = useState<string | null>(null);

    const accept = limits.extensions.map((ext) => `.${ext}`).join(',');
    const maxBytes = limits.max_kilobytes * 1024;

    const add = (incoming: FileList | null) => {
        if (!incoming) return;

        const accepted: File[] = [];
        const rejected: string[] = [];

        for (const file of Array.from(incoming)) {
            const ext = file.name.split('.').pop()?.toLowerCase() ?? '';

            if (!limits.extensions.includes(ext)) {
                rejected.push(`${file.name} (type not allowed)`);
            } else if (file.size > maxBytes) {
                rejected.push(`${file.name} (over ${formatBytes(maxBytes)})`);
            } else {
                accepted.push(file);
            }
        }

        const next = [...files, ...accepted];

        if (next.length > limits.max_files) {
            rejected.push(`only ${limits.max_files} files allowed`);
        }

        setProblem(rejected.length ? `Skipped: ${rejected.join(', ')}.` : null);
        onChange(next.slice(0, limits.max_files));

        if (inputRef.current) inputRef.current.value = '';
    };

    const remove = (index: number) => {
        onChange(files.filter((_, i) => i !== index));
        setProblem(null);
    };

    return (
        <div className="flex flex-col gap-2">
            <label
                htmlFor={inputId}
                onDragOver={(e) => {
                    e.preventDefault();
                    setDragging(true);
                }}
                onDragLeave={() => setDragging(false)}
                onDrop={(e) => {
                    e.preventDefault();
                    setDragging(false);
                    add(e.dataTransfer.files);
                }}
                className={cn(
                    'text-muted-foreground focus-within:ring-ring/50 flex cursor-pointer flex-col items-center gap-1 rounded-lg border border-dashed px-4 py-6 text-center text-sm transition-colors focus-within:ring-[3px]',
                    dragging && 'border-primary bg-muted',
                    invalid && 'border-destructive',
                )}
            >
                <Upload className="size-5" aria-hidden />
                <span>
                    <span className="text-foreground font-medium">
                        Choose files
                    </span>{' '}
                    or drag them here
                </span>
                <span className="text-xs">
                    Up to {limits.max_files} files, {formatBytes(maxBytes)} each
                    ({limits.extensions.join(', ').toUpperCase()})
                </span>
                <input
                    ref={inputRef}
                    id={inputId}
                    type="file"
                    multiple
                    aria-label="Attach files"
                    accept={accept}
                    className="sr-only"
                    onChange={(e) => add(e.target.files)}
                    disabled={files.length >= limits.max_files}
                />
            </label>

            {problem && (
                <p className="text-sm text-amber-700 dark:text-amber-400">
                    {problem}
                </p>
            )}

            {files.length > 0 && (
                <ul className="flex flex-col gap-1">
                    {files.map((file, index) => (
                        <li
                            key={`${file.name}-${index}`}
                            className="flex items-center gap-2 rounded-md border px-2 py-1 text-sm"
                        >
                            <Paperclip className="text-muted-foreground size-4 shrink-0" />
                            <span className="truncate">{file.name}</span>
                            <span className="text-muted-foreground ml-auto shrink-0 text-xs">
                                {formatBytes(file.size)}
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                className="size-7"
                                onClick={() => remove(index)}
                                aria-label={`Remove ${file.name}`}
                            >
                                <X />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
