import { Eye, EyeOff } from 'lucide-react';
import { useState } from 'react';
import SpeakButton from '@/components/learn/speak-button';
import { Button } from '@/components/ui/button';
import { useT } from '@/lib/i18n';
import { tones } from '@/lib/tones';
import { cn } from '@/lib/utils';

type Line = { speaker: string; german: string; translation: string };

/** Percakapan sebagai gelembung. Terjemahannya bisa ditutup untuk menguji diri. */
export default function Dialogue({ lines }: { lines: Line[] }) {
    const t = useT();
    const [isOpen, setIsOpen] = useState(true);
    const speakers = [...new Set(lines.map((line) => line.speaker))];

    return (
        <div className="grid max-w-2xl gap-4">
            <Button
                size="sm"
                variant="outline"
                className="justify-self-start"
                aria-pressed={!isOpen}
                onClick={() => setIsOpen(!isOpen)}
            >
                {isOpen ? <EyeOff /> : <Eye />}
                {isOpen ? t('Hide translations') : t('Show translations')}
            </Button>
            <ol className="grid gap-4">
                {lines.map((line, i) => {
                    const speaker = speakers.indexOf(line.speaker);
                    const isRight = speaker % 2 === 1;

                    return (
                        <li
                            key={i}
                            className={cn(
                                tones[speaker % tones.length],
                                'flex max-w-[85%] flex-col',
                                isRight
                                    ? 'items-end justify-self-end'
                                    : 'justify-self-start',
                            )}
                        >
                            <span className="mb-1 px-1 font-display text-sm font-bold text-tone-strong">
                                {line.speaker}
                            </span>
                            <div
                                className={cn(
                                    'flex items-start gap-2 rounded-3xl bg-tone-soft px-4 py-3',
                                    isRight ? 'rounded-tr-md' : 'rounded-tl-md',
                                )}
                            >
                                <div>
                                    <p
                                        lang="de"
                                        className="text-lg leading-snug font-medium"
                                    >
                                        {line.german}
                                    </p>
                                    {isOpen && (
                                        <p className="mt-0.5 text-muted-foreground">
                                            {line.translation}
                                        </p>
                                    )}
                                </div>
                                <SpeakButton text={line.german} />
                            </div>
                        </li>
                    );
                })}
            </ol>
        </div>
    );
}
