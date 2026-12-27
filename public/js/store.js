// The store works without JavaScript; this only saves a few clicks.
document.querySelectorAll('[data-nojs]').forEach((el) => { el.hidden = true; });
document.querySelectorAll('[data-submit]').forEach((el) => el.addEventListener('change', () => el.form.requestSubmit()));
document.querySelector('form[data-auto]')?.submit();

// The opening film: pre-rendered frames that follow the scroll position.
(() => {
  const film = document.querySelector('[data-film]');
  if (!film || matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData) return;

  const canvas = film.querySelector('canvas');
  const ctx = canvas.getContext('2d');
  const chapters = [...film.querySelectorAll('[data-from]')].map((el) => ({ el, from: +el.dataset.from, to: +el.dataset.to }));
  const portrait = matchMedia('(max-aspect-ratio: 4/5)');
  let set; let frames; let drawn; let now = -1;

  const draw = (index) => {
    // Until the exact frame has arrived, show the nearest one that has.
    let best = null;
    for (let d = 0; d < frames.length && !best; d++) best = [frames[index - d], frames[index + d]].find((f) => f?.ready);
    if (!best || best === drawn) return;
    drawn = best;
    const scale = Math.max(canvas.width / best.naturalWidth, canvas.height / best.naturalHeight);
    const w = best.naturalWidth * scale; const h = best.naturalHeight * scale;
    ctx.drawImage(best, (canvas.width - w) / 2, (canvas.height - h) / 2, w, h);
  };

  const load = () => {
    set = portrait.matches ? { dir: 'm', count: 72 } : { dir: 'd', count: 120 };
    const mine = frames = new Array(set.count);
    drawn = null;
    // Every 8th frame first, so the film can be scrubbed early, then the gaps.
    const queue = [8, 4, 2, 1].flatMap((step) => [...mine.keys()].filter((i) => i % step === 0 && (step === 8 || i % (step * 2))));
    const next = () => {
      const i = queue.shift();
      if (i === undefined || frames !== mine) return;
      const img = new Image();
      img.src = `${film.dataset.film}/${set.dir}/${String(i).padStart(3, '0')}.webp`;
      img.decode().then(() => { img.ready = true; mine[i] = img; }, () => {}).finally(() => { paint(); next(); });
    };
    for (let n = 0; n < 6; n++) next();
  };

  const paint = () => {
    if (now < 0) return;
    draw(Math.round(now * (frames.length - 1)));
    chapters.forEach(({ el, from, to }) => {
      const into = from ? (now - from) / 0.05 : 1;
      const out = (to - now) / 0.05;
      const o = Math.max(0, Math.min(1, into, out));
      el.style.opacity = o;
      el.style.visibility = o ? 'visible' : 'hidden';
      el.style.transform = `translateY(${into < out ? (1 - o) * 50 : (o - 1) * 50}px)`;
    });
  };

  const target = () => Math.max(0, Math.min(1, -film.getBoundingClientRect().top / (film.offsetHeight - innerHeight)));
  let ticking = false;
  const tick = () => {
    const t = target();
    now = now < 0 ? t : now + (t - now) * 0.14;
    if (Math.abs(t - now) < 0.0005) now = t;
    paint();
    ticking = now !== t;
    if (ticking) requestAnimationFrame(tick);
  };
  const wake = () => { if (!ticking) { ticking = true; requestAnimationFrame(tick); } };

  const resize = () => {
    const dpr = Math.min(devicePixelRatio, 2);
    const w = Math.round(canvas.clientWidth * dpr); const h = Math.round(canvas.clientHeight * dpr);
    if (w === canvas.width && h === canvas.height) return;
    canvas.width = w; canvas.height = h; drawn = null;
    wake();
  };

  film.classList.add('live');
  load();
  resize();
  wake();
  addEventListener('scroll', wake, { passive: true });
  addEventListener('resize', resize);
  portrait.addEventListener('change', load);
  // The film makes the page taller, so jump links need a second look.
  if (location.hash) document.getElementById(location.hash.slice(1))?.scrollIntoView();
})();
