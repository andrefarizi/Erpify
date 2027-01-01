// Tambahan untuk dokumen stok: satuan mengikuti barang yang dipilih, begitu juga sisa stok dan perkiraan nilainya.
import { angka, parse } from './format';

for (const form of document.querySelectorAll('[data-stock]')) {
    const products = JSON.parse(form.querySelector('[data-products]').textContent);
    form.addEventListener('line:change', ({ detail: row }) => {
        const product = products.find((p) => p.id == row.querySelector('[data-key="barang"]')?.value);
        const units = product?.units ?? [];
        const base = units.find((u) => u.factor == 1)?.name ?? '';
        const select = row.querySelector('[data-key="satuan"]');
        if (select) {
            const chosen = select.value || select.dataset.value;
            select.replaceChildren(...units.map((u) => new Option(u.name, u.id, false, u.id == chosen)));
        }
        const read = (key) => parse(row.querySelector(`[data-key="${key}"]`)?.value ?? '') || 0;
        const put = (key, text) => {
            const cell = row.querySelector(`[data-show="${key}"]`);
            if (cell) cell.textContent = product ? text : '-';
        };
        const factor = units.find((u) => u.id == select?.value)?.factor ?? 1;
        put('sisa_stok', `${angka(product?.stock)} ${base.toLowerCase()}`);
        put('perkiraan_harga', angka(Math.round(read('jumlah') * factor * (product?.cost ?? 0))));
        put('sebelum', angka(product?.stock));
        put('sesudah', angka((product?.stock ?? 0) + read('perubahan')));
        // Nilai barang yang berkurang dihitung dari harga pokok. Yang bertambah diisi sendiri.
        const value = row.querySelector('[data-key="nilai"]');
        if (value) {
            value.readOnly = read('perubahan') <= 0;
            if (value.readOnly && product) value.value = angka(Math.round(read('perubahan') * product.cost));
        }
    });
}
