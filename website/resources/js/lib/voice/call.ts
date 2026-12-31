import { request, RequestError } from '@/lib/request';
import { protocols } from '@/lib/voice/protocols';
import { Transcript } from '@/lib/voice/transcript';
import {
    complete,
    initialize,
    transcript as transcriptRoute,
} from '@/routes/learn/conversation';
import type { ConversationLine, ConversationSummary } from '@/types';

export type CallProblem =
    | 'no_permission'
    | 'no_microphone'
    | 'not_supported'
    | 'connection_failed'
    | { message: string };

export type CallState =
    | { phase: 'idle'; problem?: CallProblem }
    | { phase: 'connecting' }
    | { phase: 'live'; seconds: number }
    | { phase: 'ending' }
    | { phase: 'finished' }
    | { phase: 'failed'; problem: CallProblem };

type Handlers = {
    onState: (state: CallState) => void;
    onLines: (lines: ConversationLine[]) => void;
};

const HEARTBEAT_MS = 10_000;
/** Tutor selalu bicara lebih dulu. Jika tetap diam selama ini, suaranya tidak tersambung. */
const SILENT_TUTOR_MS = 20_000;
const ICE_TIMEOUT_MS = 5_000;

/**
 * Satu percakapan suara di browser. Audio mengalir langsung ke penyedia lewat WebRTC; server aplikasi
 * yang menyambungkan, menghitung waktu, dan menutupnya.
 */
export class VoiceCall {
    private readonly peer = new RTCPeerConnection();
    private readonly speaker = new Audio();
    private readonly transcript = new Transcript();
    private readonly timers: number[] = [];
    private microphone: MediaStream | null = null;
    private meter: AudioContext | null = null;
    private readonly analysers: Partial<
        Record<'user' | 'tutor', AnalyserNode>
    > = {};
    private phase: CallState['phase'] = 'idle';
    private isReserved = false;

    constructor(
        private readonly session: {
            id: string;
            protocol: keyof typeof protocols;
        },
        private readonly handlers: Handlers,
    ) {}

    async start(): Promise<void> {
        this.set({ phase: 'connecting' });

        try {
            this.microphone = await navigator.mediaDevices.getUserMedia({
                audio: { echoCancellation: true, noiseSuppression: true },
            });
        } catch (error) {
            const name = error instanceof DOMException ? error.name : '';
            this.tearDown();
            this.set({
                phase: 'idle',
                problem:
                    name === 'NotAllowedError'
                        ? 'no_permission'
                        : name === 'NotFoundError'
                          ? 'no_microphone'
                          : 'not_supported',
            });

            return;
        }

        try {
            const offer = await this.prepare(this.microphone);

            // Halaman bisa ditinggalkan selagi izin mikrofon atau jaringan ditunggu.
            if (this.isOver()) {
                return;
            }

            this.isReserved = true;
            const answer = await request<{
                sdp_answer: string;
                max_seconds: number;
            }>(initialize(this.session.id), { sdp_offer: offer });

            if (this.isOver()) {
                this.leave(true);

                return;
            }

            this.timers.push(
                window.setTimeout(() => {
                    if (!this.transcript.hasTutorSpoken()) {
                        void this.end(true);
                    }
                }, SILENT_TUTOR_MS),
                window.setInterval(() => void this.report(), HEARTBEAT_MS),
                window.setTimeout(
                    () => void this.end(),
                    answer.max_seconds * 1000,
                ),
            );
            await this.peer.setRemoteDescription({
                type: 'answer',
                sdp: answer.sdp_answer,
            });
            this.set({ phase: 'live', seconds: answer.max_seconds });
        } catch (error) {
            if (error instanceof RequestError) {
                // Server sudah membatalkan dan mengembalikan kuotanya.
                this.tearDown();
                this.set({
                    phase: 'failed',
                    problem: { message: error.message },
                });
            } else {
                await this.end(true);
            }
        }
    }

    mute(muted: boolean): void {
        this.microphone
            ?.getAudioTracks()
            .forEach((track) => (track.enabled = !muted));
    }

    /** Menutup lewat server, karena hanya server yang tahu lama percakapan sebenarnya. */
    async end(connectionFailed = false): Promise<void> {
        if (this.phase !== 'live' && this.phase !== 'connecting') {
            return;
        }

        this.set({ phase: 'ending' });
        this.stopTimers();
        this.mute(true);
        this.speaker.pause();

        // Penyedia ditutup oleh server. Jika browser menutup lebih dulu, durasi resminya tidak terbaca.
        const session = await this.complete(connectionFailed);
        this.tearDown();
        this.set(
            session?.status === 'failed' || session === null
                ? { phase: 'failed', problem: 'connection_failed' }
                : { phase: 'finished' },
        );
    }

    /** Halaman ditutup atau ditinggalkan. */
    leave(force = false): void {
        const isRunning = this.phase === 'live' || this.phase === 'connecting';

        if ((isRunning || force) && this.isReserved) {
            request(
                complete(this.session.id),
                this.lastWords(false),
                true,
            ).catch(() => {});
        }

        this.phase = 'finished';
        this.tearDown();
    }

    /** Kerasnya suara saat ini, 0 sampai 1. */
    level(speaker: 'user' | 'tutor'): number {
        const analyser = this.analysers[speaker];

        if (!analyser) {
            return 0;
        }

        const samples = new Float32Array(analyser.fftSize);
        analyser.getFloatTimeDomainData(samples);
        const power =
            samples.reduce((sum, value) => sum + value * value, 0) /
            samples.length;

        return Math.min(1, Math.sqrt(power) * 5);
    }

    private async prepare(microphone: MediaStream): Promise<string> {
        const protocol = protocols[this.session.protocol];
        const read = protocol.reader();
        this.listen('user', microphone);

        this.peer.ontrack = ({ track }) => {
            const stream = new MediaStream([track]);
            this.speaker.srcObject = stream;
            // Gagal hanya jika percakapan sudah ditutup sebelum suaranya mulai.
            this.speaker.play().catch(() => {});
            this.listen('tutor', stream);
        };
        this.peer.onconnectionstatechange = () => {
            if (this.peer.connectionState === 'failed') {
                void this.end(true);
            }
        };
        microphone
            .getAudioTracks()
            .forEach((track) => this.peer.addTrack(track, microphone));

        const channel = this.peer.createDataChannel(protocol.channel);
        channel.onmessage = ({ data }) => {
            const signal = read(
                JSON.parse(
                    typeof data === 'string'
                        ? data
                        : new TextDecoder().decode(data as ArrayBuffer),
                ),
            );

            if (signal?.type === 'ready' && protocol.greeting) {
                channel.send(JSON.stringify(protocol.greeting));
            } else if (signal?.type === 'speech') {
                this.transcript.add(signal.part);
                this.handlers.onLines(this.transcript.lines);
            } else if (signal?.type === 'ended') {
                void this.end();
            }
        };
        channel.binaryType = 'arraybuffer';
        channel.onclose = () => void this.end();

        await this.peer.setLocalDescription(await this.peer.createOffer());
        await this.gatherCandidates();

        return this.peer.localDescription?.sdp ?? '';
    }

    private gatherCandidates(): Promise<void> {
        return new Promise((resolve) => {
            if (this.peer.iceGatheringState === 'complete') {
                resolve();

                return;
            }

            // Kandidat yang terkumpul sampai batas waktu biasanya sudah cukup untuk tersambung.
            const timer = window.setTimeout(resolve, ICE_TIMEOUT_MS);
            this.peer.onicegatheringstatechange = () => {
                if (this.peer.iceGatheringState === 'complete') {
                    window.clearTimeout(timer);
                    resolve();
                }
            };
        });
    }

    /** Transcript sejauh ini, sekaligus tanda bahwa browser masih tersambung. */
    private async report(): Promise<void> {
        const messages = this.transcript.take(50);

        try {
            const { status } = await request<{ status: string }>(
                transcriptRoute(this.session.id),
                { messages },
            );

            if (status !== 'active') {
                void this.end();
            }
        } catch (error) {
            this.transcript.giveBack(messages);

            if (error instanceof RequestError && error.status === 409) {
                void this.end();
            }
        }
    }

    private async complete(
        connectionFailed: boolean,
    ): Promise<ConversationSummary | null> {
        const body = this.lastWords(connectionFailed);

        for (let attempt = 1; attempt <= 3; attempt++) {
            try {
                return await request<ConversationSummary>(
                    complete(this.session.id),
                    body,
                );
            } catch {
                await new Promise((resolve) =>
                    window.setTimeout(resolve, attempt * 1000),
                );
            }
        }

        return null;
    }

    private lastWords(connectionFailed: boolean) {
        return {
            messages: this.transcript.take(100),
            connection_failed: connectionFailed,
        };
    }

    private listen(speaker: 'user' | 'tutor', stream: MediaStream): void {
        this.meter ??= new AudioContext();
        const analyser = this.meter.createAnalyser();
        analyser.fftSize = 512;
        this.meter.createMediaStreamSource(stream).connect(analyser);
        this.analysers[speaker] = analyser;
    }

    private set(state: CallState): void {
        this.phase = state.phase;
        this.handlers.onState(state);
    }

    private isOver(): boolean {
        return this.phase !== 'connecting';
    }

    private stopTimers(): void {
        // clearTimeout dan clearInterval memakai daftar yang sama di browser.
        this.timers.splice(0).forEach((timer) => window.clearTimeout(timer));
    }

    private tearDown(): void {
        this.stopTimers();
        this.peer.onconnectionstatechange = null;
        this.peer.close();
        this.microphone?.getTracks().forEach((track) => track.stop());
        this.speaker.srcObject = null;
        void this.meter?.close();
        this.meter = null;
    }
}
