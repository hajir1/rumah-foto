/** Reads one query-string value from an Inertia page URL such as "/frame?kategori=kayu". */
export function queryParam(url: string, key: string): string | null {
    const search = url.split('?')[1] ?? '';

    return new URLSearchParams(search).get(key);
}
