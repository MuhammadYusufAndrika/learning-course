import { Head, Link, router } from '@inertiajs/react';
import { Eye, Plus } from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import {
    Fields,
    RowActions,
    withDefaults,
    withoutEmptyLines,
} from '@/components/content/fields';
import { ContentFormContext, setIn } from '@/components/content/form-context';
import StatusBadge from '@/components/content/status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useT } from '@/lib/i18n';
import {
    create,
    destroy,
    edit,
    index,
    order,
    preview,
    status as statusRoute,
    store,
    update,
} from '@/routes/admin/content';
import type {
    ContentField,
    ContentRow,
    FieldValue,
    FieldValues,
    MediaRow,
    PublishStatus,
} from '@/types';

type Names = { type: string; singular: string; plural: string };

type Props = Names & {
    id: string | null;
    title: string | null;
    version: string | null;
    fields: ContentField[];
    values: FieldValues;
    media: Record<string, MediaRow>;
    words: Record<string, string>;
    status: PublishStatus | null;
    missing: string | null;
    trail: {
        type: string;
        id: string;
        title: string;
        status: PublishStatus | null;
    }[];
    children: (Names & { rows: ContentRow[] }) | null;
    can: { save: boolean; publish: boolean; delete: boolean };
};

export default function ContentEdit(props: Props) {
    const t = useT();
    const { type, id, title, singular, plural, trail, can } = props;
    const heading = title ?? t('Add :name', { name: singular });
    const parent = trail.at(-1);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);
    const visit = {
        preserveScroll: true,
        // Setelah tersimpan, form dibuat ulang dari data server.
        preserveState: 'errors' as const,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
        onError: (received: Record<string, string>) => setErrors(received),
    };

    return (
        <div className="p-6">
            <Head title={heading} />
            <nav
                aria-label={t('Location')}
                className="mb-2 flex flex-wrap gap-x-2 text-sm text-muted-foreground"
            >
                {trail.length === 0 ? (
                    <Link
                        href={index(type)}
                        className="underline-offset-4 hover:underline"
                    >
                        {plural}
                    </Link>
                ) : (
                    trail.map((item, i) => (
                        <span key={item.id} className="flex gap-2">
                            {i > 0 && <span aria-hidden>/</span>}
                            <Link
                                href={edit([item.type, item.id])}
                                className="underline-offset-4 hover:underline"
                            >
                                {item.title}
                            </Link>
                        </span>
                    ))
                )}
            </nav>
            <div className="mb-6 flex flex-wrap items-center gap-3">
                <h1 className="text-xl font-semibold tracking-tight">
                    {heading}
                </h1>
                <StatusBadge status={props.status} />
                {type === 'lessons' && id && (
                    <Button size="sm" variant="outline" asChild>
                        <Link href={preview(id)}>
                            <Eye />
                            {t('Preview')}
                        </Link>
                    </Button>
                )}
            </div>

            <div className="grid items-start gap-8 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <ContentForm
                    {...props}
                    errors={errors}
                    processing={processing}
                    onSubmit={(values) => {
                        setErrors({});

                        if (id === null) {
                            router.post(
                                store(type),
                                { ...values, parent: parent?.id ?? null },
                                visit,
                            );
                        } else {
                            router.put(
                                update([type, id]),
                                { ...values, version: props.version },
                                visit,
                            );
                        }
                    }}
                />

                <div className="grid gap-6 xl:sticky xl:top-6">
                    {id && props.status && can.publish && (
                        <StatusPanel
                            {...props}
                            id={id}
                            status={props.status}
                            error={errors.status}
                            processing={processing}
                            onChange={(status, withChildren) => {
                                setErrors({});
                                router.put(
                                    statusRoute([type, id]),
                                    { status, with_children: withChildren },
                                    visit,
                                );
                            }}
                        />
                    )}
                    {id && props.children && (
                        <Children
                            parentType={type}
                            parentId={id}
                            list={props.children}
                            canEdit={can.save}
                            error={errors.ids}
                            onError={setErrors}
                        />
                    )}
                    {id && can.delete && (
                        <Dialog>
                            <DialogTrigger asChild>
                                <Button
                                    variant="ghost"
                                    className="justify-self-start text-destructive"
                                >
                                    {t('Delete :name', { name: singular })}
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogTitle>
                                    {t('Delete “:name”?', { name: heading })}
                                </DialogTitle>
                                <DialogDescription>
                                    {t(
                                        'Students will no longer see it. Their results are kept.',
                                    )}
                                </DialogDescription>
                                <InputError message={errors.delete} />
                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button variant="secondary">
                                            {t('Cancel')}
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        variant="destructive"
                                        disabled={processing}
                                        onClick={() =>
                                            router.delete(
                                                destroy([type, id]),
                                                visit,
                                            )
                                        }
                                    >
                                        {t('Delete')}
                                    </Button>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>
                    )}
                </div>
            </div>
        </div>
    );
}

function ContentForm({
    fields,
    values: initial,
    media: initialMedia,
    words: initialWords,
    errors,
    processing,
    can,
    status,
    onSubmit,
}: Props & {
    errors: Record<string, string>;
    processing: boolean;
    onSubmit: (values: FieldValues) => void;
}) {
    const t = useT();
    const [values, setValues] = useState(() => withDefaults(fields, initial));
    const [dirty, setDirty] = useState(false);
    const [media, setMedia] = useState(initialMedia);
    const [words, setWords] = useState(initialWords);
    const disabled = !can.save;

    const set = useCallback((path: string, value: FieldValue) => {
        setDirty(true);
        setValues(
            (current) => setIn(current, path.split('.'), value) as FieldValues,
        );
    }, []);
    const context = useMemo(
        () => ({
            errors,
            disabled,
            media,
            words,
            set,
            addMedia: (file: MediaRow) =>
                setMedia((current) => ({ ...current, [file.id]: file })),
            addWord: (id: string, label: string) =>
                setWords((current) => ({ ...current, [id]: label })),
        }),
        [errors, disabled, media, words, set],
    );

    useLeaveWarning(
        dirty && !processing,
        t('You have unsaved changes. Leave this page?'),
    );

    return (
        <form
            className="grid gap-6"
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit(withoutEmptyLines(fields, values));
            }}
        >
            <ContentFormContext value={context}>
                <Fields fields={fields} values={values} />
            </ContentFormContext>
            <div className="sticky bottom-0 -mx-1 flex flex-wrap items-center gap-3 border-t bg-background px-1 py-3">
                {disabled ? (
                    <p className="text-sm text-muted-foreground">
                        {t(
                            'This content is published. You need publishing rights to change it.',
                        )}
                    </p>
                ) : (
                    <Button type="submit" disabled={processing}>
                        {t('Save')}
                    </Button>
                )}
                <InputError
                    message={
                        errors.version ??
                        (status === 'published' ? errors.status : undefined) ??
                        (Object.keys(errors).length > 0
                            ? t('Some fields still need attention.')
                            : undefined)
                    }
                />
            </div>
        </form>
    );
}

function StatusPanel({
    status,
    missing,
    trail,
    children,
    error,
    processing,
    onChange,
}: Props & {
    status: PublishStatus;
    error?: string;
    processing: boolean;
    onChange: (status: PublishStatus, withChildren: boolean) => void;
}) {
    const t = useT();
    const hiddenBy = trail.find((item) => item.status !== 'published');
    const hasDrafts = children?.rows.some((row) => row.status !== 'published');

    return (
        <section className="grid gap-3 rounded-lg border p-4">
            <h2 className="font-medium">{t('Publishing')}</h2>
            <p className="text-sm text-muted-foreground">
                {status === 'published'
                    ? hiddenBy
                        ? t(
                              'Published, but hidden from students until “:name” is published.',
                              { name: hiddenBy.title },
                          )
                        : t('Students can see this. Changes go live on save.')
                    : (missing ?? t('Ready to publish.'))}
            </p>
            <InputError message={error} />
            <div className="flex flex-wrap gap-2">
                {status !== 'published' && (
                    <Button
                        size="sm"
                        disabled={processing || missing !== null}
                        onClick={() => onChange('published', false)}
                    >
                        {t('Publish')}
                    </Button>
                )}
                {status !== 'published' && hasDrafts && (
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={processing}
                        onClick={() => onChange('published', true)}
                    >
                        {t('Publish with everything inside')}
                    </Button>
                )}
                {status !== 'draft' && (
                    <Button
                        size="sm"
                        variant="outline"
                        disabled={processing}
                        onClick={() => onChange('draft', false)}
                    >
                        {t('Return to draft')}
                    </Button>
                )}
                {status !== 'archived' && (
                    <Button
                        size="sm"
                        variant="ghost"
                        disabled={processing}
                        onClick={() => onChange('archived', false)}
                    >
                        {t('Archive')}
                    </Button>
                )}
            </div>
        </section>
    );
}

function Children({
    parentType,
    parentId,
    list,
    canEdit,
    error,
    onError,
}: {
    parentType: string;
    parentId: string;
    list: Names & { rows: ContentRow[] };
    canEdit: boolean;
    error?: string;
    onError: (errors: Record<string, string>) => void;
}) {
    const t = useT();

    const move = (from: number, offset: number) => {
        const ids = list.rows.map((row) => row.id);
        ids.splice(from + offset, 0, ...ids.splice(from, 1));
        router.put(
            order([parentType, parentId]),
            { ids },
            { preserveScroll: true, preserveState: true, onError },
        );
    };

    return (
        <section className="grid gap-3 rounded-lg border p-4">
            <div className="flex items-center justify-between gap-2">
                <h2 className="font-medium">{list.plural}</h2>
                <Button size="sm" variant="outline" asChild>
                    <Link
                        href={create(list.type, {
                            query: { parent: parentId },
                        })}
                    >
                        <Plus />
                        {t('Add')}
                    </Link>
                </Button>
            </div>
            <InputError message={error} />
            {list.rows.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    {t('Nothing here yet.')}
                </p>
            )}
            <ol className="grid gap-1">
                {list.rows.map((row, i) => (
                    <li key={row.id} className="flex items-center gap-2">
                        <Link
                            href={edit([list.type, row.id])}
                            className="min-w-0 flex-1 truncate text-sm underline-offset-4 hover:underline"
                        >
                            {row.title}
                        </Link>
                        {row.status !== 'published' && (
                            <StatusBadge status={row.status} />
                        )}
                        {canEdit && (
                            <RowActions
                                isFirst={i === 0}
                                isLast={i === list.rows.length - 1}
                                onMove={(offset) => move(i, offset)}
                            />
                        )}
                    </li>
                ))}
            </ol>
        </section>
    );
}

/** Mencegah perubahan hilang karena pindah halaman atau menutup tab. */
function useLeaveWarning(active: boolean, message: string) {
    useEffect(() => {
        if (!active) {
            return;
        }

        const beforeUnload = (event: BeforeUnloadEvent) =>
            event.preventDefault();
        const stop = router.on('before', (event) => {
            const { visit } = event.detail;

            if (
                visit.method === 'get' &&
                !visit.prefetch &&
                !window.confirm(message)
            ) {
                event.preventDefault();
            }
        });
        window.addEventListener('beforeunload', beforeUnload);

        return () => {
            stop();
            window.removeEventListener('beforeunload', beforeUnload);
        };
    }, [active, message]);
}

ContentEdit.layout = {
    breadcrumbs: [{ title: 'Learning content', href: index('courses') }],
};
