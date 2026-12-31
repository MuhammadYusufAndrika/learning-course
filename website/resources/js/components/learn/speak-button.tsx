import { Volume2 } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useGermanVoice } from '@/hooks/use-german-voice';
import { useT } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** Memutar rekaman jika ada, atau suara Jerman di perangkat. Tanpa keduanya tombol tidak tampil. */
export default function SpeakButton({
    text,
    audioUrl = null,
    className,
}: {
    text: string;
    audioUrl?: string | null;
    className?: string;
}) {
    const t = useT();
    const voice = useGermanVoice();

    if (audioUrl === null && voice === null) {
        return null;
    }

    const speak = () => {
        if (audioUrl !== null) {
            void new Audio(audioUrl).play();

            return;
        }

        const utterance = new SpeechSynthesisUtterance(text);
        utterance.voice = voice;
        utterance.lang = 'de-DE';
        utterance.rate = 0.9;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utterance);
    };

    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            className={cn(
                'size-9 shrink-0 rounded-full text-tone-strong hover:bg-tone hover:text-ink',
                className,
            )}
            aria-label={t('Listen to “:text”', { text })}
            onClick={speak}
        >
            <Volume2 />
        </Button>
    );
}
