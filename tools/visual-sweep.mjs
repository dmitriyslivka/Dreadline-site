import { chromium } from 'playwright';
import fs from 'node:fs';

const baseUrl = 'http://127.0.0.1:8080';
const out = 'tools/audit-shots/sweep2';
fs.mkdirSync(out, { recursive: true });

const routes = [
    ['home', '/'],
    ['servers', '/servers'],
    ['server', '/servers/minecraft-anarchy-plus'],
    ['monitoring', '/monitoring'],
    ['store', '/store'],
    ['cart', '/cart'],
    ['news', '/news'],
    ['rules', '/rules'],
    ['wiki', '/wiki'],
    ['login', '/login'],
    ['mode', '/modes/minecraft-anarchy-plus'],
    ['checkout', '/checkout'],
    ['support', '/support'],
];

const browser = await chromium.launch({ headless: true });
for (const [viewport, suffix] of [[{ width: 1440, height: 900 }, 'd'], [{ width: 390, height: 844 }, 'm']]) {
    const ctx = await browser.newContext({ viewport });
    const page = await ctx.newPage();
    for (const [name, route] of routes) {
        const errs = [];
        page.removeAllListeners('pageerror');
        page.on('pageerror', (e) => errs.push(e.message.slice(0, 80)));
        await page.goto(baseUrl + route, { waitUntil: 'load', timeout: 30000 }).catch(() => {});
        await page.waitForTimeout(1600);
        await page.evaluate(() => window.scrollTo(0, document.body.scrollHeight)); // trigger reveals
        await page.waitForTimeout(700);
        await page.evaluate(() => window.scrollTo(0, 0));
        await page.waitForTimeout(900);
        await page.screenshot({ path: `${out}/${name}-${suffix}.png`, fullPage: true });
        if (errs.length) console.log(`ERR ${name}-${suffix}:`, errs[0]);
    }
    await ctx.close();
    console.log(`${suffix} shots done`);
}
await browser.close();
