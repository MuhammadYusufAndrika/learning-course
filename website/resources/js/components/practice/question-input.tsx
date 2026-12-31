import { useRef } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useT } from '@/lib/i18n';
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
    german = false,
    onChange,
}: {
    name: string;
    choices: Choice[];
    value: string | undefined;
    disabled: boolean;
    german?: boolean;
    onChange: (value: string) => void;
}) {
    return (
        <div className="grid gap-2 sm:grid-cols-2">
            {choices.map((choice) => (
                <label
                    key={choice.id}
                    className={cn(
                        'flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 has-checked:border-primary has-checked:bg-accent has-focus-visible:ring-2 has-focus-visible:ring-ring',
                        disabled && 'cursor-default',
                    )}
                >
                    <input
                        type="radio"
                        className="size-4 accent-primary"
                        name={name}
                        value={choice.id}
                        checked={value === choice.id}
                        disabled={disabled}
                        onChange={() => onChange(choice.id)}
                    />
                    <span lang={german ? 'de' : undefined}>{choice.label}</span>
                </label>
            ))}
        </div>
    );
}

function TextAnswer({ question, answer, disabled, onChange }: Props) {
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
        <div className="grid max-w-prose gap-2">
            <Input
                ref={input}
                aria-label={t('Your answer')}
                lang="de"
                autoComplete="off"
                autoCorrect="off"
                spellCheck={false}
                maxLength={500}
                className="h-11 text-base disabled:opacity-100"
                placeholder={t('Your answer')}
                disabled={disabled}
                value={answer.text ?? ''}
                onChange={(event) => onChange({ text: event.target.value })}
            />
            {!disabled && question.type !== 'matching' && (
                <div className="flex flex-wrap gap-1">
                    {['ä', 'ö', 'ü', 'ß', 'Ä', 'Ö', 'Ü'].map((letter) => (
                        <Button
                            key={letter}
                            type="button"
                            variant="outline"
                            size="sm"
                            className="min-w-9"
                            aria-label={t('Insert :letter', { letter })}
                            onClick={() => insert(letter)}
                        >
                            {letter}
                        </Button>
                    ))}
                </div>
            )}
        </div>
    );
}

function Matching({ question, answer, disabled, onChange }: Props) {
    const t = useT();
    const pairs = answer.pairs ?? {};
    const used = Object.values(pairs);

    return (
        <div className="grid max-w-prose gap-2">
            {question.options.map((left) => (
                <div
                    key={left.id}
                    className="grid grid-cols-2 items-center gap-3"
                >
                    <label htmlFor={left.id} lang="de" className="font-medium">
                        {left.label}
                    </label>
                    <select
                        id={left.id}
                        className="h-11 w-full rounded-md border border-input bg-background px-3 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-100"
                        disabled={disabled}
                        value={pairs[left.id] ?? ''}
                        onChange={(event) =>
                            onChange({
                                pairs: {
                                    ...pairs,
                                    [left.id]: event.target.value,
                                },
                            })
                        }
                    >
                        <option value="">{t('Choose')}</option>
                        {question.matches.map((right) => (
                            <option key={right.id} value={right.id}>
                                {used.includes(right.id) &&
                                pairs[left.id] !== right.id
                                    ? `${right.label} ✓`
                                    : right.label}
                            </option>
                        ))}
                    </select>
                </div>
            ))}
        </div>
    );
}

function Arrangement({ question, answer, disabled, onChange }: Props) {
    const t = useT();
    const chosen = answer.tokens ?? [];
    const words = Object.fromEntries(
        question.options.map((option) => [option.id, option.label]),
    );
    const rest = question.options.filter(
        (option) => !chosen.includes(option.id),
    );

    return (
        <div className="grid max-w-prose gap-3" lang="de">
            <div
                role="group"
                aria-label={t('Your sentence')}
                className="flex min-h-14 flex-wrap items-center gap-2 rounded-lg border border-dashed p-2"
            >
                {chosen.length === 0 && (
                    <span className="px-2 text-sm text-muted-foreground">
                        {disabled
                            ? t('Not answered')
                            : t('Tap the words in the right order.')}
                    </span>
                )}
                {chosen.map((id) => (
                    <Button
                        key={id}
                        type="button"
                        disabled={disabled}
                        className="disabled:opacity-100"
                        onClick={() =>
                            onChange({
                                tokens: chosen.filter((item) => item !== id),
                            })
                        }
                    >
                        {words[id]}
                    </Button>
                ))}
            </div>
            <div
                role="group"
                aria-label={t('Words left')}
                className="flex min-h-9 flex-wrap gap-2"
            >
                {rest.map((option) => (
                    <Button
                        key={option.id}
                        type="button"
                        variant="outline"
                        disabled={disabled}
                        onClick={() =>
                            onChange({ tokens: [...chosen, option.id] })
                        }
                    >
                        {option.label}
                    </Button>
                ))}
            </div>
        </div>
    );
}
