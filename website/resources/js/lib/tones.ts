/** Enam warna cerah. Kelasnya ditulis lengkap supaya ditemukan Tailwind. */
export const tones = [
    'tone-sky',
    'tone-coral',
    'tone-mint',
    'tone-sun',
    'tone-lilac',
    'tone-peach',
] as const;

export type Tone = (typeof tones)[number];

/** Biru, merah, dan hijau adalah warna artikel yang lazim di kelas bahasa Jerman. */
export const articleTones: Record<string, Tone> = {
    der: 'tone-sky',
    die: 'tone-coral',
    das: 'tone-mint',
};

const levelTones: Record<string, Tone> = {
    A1: 'tone-mint',
    A2: 'tone-sky',
    B1: 'tone-sun',
    B2: 'tone-peach',
    C1: 'tone-coral',
    C2: 'tone-lilac',
};

export function levelTone(code: string | null): Tone {
    return levelTones[code ?? ''] ?? 'tone-sky';
}

/** Warna bergilir untuk daftar yang urutannya tetap, misalnya modul dalam course. */
export function toneAt(index: number): Tone {
    return tones[index % tones.length];
}

/** Tiap tutor selalu memakai warna yang sama. */
export function tutorTone(name: string): Tone {
    return toneAt(
        name
            .split('')
            .reduce(
                (sum, letter, i) => sum + (i + 1) * letter.charCodeAt(0),
                0,
            ),
    );
}

/** Label yang membungkus radio dan tampil sebagai kartu pilihan berwarna. */
export const optionClass =
    'press cursor-pointer rounded-2xl border-2 bg-card hover:border-tone hover:[--edge:var(--tone)] has-checked:border-foreground has-checked:bg-tone has-checked:text-ink has-checked:[--edge:var(--foreground)] has-focus-visible:ring-3 has-focus-visible:ring-ring';
