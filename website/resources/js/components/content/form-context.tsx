import { createContext, useContext } from 'react';
import type { FieldValue, FieldValues, MediaRow } from '@/types';

type FormContext = {
    errors: Record<string, string>;
    disabled: boolean;
    media: Record<string, MediaRow>;
    words: Record<string, string>;
    /** `path` memakai titik, misalnya `questions.2.options.0.label`. */
    set: (path: string, value: FieldValue) => void;
    addMedia: (file: MediaRow) => void;
    addWord: (id: string, label: string) => void;
};

export const ContentFormContext = createContext<FormContext | null>(null);

export function useContentForm(): FormContext {
    const context = useContext(ContentFormContext);

    if (context === null) {
        throw new Error('useContentForm needs ContentFormContext');
    }

    return context;
}

/** Mengganti satu nilai tanpa mengubah bagian lain, supaya baris lain tidak dirender ulang. */
export function setIn(
    target: FieldValue,
    keys: string[],
    value: FieldValue,
): FieldValue {
    const [key, ...rest] = keys;

    if (key === undefined) {
        return value;
    }

    if (Array.isArray(target)) {
        return target.map((item, i) =>
            i === Number(key) ? setIn(item, rest, value) : item,
        );
    }

    const object = target as FieldValues;

    return { ...object, [key]: setIn(object[key] ?? null, rest, value) };
}
