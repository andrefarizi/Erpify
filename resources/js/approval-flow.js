// Penyusun alur persetujuan. Langkahnya disimpan di memori, lalu dikirim sebagai JSON saat formulir disimpan.
import { angka, parse, rupiah } from './format';

const form = document.querySelector('[data-flow]');
if (form) {
    const steps = JSON.parse(form.querySelector('[data-steps]').textContent);
    const canvas = form.querySelector('[data-canvas]');
    const panel = form.querySelector('[data-panel]');
    const field = (name) => form.querySelector(`[name="_${name}"]`);
    const icon = (name) => form.querySelector(`[data-${name}]`).innerHTML;
    let selected = steps.length ? 0 : -1;

    const limit = (s) => (s.by === 'diskon' ? `${angka(s.min)}%` : rupiah(s.min));
    const card = (kind, title, note, index, on) => {
        const li = document.createElement('li');
        li.className = `langkah ${on ? 'langkah-pilih' : ''}`;
        li.dataset.step = index;
        li.innerHTML = `<span class="${kind === 'filter' ? 'bg-kuning-50 text-kuning-700' : 'bg-brand-50 text-brand-600'}">${icon(kind)}</span><button type="button" class="min-w-0 flex-1 text-left"><strong class="block truncate font-semibold"></strong><small class="block truncate text-xs/[18px] text-abu-600"></small></button>${icon('dots')}`;
        li.querySelector('strong').textContent = title;
        li.querySelector('small').textContent = note;
        return li;
    };
    const draw = () => {
        canvas.querySelectorAll('[data-step]').forEach((el) => el.remove());
        const end = canvas.querySelector('[data-end]');
        steps.forEach((s, i) => {
            const hours = [...field('hours').options].find((o) => o.value == s.hours)?.text ?? '';
            if (s.min > 0) end.before(card('filter', `Jika ${s.by === 'diskon' ? 'diskon' : 'nilai'} di atas ${limit(s)}`, 'Lanjut ke langkah berikutnya, selain itu dilewati', i, false));
            end.before(card('person', `${s.role} menyetujui`, `${s.min > 0 ? 'Batas' : 'Semua nilai, batas'} waktu ${hours}`, i, i === selected));
        });
        panel.hidden = selected < 0;
        if (selected < 0) return;
        const s = steps[selected];
        field('role').value = s.role;
        field('by').value = s.min > 0 || s.open ? s.by : '';
        field('min').value = s.min > 0 ? angka(s.min) : '';
        form.querySelector('[data-min]').hidden = !field('by').value;
        field('hours').value = s.hours;
        field('escalate').value = s.escalate ?? '';
        field('delegate').checked = s.delegate;
        field('not_self').checked = s.not_self;
    };

    canvas.addEventListener('click', (e) => {
        const li = e.target.closest('[data-step]');
        if (li) [selected] = [Number(li.dataset.step)], draw();
    });
    panel.addEventListener('change', () => {
        const s = steps[selected];
        const by = field('by').value;
        Object.assign(s, { role: field('role').value || s.role, by: by || 'amount', open: by !== '', min: by ? parse(field('min').value) || 0 : 0, hours: Number(field('hours').value) || 24, escalate: field('escalate').value || null, delegate: field('delegate').checked, not_self: field('not_self').checked });
        draw();
    });
    form.querySelector('[data-add-step]').addEventListener('click', () => {
        selected = steps.push({ role: field('role').options[1].value, by: 'amount', min: 0, hours: 24, escalate: null, delegate: true, not_self: true }) - 1;
        draw();
        field('role').focus();
    });
    form.querySelector('[data-remove-step]').addEventListener('click', () => {
        steps.splice(selected, 1);
        selected = Math.min(selected, steps.length - 1);
        draw();
    });
    form.addEventListener('submit', () => (form.elements.steps.value = JSON.stringify(steps.map(({ open, ...s }) => s))));

    const box = document.querySelector('[data-try]');
    const attempt = () => {
        const value = { amount: parse(box.querySelector('[name=_nilai]').value) || 0, diskon: parse(box.querySelector('[name=_diskon]')?.value ?? '') || 0 };
        const needed = steps.filter((s) => !(s.min > 0) || value[s.by] > s.min).map((s) => s.role);
        box.querySelector('[data-result]').replaceChildren(...(needed.length ? needed : ['Langsung disetujui tanpa langkah apa pun']).map((text, i) => Object.assign(document.createElement('li'), { className: 'rounded-[10px] bg-abu-50 px-3 py-2 font-semibold', textContent: needed.length ? `${i + 1}. ${text}` : text })));
    };
    box.addEventListener('input', attempt);
    form.querySelector('[data-dialog="contoh"]').addEventListener('click', attempt);
    draw();
}
