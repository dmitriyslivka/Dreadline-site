import { chromium } from 'playwright';
import fs from 'node:fs';

const outDir = 'C:/KRAI MC Site/tools/audit-shots/chillbase';
fs.mkdirSync(outDir, { recursive: true });
const videoDir = 'C:/KRAI MC Site/tools/audit-shots/chillbase/video';
fs.mkdirSync(videoDir, { recursive: true });

const browser = await chromium.launch({ headless: true });

// ---------- 1. TECH INVENTORY (no video) ----------
{
  const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 } });
  const page = await ctx.newPage();
  await page.goto('https://chillbase.net/', { waitUntil: 'networkidle', timeout: 60000 }).catch(() => {});
  await page.waitForTimeout(3000);

  const inventory = await page.evaluate(() => {
    const scripts = [...document.querySelectorAll('script[src]')].map((s) => s.src);
    const styles = [...document.querySelectorAll('link[rel="stylesheet"]')].map((l) => l.href);
    const videos = [...document.querySelectorAll('video')].map((v) => ({
      src: v.currentSrc || v.src || [...v.querySelectorAll('source')].map((s) => s.src).join(','),
      muted: v.muted, loop: v.loop, autoplay: v.autoplay, playsInline: v.playsInline,
      w: v.videoWidth, h: v.videoHeight, duration: v.duration, stylePos: getComputedStyle(v).position,
    }));
    const canvases = [...document.querySelectorAll('canvas')].map((c) => ({ w: c.width, h: c.height, cls: c.className }));
    const iframes = [...document.querySelectorAll('iframe')].map((f) => f.src);
    const anims = [];
    for (const sheet of document.styleSheets) {
      let rules; try { rules = sheet.cssRules; } catch { continue; }
      for (const r of rules) {
        if (r.type === CSSRule.KEYFRAMES_RULE) anims.push(r.name);
      }
    }
    return {
      title: document.title,
      scripts, styles, videos, canvases, iframes,
      keyframes: [...new Set(anims)],
      libs: Object.keys(window).filter((k) => /gsap|three|lottie|lenis|locomotive|swiper|anime|barba|framer|ScrollTrigger|pixi|alpine/i.test(k)),
      bodyFonts: getComputedStyle(document.body).fontFamily,
      h1: document.querySelector('h1')?.innerText?.slice(0, 120),
      scrollH: document.body.scrollHeight,
    };
  });
  console.log('=== INVENTORY ===');
  console.log(JSON.stringify(inventory, null, 1));

  // download main JS bundles and grep for animation library signatures
  fs.mkdirSync(outDir + '/js', { recursive: true });
  let i = 0;
  for (const src of inventory.scripts.slice(0, 8)) {
    try {
      const res = await page.request.get(src);
      const buf = await res.body();
      if (buf.length < 8 * 1024 * 1024) {
        fs.writeFileSync(`${outDir}/js/bundle${i++}.js`, buf);
      }
    } catch {}
  }
  await ctx.close();
}

// ---------- 2. VIDEO: slow scroll-through with wheel ----------
async function record(viewport, name, wheelStep) {
  const ctx = await browser.newContext({
    viewport,
    recordVideo: { dir: videoDir, size: viewport },
  });
  const page = await ctx.newPage();
  await page.goto('https://chillbase.net/', { waitUntil: 'networkidle', timeout: 60000 }).catch(() => {});
  await page.waitForTimeout(4000); // hero idle animation
  const total = await page.evaluate(() => document.body.scrollHeight);
  for (let y = 0; y < total + viewport.height; y += wheelStep) {
    await page.mouse.wheel(0, wheelStep);
    await page.waitForTimeout(120);
  }
  await page.waitForTimeout(2500);
  await ctx.close(); // flush video
  console.log(`${name}: recorded, pageH=${total}`);
}

await record({ width: 1440, height: 900 }, 'desktop', 320);
await record({ width: 390, height: 844 }, 'mobile', 260);
await browser.close();
