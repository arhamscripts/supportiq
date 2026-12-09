import { formatCount } from '@/lib/format';

/** The part of Recharts' tooltip props this readout uses. */
interface TooltipEntry {
    dataKey?: unknown;
    name?: unknown;
    value?: unknown;
    color?: string;
}

/**
 * Hover readout for every chart: the value leads, the series name follows,
 * each keyed by a short stroke of the series colour. Names are rendered as
 * text, never HTML.
 */
export function ChartTooltip({
    active,
    payload,
    label,
    labelFormatter,
}: {
    active?: boolean;
    payload?: readonly TooltipEntry[];
    label?: unknown;
    labelFormatter?: (label: string) => string;
}) {
    if (!active || !payload?.length) return null;

    const heading =
        label === undefined || label === null
            ? null
            : labelFormatter
              ? labelFormatter(String(label))
              : String(label);

    return (
        <div className="bg-popover text-popover-foreground min-w-36 rounded-md border px-3 py-2 text-xs shadow-md">
            {heading && (
                <p className="text-muted-foreground mb-1.5">{heading}</p>
            )}
            <ul className="flex flex-col gap-1">
                {payload.map((item) => (
                    <li
                        key={String(item.dataKey ?? item.name)}
                        className="flex items-center gap-2"
                    >
                        <span
                            aria-hidden
                            className="h-0.5 w-3 shrink-0 rounded-full"
                            style={{ background: item.color }}
                        />
                        <span className="font-semibold tabular-nums">
                            {formatCount(Number(item.value ?? 0))}
                        </span>
                        <span className="text-muted-foreground">
                            {String(item.name ?? '')}
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}
