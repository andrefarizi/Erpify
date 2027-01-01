const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

export const angka = (n) => number.format(n);
export const rupiah = (n) => (n < 0 ? '-' : '') + 'Rp' + number.format(Math.abs(Math.round(n)));

/** "Rp29.500" menjadi 29500 dan "7,1 km/l" menjadi 7.1. Aturannya sama dengan Field::clean di server. */
export const parse = (text) => {
    let n = String(text).match(/^\s*(-?)\s*(?:Rp)?\s*(-?[\d.,]+)/i);
    if (!n) return NaN;
    const sign = n[1] === '-' ? -1 : 1;
    n = n[2];
    if (/^-?\d{1,3}(\.\d{3})+(,\d+)?$/.test(n) || n.includes(',')) n = n.replaceAll('.', '').replace(',', '.');
    return sign * parseFloat(n);
};

export const show = (kind, unit, n) => (kind === 'money' ? rupiah(n) : angka(n) + (unit === '%' ? '%' : unit ? ` ${unit}` : ''));

const date = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
export const tanggal = (value) => (value ? date.format(new Date(value)) + (value.length > 10 ? `, ${value.slice(11, 16).replace(':', '.')}` : '') : 'Pilih tanggal');
