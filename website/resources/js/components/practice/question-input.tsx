import { Check, X } from 'lucide-react';
import { useRef, useState } from 'react';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
import { tones } from '@/lib/tones';
import { cn } from '@/lib/utils';
import type { Answer, Choice, Question } from '@/types';

type Props = {
    question: Question;
    answer: Answer;
    disabled: boolean;
    onChange: (answer: Answer) => void;
};

export default function QuestionInput(props: Props) {
    const t = useT();
    const { question, answer, disabled, onChange } = props;

    switch (question.type) {
        case 'multiple_choice':
            return (
                <Choices
                    name={question.id}
                    choices={question.options}
                    value={answer.option}
                    disabled={disabled}
                    isCorrect={question.result?.is_correct}
                    onChange={(option) => onChange({ option })}
                    german
                />
            );
        case 'true_false':
            return (
                <Choices
                    name={question.id}
                    choices={[
                        { id: 'true', label: t('True') },
                        { id: 'false', label: t('False') },
                    ]}
                    value={
                        answer.value === undefined
                            ? undefined
                            : String(answer.value)
                    }
                    disabled={disabled}
                    isCorrect={question.result?.is_correct}
                    onChange={(value) => onChange({ value: value === 'true' })}
                />
            );
        case 'matching':
            return <Matching {...props} />;
        case 'sentence_arrangement':
            return <Arrangement {...props} />;
        default:
            return <TextAnswer {...props} />;
    }
}

export function isAnswered(question: Question, answer: Answer | undefined) {
    switch (question.type) {
        case 'multiple_choice':
            return answer?.option !== undefined;
        case 'true_false':
            return answer?.value !== undefined;
        case 'matching':
            return (
                Object.values(answer?.pairs ?? {}).filter(Boolean).length ===
                question.options.length
            );
        case 'sentence_arrangement':
            return answer?.tokens?.length === question.options.length;
        default:
            return (answer?.text ?? '').trim() !== '';
    }
}

function Choices({
    name,
    choices,
    value,
    disabled,
    isCorrect,
    german = false,
    onChange,
}: {
    name: string;
    choices: Choice[];
    value: string | undefined;
    disabled: boolean;
    /** Hasil pilihan ini setelah diperiksa. */
    isCorrect?: boolean | null;
    german?: boolean;
    onChange: (value: string) => void;
}) {
    return (
        <div className="grid gap-x-3 gap-y-4 sm:grid-cols-2">
            {choices.map((choice, i) => {
                const isChosen = value === choice.id;

                return (
                    <label
                        key={choice.id}
                        className={cn(
                            'group flex min-h-16 items-center gap-3 rounded-2xl border-2 bg-card px-4 py-3 text-lg has-checked:border-tone-strong has-checked:bg-tone-soft has-focus-visible:ring-3 has-focus-visible:ring-ring',
                            disabled
                                ? !isChosen && 'text-muted-foreground'
                                : 'press cursor-pointer hover:border-tone-strong hover:[--edge:var(--tone-strong)] has-checked:[--edge:var(--tone-strong)]',
                            isChosen && isCorrect === true && 'tone-mint',
                            isChosen && isCorrect === false && 'tone-coral',
                        )}
                    >
                        <input
                            type="radio"
                            className="sr-only"
                            name={name}
                            value={choice.id}
                            checked={isChosen}
                            disabled={disabled}
                            onChange={() => onChange(choice.id)}
                        />
                        <span
                            aria-hidden
                            className="grid size-9 shrink-0 place-items-center rounded-xl bg-muted font-display text-base font-bold tabular-nums transition-colors group-has-checked:bg-tone group-has-checked:text-ink"
                        >
                            {disabled && isChosen && isCorrect === true ? (
                                <Check className="size-5" strokeWidth={3} />
                            ) : disabled && isChosen && isCorrect === false ? (
                                <X className="size-5" strokeWidth={3} />
                            ) : (
                                i + 1
                            )}
                        </span>
                        <span lang={german ? 'de' : undefined}>
                            {choice.label}
                        </span>
                    </label>
                );
            })}
        </div>
    );
}

function TextAnswer({ answer, disabled, onChange }: Props) {
    const t = useT();
    const input = useRef<HTMLInputElement>(null);

    /** Menyisipkan huruf di posisi kursor, untuk papan ketik tanpa umlaut. */
    const insert = (letter: string) => {
        const element = input.current;

        if (element === null) {
            return;
        }

        const start = element.selectionStart ?? element.value.length;
        const end = element.selectionEnd ?? start;
        element.setRangeText(letter, start, end, 'end');
        element.focus();
        onChange({ text: element.value });
    };

    return (
        <div className="grid gap-3">
            <Input
                ref={input}
                type="text"
                aria-label={t('Your answer')}
                lang="de"
                autoComplete="off"
                autoCorrect="off"
                spellCheck={false}
                maxLength={500}
                className="h-16 rounded-2xl px-5 text-xl font-medium disabled:opacity-100"
                placeholder={t('Type your answer in German')}
                disabled={disabled}
                value={answer.text ?? ''}
                onChange={(event) => onChange({ text: event.target.value })}
            />
            {!disabled && (
                <div className="flex flex-wrap gap-2">
                    {['ä', 'ö', 'ü', 'ß', 'Ä', 'Ö', 'Ü'].map((letter) => (
                        <button
                            key={letter}
                            type="button"
                            className="size-11 press rounded-xl bg-tone-soft font-display text-lg font-bold text-tone-strong [--depth:3px] [--edge:var(--tone)] hover:bg-tone hover:text-ink focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none"
                            aria-label={t('Insert :letter', { letter })}
                            onClick={() => insert(letter)}
                        >
                            {letter}
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}

/** Ketuk satu kata di kiri lalu artinya di kanan. Pasangan yang sudah jadi berwarna dan bernomor sama. */
function Matching({ question, answer, disabled, onChange }: Props) {
    const t = useT();
    const [active, setActive] = useState<string | null>(null);
    const pairs = Object.fromEntries(
        Object.entries(answer.pairs ?? {}).filter(([, right]) => right !== ''),
    );
    const lefts = question.options.map((left) => left.id);
    const label = (id: string | undefined) =>
        [...question.options, ...question.matches].find(
            (item) => item.id === id,
        )?.label ?? '';

    const pickLeft = (left: string) => {
        if (pairs[left] !== undefined) {
            const { [left]: _removed, ...rest } = pairs;
            onChange({ pairs: rest });
            setActive(left);

            return;
        }

        setActive(left);
    };
    const pickRight = (right: string) => {
        const owner = lefts.find((left) => pairs[left] === right);
        const rest = Object.fromEntries(
            Object.entries(pairs).filter(([, value]) => value !== right),
        );

        if (active === null) {
            if (owner !== undefined) {
                onChange({ pairs: rest });
                setActive(owner);
            }

            return;
        }

        const next = { ...rest, [active]: right };
        onChange({ pairs: next });
        setActive(lefts.find((left) => next[left] === undefined) ?? null);
    };

    const tile = (
        item: Choice,
        pair: number,
        isActive: boolean,
        onClick: () => void,
        partner: string,
    ) => (
        <button
            key={item.id}
            type="button"
            disabled={disabled}
            aria-pressed={isActive}
            aria-label={
                pair >= 0
                    ? t(':word, paired with :partner', {
                          word: item.label,
                          partner,
                      })
                    : item.label
            }
            onClick={onClick}
            className={cn(
                pair >= 0 && tones[pair % tones.length],
                'flex min-h-14 w-full press items-center justify-between gap-2 rounded-2xl border-2 bg-card px-4 py-2.5 text-left text-lg font-medium not-disabled:hover:border-primary focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none',
                pair >= 0 &&
                    'border-transparent bg-tone text-ink [--edge:color-mix(in_oklab,var(--tone),black_28%)]',
                isActive && 'border-primary bg-accent [--edge:var(--primary)]',
            )}
        >
            {item.label}
            {pair >= 0 && (
                <span
                    aria-hidden
                    className="grid size-6 shrink-0 place-items-center rounded-full bg-ink text-sm font-bold text-white"
                >
                    {pair + 1}
                </span>
            )}
        </button>
    );

    return (
        <div className="grid gap-4">
            {!disabled && (
                <p role="status" className="text-muted-foreground">
                    {active === null
                        ? t('Tap a word on the left, then its partner.')
                        : t('Now tap the partner of “:word”.', {
                              word: label(active),
                          })}
                </p>
            )}
            <div className="grid grid-cols-2 gap-3 sm:gap-6">
                <div className="grid content-start gap-3" lang="de">
                    {question.options.map((left, i) =>
                        tile(
                            left,
                            pairs[left.id] === undefined ? -1 : i,
                            active === left.id,
                            () => pickLeft(left.id),
                            label(pairs[left.id]),
                        ),
                    )}
                </div>
                <div className="grid content-start gap-3">
                    {question.matches.map((right) => {
                        const i = lefts.findIndex(
                            (left) => pairs[left] === right.id,
                        );

                        return tile(
                            right,
                            i,
                            false,
                            () => pickRight(right.id),
                            label(lefts[i]),
                        );
                    })}
                </div>
            </div>
        </div>
    );
}

function Arrangement({ question, answer, disabled, onChange }: Props) {
    const t = useT();
    const chosen = answer.tokens ?? [];
    const words = Object.fromEntries(
        question.options.map((option) => [option.id, option.label]),
    );

    return (
        <div className="grid gap-6">
            <div
                role="group"
                aria-label={t('Your sentence')}
                lang="de"
                className="flex min-h-22 flex-wrap items-center gap-2.5 rounded-3xl bg-tone-soft p-4"
            >
                {chosen.length === 0 && (
                    <span className="px-2 text-muted-foreground">
                        {disabled
                            ? t('Not answered')
                            : t('Tap the words in the right order.')}
                    </span>
                )}
                {chosen.map((id) => (
                    <button
                        key={id}
                        type="button"
                        disabled={disabled}
                        className="h-13 press animate-in rounded-2xl bg-tone px-4 text-lg font-semibold text-ink zoom-in-75 [--edge:color-mix(in_oklab,var(--tone),black_28%)] focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none"
                        onClick={() =>
                            onChange({
                                tokens: chosen.filter((item) => item !== id),
                            })
                        }
                    >
                        {words[id]}
                    </button>
                ))}
            </div>
            {!disabled && (
                <div
                    role="group"
                    aria-label={t('Words left')}
                    lang="de"
                    className="flex flex-wrap gap-2.5"
                >
                    {question.options.map((option) =>
                        chosen.includes(option.id) ? (
                            // Tempatnya tetap, supaya kata lain tidak bergeser saat diketuk.
                            <span
                                key={option.id}
                                aria-hidden
                                className="h-13 rounded-2xl bg-muted px-4 text-lg font-semibold text-transparent select-none"
                            >
                                {option.label}
                            </span>
                        ) : (
                            <button
                                key={option.id}
                                type="button"
                                className="h-13 press rounded-2xl border-2 bg-card px-4 text-lg font-semibold hover:border-tone-strong hover:[--edge:var(--tone-strong)] focus-visible:ring-3 focus-visible:ring-ring focus-visible:outline-none"
                                onClick={() =>
                                    onChange({ tokens: [...chosen, option.id] })
                                }
                            >
                                {option.label}
                            </button>
                        ),
                    )}
                </div>
            )}
        </div>
    );
}
