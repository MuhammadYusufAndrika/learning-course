import { Check, Hourglass, Minus, X } from 'lucide-react';
import QuestionInput from '@/components/practice/question-input';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Answer, Question } from '@/types';

/** Satu soal: bisa dijawab, atau dengan hasil dan pembahasannya setelah diserahkan. */
export default function QuestionCard({
    question,
    number,
    answer,
    onChange,
}: {
    question: Question;
    number?: number;
    answer: Answer;
    onChange?: (answer: Answer) => void;
}) {
    const { media, result } = question;

    return (
        <fieldset className="grid gap-4">
            <legend className="mb-5 flex gap-3 text-2xl leading-snug font-bold">
                {number !== undefined && (
                    <span className="text-tone-strong tabular-nums">
                        {number}.
                    </span>
                )}
                <span className="whitespace-pre-line">{question.prompt}</span>
            </legend>
            {media?.mime.startsWith('image/') && (
                <img
                    src={media.url}
                    alt={media.alt ?? ''}
                    className="max-h-72 rounded-3xl"
                />
            )}
            {media?.mime.startsWith('audio/') && (
                <audio controls src={media.url} className="w-full" />
            )}
            <QuestionInput
                question={question}
                answer={answer}
                disabled={onChange === undefined}
                onChange={onChange ?? (() => {})}
            />
            {result && <Result question={question} result={result} />}
        </fieldset>
    );
}

function Result({
    question,
    result,
}: {
    question: Question;
    result: NonNullable<Question['result']>;
}) {
    const t = useT();
    const status =
        result.is_correct === null
            ? {
                  tone: 'tone-sky',
                  icon: Hourglass,
                  label: t('Waiting to be checked'),
              }
            : result.is_correct
              ? { tone: 'tone-mint', icon: Check, label: t('Correct') }
              : (result.score ?? 0) > 0
                ? { tone: 'tone-sun', icon: Minus, label: t('Partly correct') }
                : { tone: 'tone-coral', icon: X, label: t('Not correct yet') };
    const showSolution = result.is_correct !== true || result.notes.length > 0;

    return (
        <div
            className={cn(
                status.tone,
                'grid gap-2 rounded-2xl bg-tone-soft px-5 py-4',
            )}
        >
            <p className="flex items-center gap-2 font-display text-lg font-bold text-tone-strong">
                <span className="grid size-7 place-items-center rounded-full bg-tone text-ink">
                    <status.icon
                        className="size-4"
                        strokeWidth={3}
                        aria-hidden
                    />
                </span>
                {status.label}
            </p>
            {result.notes.map((note) => (
                <p key={note}>{note}</p>
            ))}
            {result.checked_by_ai && (
                <p className="text-sm text-muted-foreground">
                    {t('Checked by AI, which can make mistakes.')}
                </p>
            )}
            {showSolution && result.solution.length > 0 && (
                <div>
                    <p className="text-sm text-muted-foreground">
                        {result.is_correct === null
                            ? t('Example answer')
                            : t('Correct answer')}
                    </p>
                    {(question.type === 'matching'
                        ? result.solution
                        : result.solution.slice(0, 3)
                    ).map((line) => (
                        <p key={line} lang="de" className="text-lg font-bold">
                            {line}
                        </p>
                    ))}
                </div>
            )}
            {result.explanation && <p>{result.explanation}</p>}
        </div>
    );
}
