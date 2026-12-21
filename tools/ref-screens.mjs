import { chromium } from 'playwright';
import fs from 'node:fs';
const outDir = 'C:/KRAI MC Site/tools/audit-shots';
fs.mkdirSync(outDir, { recursive: true });
const browser = await chromium.launch({ headless: true });
for (const [name, viewport] of [['ref-desktop', { width: 1440, height: 900 }], ['ref-mobile', { width: 390, height: 844 }]]) {
  const ctx = await browser.newContext({ viewport, deviceScaleFactor: 1 });
  const page = await ctx.newPage();
  try {
    await page.goto('https://chillbase.net/', { waitUntil: 'networkidle', timeout: 60000 });
  } catch (e) {
    await page.goto('https://chillbase.net/', { waitUntil: 'load', timeout: 60000 }).catch(() => {});
  }
  await page.waitForTimeout(2500);
  await page.screenshot({ path: `${outDir}/${name}.png`, fullPage: true });
  console.log(name, 'done, title:', await page.title());
  await ctx.close();
}
await browser.close();
