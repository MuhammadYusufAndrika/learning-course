import { useHttp } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useContentForm } from '@/components/content/form-context';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { words as search } from '@/routes/admin/content';

type Word = { id: string; label: string };

export default function WordsField({
    path,
    value,
}: {
    path: string;
    value: string[];
}) {
    const t = useT();
    const { set, words, addWord, disabled } = useContentForm();
    const http = useHttp<{ search: string }, { data: Word[] }>({ search: '' });
    const found = http.response?.data.filter(
        (word) => !value.includes(word.id),
    );

    return (
        <div className="grid gap-3">
            {value.length > 0 && (
                <ul className="flex flex-wrap gap-2">
                    {value.map((id) => (
                        <li
                            key={id}
                            className="flex items-center gap-1 rounded-md bg-muted px-2 py-1 text-sm"
                        >
                            {words[id] ?? id}
                            {!disabled && (
                                <button
                                    type="button"
                                    className="rounded p-0.5 hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    aria-label={t('Remove :name', {
                                        name: words[id] ?? id,
                                    })}
                                    onClick={() =>
                                        set(
                                            path,
                                            value.filter((item) => item !== id),
                                        )
                                    }
                                >
                                    <X className="size-3.5" />
                                </button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            {!disabled && (
                <div className="flex gap-2">
                    <Input
                        id={path}
                        type="search"
                        placeholder={t('Search vocabulary')}
                        value={http.data.search}
                        onChange={(event) =>
                            http.setData('search', event.target.value)
                        }
                        onKeyDown={(event) => {
                            if (event.key === 'Enter') {
                                event.preventDefault();
                                void http.get(search.url());
                            }
                        }}
                    />
                    <Button
                        type="button"
                        variant="secondary"
                        onClick={() => void http.get(search.url())}
                    >
                        {t('Search')}
                    </Button>
                </div>
            )}
            {found?.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    {t(
                        'No other words found. Add new words on the Vocabulary page.',
                    )}
                </p>
            )}
            {found && found.length > 0 && (
                <ul className="flex flex-wrap gap-2">
                    {found.map((word) => (
                        <li key={word.id}>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() => {
                                    addWord(word.id, word.label);
                                    set(path, [...value, word.id]);
                                }}
                            >
                                {word.label}
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
