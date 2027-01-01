// Tabel baris di semua formulir dokumen: tambah, hapus, dan hitung total. Aturannya sama dengan DocumentType di server.
import { angka, parse, rupiah } from './format';

for (const form of document.querySelectorAll('[data-lines]')) {
    const body = form.querySelector('tbody');
    const rules = JSON.parse(form.querySelector('[data-rules]').textContent);
    let next = body.rows.length;

    const read = (row, key) => parse(row.querySelector(`[data-key="${key}"]`)?.value ?? row.querySelector(`[data-show="${key}"]`)?.textContent ?? '') || 0;
    const formula = (row, text) => {
        let sum = 0;
        for (const [, sign, keys] of text.matchAll(/([+-]?)([a-z_*]+)/g)) sum += (sign === '-' ? -1 : 1) * keys.split('*').reduce((n, key) => n * (read(row, key) / (rules.percent.includes(key) ? 100 : 1)), 1);
        return Math.round(sum * 100) / 100;
    };
    const header = (key) => parse(form.querySelector(`[name="data[${key}]"]`)?.value ?? rules.data[key] ?? '') || 0;
    const totals = () => {
        const box = form.querySelector('[data-totals-box] dl');
        if (!box) return;
        const sum = (key) => [...body.rows].reduce((n, row) => n + read(row, key), 0);
        let total = rules.total ? sum(rules.total) : 0;
        const out = [];
        for (const [label, rule] of Object.entries(rules.totals)) {
            const key = rule.slice(1);
            let amount;
            if (rule === 'sum' || rule === 'total') amount = total;
            else if (rule === 'selisih') amount = sum(rules.total) - out[1][1];
            else if (rule.startsWith('sum:')) amount = sum(rule.slice(4));
            else if (rule.endsWith('%')) amount = (total * parseFloat(rule)) / 100;
            else if (rule[0] === '-') amount = -(rules.percentData.includes(key) ? (total * header(key)) / 100 : header(key));
            else amount = header(key);
            if ('+-'.includes(rule[0]) && !amount) continue;
            if (rule.endsWith('%') || '+-'.includes(rule[0])) total += rules.total ? amount : 0;
            out.push([label.replace('{diskon}', angka(header('diskon'))), amount]);
        }
        box.replaceChildren(...out.map(([label, amount], i) => {
            const last = i === out.length - 1;
            const row = document.createElement('div');
            row.className = last ? 'flex items-center justify-between border-t border-abu-300 pt-2.5' : 'flex justify-between';
            row.innerHTML = last ? '<dt class="font-semibold"></dt><dd class="text-lg/[26px] font-bold"></dd>' : '<dt class="text-abu-600"></dt><dd></dd>';
            row.children[0].textContent = label;
            row.children[1].textContent = rupiah(amount);
            return row;
        }));
    };
    const refresh = (row) => {
        if (row) {
            form.dispatchEvent(new CustomEvent('line:change', { detail: row }));
            for (const [key, text] of Object.entries(rules.formulas)) {
                const cell = row.querySelector(`[data-show="${key}"]`);
                if (cell) cell.textContent = angka(formula(row, text));
            }
        }
        totals();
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
    form.addEventListener('input', (e) => refresh(e.target.closest('tbody tr')));
    // Modul lain mendaftar ke line:change dulu, baru baris pertama dihitung.
    queueMicrotask(() => [...body.rows].forEach(refresh));
}
