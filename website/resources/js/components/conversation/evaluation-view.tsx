import { Link } from '@inertiajs/react';
import GoalList from '@/components/learn/goal-list';
import ProgressBar from '@/components/learn/progress-bar';
import { useT } from '@/lib/i18n';
import { skills } from '@/lib/labels';
import { pricing } from '@/routes';
import type { Evaluation } from '@/types';

export default function EvaluationView({
    evaluation,
}: {
    evaluation: Evaluation;
}) {
    const t = useT();
    const { stats } = evaluation;

    return (
        <div className="grid gap-10">
            <section>
                <p className="max-w-prose text-xl leading-relaxed">
                    {evaluation.summary}
                </p>
                <dl className="mt-6 grid gap-x-10 gap-y-5 sm:grid-cols-2">
                    {evaluation.scores.map(({ skill, score, note }) => (
                        <div key={skill}>
                            <div className="flex items-baseline justify-between gap-4">
                                <dt className="font-display text-lg font-bold">
                                    {t(skills[skill] ?? skill)}
                                </dt>
                                <dd className="font-display text-2xl font-extrabold tabular-nums">
                                    {score ?? '-'}
                                    <span className="text-sm font-normal text-muted-foreground">
                                        /100
                                    </span>
                                </dd>
                            </div>
                            <ProgressBar
                                percent={score ?? 0}
                                label={t(skills[skill] ?? skill)}
                                className="mt-1.5"
                            />
                            <p className="mt-1.5 text-sm text-muted-foreground">
                                {note}
                            </p>
                        </div>
                    ))}
                    {!evaluation.pronunciation_available && (
                        <div>
                            <dt className="font-medium">
                                {t('Pronunciation')}
                            </dt>
                            <dd className="mt-1.5 text-sm text-muted-foreground">
                                {t(
                                    'Not available yet. These scores come from the text, not from your accent.',
                                )}
                            </dd>
                        </div>
                    )}
                </dl>
                {stats && (
                    <p className="mt-6 text-sm text-muted-foreground">
                        {t(
                            'You said :words words in :turns turns, about :pace words per minute.',
                            {
                                words: stats.learner_words,
                                turns: stats.learner_turns,
                                pace: stats.words_per_minute,
                            },
                        )}
                    </p>
                )}
            </section>

            {evaluation.mistakes.length > 0 && (
                <section>
                    <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                        {t('Say it better')}
                    </h2>
                    <ul className="grid gap-4 sm:grid-cols-2">
                        {evaluation.mistakes.map((mistake) => (
                            <li
                                key={mistake.quote}
                                className="rounded-2xl bg-tone-soft px-5 py-4 tone-mint"
                            >
                                <p
                                    lang="de"
                                    className="text-lg text-muted-foreground line-through decoration-die decoration-2"
                                >
                                    <span className="sr-only">
                                        {t('You said')}:{' '}
                                    </span>
                                    {mistake.quote}
                                </p>
                                <p
                                    lang="de"
                                    className="text-lg font-bold text-success"
                                >
                                    <span className="sr-only">
                                        {t('Better')}:{' '}
                                    </span>
                                    {mistake.correction}
                                </p>
                                <p className="mt-1 text-sm">
                                    {mistake.explanation}
                                </p>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            {!evaluation.is_detailed && (
                <p className="max-w-prose rounded-2xl bg-sun-soft px-5 py-4 text-lg">
                    {evaluation.hidden_mistakes > 0
                        ? t(
                              'This is the short feedback. The detailed one has :count more corrections, notes for each score, words to learn, and next steps.',
                              { count: evaluation.hidden_mistakes },
                          )
                        : t(
                              'This is the short feedback. The detailed one has notes for each score, words to learn, and next steps.',
                          )}{' '}
                    <Link
                        href={pricing()}
                        className="font-medium underline underline-offset-4"
                    >
                        {t('See plans')}
                    </Link>
                </p>
            )}

            <div className="grid gap-10 empty:hidden sm:grid-cols-2">
                {evaluation.vocabulary_items.length > 0 && (
                    <section>
                        <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                            {t('Words worth learning')}
                        </h2>
                        <dl className="grid gap-3">
                            {evaluation.vocabulary_items.map((word) => (
                                <div key={word.german}>
                                    <dt
                                        lang="de"
                                        className="font-display text-lg font-bold"
                                    >
                                        {word.german}
                                    </dt>
                                    <dd className="text-muted-foreground">
                                        {word.meaning}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </section>
                )}
                {evaluation.grammar_topics.length > 0 && (
                    <section>
                        <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                            {t('Grammar to look at')}
                        </h2>
                        <dl className="grid gap-3">
                            {evaluation.grammar_topics.map((topic) => (
                                <div key={topic.title}>
                                    <dt className="font-display text-lg font-bold">
                                        {topic.title}
                                    </dt>
                                    <dd className="text-muted-foreground">
                                        {topic.reason}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </section>
                )}
            </div>

            {evaluation.suggestions.length > 0 && (
                <section>
                    <h2 className="mb-4 text-2xl font-extrabold tracking-tight">
                        {t('What to do next')}
                    </h2>
                    <GoalList goals={evaluation.suggestions} />
                </section>
            )}
        </div>
    );
}
