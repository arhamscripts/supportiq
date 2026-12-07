import { EmptyState } from '@/components/empty-state';
import { Pagination } from '@/components/pagination';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import type { Role } from '@/types';
import type { AdminUser, Option, Paginated } from '@/types/models';
import { Head, router } from '@inertiajs/react';
import { UserX } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

interface UsersProps {
    users: Paginated<AdminUser>;
    filters: { q: string; role: string; status: string };
    roles: Option<Role>[];
}

/**
 * User management (PRD §10 page 14, FR-04).
 */
export default function Index({ users, filters, roles }: UsersProps) {
    const [search, setSearch] = useState(filters.q);
    const firstRender = useRef(true);

    const apply = (changes: Partial<UsersProps['filters']>) => {
        const query = Object.fromEntries(
            Object.entries({ ...filters, ...changes }).filter(
                ([, value]) => value !== '',
            ),
        );
        router.get(route('admin.users.index'), query, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return;
        }
        if (search.trim() === filters.q) return;

        const timer = setTimeout(() => apply({ q: search.trim() }), 300);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const changeRole = (user: AdminUser, role: string) =>
        router.patch(
            route('admin.users.role', user.id),
            { role },
            { preserveScroll: true },
        );

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'Users' }]}>
            <Head title="Users" />

            <div className="flex flex-1 flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div className="flex flex-wrap items-baseline justify-between gap-2">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Users
                    </h1>
                    <p
                        className="text-muted-foreground text-sm"
                        aria-live="polite"
                    >
                        {users.meta.total}{' '}
                        {users.meta.total === 1 ? 'user' : 'users'}
                    </p>
                </div>

                <div
                    role="search"
                    aria-label="Filter users"
                    className="bg-card flex flex-wrap items-end gap-3 rounded-xl border p-4"
                >
                    <div className="flex min-w-56 flex-[2] flex-col gap-1.5">
                        <Label htmlFor="user-q" className="text-xs">
                            Search
                        </Label>
                        <Input
                            id="user-q"
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Name or email"
                            maxLength={100}
                        />
                    </div>
                    <div className="flex min-w-36 flex-1 flex-col gap-1.5">
                        <Label htmlFor="user-role" className="text-xs">
                            Role
                        </Label>
                        <NativeSelect
                            id="user-role"
                            value={filters.role}
                            onChange={(e) => apply({ role: e.target.value })}
                        >
                            <option value="">All roles</option>
                            {roles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </div>
                    <div className="flex min-w-36 flex-1 flex-col gap-1.5">
                        <Label htmlFor="user-status" className="text-xs">
                            Status
                        </Label>
                        <NativeSelect
                            id="user-status"
                            value={filters.status}
                            onChange={(e) => apply({ status: e.target.value })}
                        >
                            <option value="">Any status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Deactivated</option>
                        </NativeSelect>
                    </div>
                </div>

                {users.data.length === 0 ? (
                    <EmptyState
                        icon={UserX}
                        title="No users match"
                        description="Try a different name, email or filter."
                    />
                ) : (
                    <>
                        <div className="rounded-xl border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="pl-4">
                                            User
                                        </TableHead>
                                        <TableHead className="w-48">
                                            Role
                                        </TableHead>
                                        <TableHead className="hidden lg:table-cell">
                                            Tickets
                                        </TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead className="pr-4 text-right">
                                            <span className="sr-only">
                                                Actions
                                            </span>
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {users.data.map((user) => (
                                        <TableRow key={user.id}>
                                            <TableCell className="max-w-72 pl-4">
                                                <span className="block truncate font-medium">
                                                    {user.name}
                                                </span>
                                                <span className="text-muted-foreground block truncate text-xs">
                                                    {user.email}
                                                </span>
                                            </TableCell>
                                            <TableCell>
                                                {user.can.change_role ? (
                                                    <NativeSelect
                                                        aria-label={`Role for ${user.name}`}
                                                        value={user.role.value}
                                                        onChange={(e) =>
                                                            changeRole(
                                                                user,
                                                                e.target.value,
                                                            )
                                                        }
                                                    >
                                                        {roles.map((role) => (
                                                            <option
                                                                key={role.value}
                                                                value={
                                                                    role.value
                                                                }
                                                            >
                                                                {role.label}
                                                            </option>
                                                        ))}
                                                    </NativeSelect>
                                                ) : (
                                                    <span className="text-sm">
                                                        {user.role.label}{' '}
                                                        <span className="text-muted-foreground">
                                                            (you)
                                                        </span>
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground hidden text-sm lg:table-cell">
                                                {user.role.value === 'customer'
                                                    ? `${user.tickets_count} raised`
                                                    : `${user.open_assigned_count} open, assigned`}
                                            </TableCell>
                                            <TableCell>
                                                {user.is_active ? (
                                                    <Badge variant="outline">
                                                        Active
                                                    </Badge>
                                                ) : (
                                                    <Badge variant="secondary">
                                                        Deactivated
                                                    </Badge>
                                                )}
                                            </TableCell>
                                            <TableCell className="pr-4 text-right">
                                                <UserActions user={user} />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                        <Pagination links={users.links} meta={users.meta} />
                    </>
                )}
            </div>
        </AuthenticatedLayout>
    );
}

function UserActions({ user }: { user: AdminUser }) {
    if (user.can.activate) {
        return (
            <Button
                variant="outline"
                size="sm"
                onClick={() =>
                    router.post(
                        route('admin.users.activate', user.id),
                        {},
                        { preserveScroll: true },
                    )
                }
            >
                Reactivate
            </Button>
        );
    }

    if (!user.can.deactivate) return null;

    return (
        <AlertDialog>
            <AlertDialogTrigger asChild>
                <Button variant="outline" size="sm">
                    Deactivate
                </Button>
            </AlertDialogTrigger>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Deactivate {user.name}?</AlertDialogTitle>
                    <AlertDialogDescription>
                        They are signed out and can't sign in again until
                        reactivated.
                        {user.open_assigned_count > 0 &&
                            ` Their ${user.open_assigned_count} open assigned ${user.open_assigned_count === 1 ? 'ticket goes' : 'tickets go'} back to the queue.`}
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        className="bg-destructive hover:bg-destructive/90 text-white"
                        onClick={() =>
                            router.post(
                                route('admin.users.deactivate', user.id),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        Deactivate
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
