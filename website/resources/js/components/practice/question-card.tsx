import { Check, Hourglass, X } from 'lucide-react';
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
    number: number;
    answer: Answer;
    onChange?: (answer: Answer) => void;
}) {
    const { media, result } = question;

    return (
        <li>
            <fieldset className="grid gap-4">
                <legend className="mb-4 flex gap-3 text-lg font-medium">
                    <span className="text-muted-foreground tabular-nums">
                        {number}.
                    </span>
                    <span className="whitespace-pre-line">
                        {question.prompt}
                    </span>
                </legend>
                {media?.mime.startsWith('image/') && (
                    <img
                        src={media.url}
                        alt={media.alt ?? ''}
                        className="max-h-72 rounded-lg"
                    />
                )}
                {media?.mime.startsWith('audio/') && (
                    <audio
                        controls
                        src={media.url}
                        className="w-full max-w-prose"
                    />
                )}
                <QuestionInput
                    question={question}
                    answer={answer}
                    disabled={onChange === undefined}
                    onChange={onChange ?? (() => {})}
                />
                {result && <Result question={question} result={result} />}
            </fieldset>
        </li>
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
            ? { icon: Hourglass, label: t('Waiting to be checked') }
            : result.is_correct
              ? { icon: Check, label: t('Correct') }
              : (result.score ?? 0) > 0
                ? { icon: X, label: t('Partly correct') }
                : { icon: X, label: t('Not correct yet') };
    const showSolution = result.is_correct !== true || result.notes.length > 0;

    return (
        <div className="grid max-w-prose gap-2 rounded-lg bg-muted/60 px-4 py-3">
            <p
                className={cn(
                    'flex items-center gap-2 font-medium',
                    result.is_correct === true && 'text-success',
                    result.is_correct === false && 'text-die',
                )}
            >
                <status.icon className="size-4" aria-hidden />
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
                        <p key={line} lang="de" className="font-medium">
                            {line}
                        </p>
                    ))}
                </div>
            )}
            {result.explanation && <p>{result.explanation}</p>}
        </div>
    );
}
