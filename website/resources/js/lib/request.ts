export class RequestError extends Error {
    constructor(
        readonly status: number,
        readonly code: string | null,
        message: string,
    ) {
        super(message);
    }
}

/** Memanggil route web dengan JSON tanpa berpindah halaman. `keepalive` tetap terkirim saat tab ditutup. */
export async function request<T>(
    route: { url: string; method: string },
    body: unknown,
    keepalive = false,
): Promise<T> {
    const token = /(?:^|; )XSRF-TOKEN=([^;]*)/.exec(document.cookie)?.[1] ?? '';
    const response = await fetch(route.url, {
        method: route.method.toUpperCase(),
        keepalive,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(token),
        },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => null);

    if (!response.ok) {
        throw new RequestError(
            response.status,
            data?.error?.code ?? null,
            data?.error?.message ?? data?.message ?? '',
        );
    }

    return data.data as T;
}
