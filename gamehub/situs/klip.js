/* Klip hanya dimuat dan diputar saat terlihat di layar. */
{
  const hemat = matchMedia('(prefers-reduced-motion:reduce)').matches || navigator.connection?.saveData;
  const video = [...document.querySelectorAll('.deret video, .layar video')];
  if (!hemat && 'IntersectionObserver' in window) {
    const mata = new IntersectionObserver(l => {
      for (const { target, isIntersecting } of l) if (isIntersecting) target.play().catch(() => {}); else target.pause();
    }, { threshold: .35 });
    video.forEach(v => mata.observe(v));
  } else {
    for (const v of video) { const a = v.closest('a'); if (!a) { v.controls = true; continue; } a.addEventListener('pointerenter', () => v.play().catch(() => {})); a.addEventListener('pointerleave', () => v.pause()); }
  }
  const layar = document.querySelector('.layar video'), suara = document.querySelector('[data-suara]');
  if (layar && suara && !layar.controls) {
    suara.hidden = false;
    suara.addEventListener('click', () => {
      layar.muted = !layar.muted; if (!layar.muted) layar.play().catch(() => {});
      suara.setAttribute('aria-pressed', !layar.muted); suara.querySelector('span').textContent = layar.muted ? 'Nyalakan suara' : 'Matikan suara';
    });
  }
}
