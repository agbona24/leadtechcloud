// The store works without JavaScript; this only saves a few clicks.
document.querySelectorAll('[data-nojs]').forEach((el) => { el.hidden = true; });
document.querySelectorAll('[data-submit]').forEach((el) => el.addEventListener('change', () => el.form.requestSubmit()));
document.querySelector('form[data-auto]')?.submit();

// Close the phone menu once a link on the same page has been chosen.
const menu = document.getElementById('menu');
menu?.addEventListener('click', (e) => { if (e.target.closest('a') && menu.matches(':popover-open')) menu.hidePopover(); });

// Day and night themes. The page head sets the theme first, so nothing flashes.
const root = document.documentElement;
document.querySelectorAll('[data-theme-switch]').forEach((button) => {
  const show = () => button.setAttribute('aria-pressed', root.dataset.theme === 'night');
  const set = (theme) => {
    root.dataset.theme = theme;
    show();
    dispatchEvent(new Event('themechange'));
  };
  show();
  button.hidden = false;
  button.addEventListener('click', () => {
    const theme = root.dataset.theme === 'night' ? 'day' : 'night';
    try { localStorage.setItem('theme', theme); } catch {}
    if (!document.startViewTransition || matchMedia('(prefers-reduced-motion: reduce)').matches) return set(theme);
    // The new theme spreads out from the button.
    const box = button.getBoundingClientRect();
    root.style.setProperty('--x', `${box.x + box.width / 2}px`);
    root.style.setProperty('--y', `${box.y + box.height / 2}px`);
    document.startViewTransition(() => set(theme));
  });
  matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
    try { if (localStorage.getItem('theme')) return; } catch {}
    set(e.matches ? 'night' : 'day');
  });
});

// Films: pre-rendered frames that follow the scroll position.
const films = matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData ? [] : document.querySelectorAll('[data-film]');
films.forEach((film) => {
  const canvas = film.querySelector('canvas');
  const ctx = canvas.getContext('2d');
  const chapters = [...film.querySelectorAll('[data-from]')].map((el) => ({ el, from: +el.dataset.from, to: +el.dataset.to }));
  const portrait = matchMedia('(max-aspect-ratio: 4/5)');
  const [wide, tall] = film.dataset.frames.split(',').map(Number);
  let set; let frames = []; let drawn; let now = -1; let near = false; let more = () => {};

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
    if (!near) return;
    set = portrait.matches ? { dir: 'm', count: tall } : { dir: 'd', count: wide };
    const mine = frames = new Array(set.count);
    drawn = null;
    // Every 8th frame first, so the film can be scrubbed early. The gaps wait until the visitor starts scrolling.
    const every = (steps) => steps.flatMap((step) => [...mine.keys()].filter((i) => i % step === 0 && (step === 8 || i % (step * 2))));
    const queue = every([8]);
    let rest = every([4, 2, 1]);
    // Start with the frame on screen, so a change of theme shows at once.
    queue.unshift(Math.round(Math.max(0, now) * (set.count - 1)));
    const next = () => {
      const i = queue.shift();
      if (i === undefined || frames !== mine) return;
      const img = new Image();
      img.src = `${film.dataset.film}/${root.dataset.theme}/${set.dir}/${String(i).padStart(3, '0')}.webp?v=3`;
      img.decode().then(() => { img.ready = true; mine[i] = img; }, () => {}).finally(() => { paint(); next(); });
    };
    for (let n = 0; n < 4; n++) next();
    more = () => {
      if (frames !== mine || !rest.length) return;
      queue.push(...rest);
      rest = [];
      for (let n = 0; n < 6; n++) next();
    };
    if (now > 0) more();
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
      // Words arrive from below and pass the camera as they leave.
      el.style.transform = into < out ? `translateY(${(1 - o) * 70}px) scale(${0.96 + o * 0.04})` : `translateY(${(o - 1) * 90}px) scale(${1.08 - o * 0.08})`;
    });
  };

  // The next section slides over the last screen of the film, which moves in as it is covered.
  const target = () => {
    const past = -film.getBoundingClientRect().top;
    const length = film.offsetHeight - innerHeight * 2;
    film.style.setProperty('--leave', Math.max(0, Math.min(1, (past - length) / innerHeight)).toFixed(3));
    return Math.max(0, Math.min(1, past / length));
  };
  let ticking = false;
  const tick = () => {
    const t = target();
    now = now < 0 ? t : now + (t - now) * 0.14;
    if (Math.abs(t - now) < 0.0005) now = t;
    paint();
    ticking = now !== t;
    if (ticking) requestAnimationFrame(tick);
  };
  const wake = () => { if (scrollY > 0) more(); if (!ticking) { ticking = true; requestAnimationFrame(tick); } };

  const resize = () => {
    const dpr = Math.min(devicePixelRatio, 2);
    const w = Math.round(canvas.clientWidth * dpr); const h = Math.round(canvas.clientHeight * dpr);
    if (w === canvas.width && h === canvas.height) return;
    canvas.width = w; canvas.height = h; drawn = null;
    wake();
  };

  film.classList.add('live');
  // Fetch a film only when the visitor is getting close to it.
  new IntersectionObserver((seen, watch) => {
    if (!seen.some((e) => e.isIntersecting)) return;
    watch.disconnect();
    near = true;
    load();
  }, { rootMargin: '150% 0px' }).observe(film);
  resize();
  wake();
  addEventListener('scroll', wake, { passive: true });
  addEventListener('resize', resize);
  portrait.addEventListener('change', load);
  addEventListener('themechange', load);
});
// Films make the page taller, so jump links need a second look.
if (films.length && location.hash) document.getElementById(location.hash.slice(1))?.scrollIntoView({ behavior: 'instant' });
