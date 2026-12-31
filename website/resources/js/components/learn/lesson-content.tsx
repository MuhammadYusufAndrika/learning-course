import { Download } from 'lucide-react';
import GrammarContent, { Sentences } from '@/components/learn/grammar-content';
import RichText from '@/components/learn/rich-text';
import SpeakButton from '@/components/learn/speak-button';
import VocabularyItem from '@/components/learn/vocabulary-item';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import type { LessonContent as Content } from '@/types';

export default function LessonContent({ content }: { content: Content }) {
    const title =
        content.title ??
        (content.type === 'grammar' ? content.body.topic?.title : null);

    return (
        <section className="grid gap-4">
            {title && <h2 className="text-xl font-semibold">{title}</h2>}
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
                        className="max-h-[32rem] rounded-lg"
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
                            className="aspect-video w-full rounded-lg bg-black"
                        />
                    ) : (
                        content.body.youtube_id && (
                            <iframe
                                src={`https://www.youtube-nocookie.com/embed/${content.body.youtube_id}`}
                                title={content.title ?? t('Video')}
                                className="aspect-video w-full rounded-lg"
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
                <ul className="border-t">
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
            return (
                <ol className="grid max-w-prose gap-4">
                    {content.body.lines.map((line, i) => (
                        <li
                            key={i}
                            className="grid grid-cols-[5rem_1fr] gap-x-3"
                        >
                            <span className="pt-1 text-sm font-medium text-muted-foreground">
                                {line.speaker}
                            </span>
                            <div className="flex items-start gap-1">
                                <div>
                                    <p
                                        lang="de"
                                        className="text-lg leading-snug"
                                    >
                                        {line.german}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        {line.translation}
                                    </p>
                                </div>
                                <SpeakButton text={line.german} />
                            </div>
                        </li>
                    ))}
                </ol>
            );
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
        <details className="text-sm">
            <summary className="cursor-pointer font-medium">
                {t('Transcript')}
            </summary>
            <p lang="de" className="mt-2 whitespace-pre-line">
                {text}
            </p>
        </details>
    ) : null;
}
