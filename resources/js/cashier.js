// Layar kasir: ketuk atau pindai barang, ubah jumlah, hitung kembalian. Harga dihitung ulang di server.
import { rupiah } from './format';

const form = document.querySelector('[data-cashier]');
if (form) {
    const $ = (s) => form.querySelector(s);
    const tiles = [...form.querySelectorAll('[data-product]')];
    const rows = new Map(); // id produk => { row, price }

    const refresh = () => {
        let total = 0;
        for (const { row, price } of rows.values()) total += price * (row.querySelector('input').value || 0);
        $('[data-sum]').textContent = rupiah(total);
        $('[data-empty]').hidden = rows.size > 0;
        const cash = $('[name=bayar]').value === 'Tunai';
        $('[data-cash]').hidden = !cash;
        $('[name=diterima]').disabled = !cash;
        $('[name=diterima]').required = cash;
        $('[name=diterima]').min = total;
        $('[data-change]').textContent = rupiah(Math.max(0, $('[name=diterima]').value - total));
    };
    const change = (id, by) => {
        const { row } = rows.get(id);
        const input = row.querySelector('input');
        input.value = +input.value + by;
        if (input.value < 1) {
            row.remove();
            rows.delete(id);
        }
        refresh();
    };
    const add = (tile) => {
        const { product: id, name, amount } = tile.dataset;
        if (!rows.has(id)) {
            const row = form.querySelector('template').content.firstElementChild.cloneNode(true);
            row.querySelector('[data-name]').textContent = name;
            row.querySelector('[data-price]').textContent = rupiah(amount);
            const input = row.querySelector('input');
            input.name = `items[${id}]`;
            input.value = 0;
            row.querySelector('[data-less]').onclick = () => change(id, -1);
            row.querySelector('[data-more]').onclick = () => change(id, 1);
            $('[data-cart]').append(row);
            rows.set(id, { row, price: +amount });
        }
        change(id, 1);
    };

    const find = $('[data-find]');
    const matches = () => tiles.filter((t) => (t.dataset.name + ' ' + t.dataset.code).toLowerCase().includes(find.value.trim().toLowerCase()));
    find.addEventListener('input', () => {
        const found = matches();
        tiles.forEach((t) => (t.hidden = !found.includes(t)));
        $('[data-none]').hidden = found.length > 0;
    });
    // Alat pindai barcode mengetik kode lalu menekan Enter.
    find.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const hit = tiles.find((t) => t.dataset.code.toLowerCase() === find.value.trim().toLowerCase()) ?? (matches().length === 1 ? matches()[0] : null);
        if (!hit) return;
        add(hit);
        find.value = '';
        find.dispatchEvent(new Event('input'));
    });
    tiles.forEach((t) => t.addEventListener('click', () => add(t)));
    form.addEventListener('input', refresh);
    refresh();
}
