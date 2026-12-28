// Dialog konfirmasi dan tombol cetak
document.addEventListener('click', (e) => {
    const open = e.target.closest('[data-dialog]');
    if (open) document.getElementById(open.dataset.dialog).showModal();
    if (e.target.closest('[data-close]')) e.target.closest('dialog').close();
    if (e.target.closest('[data-print]')) print();
});
document.querySelector('dialog[data-open]')?.showModal();
