import { useCallback, useState } from 'react';

/** Index state for PhotoLightbox: open, close and step through `count` photos. */
export function useLightbox(count: number) {
    const [index, setIndex] = useState<number | null>(null);
    const close = useCallback(() => setIndex(null), []);
    const step = useCallback(
        (delta: number) => setIndex((current) => (current === null || count === 0 ? null : (current + delta + count) % count)),
        [count],
    );

    return { index, open: setIndex, close, step };
}
