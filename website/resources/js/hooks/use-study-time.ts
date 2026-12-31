import { useHttp } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { time } from '@/routes/learn';

const INTERVAL = 30;

/** Melaporkan waktu belajar selama halaman terlihat. Server membatasi jumlahnya dengan waktu sebenarnya. */
export function useStudyTime(lessonId: string | null) {
    const http = useHttp({ lesson_id: lessonId, seconds: INTERVAL });
    const post = useRef(http.post);

    useEffect(() => {
        post.current = http.post;
    });

    useEffect(() => {
        if (lessonId === null) {
            return;
        }

        const timer = window.setInterval(() => {
            if (document.visibilityState === 'visible') {
                // Laporan yang gagal tidak perlu mengganggu belajar.
                post.current(time.url()).catch(() => {});
            }
        }, INTERVAL * 1000);

        return () => window.clearInterval(timer);
    }, [lessonId]);
}
