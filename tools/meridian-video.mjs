import { chromium } from 'playwright';
import fs from 'node:fs';

const outDir = 'C:/KRAI MC Site/tools/audit-shots/meridian';
fs.mkdirSync(outDir, { recursive: true });
const videoDir = outDir + '/video';
fs.mkdirSync(videoDir, { recursive: true });

const browser = await chromium.launch({ headless: true });

// ---------- 1. TECH + TOKEN INVENTORY ----------
{
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await ctx.newPage();
  await page.goto('https://trymeridian.com/', { waitUntil: 'networkidle', timeout: 60000 }).catch(() => {});
  await page.waitForTimeout(4000);

  const inventory = await page.evaluate(() => {
    const scripts = [...document.querySelectorAll('script[src]')].map((s) => s.src);
    const canvases = [...document.querySelectorAll('canvas')].map((c) => ({ w: c.width, h: c.height, cls: String(c.className), gl: !!c.getContext('webgl2') || !!c.getContext('webgl') }));
    const videos = [...document.querySelectorAll('video')].length;
    const images = [...document.querySelectorAll('img')].length;
    const anims = [];
    for (const sheet of document.styleSheets) {
      let rules; try { rules = sheet.cssRules; } catch { continue; }
      for (const r of rules) if (r.type === CSSRule.KEYFRAMES_RULE) anims.push(r.name);
    }
    const body = getComputedStyle(document.body);
    const h1 = document.querySelector('h1');
    const btn = document.querySelector('a[href*="discord"], a[class*="button"], button');
    const card = document.querySelector('[class*="card"], [class*="Card"]');
    return {
      title: document.title,
      scripts: scripts.length ? scripts.slice(0, 12) : [],
      canvases, videos, images,
      keyframes: [...new Set(anims)].slice(0, 30),
      libs: Object.keys(window).filter((k) => /gsap|three|lottie|lenis|locomotive|swiper|anime|barba|framer|ScrollTrigger|pixi|spline|react/i.test(k)),
      bodyBg: body.backgroundColor, bodyColor: body.color, bodyFont: body.fontFamily, bodySize: body.fontSize,
      h1: h1 ? { font: getComputedStyle(h1).fontFamily, size: getComputedStyle(h1).fontSize, weight: getComputedStyle(h1).fontWeight, ls: getComputedStyle(h1).letterSpacing, tt: getComputedStyle(h1).textTransform, text: h1.innerText.slice(0, 100) } : null,
      btn: btn ? { cls: String(btn.className).slice(0, 80), bg: getComputedStyle(btn).backgroundColor, radius: getComputedStyle(btn).borderRadius, pad: getComputedStyle(btn).padding, color: getComputedStyle(btn).color, border: getComputedStyle(btn).border, shadow: getComputedStyle(btn).boxShadow.slice(0, 80) } : null,
      card: card ? { cls: String(card.className).slice(0, 60), bg: getComputedStyle(card).backgroundColor, radius: getComputedStyle(card).borderRadius, border: getComputedStyle(card).border, shadow: getComputedStyle(card).boxShadow.slice(0, 90), blur: getComputedStyle(card).backdropFilter } : null,
      scrollH: document.body.scrollHeight,
      sections: [...document.querySelectorAll('section, [class*="section"]')].slice(0, 25).map((s) => String(s.className).slice(0, 60)),
    };
  });
  console.log(JSON.stringify(inventory, null, 1));

  // interactive dots probe
  const dots = await page.evaluate(() => {
    const sels = ['[class*="dot"]', '[class*="pin"]', '[class*="marker"]', '[class*="node"]', '[class*="point"]'];
    const found = [];
    for (const s of sels) for (const el of document.querySelectorAll(s)) found.push({ sel: s, cls: String(el.className).slice(0, 70), tag: el.tagName, clickable: !!el.closest('a,button,[role="button"],[onclick]') });
    return found.slice(0, 20);
  });
  console.log('DOTS:', JSON.stringify(dots, null, 1));
  await ctx.close();
}

// ---------- 2. VIDEO scroll-through ----------
async function record(viewport, name, wheelStep) {
  const ctx = await browser.newContext({ viewport, recordVideo: { dir: videoDir, size: viewport } });
  const page = await ctx.newPage();
  await page.goto('https://trymeridian.com/', { waitUntil: 'networkidle', timeout: 60000 }).catch(() => {});
  await page.waitForTimeout(5000); // hero globe idle
  await page.mouse.move(viewport.width / 2, viewport.height / 2);
  await page.waitForTimeout(1500);
  const total = await page.evaluate(() => document.body.scrollHeight);
  for (let y = 0; y < total + viewport.height; y += wheelStep) {
    await page.mouse.wheel(0, wheelStep);
    await page.waitForTimeout(150);
  }
  await page.waitForTimeout(2500);
  await ctx.close();
  console.log(`${name}: recorded, pageH=${total}`);
}

await record({ width: 1440, height: 900 }, 'desktop', 300);
await record({ width: 390, height: 844 }, 'mobile', 240);
await browser.close();
