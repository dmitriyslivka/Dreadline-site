import { chromium } from 'playwright';
import fs from 'node:fs';

const baseUrl = 'http://127.0.0.1:8080';
const outDir = 'C:/KRAI MC Site/tools/audit-shots';
fs.mkdirSync(outDir, { recursive: true });

const routes = [
  ['home', '/'],
  ['servers', '/servers'],
  ['server-anarchy', '/servers/minecraft-anarchy-plus'],
  ['monitoring', '/monitoring'],
  ['store', '/store'],
  ['news', '/news'],
  ['rules', '/rules'],
  ['wiki', '/wiki'],
  ['roadmap', '/roadmap'],
  ['login', '/login'],
  ['support', '/support'],
  ['mode-anarchy-plus', '/modes/minecraft-anarchy-plus'],
];

const browser = await chromium.launch({ headless: true });

async function shoot(viewport, suffix) {
  const context = await browser.newContext({ viewport, deviceScaleFactor: 1 });
  const page = await context.newPage();
  const report = [];
  page.on('response', (r) => {
    try {
      const url = new URL(r.url());
      if (url.hostname !== '127.0.0.1') return;
      const headers = r.headers();
      report.push({ path: url.pathname, status: r.status(), type: headers['content-type'] || '', size: Number(headers['content-length'] || 0) });
    } catch {}
  });
  for (const [name, route] of routes) {
    report.length = 0;
    const started = Date.now();
    const resp = await page.goto(baseUrl + route, { waitUntil: 'load', timeout: 30000 }).catch((e) => null);
    const loadMs = Date.now() - started;
    await page.waitForTimeout(700);
    const status = resp ? resp.status() : 'ERR';
    await page.screenshot({ path: `${outDir}/${name}-${suffix}.png`, fullPage: true });
    const bytes = report.reduce((s, r) => s + r.size, 0);
    const big = [...report].sort((a, b) => b.size - a.size).slice(0, 6).map((r) => `${r.path} ${(r.size / 1024).toFixed(0)}KB`).join(' | ');
    const count = report.length;
    console.log(`${name}-${suffix}: HTTP ${status} load=${loadMs}ms reqs=${count} total=${(bytes / 1024).toFixed(0)}KB big=[${big}]`);
  }
  await context.close();
}

await shoot({ width: 1440, height: 900 }, 'desktop');
await shoot({ width: 390, height: 844 }, 'mobile');
await browser.close();
