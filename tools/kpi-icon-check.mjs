import { chromium } from 'playwright';
import sharp from 'sharp';

const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 4 });
const page = await ctx.newPage();
await page.goto('http://127.0.0.1:8080/monitoring', { waitUntil: 'load' });
await page.waitForTimeout(2000);

const chips = page.locator('.kpi-icon');
const count = await chips.count();
console.log('KPI chips found:', count);

let allOk = true;
for (let i = 0; i < count; i++) {
    const file = `tools/audit-shots/kpi-chip-${i + 1}.png`;
    await chips.nth(i).screenshot({ path: file });
    const { data, info } = await sharp(file).raw().toBuffer({ resolveWithObject: true });
    const w = info.width, h = info.height, ch = info.channels;
    // glyph pixels: bright light-blue strokes on dark chip bg
    let minX = w, maxX = 0, minY = h, maxY = 0;
    for (let y = 0; y < h; y++) {
        for (let x = 0; x < w; x++) {
            const idx = (y * w + x) * ch;
            const r = data[idx], g = data[idx + 1], b = data[idx + 2];
            if (r + g + b > 420 && b > 120) {
                if (x < minX) minX = x; if (x > maxX) maxX = x;
                if (y < minY) minY = y; if (y > maxY) maxY = y;
            }
        }
    }
    const marginL = minX, marginR = w - 1 - maxX, marginT = minY, marginB = h - 1 - maxY;
    const css = (v) => (v / 4).toFixed(1);
    const minMargin = Math.min(marginL, marginR, marginT, marginB);
    const inside = minX >= 0 && minMargin > 12; // ≥3 css px from any edge incl. border+radius zone
    const uniform = Math.abs(marginL - marginR) <= 10 && Math.abs(marginT - marginB) <= 10; // centered within ~2.5 css px
    const ok = inside && uniform;
    if (!ok) allOk = false;
    console.log(`icon ${i + 1}: glyph ${css(maxX - minX)}x${css(maxY - minY)}css in ${css(w)}px chip | margins L${css(marginL)} R${css(marginR)} T${css(marginT)} B${css(marginB)} | inside:${inside} centered:${uniform} => ${ok ? 'OK' : 'FAIL'}`);
}
await browser.close();
console.log(allOk ? 'ALL 4 ICONS CONTAINED' : 'FAILURES PRESENT');
process.exit(allOk ? 0 : 1);
