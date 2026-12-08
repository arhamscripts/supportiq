import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { EnumValue, KbArticleStatusValue } from '@/types/models';

const styles: Record<KbArticleStatusValue, string> = {
    draft: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
    published:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
    archived: 'bg-muted text-muted-foreground',
};

export function KbStatusBadge({
    status,
}: {
    status: EnumValue<KbArticleStatusValue>;
}) {
    return (
        <Badge
            variant="outline"
            className={cn('border-transparent', styles[status.value])}
        >
            {status.label}
        </Badge>
    );
}
