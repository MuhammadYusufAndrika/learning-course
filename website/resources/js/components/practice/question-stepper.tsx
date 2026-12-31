import { ArrowLeft, ArrowRight } from 'lucide-react';
import { useEffect, useEffectEvent, useRef, useState } from 'react';
import QuestionCard from '@/components/practice/question-card';
import { isAnswered } from '@/components/practice/question-input';
import SubmitBar from '@/components/practice/submit-bar';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import type { Answer, Answers, Question } from '@/types';

/** Satu soal per layar. Penanda di atas menunjukkan soal yang sudah dijawab dan bisa dipakai untuk melompat. */
export default function QuestionStepper({
    questions,
    answers,
    processing,
    submitLabel,
    onAnswer,
    onSubmit,
}: {
    questions: Question[];
    answers: Answers;
    processing: boolean;
    submitLabel: string;
    onAnswer: (id: string, answer: Answer) => void;
    onSubmit: () => void;
}) {
    const t = useT();
    const [position, setPosition] = useState(0);
    const [isForward, setIsForward] = useState(true);
    const heading = useRef<HTMLDivElement>(null);
    const hasMoved = useRef(false);
    const question = questions[position];
    const isLast = position === questions.length - 1;
    const answered = questions.filter((item) =>
        isAnswered(item, answers[item.id]),
    ).length;

    const go = (to: number) => {
        if (to < 0 || to >= questions.length || to === position) {
            return;
        }

        setIsForward(to > position);
        setPosition(to);
        hasMoved.current = true;
    };

    // Pembaca layar dan papan ketik langsung berada di soal yang baru.
    useEffect(() => {
        if (hasMoved.current) {
            heading.current?.focus();
        }
    }, [position]);

    const onKey = useEffectEvent((event: KeyboardEvent) => {
        const target = event.target as HTMLElement;

        if (
            event.ctrlKey ||
            event.metaKey ||
            event.altKey ||
            target.closest('[role="dialog"], a, select')
        ) {
            return;
        }

        const isTyping = target.closest(
            'input[type="text"], input:not([type])',
        );

        if (event.key === 'Enter' && !target.closest('button')) {
            event.preventDefault();
            go(position + 1);

            return;
        }

        if (isTyping) {
            return;
        }

        const pick = Number(event.key) - 1;

        if (question.type === 'multiple_choice' && question.options[pick]) {
            onAnswer(question.id, { option: question.options[pick].id });
        } else if (
            question.type === 'true_false' &&
            (pick === 0 || pick === 1)
        ) {
            onAnswer(question.id, { value: pick === 0 });
        }
    });

    useEffect(() => {
        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    return (
        <div className="mx-auto grid w-full max-w-2xl gap-8">
            <nav
                aria-label={t('Questions')}
                className="flex items-center gap-1"
            >
                {questions.map((item, i) => (
                    <button
                        key={item.id}
                        type="button"
                        aria-current={i === position ? 'step' : undefined}
                        aria-label={
                            isAnswered(item, answers[item.id])
                                ? t('Question :number, answered', {
                                      number: i + 1,
                                  })
                                : t('Question :number', { number: i + 1 })
                        }
                        onClick={() => go(i)}
                        className="group min-w-0 flex-1 rounded-full py-2.5 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <span
                            className={cn(
                                'block h-3 rounded-full bg-tone-soft transition-all group-hover:bg-tone group-aria-[current]:bg-tone group-aria-[current]:ring-2 group-aria-[current]:ring-tone-strong',
                                isAnswered(item, answers[item.id]) &&
                                    'bg-tone-strong group-hover:bg-tone-strong group-aria-[current]:bg-tone-strong',
                            )}
                        />
                    </button>
                ))}
            </nav>
            <div
                key={question.id}
                ref={heading}
                tabIndex={-1}
                className={cn(
                    'min-h-72 animate-in duration-300 outline-none fade-in',
                    isForward
                        ? 'slide-in-from-right-10'
                        : 'slide-in-from-left-10',
                )}
            >
                <p className="mb-2 font-display font-bold text-tone-strong">
                    {t('Question :number of :total', {
                        number: position + 1,
                        total: questions.length,
                    })}
                </p>
                <QuestionCard
                    question={question}
                    answer={answers[question.id] ?? {}}
                    onChange={(answer) => onAnswer(question.id, answer)}
                />
            </div>
            <div className="flex items-center gap-3 border-t-2 pt-6">
                {position > 0 && (
                    <Button
                        size="lg"
                        variant="outline"
                        aria-label={t('Previous question')}
                        onClick={() => go(position - 1)}
                    >
                        <ArrowLeft />
                        <span className="max-sm:hidden">{t('Previous')}</span>
                    </Button>
                )}
                {isLast ? (
                    <SubmitBar
                        missing={questions.length - answered}
                        processing={processing}
                        label={submitLabel}
                        onSubmit={onSubmit}
                        onReview={() =>
                            go(
                                questions.findIndex(
                                    (item) =>
                                        !isAnswered(item, answers[item.id]),
                                ),
                            )
                        }
                    />
                ) : (
                    <Button
                        size="lg"
                        className="ml-auto"
                        variant={
                            isAnswered(question, answers[question.id])
                                ? 'default'
                                : 'secondary'
                        }
                        onClick={() => go(position + 1)}
                    >
                        {isAnswered(question, answers[question.id])
                            ? t('Next question')
                            : t('Skip for now')}
                        <ArrowRight />
                    </Button>
                )}
            </div>
        </div>
    );
}
