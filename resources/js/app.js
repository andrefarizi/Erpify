// Menu kiri di layar kecil
document.querySelector('[data-menu]')?.addEventListener('click', () => document.querySelector('#menu').classList.toggle('hidden'));

// Dialog konfirmasi
document.querySelectorAll('[data-dialog]').forEach((b) => b.addEventListener('click', () => document.getElementById(b.dataset.dialog).showModal()));

// Tombol kirim hanya bisa ditekan sekali
document.addEventListener('submit', (e) => setTimeout(() => e.target.querySelectorAll('button:not([type=button])').forEach((b) => (b.disabled = true))));
addEventListener('pageshow', (e) => e.persisted && location.reload());

// Baris barang di formulir dokumen
const form = document.querySelector('[data-lines]');
if (form) {
    const products = JSON.parse(form.querySelector('[data-products]').textContent);
    const body = form.querySelector('tbody');
    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    let next = body.rows.length;

    const total = () => {
        let sum = 0;
        for (const row of body.rows) {
            const qty = row.querySelector('[data-qty]');
            const price = row.querySelector('[data-price]');
            if (!price) return;
            const value = Math.round(qty.value * price.value * 100) / 100;
            row.querySelector('[data-amount]').textContent = rupiah.format(value);
            sum += value;
        }
        const el = form.querySelector('[data-total]');
        if (el) el.textContent = 'Rp' + rupiah.format(sum);
    };
    const units = (row) => {
        const select = row.querySelector('[data-unit]');
        const label = row.querySelector('[data-base]');
        const list = products.find((p) => p.id == row.querySelector('[data-product]')?.value)?.units ?? [];
        if (select) {
            const chosen = select.value || select.dataset.value;
            select.replaceChildren(...list.map((u) => new Option(u.factor == 1 ? u.code : `${u.code} (isi ${+u.factor})`, u.id, false, u.id == chosen)));
        }
        if (label) label.textContent = list.find((u) => u.factor == 1)?.code ?? '';
        // Nilai hanya diisi untuk barang yang bertambah
        const value = row.querySelector('[data-cost]');
        if (value) value.disabled = !(row.querySelector('[data-qty]').value > 0);
    };

    form.querySelector('[data-add]')?.addEventListener('click', () => {
        body.insertAdjacentHTML('beforeend', form.querySelector('template').innerHTML.replaceAll('__i__', next++));
        units(body.lastElementChild);
        body.lastElementChild.querySelector('select').focus();
    });
    body.addEventListener('click', (e) => {
        if (!e.target.closest('[data-remove]') || body.rows.length === 1) return;
        e.target.closest('tr').remove();
        total();
    });
    body.addEventListener('input', (e) => {
        units(e.target.closest('tr'));
        total();
    });
    for (const row of body.rows) units(row);
    total();
}
