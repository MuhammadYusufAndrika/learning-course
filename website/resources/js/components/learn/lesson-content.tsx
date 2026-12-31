import { Download } from 'lucide-react';
import Dialogue from '@/components/learn/dialogue';
import GrammarContent, { Sentences } from '@/components/learn/grammar-content';
import RichText from '@/components/learn/rich-text';
import VocabularyItem from '@/components/learn/vocabulary-item';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import type { LessonContent as Content } from '@/types';

export default function LessonContent({ content }: { content: Content }) {
    const title =
        content.title ??
        (content.type === 'grammar' ? content.body.topic?.title : null);

    return (
        <section className="grid gap-5">
            {title && (
                <h2 className="text-2xl font-extrabold tracking-tight">
                    {title}
                </h2>
            )}
            <Body content={content} />
        </section>
    );
}

function Body({ content }: { content: Content }) {
    const t = useT();

    switch (content.type) {
        case 'rich_text':
            return <RichText blocks={content.body.blocks} />;
        case 'image':
            return content.media ? (
                <figure>
                    <img
                        src={content.media.url}
                        alt={content.media.alt ?? ''}
                        className="max-h-[32rem] rounded-3xl"
                    />
                    {content.body.caption && (
                        <figcaption className="mt-2 text-sm text-muted-foreground">
                            {content.body.caption}
                        </figcaption>
                    )}
                </figure>
            ) : null;
        case 'audio':
            return (
                <div className="grid max-w-prose gap-3">
                    {content.media && (
                        <audio
                            controls
                            src={content.media.url}
                            className="w-full"
                        />
                    )}
                    <Transcript text={content.body.transcript} />
                </div>
            );
        case 'video':
            return (
                <div className="grid max-w-3xl gap-3">
                    {content.media ? (
                        <video
                            controls
                            preload="metadata"
                            src={content.media.url}
                            className="aspect-video w-full rounded-3xl bg-black"
                        />
                    ) : (
                        content.body.youtube_id && (
                            <iframe
                                src={`https://www.youtube-nocookie.com/embed/${content.body.youtube_id}`}
                                title={content.title ?? t('Video')}
                                className="aspect-video w-full rounded-3xl"
                                allow="encrypted-media; picture-in-picture; fullscreen"
                                loading="lazy"
                            />
                        )
                    )}
                    <Transcript text={content.body.transcript} />
                </div>
            );
        case 'vocabulary_list':
            return (
                <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {content.body.items.map((word) => (
                        <VocabularyItem key={word.id} word={word} />
                    ))}
                </ul>
            );
        case 'grammar':
            return content.body.topic ? (
                <GrammarContent topic={content.body.topic} />
            ) : null;
        case 'example_sentences':
            return <Sentences items={content.body.items} />;
        case 'dialogue':
            return <Dialogue lines={content.body.lines} />;
        case 'download':
            return content.media ? (
                <Button
                    variant="outline"
                    className="justify-self-start"
                    asChild
                >
                    <a
                        href={content.media.url}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <Download />
                        {content.body.name}
                    </a>
                </Button>
            ) : null;
    }
}

function Transcript({ text }: { text: string | null }) {
    const t = useT();

    return text ? (
        <details>
            <summary className="w-fit cursor-pointer font-semibold text-primary">
                {t('Transcript')}
            </summary>
            <p lang="de" className="mt-2 whitespace-pre-line">
                {text}
            </p>
        </details>
    ) : null;
}
