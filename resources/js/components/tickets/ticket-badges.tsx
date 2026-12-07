import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type {
    EnumValue,
    TicketPriorityValue,
    TicketStatusValue,
} from '@/types/models';

const statusStyles: Record<TicketStatusValue, string> = {
    open: 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300',
    in_progress:
        'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    waiting_on_customer:
        'bg-violet-100 text-violet-800 dark:bg-violet-950 dark:text-violet-300',
    resolved:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
    closed: 'bg-muted text-muted-foreground',
};

const priorityStyles: Record<TicketPriorityValue, string> = {
    low: 'border-border text-muted-foreground',
    medium: 'border-blue-300 text-blue-700 dark:border-blue-800 dark:text-blue-300',
    high: 'border-orange-300 text-orange-700 dark:border-orange-800 dark:text-orange-300',
    urgent: 'border-red-400 text-red-700 dark:border-red-800 dark:text-red-300',
};

/** Customers see "Waiting on you" instead of "Waiting on customer". */
export function StatusBadge({
    status,
    audience = 'staff',
}: {
    status: EnumValue<TicketStatusValue>;
    audience?: 'customer' | 'staff';
}) {
    const label =
        audience === 'customer' && status.value === 'waiting_on_customer'
            ? 'Waiting on you'
            : status.label;

    return (
        <Badge
            variant="outline"
            className={cn('border-transparent', statusStyles[status.value])}
        >
            {label}
        </Badge>
    );
}

export function PriorityBadge({
    priority,
}: {
    priority: EnumValue<TicketPriorityValue>;
}) {
    return (
        <Badge
            variant="outline"
            className={priorityStyles[priority.value]}
            title="Priority"
        >
            {priority.label}
        </Badge>
    );
}
