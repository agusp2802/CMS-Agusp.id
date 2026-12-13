import './bootstrap';

// Toggle mode gelap
document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    });
});

// Menu mobile
const menuBtn = document.querySelector('[data-menu-toggle]');
const menu = document.querySelector('[data-mobile-menu]');
menuBtn?.addEventListener('click', () => menu?.classList.toggle('hidden'));

// Bilah progres baca
const bar = document.querySelector('[data-progress]');
if (bar) {
    const update = () => {
        const h = document.documentElement;
        const max = h.scrollHeight - h.clientHeight;
        bar.style.width = (max > 0 ? (h.scrollTop / max) * 100 : 0) + '%';
    };
    document.addEventListener('scroll', update, { passive: true });
    update();
}

// Salin tautan
document.querySelectorAll('[data-copy-link]').forEach((btn) => {
    btn.addEventListener('click', async () => {
        await navigator.clipboard?.writeText(location.href);
        const label = btn.querySelector('span');
        if (label) { const t = label.textContent; label.textContent = 'Tersalin!'; setTimeout(() => (label.textContent = t), 1500); }
    });
});
