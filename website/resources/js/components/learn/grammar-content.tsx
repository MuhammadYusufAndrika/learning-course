import ExerciseLink from '@/components/learn/exercise-link';
import RichText, { Note } from '@/components/learn/rich-text';
import SpeakButton from '@/components/learn/speak-button';
import { useT } from '@/lib/i18n';
import type { GrammarTopic } from '@/types';

export default function GrammarContent({ topic }: { topic: GrammarTopic }) {
    const t = useT();

    return (
        <div className="grid gap-6">
            <RichText blocks={topic.explanation} />
            {topic.formula && (
                <p className="w-fit max-w-full rounded-3xl bg-tone px-6 py-5 font-display text-xl leading-snug font-bold whitespace-pre-line text-ink">
                    {topic.formula}
                </p>
            )}
            {topic.examples.length > 0 && (
                <Sentences
                    items={topic.examples.map((example) => ({
                        german: example.german,
                        translation: example.translation_id,
                        note: example.note,
                    }))}
                />
            )}
            {topic.notes && <Note>{topic.notes}</Note>}
            {topic.exercise && (
                <div>
                    <h3 className="mb-3 text-xl font-bold">{t('Practice')}</h3>
                    <ExerciseLink exercise={topic.exercise} />
                </div>
            )}
        </div>
    );
}

export function Sentences({
    items,
}: {
    items: { german: string; translation: string; note: string | null }[];
}) {
    return (
        <ul className="grid max-w-prose gap-4">
            {items.map((item, i) => (
                <li key={i} className="flex items-start gap-1">
                    <SpeakButton text={item.german} className="-mt-0.5" />
                    <div>
                        <p
                            lang="de"
                            className="text-lg leading-snug font-semibold"
                        >
                            {item.german}
                        </p>
                        <p className="text-muted-foreground">
                            {item.translation}
                        </p>
                        {item.note && (
                            <p className="text-sm text-muted-foreground">
                                {item.note}
                            </p>
                        )}
                    </div>
                </li>
            ))}
        </ul>
    );
}
