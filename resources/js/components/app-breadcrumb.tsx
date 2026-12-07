import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { Link, usePage } from '@inertiajs/react';
import { Fragment } from 'react/jsx-runtime';

export interface BreadcrumbSegment {
    title: string;
    href?: string;
}

/**
 * Uses the page's own breadcrumbs when given; otherwise derives them from the URL.
 */
export function AppBreadcrumb({ items }: { items?: BreadcrumbSegment[] }) {
    const { url } = usePage();

    const segments = items ?? fromUrl(url);

    return (
        <Breadcrumb>
            <BreadcrumbList>
                {segments.map((segment, index) => (
                    <Fragment key={index}>
                        {index < segments.length - 1 ? (
                            <>
                                <BreadcrumbItem className="hidden md:block">
                                    {segment.href ? (
                                        <BreadcrumbLink asChild>
                                            <Link href={segment.href}>
                                                {segment.title}
                                            </Link>
                                        </BreadcrumbLink>
                                    ) : (
                                        <span>{segment.title}</span>
                                    )}
                                </BreadcrumbItem>
                                <BreadcrumbSeparator className="hidden md:block" />
                            </>
                        ) : (
                            <BreadcrumbItem>
                                <BreadcrumbPage>{segment.title}</BreadcrumbPage>
                            </BreadcrumbItem>
                        )}
                    </Fragment>
                ))}
            </BreadcrumbList>
        </Breadcrumb>
    );
}

function fromUrl(url: string): BreadcrumbSegment[] {
    const path = url.split('?')[0].replace(/\/$/, '');
    const parts = path.split('/').filter(Boolean);

    if (parts.length === 0) return [{ title: 'Dashboard' }];

    return parts.map((part) => ({
        title: part.charAt(0).toUpperCase() + part.slice(1).replace(/-/g, ' '),
    }));
}
