import { useHttp } from '@inertiajs/react';
import { FileText, ImagePlus, X } from 'lucide-react';
import { useState } from 'react';
import { useContentForm } from '@/components/content/form-context';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useT } from '@/lib/i18n';
import { index, store } from '@/routes/admin/media';
import type { MediaRow } from '@/types';

const accepted: Record<string, string> = {
    'image/': '.jpg,.jpeg,.png,.webp',
    'audio/': '.mp3,.m4a',
    'video/': '.mp4',
};

export default function MediaField({
    path,
    value,
    kind,
}: {
    path: string;
    value: string | null;
    kind: string;
}) {
    const t = useT();
    const { set, media, addMedia, disabled } = useContentForm();
    const [open, setOpen] = useState(false);
    const file = value === null ? undefined : media[value];

    return (
        <div className="flex flex-wrap items-center gap-3">
            {file && <Preview file={file} />}
            {!disabled && (
                <Button
                    id={path}
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => setOpen(true)}
                >
                    <ImagePlus />
                    {file ? t('Replace file') : t('Choose file')}
                </Button>
            )}
            {file && !disabled && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => set(path, null)}
                >
                    <X />
                    {t('Remove file')}
                </Button>
            )}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-2xl">
                    <DialogTitle>{t('Choose file')}</DialogTitle>
                    <DialogDescription>
                        {t(
                            'JPG, PNG, WebP, MP3, M4A, MP4, or PDF up to 50 MB.',
                        )}
                    </DialogDescription>
                    {open && (
                        <Picker
                            kind={kind}
                            onPick={(picked) => {
                                addMedia(picked);
                                set(path, picked.id);
                                setOpen(false);
                            }}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </div>
    );
}

function Preview({ file }: { file: MediaRow }) {
    if (file.mime.startsWith('image/')) {
        return (
            <img
                src={file.url}
                alt={file.alt ?? ''}
                className="h-16 rounded border object-cover"
            />
        );
    }

    if (file.mime.startsWith('audio/')) {
        return <audio controls src={file.url} className="h-9 max-w-full" />;
    }

    return (
        <a
            href={file.url}
            target="_blank"
            rel="noreferrer"
            className="flex items-center gap-2 text-sm underline underline-offset-4"
        >
            <FileText className="size-4" />
            {file.alt}
        </a>
    );
}

function Picker({
    kind,
    onPick,
}: {
    kind: string;
    onPick: (file: MediaRow) => void;
}) {
    const t = useT();
    const list = useHttp<{ search: string }, { data: MediaRow[] }>({
        search: '',
    });
    const upload = useHttp<
        { file: File | null; alt_text: string },
        { data: MediaRow }
    >({ file: null, alt_text: '' });
    const files = list.response?.data;
    const load = () => void list.get(index.url({ query: { kind } }));

    return (
        <div className="grid min-w-0 gap-6">
            <div className="grid gap-3 rounded-lg border p-4">
                <div className="grid gap-1.5">
                    <Label htmlFor="media-file">{t('Upload a new file')}</Label>
                    <Input
                        id="media-file"
                        type="file"
                        accept={accepted[kind] ?? undefined}
                        onChange={(event) =>
                            upload.setData(
                                'file',
                                event.target.files?.[0] ?? null,
                            )
                        }
                    />
                    <InputError message={upload.errors.file} />
                </div>
                <div className="grid gap-1.5">
                    <Label htmlFor="media-alt">{t('File description')}</Label>
                    <Input
                        id="media-alt"
                        value={upload.data.alt_text}
                        onChange={(event) =>
                            upload.setData('alt_text', event.target.value)
                        }
                    />
                    <p className="text-xs text-muted-foreground">
                        {t('Read aloud to students who cannot see the image.')}
                    </p>
                    <InputError message={upload.errors.alt_text} />
                </div>
                <Button
                    type="button"
                    className="justify-self-start"
                    disabled={upload.processing || upload.data.file === null}
                    onClick={() =>
                        void upload.post(store.url(), {
                            onSuccess: (response) => onPick(response.data),
                        })
                    }
                >
                    {upload.progress
                        ? t('Uploading :percent%', {
                              percent: Math.round(
                                  upload.progress.percentage ?? 0,
                              ),
                          })
                        : t('Upload')}
                </Button>
            </div>

            <div className="grid gap-3">
                <div className="flex gap-2">
                    <Input
                        type="search"
                        aria-label={t('Search files')}
                        placeholder={t('Search files')}
                        value={list.data.search}
                        onChange={(event) =>
                            list.setData('search', event.target.value)
                        }
                        onKeyDown={(event) => {
                            if (event.key === 'Enter') {
                                event.preventDefault();
                                load();
                            }
                        }}
                    />
                    <Button type="button" variant="secondary" onClick={load}>
                        {files ? t('Search') : t('Show uploaded files')}
                    </Button>
                </div>
                {files?.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        {t('No files yet.')}
                    </p>
                )}
                <ul className="grid gap-2 sm:grid-cols-2">
                    {files?.map((file) => (
                        <li key={file.id}>
                            <button
                                type="button"
                                className="flex w-full items-center gap-3 rounded-md border p-2 text-left text-sm hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                onClick={() => onPick(file)}
                            >
                                {file.mime.startsWith('image/') ? (
                                    <img
                                        src={file.url}
                                        alt=""
                                        className="size-10 rounded object-cover"
                                    />
                                ) : (
                                    <FileText className="size-10 p-2" />
                                )}
                                <span className="min-w-0 truncate">
                                    {file.alt}
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    );
}
