// Jumlah desimal tampilan diambil dari pengaturan lewat <meta>, supaya total
// yang dihitung di browser tampil sama persis dengan yang dirender server.
// Perhitungan baris tetap penuh dua desimal — lihat round() di bawah; jumlah
// dokumen dibulatkan ke rupiah penuh lewat rupiahPenuh().
const desimal = Number(document.querySelector('meta[name="erp-decimals"]')?.content ?? 0) || 0;

const nf = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 4 });
const mf = new Intl.NumberFormat('id-ID', { minimumFractionDigits: desimal, maximumFractionDigits: desimal });

/** Parse a user-typed number that may use Indonesian thousand/decimal separators. */
export function parseNum(value) {
    if (typeof value === 'number') return isFinite(value) ? value : 0;
    if (value === null || value === undefined || value === '') return 0;

    let s = String(value).trim().replace(/\s/g, '');
    const lastComma = s.lastIndexOf(',');
    const lastDot = s.lastIndexOf('.');

    if (lastComma > -1 && lastComma > lastDot) {
        // "1.234.567,89" — dots are thousand separators
        s = s.replace(/\./g, '').replace(',', '.');
    } else {
        // "1,234,567.89" or plain "1234.89"
        s = s.replace(/,/g, '');
    }

    const n = parseFloat(s);
    return isFinite(n) ? n : 0;
}

export function fmtNumber(value) {
    return nf.format(parseNum(value));
}

export function fmtMoney(value) {
    return mf.format(parseNum(value));
}

/**
 * Round to `digits` decimals without float drift on .005 cases, half away
 * from zero — the same result as PHP's round(), which stores the number.
 *
 * PHP pre-rounds to 15 significant digits before rounding; this does the
 * same. Adding Number.EPSILON (as this used to) only helps below ~1: 22.632,50
 * × 11% is 2.489,57499999… in floating point, which PHP stores as 2.489,58
 * while the form showed 2.489,57.
 */
export function round(value, digits = 2) {
    const n = parseNum(value);
    const f = Math.pow(10, digits);
    const scaled = Number((Math.abs(n) * f).toPrecision(15));

    return (Math.sign(n) * Math.round(scaled)) / f;
}

/**
 * Jumlah dokumen (total DPP, DPP Nilai Lain, PPN) dibulatkan ke rupiah penuh,
 * 0,50 ke atas naik. Kembaran LineItemCalculator::rupiahPenuh() — dua desimal
 * dulu supaya sisa float penjumlahan tidak membalik arah pembulatan.
 */
export function rupiahPenuh(value) {
    return round(round(value, 2), 0);
}
