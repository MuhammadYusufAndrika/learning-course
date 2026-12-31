import { router, useRemember } from '@inertiajs/react';
import {
    useEffect,
    useEffectEvent,
    useState,
    useSyncExternalStore,
} from 'react';

const subscribe = () => () => {};

/**
 * Mengambil ulang data halaman yang dibuka lewat tombol Back atau Forward, karena Inertia memulihkannya
 * dari riwayat browser. Bernilai false selama data yang tampil masih data lama, dan juga di server, karena
 * riwayat dan jawaban yang tersimpan hanya ada di browser.
 */
export function useFreshProps(only: string[]): boolean {
    // Nilai ini ikut tersimpan di riwayat, jadi true berarti halaman ini pernah dibuka sebelumnya.
    const [wasVisited, setWasVisited] = useRemember(false, 'visited');
    const [isStale, setIsStale] = useState(wasVisited);
    const isBrowser = useSyncExternalStore(
        subscribe,
        () => true,
        () => false,
    );

    const refresh = useEffectEvent(() => {
        if (!isStale) {
            setWasVisited(true);

            return;
        }

        router.reload({
            only,
            onFinish: () => {
                setWasVisited(true);
                setIsStale(false);
            },
        });
    });

    useEffect(() => refresh(), []);

    return isBrowser && !isStale;
}
