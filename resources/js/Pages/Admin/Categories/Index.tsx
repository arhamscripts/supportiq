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
import { Button } from '@/components/ui/button';
import ErrorFeedback from '@/components/ui/error-feedback';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import type { CategoryRow } from '@/types/models';
import { Head, router, useForm } from '@inertiajs/react';
import { Check, LoaderCircle, Pencil, Plus, Trash2, X } from 'lucide-react';
import { FormEventHandler, useState } from 'react';

/**
 * Categories (PRD §10 page 15): inline create, rename and delete.
 */
export default function Index({ categories }: { categories: CategoryRow[] }) {
    const [editing, setEditing] = useState<number | null>(null);

    return (
        <AuthenticatedLayout breadcrumbs={[{ title: 'Categories' }]}>
            <Head title="Categories" />

            <div className="flex max-w-5xl flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Categories
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        Customers pick one when they raise a ticket. AI triage
                        suggests one from this list.
                    </p>
                </div>

                <AddCategory />

                <div className="rounded-xl border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="pl-4">Name</TableHead>
                                <TableHead>Description</TableHead>
                                <TableHead className="hidden md:table-cell">
                                    In use
                                </TableHead>
                                <TableHead className="pr-4 text-right">
                                    <span className="sr-only">Actions</span>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {categories.map((category) =>
                                editing === category.id ? (
                                    <EditRow
                                        key={category.id}
                                        category={category}
                                        onDone={() => setEditing(null)}
                                    />
                                ) : (
                                    <TableRow key={category.id}>
                                        <TableCell className="pl-4 font-medium">
                                            {category.name}
                                            <span className="text-muted-foreground block font-mono text-xs font-normal">
                                                {category.slug}
                                            </span>
                                        </TableCell>
                                        <TableCell className="text-muted-foreground max-w-80 text-sm whitespace-normal">
                                            {category.description ?? '—'}
                                        </TableCell>
                                        <TableCell className="text-muted-foreground hidden text-sm md:table-cell">
                                            {category.tickets_count} tickets ·{' '}
                                            {category.articles_count} articles
                                        </TableCell>
                                        <TableCell className="pr-4 text-right whitespace-nowrap">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Edit ${category.name}`}
                                                onClick={() =>
                                                    setEditing(category.id)
                                                }
                                            >
                                                <Pencil />
                                            </Button>
                                            <DeleteCategory
                                                category={category}
                                            />
                                        </TableCell>
                                    </TableRow>
                                ),
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

function AddCategory() {
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm({ name: '', description: '' });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('admin.categories.store'), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    // The slug error is about the name the admin typed.
    const nameError = errors.name ?? (errors as Record<string, string>).slug;

    return (
        <form
            onSubmit={submit}
            noValidate
            className="bg-card flex flex-wrap items-start gap-3 rounded-xl border p-4"
        >
            <div className="flex min-w-48 flex-1 flex-col gap-1.5">
                <Label htmlFor="new-name">Name</Label>
                <Input
                    id="new-name"
                    value={data.name}
                    onChange={(e) => {
                        setData('name', e.target.value);
                        // The slug error is about the name too.
                        clearErrors('name', 'slug' as 'name');
                    }}
                    maxLength={50}
                    aria-invalid={!!nameError}
                    required
                />
                <ErrorFeedback message={nameError} />
            </div>
            <div className="flex min-w-64 flex-[2] flex-col gap-1.5">
                <Label htmlFor="new-description">
                    Description{' '}
                    <span className="text-muted-foreground font-normal">
                        (optional)
                    </span>
                </Label>
                <Input
                    id="new-description"
                    value={data.description}
                    onChange={(e) => setData('description', e.target.value)}
                    maxLength={255}
                    aria-invalid={!!errors.description}
                />
                <ErrorFeedback message={errors.description} />
            </div>
            <Button
                type="submit"
                disabled={processing || !data.name.trim()}
                className="sm:mt-[1.375rem]"
            >
                {processing ? (
                    <LoaderCircle className="animate-spin" />
                ) : (
                    <Plus />
                )}
                Add category
            </Button>
        </form>
    );
}

function EditRow({
    category,
    onDone,
}: {
    category: CategoryRow;
    onDone: () => void;
}) {
    const { data, setData, patch, processing, errors } = useForm({
        name: category.name,
        description: category.description ?? '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch(route('admin.categories.update', category.id), {
            preserveScroll: true,
            onSuccess: onDone,
        });
    };

    return (
        <TableRow>
            <TableCell colSpan={4} className="px-4">
                <form
                    onSubmit={submit}
                    noValidate
                    className="flex flex-wrap items-start gap-3"
                    onKeyDown={(e) => e.key === 'Escape' && onDone()}
                >
                    <div className="flex min-w-48 flex-1 flex-col gap-1">
                        <Label
                            htmlFor={`name-${category.id}`}
                            className="sr-only"
                        >
                            Name
                        </Label>
                        <Input
                            id={`name-${category.id}`}
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            maxLength={50}
                            aria-invalid={!!errors.name}
                            autoFocus
                        />
                        <ErrorFeedback message={errors.name} />
                    </div>
                    <div className="flex min-w-64 flex-[2] flex-col gap-1">
                        <Label
                            htmlFor={`description-${category.id}`}
                            className="sr-only"
                        >
                            Description
                        </Label>
                        <Input
                            id={`description-${category.id}`}
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                            placeholder="Description (optional)"
                            maxLength={255}
                            aria-invalid={!!errors.description}
                        />
                        <ErrorFeedback message={errors.description} />
                    </div>
                    <div className="flex gap-1">
                        <Button
                            type="submit"
                            size="icon"
                            disabled={processing || !data.name.trim()}
                            aria-label="Save"
                        >
                            {processing ? (
                                <LoaderCircle className="animate-spin" />
                            ) : (
                                <Check />
                            )}
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={onDone}
                            aria-label="Cancel editing"
                        >
                            <X />
                        </Button>
                    </div>
                </form>
            </TableCell>
        </TableRow>
    );
}

function DeleteCategory({ category }: { category: CategoryRow }) {
    const inUse = category.tickets_count + category.articles_count > 0;

    if (inUse) {
        return (
            <Button
                variant="ghost"
                size="icon"
                disabled
                aria-label={`${category.name} is in use and can't be deleted`}
                title="In use by tickets or articles, so it can't be deleted"
            >
                <Trash2 />
            </Button>
        );
    }

    return (
        <AlertDialog>
            <AlertDialogTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={`Delete ${category.name}`}
                >
                    <Trash2 />
                </Button>
            </AlertDialogTrigger>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete {category.name}?</AlertDialogTitle>
                    <AlertDialogDescription>
                        Nothing uses this category, so nothing else changes.
                        This can't be undone.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        className="bg-destructive hover:bg-destructive/90 text-white"
                        onClick={() =>
                            router.delete(
                                route('admin.categories.destroy', category.id),
                                { preserveScroll: true },
                            )
                        }
                    >
                        Delete
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
