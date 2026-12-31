import { useEffect, useEffectEvent, useState } from 'react';

/** Sisa detik menurut server. Memakai waktu berjalan, bukan jam perangkat. */
export function useCountdown(seconds: number, onEnd: () => void): number {
    const [left, setLeft] = useState(seconds);
    const end = useEffectEvent(onEnd);

    useEffect(() => {
        const started = performance.now();
        const timer = window.setInterval(() => {
            const remaining = Math.max(
                0,
                Math.ceil(seconds - (performance.now() - started) / 1000),
            );
            setLeft(remaining);

            if (remaining === 0) {
                window.clearInterval(timer);
                end();
            }
        }, 500);

        return () => window.clearInterval(timer);
    }, [seconds]);

    return left;
}
