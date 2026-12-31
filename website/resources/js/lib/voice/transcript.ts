import type { SpeechPart } from '@/lib/voice/protocols';
import type { ConversationLine } from '@/types';

/** Jeda yang memisahkan dua ucapan dari pembicara yang sama. */
const PAUSE_MS = 1500;
/** Server menolak baris yang lebih panjang dari 2.000 huruf dan lebih dari 600 baris. */
const MAX_LENGTH = 1500;
const MAX_LINES = 600;

/** Menyusun potongan ucapan menjadi baris percakapan, dan mengingat baris yang belum terkirim. */
export class Transcript {
    lines: ConversationLine[] = [];
    private readonly open = new Map<string, number>();
    private readonly unsent = new Set<number>();
    private readonly started = performance.now();

    add(part: SpeechPart): void {
        const now = Math.round(performance.now() - this.started);
        const start = part.start_ms ?? now;
        const end = part.end_ms ?? now;
        const key = part.key ?? part.speaker;
        const line = this.lines[(this.open.get(key) ?? 0) - 1];
        const continues =
            line !== undefined &&
            line.content.length < MAX_LENGTH &&
            (part.key !== undefined ||
                line.sequence === this.lines.length ||
                start - line.end_ms < PAUSE_MS);

        if (continues) {
            this.lines = this.lines.with(line.sequence - 1, {
                ...line,
                content: line.content + part.text,
                end_ms: Math.max(line.end_ms, end),
            });
            this.unsent.add(line.sequence);
        } else if (part.text.trim() !== '' && this.lines.length < MAX_LINES) {
            const sequence = this.lines.length + 1;
            this.lines = [
                ...this.lines,
                {
                    sequence,
                    speaker: part.speaker,
                    content: part.text.trimStart(),
                    start_ms: start,
                    end_ms: end,
                },
            ];
            this.open.set(key, sequence);
            this.unsent.add(sequence);
        }
    }

    hasTutorSpoken(): boolean {
        return this.lines.some((line) => line.speaker === 'tutor');
    }

    /** Baris yang baru atau berubah sejak pengiriman terakhir. */
    take(limit: number): ConversationLine[] {
        const batch = [...this.unsent].sort((a, b) => a - b).slice(0, limit);
        batch.forEach((sequence) => this.unsent.delete(sequence));

        return batch.map((sequence) => this.lines[sequence - 1]);
    }

    /** Pengiriman gagal, jadi baris ini harus dicoba lagi. */
    giveBack(lines: ConversationLine[]): void {
        lines.forEach((line) => this.unsent.add(line.sequence));
    }
}
