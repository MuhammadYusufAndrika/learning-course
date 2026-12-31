import { Check } from 'lucide-react';
import { useT } from '@/lib/i18n';
import type { Plan } from '@/types';

/** Isi paket dalam kalimat biasa, dibaca dari nilai yang diatur admin. */
export default function PlanFeatures({ plan }: { plan: Plan }) {
    const t = useT();
    const { features } = plan;
    const minutes = Math.floor(plan.ai_quota_seconds / 60);
    const exercises = features['exercises.daily_limit'];
    const history = features['conversation.history'];
    const feedback = features['conversation.advanced_evaluation'];
    const items = [
        plan.price === 0
            ? t(':count minutes with the AI tutor, once', { count: minutes })
            : t(':count minutes with the AI tutor each month', {
                  count: minutes,
              }),
        features['lessons.premium']
            ? t('All lessons')
            : t('Free lessons and the first lesson of each paid course'),
        exercises === null
            ? t('As many exercises as you like')
            : t(':count exercises a day', { count: Number(exercises) }),
        features.assessments ? t('All tests') : t('Placement Test'),
        history === null
            ? t('All your past conversations')
            : t('Your :count latest conversations', { count: Number(history) }),
        feedback === null
            ? t('Detailed feedback after every conversation')
            : Number(feedback) === 0
              ? t('Short feedback: scores and three main corrections')
              : t('Detailed feedback :count times a month, then short', {
                    count: Number(feedback),
                }),
        features.analytics
            ? t('Analytics for 90 days, with your weak points')
            : t('Study time of the last 7 days'),
    ];

    return (
        <ul className="grid gap-2.5 leading-snug">
            {items.map((item) => (
                <li key={item} className="flex gap-2.5">
                    <Check
                        className="size-5 shrink-0 text-tone-strong"
                        aria-hidden
                    />
                    {item}
                </li>
            ))}
        </ul>
    );
}
