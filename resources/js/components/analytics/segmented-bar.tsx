import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatCount } from '@/lib/format';
import { useEffect, useRef, useState } from 'react';

export interface Segment {
    key: string;
    label: string;
    count: number;
    /** Palette slot 1–5; fixed per segment, never by rank. */
    slot: 1 | 2 | 3 | 4 | 5;
}

/** A label is printed inside a block only when the block is this wide. */
const MIN_LABEL_WIDTH = 44;

/**
 * One whole split into parts (tall segmented bar): blocks in fixed order,
 * a 2px surface gap between them, each block's share printed inside where
 * it fits. Hover and keyboard focus give every block's name, count and share.
 */
export function SegmentedBar({
    label,
    segments,
}: {
    label: string;
    segments: Segment[];
}) {
    const ref = useRef<HTMLDivElement>(null);
    const [width, setWidth] = useState(0);
    const total = segments.reduce((sum, segment) => sum + segment.count, 0);

    useEffect(() => {
        const element = ref.current;
        if (!element) return;

        const observer = new ResizeObserver(([entry]) =>
            setWidth(entry.contentRect.width),
        );
        observer.observe(element);
        return () => observer.disconnect();
    }, []);

    const visible = segments.filter((segment) => segment.count > 0);
    const gaps = Math.max(visible.length - 1, 0) * 2;

    return (
        <div
            ref={ref}
            role="img"
            aria-label={`${label}: ${visible
                .map(
                    (segment) =>
                        `${segment.label} ${segment.count} (${share(segment.count, total)})`,
                )
                .join(', ')}`}
            className="flex h-7 w-full gap-0.5"
        >
            {visible.map((segment) => {
                const labeled =
                    ((width - gaps) * segment.count) / Math.max(total, 1) >=
                    MIN_LABEL_WIDTH;

                return (
                    <Tooltip key={segment.key}>
                        <TooltipTrigger asChild>
                            <div
                                tabIndex={0}
                                aria-label={`${segment.label}: ${segment.count} (${share(segment.count, total)})`}
                                className={`focus-visible:ring-ring flex h-full min-w-0 items-center rounded-[4px] ${labeled ? 'px-2' : ''} text-xs font-medium tabular-nums transition-opacity outline-none hover:opacity-85 focus-visible:ring-2 focus-visible:ring-offset-2`}
                                style={{
                                    flexGrow: segment.count,
                                    flexBasis: 0,
                                    background: `var(--viz-${segment.slot})`,
                                    color:
                                        segment.slot === 4
                                            ? 'var(--viz-on-fill-4)'
                                            : 'var(--viz-on-fill)',
                                }}
                            >
                                {labeled && share(segment.count, total)}
                            </div>
                        </TooltipTrigger>
                        <TooltipContent>
                            <span className="font-semibold tabular-nums">
                                {formatCount(segment.count)}
                            </span>{' '}
                            {segment.label} · {share(segment.count, total)}
                        </TooltipContent>
                    </Tooltip>
                );
            })}
        </div>
    );
}

/** Names the blocks in block order; repeats no number the bar prints. */
export function SegmentLegend({ segments }: { segments: Segment[] }) {
    return (
        <ul className="text-muted-foreground flex flex-wrap gap-x-4 gap-y-1.5 text-xs">
            {segments.map((segment) => (
                <li key={segment.key} className="flex items-center gap-1.5">
                    <span
                        aria-hidden
                        className="size-2.5 rounded-[3px]"
                        style={{ background: `var(--viz-${segment.slot})` }}
                    />
                    {segment.label}
                </li>
            ))}
        </ul>
    );
}

function share(count: number, total: number): string {
    return total === 0 ? '0%' : `${Math.round((count / total) * 100)}%`;
}
