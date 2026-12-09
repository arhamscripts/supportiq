import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { BarChart3, Table2 } from 'lucide-react';
import { type ReactNode, useId, useState } from 'react';

/**
 * A chart with its table twin: the table holds every value the chart
 * shows, for screen readers, low colour vision and copying numbers out.
 */
export function ChartCard({
    title,
    description,
    table,
    children,
    className,
}: {
    title: string;
    description?: ReactNode;
    table: ReactNode;
    children: ReactNode;
    className?: string;
}) {
    const [showTable, setShowTable] = useState(false);
    const titleId = useId();

    return (
        <Card className={className} aria-labelledby={titleId}>
            <CardHeader className="flex flex-row items-start justify-between gap-4">
                <div className="flex flex-col gap-1.5">
                    <CardTitle id={titleId}>{title}</CardTitle>
                    {description && (
                        <CardDescription>{description}</CardDescription>
                    )}
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="text-muted-foreground -mt-1 shrink-0"
                    aria-pressed={showTable}
                    onClick={() => setShowTable((shown) => !shown)}
                >
                    {showTable ? <BarChart3 /> : <Table2 />}
                    {showTable ? 'Chart' : 'Table'}
                </Button>
            </CardHeader>
            <CardContent>{showTable ? table : children}</CardContent>
        </Card>
    );
}
