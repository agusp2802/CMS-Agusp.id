/* Klip hanya dimuat dan diputar saat terlihat di layar. */
{
  const hemat = matchMedia('(prefers-reduced-motion:reduce)').matches || navigator.connection?.saveData;
  const video = [...document.querySelectorAll('.deret video')];
  if (!hemat && 'IntersectionObserver' in window) {
    const mata = new IntersectionObserver(l => {
      for (const { target, isIntersecting } of l) if (isIntersecting) target.play().catch(() => {}); else target.pause();
    }, { threshold: .35 });
    video.forEach(v => mata.observe(v));
  } else {
    for (const v of video) { const a = v.closest('a'); a.addEventListener('pointerenter', () => v.play().catch(() => {})); a.addEventListener('pointerleave', () => v.pause()); }
  }
}
