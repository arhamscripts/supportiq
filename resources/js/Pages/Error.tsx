import { AppLogo } from '@/components/app-logo';
import { ThemeProvider } from '@/components/theme-provider';
import { Button } from '@/components/ui/button';
import { Head } from '@inertiajs/react';
import { ArrowLeft, House } from 'lucide-react';

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: "You don't have access to this page",
        description:
            'Your account cannot open this page. If you think it should, ask an admin.',
    },
    404: {
        title: "We couldn't find that page",
        description:
            'The link may be old, or the ticket or article may have been removed.',
    },
    500: {
        title: 'Something went wrong on our side',
        description: 'The error has been logged. Please try again in a moment.',
    },
    503: {
        title: 'SupportIQ is down for maintenance',
        description:
            'We will be back shortly. Please try again in a few minutes.',
    },
};

/**
 * Friendly 403, 404, 500 and 503 pages (PRD §10 page 19, NFR-10). Rendered
 * by the exception handler, sometimes before the session or the signed-in
 * user is known, so it uses no shared props or app layout.
 */
export default function Error({ status }: { status: number }) {
    const { title, description } = messages[status] ?? messages[500];

    return (
        // Same theme as the app (the root template starts dark).
        <ThemeProvider defaultTheme="light" storageKey="vite-ui-theme">
            <div className="bg-background flex min-h-svh flex-col items-center justify-center gap-8 p-6 text-center">
                <Head title={title} />

                <a href="/" aria-label="SupportIQ home">
                    <AppLogo />
                </a>

                <div className="flex max-w-md flex-col gap-3">
                    <p className="text-muted-foreground text-sm font-medium tabular-nums">
                        Error {status}
                    </p>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="text-muted-foreground">{description}</p>
                </div>

                <div className="flex flex-wrap justify-center gap-3">
                    <Button
                        variant="outline"
                        onClick={() => window.history.back()}
                    >
                        <ArrowLeft />
                        Go back
                    </Button>
                    <Button asChild>
                        <a href="/dashboard">
                            <House />
                            Go to my dashboard
                        </a>
                    </Button>
                </div>
            </div>
        </ThemeProvider>
    );
}
