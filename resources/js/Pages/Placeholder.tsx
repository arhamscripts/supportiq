import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import { Construction } from 'lucide-react';

interface PlaceholderProps {
    title: string;
    phase: number;
}

/**
 * Stand-in for pages that later phases build (see docs/ROADMAP.md).
 */
export default function Placeholder({ title, phase }: PlaceholderProps) {
    return (
        <AuthenticatedLayout>
            <Head title={title} />

            <div className="flex flex-1 flex-col gap-4 p-4 sm:p-8 sm:pt-4">
                <h1 className="text-2xl font-semibold tracking-tight">
                    {title}
                </h1>
                <div className="text-muted-foreground flex flex-1 flex-col items-center justify-center gap-3 rounded-xl border border-dashed p-10 text-center">
                    <Construction className="size-8" aria-hidden />
                    <p>This page is built in Phase {phase}.</p>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
