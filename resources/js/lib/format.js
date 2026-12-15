/**
 * Indonesian formatting helpers (id-ID).
 */

const numberFormatter = new Intl.NumberFormat('id-ID');
const decimalFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

export const MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
export const MONTHS_LONG = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];
export const DAYS_LONG = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];

/** 25000000 → "25.000.000" */
export function number(value) {
    const numeric = Number(value);

    return Number.isFinite(numeric) ? numberFormatter.format(numeric) : '';
}

/** 25000000 → "Rp 25.000.000" (null/'' → '') */
export function rupiah(value, { prefix = true } = {}) {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    const formatted = number(Math.round(Number(value)));

    return prefix ? `Rp ${formatted}` : formatted;
}

/** Price range: "Rp 20.000.000 – Rp 25.000.000", single value when equal / one side missing. */
export function rupiahRange(min, max) {
    if (min && max && Number(min) !== Number(max)) {
        return `${rupiah(min)} – ${rupiah(max)}`;
    }

    return rupiah(min || max);
}

/**
 * Compact: 25000000 → "Rp 25 jt", 1500000000 → "Rp 1,5 M", 750000 → "Rp 750 rb".
 * Uses non-breaking spaces so an amount never wraps onto several lines ("Rp 17,9 / jt").
 */
export function rupiahShort(value) {
    const numeric = Number(value);

    if (!Number.isFinite(numeric)) {
        return '';
    }

    const abs = Math.abs(numeric);
    const units = [
        [1e12, 'T'],
        [1e9, 'M'],
        [1e6, 'jt'],
        [1e3, 'rb'],
    ];

    for (const [size, label] of units) {
        if (abs >= size) {
            return `Rp ${decimalFormatter.format(numeric / size)} ${label}`;
        }
    }

    return rupiah(numeric);
}

/** "Rp 25.000.000" / "25.000.000" / "25000000" → 25000000 (int) or null when empty. */
export function parseRupiah(input) {
    const digits = String(input ?? '').replace(/\D+/g, '');

    return digits === '' ? null : Number(digits);
}

const ONES = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

function terbilangBelowThousand(value) {
    if (value < 12) {
        return ONES[value];
    }

    if (value < 20) {
        return `${ONES[value - 10]} belas`;
    }

    if (value < 100) {
        const rest = value % 10;

        return `${ONES[Math.floor(value / 10)]} puluh${rest ? ` ${ONES[rest]}` : ''}`;
    }

    const hundreds = Math.floor(value / 100);
    const rest = value % 100;
    const head = hundreds === 1 ? 'seratus' : `${ONES[hundreds]} ratus`;

    return rest ? `${head} ${terbilangBelowThousand(rest)}` : head;
}

/**
 * Indonesian number words up to 999 triliun.
 * 25000000 → "dua puluh lima juta", 1000 → "seribu", 0 → "nol".
 */
export function terbilang(value) {
    let remaining = Math.floor(Math.abs(Number(value) || 0));

    if (remaining === 0) {
        return 'nol';
    }

    if (remaining >= 1e15) {
        return 'angka terlalu besar';
    }

    const scales = [
        [1e12, 'triliun'],
        [1e9, 'miliar'],
        [1e6, 'juta'],
        [1e3, 'ribu'],
    ];
    const words = [];

    for (const [size, label] of scales) {
        const chunk = Math.floor(remaining / size);

        if (chunk > 0) {
            words.push(size === 1e3 && chunk === 1 ? 'seribu' : `${terbilangBelowThousand(chunk)} ${label}`);
            remaining -= chunk * size;
        }
    }

    if (remaining > 0) {
        words.push(terbilangBelowThousand(remaining));
    }

    return (Number(value) < 0 ? 'minus ' : '') + words.join(' ');
}

/** terbilang + " rupiah", capitalised first letter. */
export function terbilangRupiah(value) {
    const words = `${terbilang(value)} rupiah`;

    return words.charAt(0).toUpperCase() + words.slice(1);
}

/**
 * Parse 'YYYY-MM-DD' as a LOCAL date (not UTC), Date passthrough, ISO strings via Date.
 *
 * @returns {Date|null}
 */
export function toDate(input) {
    if (!input) {
        return null;
    }

    if (input instanceof Date) {
        return Number.isNaN(input.getTime()) ? null : input;
    }

    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(input));
    const date = match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3])) : new Date(input);

    return Number.isNaN(date.getTime()) ? null : date;
}

/** Local today as 'YYYY-MM-DD'. */
export function todayIso(offsetDays = 0) {
    const date = new Date();
    date.setDate(date.getDate() + offsetDays);

    return isoDate(date);
}

/**
 * Quick-pick date ('YYYY-MM-DD'): today, or `from` when it is later than today (extending a deadline), moved by
 * `offset`. offset: days (number or numeric string) or 'Nm' for N calendar months, clamped to the month's last day.
 */
export function quickDateIso(offset, from = null, now = new Date()) {
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const base = toDate(from);
    const start = base && base > today ? new Date(base.getFullYear(), base.getMonth(), base.getDate()) : today;
    const months = /^(-?\d+)m$/.exec(String(offset));

    if (months) {
        const day = start.getDate();
        start.setDate(1);
        start.setMonth(start.getMonth() + Number(months[1]));
        start.setDate(Math.min(day, new Date(start.getFullYear(), start.getMonth() + 1, 0).getDate()));

        return isoDate(start);
    }

    start.setDate(start.getDate() + (Number(offset) || 0));

    return isoDate(start);
}

/**
 * WhatsApp number as stored by the server (App\Support\WhatsappNumber::normalize): international digits,
 * "0812…" / "812…" / "+62 812…" → "62812…"; null when it is not 9–15 digits.
 */
export function normalizeWhatsapp(input) {
    let digits = String(input ?? '').replace(/\D+/g, '');

    if (digits.startsWith('0')) {
        digits = `62${digits.slice(1)}`;
    } else if (digits.startsWith('8')) {
        digits = `62${digits}`;
    }

    return digits.length >= 9 && digits.length <= 15 ? digits : null;
}

export function isoDate(date) {
    const value = toDate(date);

    if (!value) {
        return '';
    }

    const pad = (number) => String(number).padStart(2, '0');

    return `${value.getFullYear()}-${pad(value.getMonth() + 1)}-${pad(value.getDate())}`;
}

/** "5 Des 2026" */
export function formatDate(input) {
    const date = toDate(input);

    return date ? `${date.getDate()} ${MONTHS_SHORT[date.getMonth()]} ${date.getFullYear()}` : '';
}

/** "Senin, 5 Desember 2026" (withDay) or "5 Desember 2026" */
export function formatDateLong(input, { withDay = false } = {}) {
    const date = toDate(input);

    if (!date) {
        return '';
    }

    const text = `${date.getDate()} ${MONTHS_LONG[date.getMonth()]} ${date.getFullYear()}`;

    return withDay ? `${DAYS_LONG[date.getDay()]}, ${text}` : text;
}

/** "5 Des 2026, 14.30" */
export function formatDateTime(input) {
    const date = toDate(input);

    if (!date) {
        return '';
    }

    const pad = (number) => String(number).padStart(2, '0');

    return `${formatDate(date)}, ${pad(date.getHours())}.${pad(date.getMinutes())}`;
}

/** Whole calendar days from `now` to `input` (negative = past). */
export function daysFromToday(input, now = new Date()) {
    const date = toDate(input);

    if (!date) {
        return null;
    }

    const start = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const target = new Date(date.getFullYear(), date.getMonth(), date.getDate());

    return Math.round((target - start) / 86400000);
}

/**
 * Due-date label for schedules: 'Hari ini', 'Besok', '3 hari lagi', 'Terlambat 2 hari'.
 *
 * @returns {{label: string, tone: 'danger'|'warn'|'info'|'neutral', days: number}|null}
 */
export function dueLabel(input, now = new Date()) {
    const days = daysFromToday(input, now);

    if (days === null) {
        return null;
    }

    if (days < 0) {
        return { label: `Terlambat ${Math.abs(days)} hari`, tone: 'danger', days };
    }

    if (days === 0) {
        return { label: 'Hari ini', tone: 'warn', days };
    }

    if (days === 1) {
        return { label: 'Besok', tone: 'warn', days };
    }

    return { label: `${days} hari lagi`, tone: days <= 7 ? 'info' : 'neutral', days };
}

/** Same as dueLabel(...).label */
export function relativeDays(input, now = new Date()) {
    return dueLabel(input, now)?.label ?? '';
}

/** Past events: 'Hari ini', 'Kemarin', '5 hari lalu', '2 bulan lalu'. */
export function timeAgo(input, now = new Date()) {
    const days = daysFromToday(input, now);

    if (days === null) {
        return '';
    }

    const past = -days;

    if (past <= 0) {
        return 'Hari ini';
    }

    if (past === 1) {
        return 'Kemarin';
    }

    if (past < 30) {
        return `${past} hari lalu`;
    }

    if (past < 365) {
        return `${Math.floor(past / 30)} bulan lalu`;
    }

    return `${Math.floor(past / 365)} tahun lalu`;
}

/** 38.5 → "38,5 kg" */
export function kg(value) {
    if (value === null || value === undefined || value === '') {
        return '';
    }

    return `${decimalFormatter.format(Number(value))} kg`;
}

/** Age from birth date: "1 thn 2 bln", "8 bln", "3 minggu". */
export function age(birthDate, now = new Date()) {
    const birth = toDate(birthDate);

    if (!birth) {
        return '';
    }

    let months = (now.getFullYear() - birth.getFullYear()) * 12 + (now.getMonth() - birth.getMonth());

    if (now.getDate() < birth.getDate()) {
        months -= 1;
    }

    if (months < 1) {
        const weeks = Math.max(0, Math.floor((now - birth) / (7 * 86400000)));

        return weeks < 1 ? 'Baru lahir' : `${weeks} minggu`;
    }

    const years = Math.floor(months / 12);
    const rest = months % 12;

    if (years === 0) {
        return `${rest} bln`;
    }

    return rest ? `${years} thn ${rest} bln` : `${years} thn`;
}

export default {
    number,
    rupiah,
    rupiahRange,
    rupiahShort,
    parseRupiah,
    terbilang,
    terbilangRupiah,
    toDate,
    todayIso,
    quickDateIso,
    normalizeWhatsapp,
    isoDate,
    formatDate,
    formatDateLong,
    formatDateTime,
    daysFromToday,
    dueLabel,
    relativeDays,
    timeAgo,
    kg,
    age,
};
