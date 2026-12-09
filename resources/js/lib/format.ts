const dateTime = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
});

const dateOnly = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' });

const relative = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });

const units: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 365 * 24 * 3600],
    ['month', 30 * 24 * 3600],
    ['week', 7 * 24 * 3600],
    ['day', 24 * 3600],
    ['hour', 3600],
    ['minute', 60],
];

export function formatDateTime(iso: string): string {
    return dateTime.format(new Date(iso));
}

/** "5 minutes ago", "yesterday", ... */
export function formatRelative(iso: string, now: Date = new Date()): string {
    const seconds = (new Date(iso).getTime() - now.getTime()) / 1000;

    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) {
            return relative.format(Math.round(seconds / size), unit);
        }
    }

    return 'just now';
}

export function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/** "8 Dec 2026" */
export function formatDate(iso: string): string {
    return dateOnly.format(new Date(iso));
}

const compact = new Intl.NumberFormat(undefined, {
    notation: 'compact',
    maximumFractionDigits: 1,
});

const whole = new Intl.NumberFormat();

/** 1,284 below 10,000; 12.9K above. */
export function formatCount(value: number): string {
    return value < 10_000 ? whole.format(value) : compact.format(value);
}

/** "70%", "70.2%"; an em dash when there is nothing to divide. */
export function formatPercent(rate: number | null): string {
    return rate === null ? '—' : `${rate}%`;
}

/** "under a minute", "45 min", "3 h 49 min", "2 d 4 h". */
export function formatDuration(seconds: number | null): string {
    if (seconds === null) return '—';

    const minutes = Math.round(seconds / 60);
    if (minutes < 1) return 'under a minute';
    if (minutes < 60) return `${minutes} min`;

    const hours = Math.floor(minutes / 60);
    if (hours < 24) {
        const rest = minutes % 60;
        return rest === 0 ? `${hours} h` : `${hours} h ${rest} min`;
    }

    const days = Math.floor(hours / 24);
    const rest = hours % 24;
    return rest === 0 ? `${days} d` : `${days} d ${rest} h`;
}

const shortDay = new Intl.DateTimeFormat(undefined, {
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
});

const longDay = new Intl.DateTimeFormat(undefined, {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

/** A Y-m-d day from the server (UTC), as "10 Dec". */
export function formatDay(
    day: string,
    style: 'short' | 'long' = 'short',
): string {
    const date = new Date(`${day}T00:00:00Z`);
    return (style === 'short' ? shortDay : longDay).format(date);
}
