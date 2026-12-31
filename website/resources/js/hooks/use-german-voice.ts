import { useSyncExternalStore } from 'react';

const supported = typeof window !== 'undefined' && 'speechSynthesis' in window;

function subscribe(onChange: () => void) {
    if (!supported) {
        return () => {};
    }

    window.speechSynthesis.addEventListener('voiceschanged', onChange);

    return () =>
        window.speechSynthesis.removeEventListener('voiceschanged', onChange);
}

function findVoice(): SpeechSynthesisVoice | null {
    return supported
        ? (window.speechSynthesis
              .getVoices()
              .find((voice) => voice.lang.toLowerCase().startsWith('de')) ??
              null)
        : null;
}

/** Suara Jerman di perangkat, atau null. Suara bahasa lain akan mengajarkan bunyi yang salah. */
export function useGermanVoice(): SpeechSynthesisVoice | null {
    return useSyncExternalStore(subscribe, findVoice, () => null);
}
