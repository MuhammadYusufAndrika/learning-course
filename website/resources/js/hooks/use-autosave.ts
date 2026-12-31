import { useHttp } from '@inertiajs/react';
import { useEffect, useEffectEvent, useState } from 'react';
import { save } from '@/routes/learn/assessment-attempts';
import type { Answer, Answers, Question } from '@/types';

/** Menyimpan jawaban tes ke server sesaat setelah berubah. */
export function useAutosave(attemptId: string, questions: Question[]) {
    const [answers, setAnswers] = useState<Answers>(() =>
        Object.fromEntries(
            questions.map((question) => [question.id, question.answer]),
        ),
    );
    const [pending, setPending] = useState<Answers>({});
    const http = useHttp<{ answers: Answers }>({ answers: {} });
    const [failed, setFailed] = useState(false);

    const flush = useEffectEvent((changes: Answers) => {
        http.transform(() => ({ answers: changes }));
        http.put(save.url(attemptId)).then(
            () => {
                setFailed(false);
                // Jawaban yang berubah selama penyimpanan tetap menunggu giliran berikutnya.
                setPending((current) =>
                    Object.fromEntries(
                        Object.entries(current).filter(
                            ([id, answer]) => answer !== changes[id],
                        ),
                    ),
                );
            },
            () => setFailed(true),
        );
    });

    useEffect(() => {
        if (Object.keys(pending).length === 0) {
            return;
        }

        const timer = window.setTimeout(
            () => flush(pending),
            failed ? 5000 : 1000,
        );

        return () => window.clearTimeout(timer);
    }, [pending, failed]);

    const setAnswer = (id: string, answer: Answer) => {
        setAnswers((current) => ({ ...current, [id]: answer }));
        setPending((current) => ({ ...current, [id]: answer }));
    };

    return {
        answers,
        setAnswer,
        state: failed
            ? ('failed' as const)
            : Object.keys(pending).length > 0
              ? ('saving' as const)
              : ('saved' as const),
    };
}
