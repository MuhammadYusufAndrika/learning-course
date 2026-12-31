import { useEffect, useRef, useState } from 'react';
import { VoiceCall } from '@/lib/voice/call';
import type { CallState } from '@/lib/voice/call';
import type { Conversation, ConversationLine } from '@/types';

/** Menghubungkan satu percakapan suara dengan tampilan. */
export function useVoiceCall(session: Conversation) {
    const call = useRef<VoiceCall | null>(null);
    const [state, setState] = useState<CallState>({ phase: 'idle' });
    const [lines, setLines] = useState<ConversationLine[]>([]);
    const [muted, setMuted] = useState(false);
    const isRunning = state.phase === 'connecting' || state.phase === 'live';

    useEffect(() => {
        const leave = () => call.current?.leave();
        window.addEventListener('pagehide', leave);

        return () => {
            window.removeEventListener('pagehide', leave);
            leave();
        };
    }, []);

    useEffect(() => {
        if (!isRunning) {
            return;
        }

        const warn = (event: BeforeUnloadEvent) => event.preventDefault();
        window.addEventListener('beforeunload', warn);

        return () => window.removeEventListener('beforeunload', warn);
    }, [isRunning]);

    return {
        state,
        lines,
        muted,
        start: () => {
            if (session.protocol === null || isRunning) {
                return;
            }

            call.current = new VoiceCall(
                { id: session.id, protocol: session.protocol },
                { onState: setState, onLines: setLines },
            );
            void call.current.start();
        },
        end: () => void call.current?.end(),
        toggleMute: () => {
            call.current?.mute(!muted);
            setMuted(!muted);
        },
        level: (speaker: 'user' | 'tutor') => call.current?.level(speaker) ?? 0,
    };
}
