const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

export const angka = (n) => number.format(n);
export const rupiah = (n) => (n < 0 ? '-' : '') + 'Rp' + number.format(Math.abs(n));
