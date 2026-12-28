// Tabel baris di semua formulir dokumen: tambah, hapus, dan hitung total.
import { angka, rupiah } from './format';

for (const form of document.querySelectorAll('[data-lines]')) {
    const body = form.querySelector('tbody');
    // "gaji+tunjangan-potongan" menjadi [[1, [gaji]], [1, [tunjangan]], [-1, [potongan]]], sama dengan DocumentType::lineAmount
    const terms = [...form.dataset.totalFormula.matchAll(/([+-]?)([a-z_*]+)/g)].map(([, sign, keys]) => [sign === '-' ? -1 : 1, keys.split('*')]);
    let next = body.rows.length;

    const amount = (row) => terms.reduce((sum, [sign, keys]) => sum + sign * keys.reduce((n, key) => n * (row.querySelector(`[data-key="${key}"]`).value || 0), 1), 0);
    const refresh = (row) => {
        if (row) form.dispatchEvent(new CustomEvent('line:change', { detail: row }));
        if (!terms.length) return;
        let total = 0;
        for (const r of body.rows) {
            const value = Math.round(amount(r) * 100) / 100;
            const cell = r.querySelector('[data-amount]');
            if (cell) cell.textContent = angka(value);
            total += value;
        }
        const el = form.querySelector('[data-total]');
        if (el) el.textContent = rupiah(total);
    };

    form.querySelector('[data-add]')?.addEventListener('click', () => {
        body.insertAdjacentHTML('beforeend', form.querySelector('template').innerHTML.replaceAll('__i__', next++));
        refresh(body.lastElementChild);
        body.lastElementChild.querySelector('select, input:not([type=hidden])').focus();
    });
    body.addEventListener('click', (e) => {
        if (!e.target.closest('[data-remove]') || body.rows.length === 1) return;
        e.target.closest('tr').remove();
        refresh();
    });
    body.addEventListener('input', (e) => refresh(e.target.closest('tr')));
    // Modul lain mendaftar ke line:change dulu, baru baris pertama dihitung.
    queueMicrotask(() => [...body.rows].forEach(refresh));
}
