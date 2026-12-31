import { toneAt } from '@/lib/tones';

const letters = ['ä', 'ö', 'ü', 'ß'];

/** Perayaan singkat: huruf khas Jerman berjatuhan sekali. Letaknya tetap, supaya hasil server dan browser sama. */
export default function LetterRain() {
    return (
        <div
            aria-hidden
            className="pointer-events-none fixed inset-0 z-50 overflow-hidden motion-reduce:hidden"
        >
            {Array.from({ length: 28 }, (_, i) => (
                <span
                    key={i}
                    className={`absolute top-0 font-display text-4xl font-extrabold text-tone ${toneAt(i)}`}
                    style={
                        {
                            left: `${(i * 37) % 100}%`,
                            '--drift': `${((i * 53) % 160) - 80}px`,
                            '--spin': `${((i * 97) % 540) - 270}deg`,
                            animation: `letter-fall ${2200 + ((i * 311) % 1400)}ms ${(i * 67) % 700}ms ease-in both`,
                        } as React.CSSProperties
                    }
                >
                    {letters[i % letters.length]}
                </span>
            ))}
        </div>
    );
}
