document.addEventListener('DOMContentLoaded', () => {
    const header = document.getElementById('lpHeader');
    const syncHeader = () => { if (header) header.classList.toggle('is-glass', window.scrollY > 16); };
    window.addEventListener('scroll', syncHeader, { passive: true });
    syncHeader();

    const menuBtn = document.getElementById('lpMenuBtn');
    const drawer = document.getElementById('lpMobileDrawer');
    if (menuBtn && drawer) {
        menuBtn.addEventListener('click', () => {
            const open = menuBtn.getAttribute('aria-expanded') === 'true';
            menuBtn.setAttribute('aria-expanded', String(!open));
            drawer.classList.toggle('open', !open);
        });
        drawer.querySelectorAll('a').forEach((a) => {
            a.addEventListener('click', () => { menuBtn.setAttribute('aria-expanded', 'false'); drawer.classList.remove('open'); });
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && drawer.classList.contains('open')) { menuBtn.setAttribute('aria-expanded', 'false'); drawer.classList.remove('open'); menuBtn.focus(); }
        });
    }
});
