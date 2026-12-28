// Tambahan untuk dokumen stok: pilihan satuan mengikuti barang yang dipilih.
for (const form of document.querySelectorAll('[data-stock]')) {
    const products = JSON.parse(form.querySelector('[data-products]').textContent);
    form.addEventListener('line:change', ({ detail: row }) => {
        const units = products.find((p) => p.id == row.querySelector('[data-product]')?.value)?.units ?? [];
        const select = row.querySelector('[data-unit]');
        if (select) {
            const chosen = select.value || select.dataset.value;
            select.replaceChildren(...units.map((u) => new Option(u.factor == 1 ? u.code : `${u.code} (isi ${+u.factor})`, u.id, false, u.id == chosen)));
        }
        const base = row.querySelector('[data-base]');
        if (base) base.textContent = units.find((u) => u.factor == 1)?.code ?? '';
        // Nilai hanya diisi untuk barang yang bertambah
        const cost = row.querySelector('[data-cost]');
        if (cost) cost.disabled = !(row.querySelector('[data-key="qty"]').value > 0);
    });
}
