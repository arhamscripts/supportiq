import { KbStatusBadge } from '@/components/kb/kb-status-badge';
import { MarkdownEditor } from '@/components/kb/markdown-editor';
import { TagInput } from '@/components/kb/tag-input';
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
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import ErrorFeedback from '@/components/ui/error-feedback';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import { formatDate, formatDateTime } from '@/lib/format';
import type { KbArticle } from '@/types/models';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Archive, ExternalLink, Send, Trash2 } from 'lucide-react';
import { FormEvent } from 'react';

interface FormProps {
    /** Null on the create page. */
    article: KbArticle | null;
    categories: { id: number; name: string }[];
    can: { publish: boolean; archive: boolean; delete: boolean };
}

interface ArticleForm {
    title: string;
    category_id: string;
    body: string;
    tags: string[];
    publish: boolean;
}

/**
 * KB article editor (PRD §10 page 12, FR-50): Markdown with preview, tags
 * and category. Agents save; admins also publish, archive and delete (§11).
 */
export default function Form({ article, categories, can }: FormProps) {
    const form = useForm<ArticleForm>({
        title: article?.title ?? '',
        category_id: article?.category ? String(article.category.id) : '',
        body: article?.body ?? '',
        tags: article?.tags ?? [],
        publish: false,
    });

    const status = article?.status.value ?? 'draft';
    const title = article ? 'Edit article' : 'New article';

    const save = (publish: boolean) => {
        form.transform((data) => ({ ...data, publish }));

        const options = {
            preserveScroll: true,
            // The saved values become the new "unchanged" state.
            onSuccess: () => form.setDefaults(),
        };

        if (article) {
            form.patch(route('kb.update', article.id), options);
        } else {
            form.post(route('kb.store'), options);
        }
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        save(false);
    };

    return (
        <AuthenticatedLayout
            breadcrumbs={[
                { title: 'Knowledge base', href: route('kb.index') },
                { title: article ? article.title : 'New article' },
            ]}
        >
            <Head title={title} />

            <form
                onSubmit={submit}
                className="grid flex-1 gap-6 p-4 sm:p-8 sm:pt-4 xl:grid-cols-[minmax(0,1fr)_20rem]"
            >
                <div className="flex min-w-0 flex-col gap-5">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>

                    <div className="flex flex-col gap-2">
                        <Label htmlFor="title">Title</Label>
                        <Input
                            id="title"
                            value={form.data.title}
                            onChange={(e) =>
                                form.setData('title', e.target.value)
                            }
                            maxLength={150}
                            placeholder="How to reset your password"
                            aria-invalid={!!form.errors.title}
                            required
                        />
                        <ErrorFeedback message={form.errors.title} />
                    </div>

                    <div className="flex flex-col gap-2">
                        <Label htmlFor="body">Article</Label>
                        <MarkdownEditor
                            id="body"
                            value={form.data.body}
                            onChange={(value) => form.setData('body', value)}
                            invalid={!!form.errors.body}
                        />
                        <ErrorFeedback message={form.errors.body} />
                    </div>
                </div>

                <div className="flex flex-col gap-4 xl:pt-12">
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">Details</CardTitle>
                        </CardHeader>
                        <CardContent className="flex flex-col gap-4">
                            <div className="flex flex-col gap-2">
                                <Label htmlFor="category_id">Category</Label>
                                <NativeSelect
                                    id="category_id"
                                    value={form.data.category_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'category_id',
                                            e.target.value,
                                        )
                                    }
                                    aria-invalid={!!form.errors.category_id}
                                    required
                                >
                                    <option value="" disabled>
                                        Choose a category
                                    </option>
                                    {categories.map((c) => (
                                        <option key={c.id} value={String(c.id)}>
                                            {c.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <ErrorFeedback
                                    message={form.errors.category_id}
                                />
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="tags">Tags</Label>
                                <TagInput
                                    id="tags"
                                    value={form.data.tags}
                                    onChange={(tags) =>
                                        form.setData('tags', tags)
                                    }
                                    invalid={
                                        !!form.errors.tags ||
                                        Object.keys(form.errors).some((key) =>
                                            key.startsWith('tags.'),
                                        )
                                    }
                                />
                                <p
                                    id="tags-hint"
                                    className="text-muted-foreground text-xs"
                                >
                                    Up to 10. They help search and the AI find
                                    this article.
                                </p>
                                <ErrorFeedback
                                    message={
                                        form.errors.tags ??
                                        Object.entries(form.errors).find(
                                            ([key]) => key.startsWith('tags.'),
                                        )?.[1]
                                    }
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="flex items-center justify-between gap-2 text-base">
                                Status
                                {article && (
                                    <KbStatusBadge status={article.status} />
                                )}
                            </CardTitle>
                            <CardDescription>
                                {statusHint(status, can.publish)}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-col gap-3 text-sm">
                            {article && (
                                <dl className="text-muted-foreground grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                                    <dt>Author</dt>
                                    <dd className="text-foreground truncate">
                                        {article.author?.name ?? 'Deleted user'}
                                    </dd>
                                    {article.published_at && (
                                        <>
                                            <dt>Published</dt>
                                            <dd className="text-foreground">
                                                {formatDate(
                                                    article.published_at,
                                                )}
                                            </dd>
                                        </>
                                    )}
                                    <dt>Updated</dt>
                                    <dd className="text-foreground">
                                        {formatDateTime(article.updated_at)}
                                    </dd>
                                </dl>
                            )}

                            <div className="flex flex-col gap-2">
                                <Button
                                    type="submit"
                                    variant={
                                        can.publish && status !== 'published'
                                            ? 'outline'
                                            : 'default'
                                    }
                                    disabled={form.processing}
                                >
                                    {status === 'draft' ? 'Save draft' : 'Save'}
                                </Button>
                                {can.publish && status !== 'published' && (
                                    <Button
                                        type="button"
                                        disabled={form.processing}
                                        onClick={() => save(true)}
                                    >
                                        <Send />
                                        {status === 'archived'
                                            ? 'Save and publish again'
                                            : 'Save and publish'}
                                    </Button>
                                )}
                                {form.isDirty && article && (
                                    <p
                                        className="text-muted-foreground text-xs"
                                        aria-live="polite"
                                    >
                                        You have unsaved changes.
                                    </p>
                                )}
                            </div>

                            {article && status === 'published' && (
                                <Button variant="link" asChild className="px-0">
                                    <a
                                        href={route('help.show', article.slug)}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <ExternalLink /> View in help centre
                                    </a>
                                </Button>
                            )}
                        </CardContent>
                    </Card>

                    {article && (can.archive || can.delete) && (
                        <Card>
                            <CardHeader className="pb-3">
                                <CardTitle className="text-base">
                                    Admin
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-2">
                                {can.archive && status !== 'archived' && (
                                    <>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={form.isDirty}
                                            onClick={() =>
                                                router.post(
                                                    route(
                                                        'kb.archive',
                                                        article.id,
                                                    ),
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <Archive /> Archive
                                        </Button>
                                        {form.isDirty && (
                                            <p className="text-muted-foreground text-xs">
                                                Save or undo your changes before
                                                archiving.
                                            </p>
                                        )}
                                    </>
                                )}
                                {can.delete && (
                                    <DeleteArticle article={article} />
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {!article && (
                        <Button variant="ghost" asChild>
                            <Link href={route('kb.index')}>Cancel</Link>
                        </Button>
                    )}
                </div>
            </form>
        </AuthenticatedLayout>
    );
}

function statusHint(status: string, canPublish: boolean): string {
    switch (status) {
        case 'published':
            return 'Live in the help centre. Saved changes appear straight away.';
        case 'archived':
            return 'Hidden from the help centre.';
        default:
            return canPublish
                ? 'Only staff can see drafts.'
                : 'Only staff can see drafts. An admin publishes it.';
    }
}

function DeleteArticle({ article }: { article: KbArticle }) {
    return (
        <AlertDialog>
            <AlertDialogTrigger asChild>
                <Button type="button" variant="outline">
                    <Trash2 /> Delete
                </Button>
            </AlertDialogTrigger>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>Delete this article?</AlertDialogTitle>
                    <AlertDialogDescription>
                        “{article.title}” will be permanently deleted. This
                        can't be undone. To only hide it from the help centre,
                        archive it instead.
                    </AlertDialogDescription>
                </AlertDialogHeader>
                <AlertDialogFooter>
                    <AlertDialogCancel>Cancel</AlertDialogCancel>
                    <AlertDialogAction
                        className="bg-destructive hover:bg-destructive/90 text-white"
                        onClick={() =>
                            router.delete(route('kb.destroy', article.id))
                        }
                    >
                        Delete article
                    </AlertDialogAction>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
