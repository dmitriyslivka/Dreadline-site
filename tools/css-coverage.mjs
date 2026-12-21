import { chromium } from 'playwright';

const baseUrl = process.env.WEIGHT_BASE_URL || 'http://127.0.0.1:8096';

// All public routes (php built-in server) — collects every class actually
// rendered, plus classes JS adds at runtime, so a purge can safelist them.
const routes = ['/', '/servers', '/servers/minecraft-anarchy-plus', '/servers/gmod-krai-city', '/servers/dayz-krai-zone', '/projects/minecraft-future', '/projects/rust-future', '/monitoring', '/store', '/store/products/x', '/news', '/partners', '/opportunities', '/opportunities/franchise', '/opportunities/sponsorship', '/opportunities/careers', '/modes/minecraft-anarchy-plus', '/modes/minecraft-survival-plus', '/modes/gmod-darkrp', '/rules', '/wiki', '/privacy', '/terms', '/cookies', '/login', '/register', '/support', '/minecraft-servers-ukraine', '/garrys-mod-server-ukraine', '/dayz-stalker-rp-ukraine', '/404-test', '/cart', '/checkout', '/profile'];

const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await context.newPage();

const used = new Set();
for (const route of routes) {
    await page.goto(baseUrl + route, { waitUntil: 'load', timeout: 20000 }).catch(() => null);
    const classes = await page.evaluate(() => {
        const set = new Set();
        for (const el of document.querySelectorAll('[class]')) {
            for (const c of el.className.split(/\s+/)) if (c) set.add(c);
        }
        return [...set];
    }).catch(() => []);
    classes.forEach((c) => used.add(c));
}
// EN locale pages
for (const route of ['/en', '/en/servers', '/en/news', '/en/partners']) {
    await page.goto(baseUrl + route, { waitUntil: 'load', timeout: 20000 }).catch(() => null);
    const classes = await page.evaluate(() => {
        const set = new Set();
        for (const el of document.querySelectorAll('[class]')) for (const c of el.className.split(/\s+/)) if (c) set.add(c);
        return [...set];
    }).catch(() => []);
    classes.forEach((c) => used.add(c));
}
await browser.close();
console.log([...used].sort().join('\n'));
