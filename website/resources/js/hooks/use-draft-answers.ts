import { useState } from 'react';
import type { Answer, Answers } from '@/types';

function read(key: string): Answers {
    try {
        return JSON.parse(sessionStorage.getItem(key) ?? '{}') as Answers;
    } catch {
        return {};
    }
}

/** Jawaban latihan yang belum diserahkan, disimpan di tab ini supaya tidak hilang saat halaman dimuat ulang. */
export function useDraftAnswers(attemptId: string) {
    const key = `answers:${attemptId}`;
    const [answers, setAnswers] = useState(() => read(key));

    const setAnswer = (id: string, answer: Answer) => {
        const next = { ...answers, [id]: answer };
        setAnswers(next);

        try {
            sessionStorage.setItem(key, JSON.stringify(next));
        } catch {
            // Penyimpanan penuh atau diblokir. Jawaban tetap ada di halaman.
        }
    };

    return { answers, setAnswer, clear: () => sessionStorage.removeItem(key) };
}
