import { formatBytes } from '@/lib/format';
import type { Attachment } from '@/types/models';
import { FileImage, FileText, Paperclip } from 'lucide-react';

function iconFor(mime: string) {
    if (mime.startsWith('image/')) return FileImage;
    if (mime === 'application/pdf' || mime.startsWith('text/')) return FileText;

    return Paperclip;
}

export function AttachmentList({
    attachments,
}: {
    attachments?: Attachment[];
}) {
    if (!attachments?.length) return null;

    return (
        <ul className="flex flex-wrap gap-2" aria-label="Attachments">
            {attachments.map((file) => {
                const Icon = iconFor(file.mime_type);

                return (
                    <li key={file.id}>
                        {/* A plain link: the download is a file response, not an Inertia page. */}
                        <a
                            href={file.url}
                            className="hover:bg-muted focus-visible:ring-ring/50 inline-flex max-w-72 items-center gap-2 rounded-md border px-2.5 py-1.5 text-sm outline-none focus-visible:ring-[3px]"
                        >
                            <Icon className="text-muted-foreground size-4 shrink-0" />
                            <span className="truncate">{file.name}</span>
                            <span className="text-muted-foreground shrink-0 text-xs">
                                {formatBytes(file.size_bytes)}
                            </span>
                        </a>
                    </li>
                );
            })}
        </ul>
    );
}
