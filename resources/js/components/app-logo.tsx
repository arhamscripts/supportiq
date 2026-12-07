import { cn } from '@/lib/utils';
import { LifeBuoy } from 'lucide-react';

export function AppLogoIcon({ className }: { className?: string }) {
    return (
        <div
            className={cn(
                'bg-primary text-primary-foreground flex items-center justify-center rounded-md',
                className,
            )}
        >
            <LifeBuoy className="size-4" />
        </div>
    );
}

export function AppLogo() {
    return (
        <span className="flex items-center gap-2 font-medium">
            <AppLogoIcon className="size-6" />
            SupportIQ
        </span>
    );
}
