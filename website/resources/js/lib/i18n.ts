import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import id from '@/lang/id.json';

const dictionaries: Record<string, Record<string, string>> = { id };

export type Translate = (
    text: string,
    values?: Record<string, string | number>,
) => string;

/**
 * Teks Inggris menjadi kunci, jadi teks tanpa terjemahan tetap terbaca.
 * Nilai seperti `:name` diganti dari argumen kedua.
 */
export function useT(): Translate {
    const { locale } = usePage().props;

    return useCallback(
        (text, values = {}) =>
            Object.entries(values).reduce(
                (result, [key, value]) =>
                    result.replaceAll(`:${key}`, String(value)),
                dictionaries[locale]?.[text] ?? text,
            ),
        [locale],
    );
}

export function useFormatDate(): (value: string | null) => string {
    const { locale } = usePage().props;

    return (value) =>
        value === null
            ? '-'
            : new Intl.DateTimeFormat(locale, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(new Date(value));
}

export function useFormatDay(): (value: string | null) => string {
    const { locale } = usePage().props;

    return (value) =>
        value === null
            ? '-'
            : new Intl.DateTimeFormat(locale, { dateStyle: 'long' }).format(
                  new Date(value),
              );
}

export function useNumber(): (value: number) => string {
    const { locale } = usePage().props;

    return (value) => new Intl.NumberFormat(locale).format(value);
}

/** `amount` dalam satuan terkecil mata uangnya. Rupiah tidak memakai sen. */
export function useMoney(): (amount: number, currency: string) => string {
    const { locale } = usePage().props;

    return (amount, currency) =>
        new Intl.NumberFormat(locale, {
            style: 'currency',
            currency,
            currencyDisplay: 'narrowSymbol',
            maximumFractionDigits: currency === 'IDR' ? 0 : 2,
        }).format(currency === 'IDR' ? amount : amount / 100);
}

/** Biaya AI sering di bawah satu sen, jadi angka kecil ditulis lebih rinci. */
export function useDollars(): (value: number) => string {
    const { locale } = usePage().props;

    return (value) =>
        new Intl.NumberFormat(locale, {
            style: 'currency',
            currency: 'USD',
            minimumFractionDigits: 2,
            maximumFractionDigits: value > 0 && value < 0.1 ? 4 : 2,
        }).format(value);
}

/** Waktu sebagai `menit:detik`. */
export function clock(seconds: number): string {
    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

/** Lama belajar dalam menit, atau jam dan menit jika sudah satu jam. */
export function useDuration(): (seconds: number) => string {
    const t = useT();

    return (seconds) => {
        const minutes = Math.floor(seconds / 60);

        return minutes < 60
            ? t(':count min', { count: minutes })
            : t(':hours h :minutes min', {
                  hours: Math.floor(minutes / 60),
                  minutes: minutes % 60,
              });
    };
}
