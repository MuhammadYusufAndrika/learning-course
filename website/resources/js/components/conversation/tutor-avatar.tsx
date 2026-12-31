import { tutorTone } from '@/lib/tones';
import { cn } from '@/lib/utils';
import type { Tutor } from '@/types';

/** Foto tutor, atau wajah berwarna dengan mulut yang mengikuti `--level` (suara tutor) dari induknya. */
export default function TutorAvatar({
    tutor,
    className,
}: {
    tutor: Tutor | null;
    className?: string;
}) {
    if (tutor?.avatar_url) {
        return (
            <img
                src={tutor.avatar_url}
                alt=""
                className={cn(
                    'size-14 shrink-0 rounded-full object-cover',
                    className,
                )}
            />
        );
    }

    return (
        <svg
            viewBox="0 0 64 64"
            aria-hidden
            className={cn(
                tutorTone(tutor?.name ?? ''),
                'size-14 shrink-0 text-ink',
                className,
            )}
        >
            <circle cx="32" cy="32" r="32" className="fill-tone" />
            <g className="origin-[32px_26px] animate-[blink_5s_infinite]">
                <circle cx="22" cy="26" r="7" fill="#fff" />
                <circle cx="42" cy="26" r="7" fill="#fff" />
                <circle cx="23" cy="27" r="3.4" fill="currentColor" />
                <circle cx="41" cy="27" r="3.4" fill="currentColor" />
            </g>
            {/* Diam: senyum tipis. Berbicara: mulut terbuka dari garis yang sama. */}
            <path
                d="M23 40Q32 44 41 40Q40 52 32 52Q24 52 23 40Z"
                fill="currentColor"
                className="origin-[32px_40px]"
                style={{
                    transform: 'scaleY(calc(0.45 + var(--level, 0) * 0.7))',
                }}
            />
        </svg>
    );
}
