import { useSyncExternalStore } from 'react';

export type Appearance = 'light' | 'dark';

const listeners = new Set<() => void>();
let current: Appearance = 'light';

/** Terang kecuali siswa memilih gelap sendiri. */
export function initializeTheme(): void {
    if (typeof window === 'undefined') {
        return;
    }

    current = localStorage.getItem('appearance') === 'dark' ? 'dark' : 'light';
    apply();
}

export function useAppearance() {
    const appearance = useSyncExternalStore(
        (listener) => {
            listeners.add(listener);

            return () => listeners.delete(listener);
        },
        () => current,
        (): Appearance => 'light',
    );

    const updateAppearance = (value: Appearance) => {
        current = value;
        localStorage.setItem('appearance', value);
        // Cookie dibaca server, supaya halaman langsung tampil dengan warna yang benar.
        document.cookie = `appearance=${value};path=/;max-age=31536000;SameSite=Lax`;
        apply();
        listeners.forEach((listener) => listener());
    };

    return { appearance, updateAppearance } as const;
}

function apply(): void {
    document.documentElement.classList.toggle('dark', current === 'dark');
    document.documentElement.style.colorScheme = current;
}
