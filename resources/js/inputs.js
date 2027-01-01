// Angka ditulis lengkap (Rp29.500, 800 pcs) saat dilihat, dan polos saat diketik.
import { angka, parse, show, tanggal } from './format';

document.addEventListener('focusin', ({ target }) => {
    if (target.dataset?.number && target.value && !Number.isNaN(parse(target.value))) {
        target.value = angka(parse(target.value));
        target.select();
    }
});
document.addEventListener('focusout', ({ target }) => {
    if (target.dataset?.number && target.value && !Number.isNaN(parse(target.value))) target.value = show(target.dataset.number, target.dataset.unit, parse(target.value));
});
// Tanggal ditulis dalam bahasa Indonesia, apa pun bahasa browsernya.
document.addEventListener('input', ({ target }) => {
    const text = target.closest?.('[data-date]')?.querySelector('[data-date-text]');
    if (!text) return;
    text.textContent = tanggal(target.value);
    text.classList.toggle('text-abu-500', !target.value);
});
document.addEventListener('click', ({ target }) => target.closest?.('[data-date]')?.querySelector('input').showPicker?.());
// Memilih dokumen asal memuat ulang formulir dengan isian yang sudah disalin.
document.addEventListener('change', ({ target }) => {
    if (target.dataset?.reference !== undefined && target.name.startsWith('data[') && target.value && [...target.list.options].some((o) => o.value === target.value) && !/\/ubah$/.test(location.pathname)) {
        location.search = new URLSearchParams({ dari: target.value });
    }
    if (target.closest?.('[data-auto-submit]') && (target.tagName === 'SELECT' || target.type === 'checkbox')) target.form.requestSubmit();
    if (target.type === 'file' && target.files.length) target.closest('label').querySelector('[data-file-name]')?.replaceChildren(target.files[0].name);
});
// Lampiran: tarik atau pilih berkas, langsung terkirim.
for (const form of document.querySelectorAll('[data-drop]')) {
    const input = form.querySelector('input[type=file]');
    input.addEventListener('change', () => input.files.length && form.requestSubmit());
    form.addEventListener('dragover', (e) => e.preventDefault());
    form.addEventListener('drop', (e) => {
        e.preventDefault();
        input.files = e.dataTransfer.files;
        if (input.files.length) form.requestSubmit();
    });
}
