import { FilePicker } from '@/components/tickets/file-picker';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import ErrorFeedback from '@/components/ui/error-feedback';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout';
import type { AttachmentLimits, Category } from '@/types/models';
import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

interface CreateProps {
    categories: Category[];
    limits: AttachmentLimits;
}

interface TicketForm {
    subject: string;
    description: string;
    category_id: string;
    attachments: File[];
}

/**
 * New ticket (PRD §10 page 5, FR-10, FR-11).
 */
export default function Create({ categories, limits }: CreateProps) {
    const { data, setData, post, processing, errors, progress, clearErrors } =
        useForm<TicketForm>({
            subject: '',
            description: '',
            category_id: '',
            attachments: [],
        });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('tickets.store'), { forceFormData: true });
    };

    // Laravel reports file errors as attachments.0, attachments.1, ...
    const attachmentErrorKeys = Object.keys(errors).filter(
        (key) => key === 'attachments' || key.startsWith('attachments.'),
    ) as (keyof TicketForm)[];
    const attachmentErrors = attachmentErrorKeys.map((key) => errors[key]);

    // Editing a field clears its error, so stale messages don't linger.
    const update = <K extends keyof TicketForm>(
        key: K,
        value: TicketForm[K],
    ) => {
        setData((previous) => ({ ...previous, [key]: value }));

        const stale = key === 'attachments' ? attachmentErrorKeys : [key];
        // clearErrors() with no arguments would clear every field.
        if (stale.length > 0) clearErrors(...stale);
    };

    const selected = categories.find((c) => String(c.id) === data.category_id);

    return (
        <AuthenticatedLayout
            breadcrumbs={[
                { title: 'My tickets', href: route('tickets.index') },
                { title: 'New ticket' },
            ]}
        >
            <Head title="New ticket" />

            <div className="flex max-w-3xl flex-col gap-6 p-4 sm:p-8 sm:pt-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        New ticket
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        Tell us what is happening. The more detail you give, the
                        faster we can help.
                    </p>
                </div>

                <Card>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="flex flex-col gap-5"
                            noValidate
                        >
                            <div className="flex flex-col gap-2">
                                <Label htmlFor="subject">Subject</Label>
                                <Input
                                    id="subject"
                                    value={data.subject}
                                    onChange={(e) =>
                                        update('subject', e.target.value)
                                    }
                                    placeholder="e.g. I was charged twice this month"
                                    maxLength={255}
                                    aria-invalid={!!errors.subject}
                                    required
                                    autoFocus
                                />
                                <ErrorFeedback message={errors.subject} />
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="category_id">Category</Label>
                                <NativeSelect
                                    id="category_id"
                                    value={data.category_id}
                                    onChange={(e) =>
                                        update('category_id', e.target.value)
                                    }
                                    aria-invalid={!!errors.category_id}
                                    required
                                >
                                    <option value="" disabled>
                                        Choose a category
                                    </option>
                                    {categories.map((category) => (
                                        <option
                                            key={category.id}
                                            value={category.id}
                                        >
                                            {category.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                                {selected?.description && (
                                    <p className="text-muted-foreground text-xs">
                                        {selected.description}
                                    </p>
                                )}
                                <ErrorFeedback message={errors.category_id} />
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label htmlFor="description">Description</Label>
                                <Textarea
                                    id="description"
                                    value={data.description}
                                    onChange={(e) =>
                                        update('description', e.target.value)
                                    }
                                    placeholder="What happened, what you expected, and any steps to reproduce it."
                                    className="min-h-40"
                                    maxLength={10000}
                                    aria-invalid={!!errors.description}
                                    required
                                />
                                <ErrorFeedback message={errors.description} />
                            </div>

                            <div className="flex flex-col gap-2">
                                <Label>
                                    Attachments{' '}
                                    <span className="text-muted-foreground font-normal">
                                        (optional)
                                    </span>
                                </Label>
                                <FilePicker
                                    files={data.attachments}
                                    onChange={(files) =>
                                        update('attachments', files)
                                    }
                                    limits={limits}
                                    invalid={attachmentErrors.length > 0}
                                />
                                {attachmentErrors.map((message) => (
                                    <ErrorFeedback
                                        key={message}
                                        message={message}
                                    />
                                ))}
                            </div>

                            {progress && (
                                <progress
                                    value={progress.percentage}
                                    max="100"
                                    className="w-full"
                                    aria-label="Upload progress"
                                />
                            )}

                            <div className="flex items-center gap-3">
                                <Button type="submit" disabled={processing}>
                                    {processing && (
                                        <LoaderCircle className="animate-spin" />
                                    )}
                                    Submit ticket
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link href={route('tickets.index')}>
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}
