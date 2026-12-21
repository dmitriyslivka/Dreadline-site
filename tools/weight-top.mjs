import { chromium } from 'playwright';

const baseUrl = process.env.WEIGHT_BASE_URL || 'http://127.0.0.1:8096';
const routes = ['/', '/news', '/partners', '/servers', '/opportunities/franchise'];
const browser = await chromium.launch({ headless: true });

for (const viewport of [{ width: 390, height: 844 }, { width: 1440, height: 900 }]) {
    const label = viewport.width < 400 ? 'mobile' : 'desktop';
    const context = await browser.newContext({ viewport, deviceScaleFactor: 1 });
    const page = await context.newPage();
    for (const route of routes) {
        const sizes = new Map();
        page.on('response', (response) => {
            try {
                const url = new URL(response.url());
                if (url.hostname !== new URL(baseUrl).hostname) return;
                const size = Number(response.headers()['content-length'] || 0);
                if (size > 0) sizes.set(url.pathname, size);
            } catch { /* ignore */ }
        });
        await page.goto(baseUrl + route, { waitUntil: 'load', timeout: 30000 }).catch(() => null);
        await page.waitForTimeout(300);
        const top = [...sizes.entries()].sort((a, b) => b[1] - a[1]).slice(0, 6);
        console.log(`${route} ${label}: top=${top.map(([p, s]) => `${p} ${Math.round(s / 1024)}KB`).join(' | ')}`);
        page.removeAllListeners('response');
    }
    await context.close();
}
await browser.close();
