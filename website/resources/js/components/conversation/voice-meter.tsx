import { useEffect, useEffectEvent, useRef } from 'react';

/** Memperbarui `--level` (0 sampai 1) pada elemen ini mengikuti kerasnya suara. */
export default function VoiceMeter({
    level,
    children,
    ...props
}: React.ComponentProps<'div'> & { level: () => number }) {
    const element = useRef<HTMLDivElement>(null);
    const read = useEffectEvent(level);

    useEffect(() => {
        let frame = 0;
        let shown = 0;
        const draw = () => {
            // Turun lebih pelan daripada naik, supaya tidak berkedip di antara kata.
            shown = Math.max(read(), shown * 0.9);
            element.current?.style.setProperty('--level', shown.toFixed(3));
            frame = requestAnimationFrame(draw);
        };
        draw();

        return () => cancelAnimationFrame(frame);
    }, []);

    return (
        <div ref={element} {...props}>
            {children}
        </div>
    );
}
