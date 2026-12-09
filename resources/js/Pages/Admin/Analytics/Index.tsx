import { ChartCard } from '@/components/analytics/chart-card';
import { ChartTooltip } from '@/components/analytics/chart-tooltip';
import {
    type Segment,
    SegmentedBar,
    SegmentLegend,
} from '@/components/analytics/segmented-bar';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import {
    formatCount,
    formatDay,
    formatDuration,
    formatPercent,
} from '@/lib/format';
import type {
    AcceptanceStats,
    AnalyticsFilters,
    AnalyticsStats,
    Option,
} from '@/types/models';
import { Head, router } from '@inertiajs/react';
import { BarChart3, Download } from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    LabelList,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

interface AnalyticsProps {
    filters: AnalyticsFilters;
    presets: Option<string>[];
    maxDays: number;
    stats: AnalyticsStats;
}

const axisTick = { fill: 'hsl(var(--muted-foreground))', fontSize: 12 };

/**
 * Admin analytics (PRD §10 page 13, FR-70–74). Every number comes from one
 * date range, set in the filter row above everything it scopes.
 */
export default function Index({
    filters,
    presets,
    maxDays,
    stats,
}: AnalyticsProps) {
    const [loading, setLoading] = useState(false);
    const { tickets, first_response: response } = stats;

    const load = (query: Partial<AnalyticsFilters>) =>
        router.get(route('admin.analytics'), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'Analytics' }]}>
            <Head title="Analytics" />

            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div className="flex flex-col gap-1">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Analytics
                        </h1>
                        <p className="text-muted-foreground text-sm">
                            Tickets and AI suggestions created from{' '}
                            {formatDay(filters.from, 'long')} to{' '}
                            {formatDay(filters.to, 'long')} (UTC).
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <a
                            href={route('admin.analytics.export', {
                                range: filters.range,
                                from: filters.from,
                                to: filters.to,
                            })}
                            download
                        >
                            <Download />
                            Export CSV
                        </a>
                    </Button>
                </div>

                <RangeFilter
                    filters={filters}
                    presets={presets}
                    maxDays={maxDays}
                    onChange={load}
                />

                {/* Refetch keeps the frame: the old numbers dim, nothing jumps. */}
                <div
                    className="flex flex-col gap-6 transition-opacity"
                    style={{ opacity: loading ? 0.5 : 1 }}
                    aria-busy={loading}
                >
                    <section
                        aria-label="Key numbers"
                        className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                    >
                        <StatTile
                            label="Tickets created"
                            value={formatCount(tickets.created)}
                            detail={`${formatCount(tickets.resolved)} resolved in this period`}
                        />
                        <StatTile
                            label="Average first response"
                            value={formatDuration(response.average_seconds)}
                            detail={
                                response.answered === 0
                                    ? 'No ticket answered yet'
                                    : `Median ${formatDuration(response.median_seconds)} · ${response.answered} of ${response.answered + response.unanswered} answered`
                            }
                        />
                        <StatTile
                            label="AI draft acceptance"
                            value={formatPercent(stats.drafts.rate)}
                            detail={`${stats.drafts.approved} of ${stats.drafts.generated} drafts sent`}
                        />
                        <StatTile
                            label="AI triage acceptance"
                            value={formatPercent(stats.triage.rate)}
                            detail={`${stats.triage.approved} of ${stats.triage.generated} triages applied`}
                        />
                    </section>

                    <TicketsPerDay days={tickets.per_day} />

                    <div className="grid gap-6 lg:grid-cols-2">
                        <HorizontalBars
                            title="Tickets by status"
                            description="Current status of the tickets created in this period."
                            rows={tickets.by_status.map((row) => ({
                                name: row.label,
                                count: row.count,
                            }))}
                            nameHeading="Status"
                            empty={tickets.created === 0}
                        />
                        <HorizontalBars
                            title="Tickets by category"
                            description="Largest first."
                            rows={tickets.by_category}
                            nameHeading="Category"
                            empty={tickets.by_category.length === 0}
                        />
                    </div>

                    <AiOutcomes stats={stats} />
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function RangeFilter({
    filters,
    presets,
    maxDays,
    onChange,
}: {
    filters: AnalyticsFilters;
    presets: Option<string>[];
    maxDays: number;
    onChange: (query: Partial<AnalyticsFilters>) => void;
}) {
    const [range, setRange] = useState(filters.range);
    const [from, setFrom] = useState(filters.from);
    const [to, setTo] = useState(filters.to);
    const today = new Date().toISOString().slice(0, 10);

    // The server may correct the range (a bad date falls back to 30 days).
    useEffect(() => {
        setRange(filters.range);
        setFrom(filters.from);
        setTo(filters.to);
    }, [filters]);

    const choose = (value: string) => {
        setRange(value);
        if (value !== 'custom') onChange({ range: value });
    };

    const apply = (event: FormEvent) => {
        event.preventDefault();
        onChange({ range: 'custom', from, to });
    };

    return (
        <form
            role="search"
            aria-label="Date range"
            onSubmit={apply}
            className="bg-card flex flex-wrap items-end gap-3 rounded-xl border p-4"
        >
            <div className="flex min-w-44 flex-col gap-1.5">
                <Label htmlFor="range" className="text-xs">
                    Date range
                </Label>
                <NativeSelect
                    id="range"
                    value={range}
                    onChange={(e) => choose(e.target.value)}
                >
                    {presets.map((preset) => (
                        <option key={preset.value} value={preset.value}>
                            {preset.label}
                        </option>
                    ))}
                </NativeSelect>
            </div>
            {range === 'custom' && (
                <>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="from" className="text-xs">
                            From
                        </Label>
                        <Input
                            id="from"
                            type="date"
                            value={from}
                            max={to || today}
                            onChange={(e) => setFrom(e.target.value)}
                            required
                        />
                    </div>
                    <div className="flex flex-col gap-1.5">
                        <Label htmlFor="to" className="text-xs">
                            To
                        </Label>
                        <Input
                            id="to"
                            type="date"
                            value={to}
                            min={from}
                            max={today}
                            onChange={(e) => setTo(e.target.value)}
                            required
                        />
                    </div>
                    <Button type="submit">Apply</Button>
                    <p className="text-muted-foreground basis-full text-xs">
                        Up to {maxDays} days. A longer range keeps its last{' '}
                        {maxDays} days.
                    </p>
                </>
            )}
        </form>
    );
}

function StatTile({
    label,
    value,
    detail,
}: {
    label: string;
    value: string;
    detail: string;
}) {
    return (
        <Card className="gap-2">
            <CardHeader>
                <CardTitle className="text-muted-foreground text-sm font-normal">
                    {label}
                </CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-1">
                <p className="text-3xl font-semibold">{value}</p>
                <p className="text-muted-foreground text-xs">{detail}</p>
            </CardContent>
        </Card>
    );
}

const daySeries = [
    { key: 'created', label: 'Created', slot: 1 },
    { key: 'resolved', label: 'Resolved', slot: 2 },
] as const;

function TicketsPerDay({
    days,
}: {
    days: AnalyticsStats['tickets']['per_day'];
}) {
    return (
        <ChartCard
            title="Tickets per day"
            description={
                <span className="flex flex-wrap gap-x-4 gap-y-1">
                    {daySeries.map((series) => (
                        <span
                            key={series.key}
                            className="flex items-center gap-1.5"
                        >
                            <span
                                aria-hidden
                                className="h-0.5 w-3 rounded-full"
                                style={{
                                    background: `var(--viz-${series.slot})`,
                                }}
                            />
                            {series.label}
                        </span>
                    ))}
                </span>
            }
            table={
                <div className="max-h-80 overflow-y-auto">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Day</TableHead>
                                <TableHead className="text-right">
                                    Created
                                </TableHead>
                                <TableHead className="text-right">
                                    Resolved
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {days.map((day) => (
                                <TableRow key={day.date}>
                                    <TableCell>
                                        {formatDay(day.date, 'long')}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {day.created}
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {day.resolved}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>
            }
        >
            <div
                role="img"
                aria-label={`Tickets created and resolved per day, ${days.length} days. Use the Table button for the numbers.`}
            >
                <ResponsiveContainer width="100%" height={260}>
                    <LineChart
                        data={days}
                        margin={{ top: 8, right: 12, bottom: 0, left: 0 }}
                    >
                        <CartesianGrid
                            vertical={false}
                            stroke="var(--viz-grid)"
                        />
                        <XAxis
                            dataKey="date"
                            tickFormatter={(day: string) => formatDay(day)}
                            tick={axisTick}
                            tickLine={false}
                            axisLine={{ stroke: 'var(--viz-axis)' }}
                            minTickGap={24}
                        />
                        <YAxis
                            allowDecimals={false}
                            tick={axisTick}
                            tickLine={false}
                            axisLine={false}
                            width={32}
                        />
                        <Tooltip
                            cursor={{
                                stroke: 'var(--viz-axis)',
                                strokeWidth: 1,
                            }}
                            content={(props) => (
                                <ChartTooltip
                                    active={props.active}
                                    payload={props.payload}
                                    label={props.label}
                                    labelFormatter={(day) =>
                                        formatDay(day, 'long')
                                    }
                                />
                            )}
                        />
                        {daySeries.map((series) => (
                            <Line
                                key={series.key}
                                dataKey={series.key}
                                name={series.label}
                                type="linear"
                                stroke={`var(--viz-${series.slot})`}
                                strokeWidth={2}
                                strokeLinecap="round"
                                strokeLinejoin="round"
                                dot={false}
                                activeDot={{
                                    r: 4,
                                    strokeWidth: 2,
                                    stroke: 'hsl(var(--card))',
                                    fill: `var(--viz-${series.slot})`,
                                }}
                                isAnimationActive={false}
                            />
                        ))}
                    </LineChart>
                </ResponsiveContainer>
            </div>
        </ChartCard>
    );
}

function HorizontalBars({
    title,
    description,
    rows,
    nameHeading,
    empty,
}: {
    title: string;
    description: string;
    rows: { name: string; count: number }[];
    nameHeading: string;
    empty: boolean;
}) {
    const total = rows.reduce((sum, row) => sum + row.count, 0);

    return (
        <ChartCard
            title={title}
            description={description}
            table={
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>{nameHeading}</TableHead>
                            <TableHead className="text-right">
                                Tickets
                            </TableHead>
                            <TableHead className="text-right">Share</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {rows.map((row) => (
                            <TableRow key={row.name}>
                                <TableCell>{row.name}</TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {row.count}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {total === 0
                                        ? '—'
                                        : `${Math.round((row.count / total) * 100)}%`}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            }
        >
            {empty ? (
                <EmptyState
                    icon={BarChart3}
                    title="No tickets in this period"
                    description="Pick a longer date range."
                />
            ) : (
                <div
                    role="img"
                    aria-label={`${title}: ${rows.map((row) => `${row.name} ${row.count}`).join(', ')}`}
                >
                    <ResponsiveContainer
                        width="100%"
                        height={rows.length * 40 + 8}
                    >
                        <BarChart
                            data={rows}
                            layout="vertical"
                            margin={{ top: 4, right: 40, bottom: 4, left: 0 }}
                        >
                            <XAxis type="number" hide allowDecimals={false} />
                            <YAxis
                                type="category"
                                dataKey="name"
                                tick={axisTick}
                                tickLine={false}
                                axisLine={{ stroke: 'var(--viz-axis)' }}
                                width={112}
                            />
                            <Tooltip
                                cursor={{
                                    fill: 'hsl(var(--muted))',
                                    opacity: 0.5,
                                }}
                                content={(props) => (
                                    <ChartTooltip
                                        active={props.active}
                                        payload={props.payload}
                                    />
                                )}
                            />
                            <Bar
                                dataKey="count"
                                name="Tickets"
                                fill="var(--viz-1)"
                                radius={[0, 4, 4, 0]}
                                maxBarSize={20}
                                isAnimationActive={false}
                            >
                                <LabelList
                                    dataKey="count"
                                    position="right"
                                    className="tabular-nums"
                                    style={{
                                        fill: 'hsl(var(--foreground))',
                                        fontSize: 12,
                                    }}
                                />
                            </Bar>
                        </BarChart>
                    </ResponsiveContainer>
                </div>
            )}
        </ChartCard>
    );
}

/** Fixed order and colour per outcome, whichever ones have data. */
function outcomeSegments(stats: AcceptanceStats): Segment[] {
    const { outcomes } = stats;

    return [
        {
            key: 'accepted',
            label: 'Approved as is',
            count: outcomes.accepted,
            slot: 1,
        },
        {
            key: 'edited',
            label: 'Approved with edits',
            count: outcomes.edited,
            slot: 2,
        },
        {
            key: 'rejected',
            label: 'Discarded',
            count: outcomes.rejected,
            slot: 3,
        },
        {
            key: 'waiting',
            label: 'Waiting for review',
            count: outcomes.waiting,
            slot: 4,
        },
        { key: 'failed', label: 'Failed', count: outcomes.failed, slot: 5 },
    ];
}

function AiOutcomes({ stats }: { stats: AnalyticsStats }) {
    const rows = [
        { key: 'drafts', title: 'Reply drafts', stats: stats.drafts },
        { key: 'triage', title: 'Triage', stats: stats.triage },
    ];
    const { category_kept: kept, timing } = stats.triage;

    return (
        <ChartCard
            title="AI suggestions"
            description="What agents did with each AI suggestion. Acceptance = approved ÷ suggestions that produced a result (failed ones are left out)."
            table={
                <Table>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Outcome</TableHead>
                            <TableHead className="text-right">
                                Reply drafts
                            </TableHead>
                            <TableHead className="text-right">Triage</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {outcomeSegments(stats.drafts).map((segment, index) => (
                            <TableRow key={segment.key}>
                                <TableCell>{segment.label}</TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {segment.count}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {outcomeSegments(stats.triage)[index].count}
                                </TableCell>
                            </TableRow>
                        ))}
                        <TableRow>
                            <TableCell className="font-medium">
                                Acceptance rate
                            </TableCell>
                            <TableCell className="text-right font-medium tabular-nums">
                                {formatPercent(stats.drafts.rate)}
                            </TableCell>
                            <TableCell className="text-right font-medium tabular-nums">
                                {formatPercent(stats.triage.rate)}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            }
        >
            <div className="flex flex-col gap-6">
                {rows.map((row) => {
                    const segments = outcomeSegments(row.stats);
                    const total = segments.reduce((sum, s) => sum + s.count, 0);

                    return (
                        <div key={row.key} className="flex flex-col gap-2">
                            <div className="flex items-baseline justify-between gap-4 text-sm">
                                <h3 className="font-medium">{row.title}</h3>
                                <p className="text-muted-foreground">
                                    {formatCount(total)}{' '}
                                    {total === 1 ? 'suggestion' : 'suggestions'}
                                    {row.stats.outcomes.running > 0 &&
                                        ` · ${row.stats.outcomes.running} still running`}
                                </p>
                            </div>
                            {total === 0 ? (
                                <p className="text-muted-foreground rounded-md border border-dashed px-3 py-2 text-sm">
                                    None in this period.
                                </p>
                            ) : (
                                <SegmentedBar
                                    label={row.title}
                                    segments={segments}
                                />
                            )}
                        </div>
                    );
                })}

                <SegmentLegend segments={outcomeSegments(stats.drafts)} />

                <dl className="grid gap-4 border-t pt-4 text-sm sm:grid-cols-2">
                    <div className="flex flex-col gap-0.5">
                        <dt className="text-muted-foreground">
                            Triage category kept by the agent
                        </dt>
                        <dd>
                            <span className="text-lg font-semibold">
                                {formatPercent(kept.rate)}
                            </span>{' '}
                            <span className="text-muted-foreground">
                                of {kept.reviewed} reviewed
                            </span>
                        </dd>
                    </div>
                    <div className="flex flex-col gap-0.5">
                        <dt className="text-muted-foreground">
                            Triage ready within {timing.target_seconds} seconds
                        </dt>
                        <dd>
                            <span className="text-lg font-semibold">
                                {formatPercent(timing.rate)}
                            </span>{' '}
                            <span className="text-muted-foreground">
                                of {timing.triaged} triaged tickets
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>
        </ChartCard>
    );
}
