import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';

// Build-asset budgets only. No browser, HTTP server, network or Playwright needed.
// Gzip size is local compression, not a page-weight or Core Web Vitals measurement.
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const chunkDirectory = path.join(root, 'public/assets/js/remaster-chunks');
const chunks = fs.existsSync(chunkDirectory)
    ? fs.readdirSync(chunkDirectory).filter((name) => name.endsWith('.js')).sort().map((name) => `public/assets/js/remaster-chunks/${name}`)
    : [];
if (chunks.length === 0) throw new Error('Missing lazy globe chunks. Run npm run build first.');
const budgets = [
    { name: 'Remaster CSS', files: ['public/assets/css/remaster.min.css'], limitKiB: 24 },
    { name: 'Home shell and Atlas styles combined', files: ['public/assets/css/atlas-shell.min.css', 'public/assets/css/atlas.min.css'], limitKiB: 16 },
    { name: 'Atlas interior page styles', files: ['public/assets/css/atlas-pages.min.css'], limitKiB: 15 },
    { name: 'Atlas careers styles', files: ['public/assets/css/atlas-careers.min.css'], limitKiB: 8 },
    { name: 'Main public JavaScript', files: ['public/assets/js/remaster.js'], limitKiB: 8 },
    { name: 'Optional public JavaScript (globe and seasonal effects)', files: chunks, limitKiB: 30 },
];
const results = budgets.map(({ name, files, limitKiB }) => {
    const assets = files.map((relative) => {
        const target = path.join(root, relative);
        if (!fs.existsSync(target)) throw new Error(`Missing ${relative}. Run npm run build first.`);
        const bytes = fs.readFileSync(target);
        return { file: relative, rawBytes: bytes.length, gzipBytes: gzipSync(bytes, { level: 9 }).length };
    });
    const gzipBytes = assets.reduce((sum, asset) => sum + asset.gzipBytes, 0);
    return { name, gzipBytes, gzipKiB: Number((gzipBytes / 1024).toFixed(2)), limitKiB, passed: gzipBytes <= limitKiB * 1024, assets };
});
const passed = results.every((result) => result.passed);
console.log(JSON.stringify({
    result: passed ? 'PASS' : 'FAIL',
    scope: 'Build-asset gzip budgets; excludes HTML, images, fonts, server/network behavior and Core Web Vitals.',
    compression: 'gzip level 9; separate compressed files are summed for lazy chunks', budgets: results,
}, null, 2));
if (!passed) process.exitCode = 1;
