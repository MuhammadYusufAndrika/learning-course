/** Potongan ucapan. Potongan dengan `key` sama selalu masuk ke baris yang sama. */
export type SpeechPart = {
    speaker: 'user' | 'tutor';
    text: string;
    key?: string;
    start_ms?: number;
    end_ms?: number;
};

export type VoiceSignal =
    | { type: 'ready' }
    | { type: 'speech'; part: SpeechPart }
    | { type: 'ended' };

/** Isi yang dipakai di sini selalu teks atau angka. */
export type ProviderEvent = Partial<Record<string, string | number>>;

export type VoiceProtocol = {
    /** Nama data channel yang ditentukan penyedia. */
    channel: string;
    /** Membuat pembaca peristiwa baru untuk satu percakapan. */
    reader: () => (event: ProviderEvent) => VoiceSignal | null;
    /** Pesan setelah tersambung, supaya tutor menyapa lebih dulu. */
    greeting: object | null;
};

/** @see https://developers.openai.com/api/docs/guides/live-conversations.md */
const openai: VoiceProtocol = {
    channel: 'oai-events',
    greeting: null,
    reader: () => (event) => {
        switch (event.type) {
            case 'session.started':
                return { type: 'ready' };
            case 'session.input_transcript.delta':
            case 'session.output_transcript.delta':
                return {
                    type: 'speech',
                    part: {
                        speaker:
                            event.type === 'session.input_transcript.delta'
                                ? 'user'
                                : 'tutor',
                        text: String(event.delta ?? ''),
                        start_ms: Number(event.start_ms) || 0,
                        end_ms: Number(event.end_ms) || 0,
                    },
                };
            case 'session.closed':
                return { type: 'ended' };
            default:
                return null;
        }
    },
};

/** @see https://ai.google.dev/gemini-api/docs/live-api/live-interactions */
const gemini: VoiceProtocol = {
    channel: 'events',
    greeting: {
        event_type: 'input',
        content: [{ type: 'text', text: 'Hallo!' }],
    },
    reader: () => {
        const speakers = new Map<string, 'user' | 'tutor'>();

        return (event) => {
            const key = String(event.transcript_id ?? '');

            switch (event.event_type) {
                case 'interaction.connected':
                    return { type: 'ready' };
                case 'output.transcript.start':
                    speakers.set(
                        key,
                        event.source === 'user' ? 'user' : 'tutor',
                    );

                    return null;
                case 'output.transcript.delta':
                    // Teks sementara nanti dikirim ulang dalam bentuk akhirnya.
                    return event.transcription_type === 'interim'
                        ? null
                        : {
                              type: 'speech',
                              part: {
                                  key,
                                  speaker: speakers.get(key) ?? 'tutor',
                                  text: String(event.text ?? ''),
                              },
                          };
                case 'interaction.requires_reconnection':
                case 'interaction.completed':
                case 'interaction.cancelled':
                    return { type: 'ended' };
                default:
                    return null;
            }
        };
    },
};

export const protocols = { openai, gemini };
