// Legacy reference; not a supported remaster command. See tools/LEGACY-QA.md.
import { chromium } from 'playwright';
import fs from 'node:fs';

const baseUrl = 'http://127.0.0.1:8080';
const outDir = process.env.DARK_AUDIT_DIR || 'tools/audit-shots/dark-qa';
fs.mkdirSync(outDir, { recursive: true });

const routes = [
    ['home', '/'],
    ['partners', '/partners'],
    ['opportunities', '/opportunities'],
    ['opportunities-franchise', '/opportunities/franchise'],
    ['opportunities-sponsorship', '/opportunities/sponsorship'],
    ['opportunities-careers', '/opportunities/careers'],
    ['servers', '/servers'],
    ['server', '/servers/minecraft-anarchy-plus'],
    ['monitoring', '/monitoring'],
    ['store', '/store'],
    ['cart', '/cart'],
    ['checkout', '/checkout'],
    ['news', '/news'],
    ['rules', '/rules'],
    ['wiki', '/wiki'],
    ['login', '/login'],
    ['support', '/support'],
    ['privacy', '/privacy'],
    ['mode-anarchy', '/modes/minecraft-anarchy-plus'],
    ['mode-survival', '/modes/minecraft-survival-plus'],
    ['project-rust', '/projects/rust-future'],
    ['seo-landing', '/minecraft-servers-ukraine'],
];

const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const page = await context.newPage();

const collect = () => {
    const parseRgb = (s) => {
        const m = (s || '').match(/rgba?\(([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)(?:[,\s\/]+([\d.]+))?\)/);
        return m ? { r: +m[1], g: +m[2], b: +m[3], a: m[4] === undefined ? 1 : +m[4] } : null;
    };
    const lum = (r, g, b) => {
        const f = (c) => { c /= 255; return c <= .03928 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; };
        return .2126 * f(r) + .7152 * f(g) + .0722 * f(b);
    };
    const contrast = (fg, bg) => {
        const l1 = lum(fg[0], fg[1], fg[2]); const l2 = lum(bg[0], bg[1], bg[2]);
        return (Math.max(l1, l2) + .05) / (Math.min(l1, l2) + .05);
    };
    const out = [];
    for (const el of document.querySelectorAll('body *')) {
        if (out.length > 60) break;
        const cs = getComputedStyle(el);
        if (cs.display === 'none' || cs.visibility === 'hidden' || +cs.opacity === 0 || cs.fontSize === '0px') continue;
        const hasText = [...el.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim().length > 1);
        if (!hasText) continue;
        let node = el; let bg = null;
        while (node && node !== document.documentElement) {
            const p = parseRgb(getComputedStyle(node).backgroundColor);
            if (p && p.a > 0.85) { bg = [p.r, p.g, p.b]; break; }
            node = node.parentElement;
        }
        if (!bg) bg = [10, 17, 32];
        const fg = parseRgb(cs.color);
        if (!fg) continue;
        let eff = [fg.r, fg.g, fg.b];
        if (fg.a < 1) eff = [0, 1, 2].map((i) => Math.round(fg[i] * fg.a + bg[i] * (1 - fg.a)));
        const c = contrast(eff, bg);
        if (c < 3.0) {
            out.push({ sel: el.tagName.toLowerCase() + (typeof el.className === 'string' && el.className ? '.' + el.className.split(' ')[0] : ''), text: el.textContent.trim().slice(0, 22), fg: cs.color, bg: 'rgb(' + bg.join(',') + ')', c: +c.toFixed(2) });
        }
    }
    return out;
};

const report = {};
for (const [name, route] of routes) {
    const errors = [];
    page.removeAllListeners('pageerror');
    page.removeAllListeners('console');
    page.on('pageerror', (e) => errors.push('pageerror: ' + e.message.slice(0, 90)));
    page.on('console', (m) => { if (m.type() === 'error' && !m.text().includes('404')) errors.push('console: ' + m.text().slice(0, 90)); });
    const resp = await page.goto(baseUrl + route, { waitUntil: 'load', timeout: 30000 }).catch(() => null);
    await page.waitForTimeout(800);
    const issues = await page.evaluate(collect);
    const selStyle = await page.evaluate(() => {
        const s = getComputedStyle(document.body, '::selection');
        return { bg: s.backgroundColor, color: s.color };
    });
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 1);
    // find overflowing element if any
    let overflowEl = null;
    if (overflow) {
        overflowEl = await page.evaluate(() => {
            const vw = document.documentElement.clientWidth;
            const bad = [];
            document.querySelectorAll('body *').forEach((el) => {
                const r = el.getBoundingClientRect();
                if (r.right > vw + 2 || r.left < -2) bad.push(el.tagName.toLowerCase() + '.' + String(el.className).split(' ')[0] + ' R' + Math.round(r.right));
            });
            return bad.slice(0, 6);
        });
    }
    report[name] = { status: resp ? resp.status() : 0, overflow, overflowEl, errors, selStyle, count: issues.length, top: issues.slice(0, 10) };
    await page.screenshot({ path: `${outDir}/${name}.png`, fullPage: false });
}

await browser.close();

let total = 0;
for (const [name, r] of Object.entries(report)) {
    total += r.count;
    console.log(`\n=== ${name} (HTTP ${r.status}, issues: ${r.count}, overflow: ${r.overflow}${r.overflowEl ? ' ' + JSON.stringify(r.overflowEl) : ''}) ===`);
    if (r.errors.length) console.log('  ERRORS:', r.errors.slice(0, 2).join(' | '));
    if (r.selStyle.bg !== 'rgba(0, 0, 0, 0)') console.log('  ::selection', JSON.stringify(r.selStyle));
    for (const i of r.top) console.log(`  ${i.c}:1  ${i.sel}  "${i.text}"  fg=${i.fg} on ${i.bg}`);
}
console.log(`\nTOTAL low-contrast spots: ${total}`);
