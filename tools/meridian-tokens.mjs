import { chromium } from 'playwright';
const browser = await chromium.launch({ headless: true });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await ctx.newPage();
await page.goto('https://trymeridian.com/', { waitUntil: 'networkidle', timeout: 60000 }).catch(() => {});
await page.waitForTimeout(3500);

const tokens = await page.evaluate(() => {
  const probe = (el) => {
    if (!el) return null;
    const s = getComputedStyle(el);
    return { bg: s.backgroundColor, radius: s.borderRadius, border: s.border, shadow: s.boxShadow.slice(0, 110), padding: s.padding, blur: s.backdropFilter, fs: s.fontSize, fw: s.fontWeight, ls: s.letterSpacing, tt: s.textTransform, cls: String(el.className).slice(0, 70) };
  };
  const pick = (sel) => probe(document.querySelector(sel));

  // collect all distinct accent colors used across text
  const colors = new Set();
  const bgs = new Set();
  for (const el of document.querySelectorAll('a, span, strong, p, div')) {
    const s = getComputedStyle(el);
    if (colors.size < 40) colors.add(s.color);
    if (bgs.size < 40 && s.backgroundColor !== 'rgba(0, 0, 0, 0)') bgs.add(s.backgroundColor);
  }

  // hero globe container + overlays
  const heroGlobe = pick('.home_hero_sphere_canvas');
  const heroWrap = document.querySelector('.home_hero_sphere_wrap, [class*="sphere"]');
  const overlayEls = heroWrap ? [...heroWrap.querySelectorAll('*')].map((el) => ({ tag: el.tagName, cls: String(el.className).slice(0, 60), pos: getComputedStyle(el).position, cursor: getComputedStyle(el).cursor })).filter((x) => x.pos === 'absolute' || x.cursor !== 'auto').slice(0, 15) : [];

  // section headers style
  const header = pick('.section_header_title_wrap h2, .section_header_wrap h2, h2');

  return {
    heroGlobe, overlayEls, header,
    btnPrimary: pick('a[class*="btn"]:not([class*="ghost"]), .g_button, .w-button'),
    btnGhost: pick('a[class*="ghost"], a[class*="secondary"]'),
    csCard: pick('.home_cs_slider_card'),
    blogCard: pick('.home_blog_section a[class*="card"], .home_blog_section article'),
    footer: pick('footer, [class*="footer"]'),
    input: pick('input'),
    colors: [...colors].slice(0, 18),
    bgs: [...bgs].slice(0, 18),
  };
});
console.log(JSON.stringify(tokens, null, 1));

// try clicking a globe dot: simulate pointer moves over canvas and watch DOM changes
const changed = await page.evaluate(async () => {
  const before = document.body.innerHTML.length;
  const canvas = document.querySelector('.home_hero_sphere_canvas');
  if (!canvas) return 'no canvas';
  const r = canvas.getBoundingClientRect();
  for (const [x, y] of [[r.left + r.width * .3, r.top + r.height * .3], [r.left + r.width * .6, r.top + r.height * .4], [r.left + r.width * .5, r.top + r.height * .7]]) {
    canvas.dispatchEvent(new MouseEvent('mousemove', { clientX: x, clientY: y, bubbles: true }));
    canvas.dispatchEvent(new MouseEvent('click', { clientX: x, clientY: y, bubbles: true }));
    await new Promise((res) => setTimeout(res, 400));
  }
  const after = document.body.innerHTML.length;
  const tooltip = document.querySelector('[class*="tooltip"], [class*="popover"], [class*="popup"]');
  return { before, after, tooltip: tooltip ? String(tooltip.className) : null };
});
console.log('CANVAS INTERACT:', JSON.stringify(changed));
await browser.close();
