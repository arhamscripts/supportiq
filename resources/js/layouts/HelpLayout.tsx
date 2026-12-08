import { BreadcrumbSegment } from '@/components/app-breadcrumb';
import { AppLogo } from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import type { PageProps, User } from '@/types';
import { Link, usePage } from '@inertiajs/react';

/**
 * The help centre is public (FR-51). Signed-in users keep their sidebar;
 * guests get a simple header with sign-in links.
 */
export default function HelpLayout({
    children,
    breadcrumbs,
}: {
    children: React.ReactNode;
    breadcrumbs?: BreadcrumbSegment[];
}) {
    // `auth.user` is typed non-null for the signed-in pages; here it may not be.
    const user = usePage<PageProps>().props.auth.user as User | null;

    if (user) {
        return (
            <AuthenticatedLayout breadcrumbs={breadcrumbs}>
                {children}
            </AuthenticatedLayout>
        );
    }

    return (
        <div className="flex min-h-svh flex-col">
            <header className="border-b">
                <div className="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3 sm:px-8">
                    <Link href={route('help.index')} aria-label="Help centre">
                        <AppLogo />
                    </Link>
                    <nav className="flex items-center gap-2">
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={route('login')}>Log in</Link>
                        </Button>
                        <Button size="sm" asChild>
                            <Link href={route('register')}>Register</Link>
                        </Button>
                    </nav>
                </div>
            </header>
            <main className="mx-auto flex w-full max-w-5xl flex-1 flex-col">
                {children}
            </main>
        </div>
    );
}
