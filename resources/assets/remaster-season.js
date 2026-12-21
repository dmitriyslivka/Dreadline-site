// Optional decoration. Navigation, text and forms do not depend on this module.
export function initSeason() {
  const root = document.documentElement;
  if (root.dataset.seasonalTheme !== 'halloween') return;
  const key = 'krai-seasonal-effects-v1';
  const english = root.lang === 'en';
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const toggles = [...document.querySelectorAll('[data-season-toggle]')];
  const canvas = document.createElement('canvas');
  canvas.className = 'rm-season-embers';
  canvas.setAttribute('aria-hidden', 'true');
  canvas.hidden = true;
  document.body.append(canvas);
  const ctx = canvas.getContext('2d', {alpha:true});
  let width = 0, height = 0, particles = [], frame = 0, timer = 0, previous = 0;
  const enabled = () => root.dataset.seasonalEffects === 'on';
  const allowed = () => enabled() && !motion.matches && !document.hidden && width>0 && height>0 && !document.querySelector('dialog[open]');
  function resize() {
    width = innerWidth; height = innerHeight;
    // A small backing bitmap and capped DPR bound memory and fill work.
    const ratio = Math.min(devicePixelRatio || 1, 1.25);
    canvas.width = Math.round(width * ratio); canvas.height = Math.round(height * ratio);
    ctx?.setTransform(ratio, 0, 0, ratio, 0, 0);
    const count = width < 600 ? 9 : 22;
    const gutter = width < 600 ? 12 : Math.min(60, width * .055);
    particles = Array.from({length:count}, (_, i) => ({
      x:i%2 ? Math.random()*gutter : width-Math.random()*gutter,
      y:Math.random()*height, radius:.7+Math.random()*1.1,
      speed:5+Math.random()*9, phase:Math.random()*Math.PI*2
    }));
    if (ctx) ctx.clearRect(0, 0, width, height);
  }
  function draw(time) {
    frame = 0;
    if (!allowed() || !ctx) return;
    if (!previous || time - previous >= 80) {
      const elapsed = Math.min(.16, (time - (previous || time-80))/1000);
      previous = time;
      ctx.clearRect(0, 0, width, height);
      for (const p of particles) {
        p.y -= p.speed * elapsed;
        if (p.y < -10) p.y = height + 10;
        const opacity = .18 + .16*(1+Math.sin(time*.00055+p.phase))/2;
        ctx.fillStyle = `rgba(240,170,91,${opacity})`;
        ctx.beginPath(); ctx.arc(p.x+Math.sin(time*.00022+p.phase)*2,p.y,p.radius,0,Math.PI*2);ctx.fill();
      }
    }
    // Schedule only the next low-rate paint, rather than a callback every display frame.
    timer = setTimeout(() => {timer=0;frame=requestAnimationFrame(draw);},80);
  }
  function sync() {
    const on = enabled();
    for (const button of toggles) {
      button.hidden = false;
      button.setAttribute('aria-pressed', String(on));
      button.querySelector('[data-season-state]').textContent = on ? (english?'On':'Увімкнено') : (english?'Off':'Вимкнено');
    }
    if (frame) cancelAnimationFrame(frame);
    if (timer) clearTimeout(timer);
    timer = 0;
    frame = 0; previous = 0;
    canvas.hidden = !allowed();
    if (ctx) ctx.clearRect(0, 0, width, height);
    if (!canvas.hidden && ctx) frame = requestAnimationFrame(draw);
  }
  for (const button of toggles) button.addEventListener('click', () => {
    root.dataset.seasonalEffects = enabled() ? 'off' : 'on';
    try { localStorage.setItem(key, root.dataset.seasonalEffects); } catch {}
    sync();
  });
  resize(); sync();
  addEventListener('resize', () => { resize(); sync(); }, {passive:true});
  document.addEventListener('visibilitychange', sync);
  motion.addEventListener('change', sync);
  const dialogs = new MutationObserver(sync);
  document.querySelectorAll('dialog').forEach(dialog => dialogs.observe(dialog, {attributes:true, attributeFilter:['open']}));
}
