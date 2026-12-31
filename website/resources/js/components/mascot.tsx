import { useEffect, useRef } from 'react';
import { cn } from '@/lib/utils';

export type Mood = 'idle' | 'happy' | 'oops' | 'think' | 'shy';

const mouths: Record<Mood, React.ReactNode> = {
    idle: <path d="M50 68q10 9 20 0" />,
    happy: <path d="M46 64h28a14 14 0 0 1-28 0Z" fill="#fff" />,
    oops: <path d="M50 72q5-7 10 0t10 0" />,
    think: <path d="M54 71h13" />,
    shy: <path d="M53 68q7 6 14 0" />,
};

/** Balon logo yang hidup: matanya titik umlaut dan mengikuti penunjuk. Hiasan, jadi tidak dibaca pembaca layar. */
export default function Mascot({
    mood = 'idle',
    className,
}: {
    mood?: Mood;
    className?: string;
}) {
    const svg = useRef<SVGSVGElement>(null);

    useEffect(() => {
        const element = svg.current;

        if (
            element === null ||
            !window.matchMedia(
                '(hover: hover) and (prefers-reduced-motion: no-preference)',
            ).matches
        ) {
            return;
        }

        const look = (event: PointerEvent) => {
            const box = element.getBoundingClientRect();
            const x = event.clientX - (box.left + box.width / 2);
            const y = event.clientY - (box.top + box.height * 0.38);
            const reach = Math.min(1, Math.hypot(x, y) / 160) * 4.5;
            const angle = Math.atan2(y, x);
            element.style.setProperty('--x', `${Math.cos(angle) * reach}px`);
            element.style.setProperty('--y', `${Math.sin(angle) * reach}px`);
        };

        window.addEventListener('pointermove', look, { passive: true });

        return () => window.removeEventListener('pointermove', look);
    }, []);

    return (
        <svg
            ref={svg}
            viewBox="0 0 120 114"
            aria-hidden
            className={cn(
                'size-24 shrink-0 fill-primary',
                mood === 'happy' && 'animate-[hop_600ms_ease-out_2]',
                mood === 'oops' && 'animate-[wobble_350ms_ease-in-out_1]',
                className,
            )}
        >
            <path d="M30 6h60a24 24 0 0 1 24 24v36a24 24 0 0 1-24 24H54l-25.2 16.8a3 3 0 0 1-4.8-2.4V89.1A24 24 0 0 1 6 66V30A24 24 0 0 1 30 6Z" />
            {mood === 'shy' ? (
                <g
                    fill="none"
                    stroke="#fff"
                    strokeWidth="5"
                    strokeLinecap="round"
                >
                    <path d="M32 44q9 8 18 0M70 44q9 8 18 0" />
                </g>
            ) : (
                <g className="origin-[60px_42px] animate-[blink_5s_infinite]">
                    <circle cx="41" cy="42" r="13" fill="#fff" />
                    <circle cx="79" cy="42" r="13" fill="#fff" />
                    <g
                        fill="#1f1b3d"
                        style={{
                            transform:
                                mood === 'think'
                                    ? 'translate(3px, -5px)'
                                    : 'translate(var(--x, 0), var(--y, 2px))',
                            transition: 'transform 120ms ease-out',
                        }}
                    >
                        <circle cx="41" cy="42" r="6" />
                        <circle cx="79" cy="42" r="6" />
                    </g>
                </g>
            )}
            <g fill="#ff9d8f" opacity={mood === 'think' ? 0 : 0.9}>
                <circle cx="25" cy="62" r="6" />
                <circle cx="95" cy="62" r="6" />
            </g>
            <g
                fill="none"
                stroke="#fff"
                strokeWidth="4.5"
                strokeLinecap="round"
                strokeLinejoin="round"
            >
                {mouths[mood]}
            </g>
        </svg>
    );
}
