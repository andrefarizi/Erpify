// Menu samping di layar kecil
const button = document.querySelector('[data-menu]');
button?.addEventListener('click', () => {
    const hidden = document.querySelector('#menu').classList.toggle('hidden');
    button.setAttribute('aria-expanded', String(!hidden));
    if (!hidden) scrollTo({ top: 0 });
});
