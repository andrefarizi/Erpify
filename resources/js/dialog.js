// Dialog konfirmasi, menu akun, dan tombol cetak
document.addEventListener('click', (e) => {
    const open = e.target.closest('[data-dialog]');
    if (open) document.getElementById(open.dataset.dialog).showModal();
    if (e.target.closest('[data-close]')) e.target.closest('dialog').close();
    if (e.target.closest('[data-print]')) {
        // Rangkap: lembarnya digandakan hanya selama mencetak.
        const paper = document.querySelector('[data-paper]');
        const copies = Array.from({ length: (document.querySelector('[data-copies]')?.value ?? 1) - 1 }, () => paper?.cloneNode(true));
        paper?.after(...copies);
        print();
        copies.forEach((c) => c?.remove());
    }
    for (const menu of document.querySelectorAll('details[data-popup][open]')) if (!menu.contains(e.target)) menu.open = false;
});
document.querySelector('dialog[data-open]')?.showModal();
