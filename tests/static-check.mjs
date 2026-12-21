import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { spawnSync } from 'node:child_process';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const ignoredDirectories = new Set(['.git', '.claude', '.codex', '.cursor', 'node_modules', 'storage']);
const walk = (directory) => fs.readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
    if (entry.isDirectory() && ignoredDirectories.has(entry.name)) return [];
    const target = path.join(directory, entry.name);
    return entry.isDirectory() ? walk(target) : [target];
});
const files = walk(root);
const required = [
    'public/index.php', 'public/.htaccess', 'app/bootstrap.php', 'app/routes.php',
    'app/Core/RemasterContent.php', 'config/remaster-content.php', 'database/schema.sql', '.env.example',
    'resources/assets/remaster.js', 'resources/assets/remaster-sphere.js', 'resources/assets/remaster-season.js', 'resources/assets/globe-land.js',
    'app/Core/SeasonalTheme.php', 'config/seasonal.php',
    'public/assets/css/remaster.css', 'public/assets/css/remaster-content.css', 'public/assets/css/remaster-pages.css', 'public/assets/css/remaster-season.css',
    'public/assets/css/remaster.min.css', 'public/assets/js/remaster.js',
    'public/assets/css/atlas.min.css', 'public/assets/css/atlas-pages.min.css', 'public/assets/css/atlas-careers.min.css',
    'public/assets/img/atlas/valley-mobile.avif', 'public/assets/img/atlas/valley-1440.avif',
    ...['bronze', 'silver', 'gold', 'diamond'].map(tier => 'public/assets/img/atlas/partner-' + tier + '.webp'),
    'public/assets/img/krai/hero-space-v2.webp', 'public/assets/img/krai/modes/home-picker/anarchy-plus.webp',
    // Admin still uses these bundles; the public remaster does not replace them.
    'public/assets/css/app.min.css', 'public/assets/css/admin.min.css', 'public/assets/js/admin.js', 'public/assets/js/app.js',
];
for (const relative of required) {
    if (!fs.existsSync(path.join(root, relative))) throw new Error(`Missing ${relative}. Run npm run build for public bundles.`);
}
const chunkDirectory = path.join(root, 'public/assets/js/remaster-chunks');
const chunks = fs.existsSync(chunkDirectory) ? fs.readdirSync(chunkDirectory).filter((name) => name.endsWith('.js')) : [];
if (chunks.length === 0) throw new Error('Missing lazy globe chunk. Run npm run build.');

// Source checks complement the real PHP parser; they are not a security audit.
const phpFiles = files.filter((file) => file.endsWith('.php')).sort();
const phpCommand = process.env.PHP_BIN || 'php';
for (const file of phpFiles) {
    const relative = path.relative(root, file);
    const source = fs.readFileSync(file, 'utf8');
    if (!source.includes('<?php') && !source.includes('<?=')) throw new Error(`Missing PHP tag: ${relative}`);
    const result = spawnSync(phpCommand, ['-l', file], { cwd: root, encoding: 'utf8', windowsHide: true, timeout: 20000 });
    if (result.error) throw new Error(`Cannot lint ${relative}: ${result.error.message}. PHP must be on PATH, or set PHP_BIN.`);
    if (result.status !== 0) throw new Error(`PHP lint failed: ${relative}\n${result.stdout || ''}${result.stderr || ''}`);
}

const routeDirectory = path.join(root, 'app/routes');
const routeFiles = fs.readdirSync(routeDirectory).filter((name) => name.endsWith('.php')).map((name) => path.join(routeDirectory, name));
routeFiles.push(path.join(root, 'app/routes.php'));
const routes = routeFiles.map((file) => fs.readFileSync(file, 'utf8')).join('\n');
for (const route of ['/', '/servers', '/monitoring', '/news', '/rules', '/wiki', '/roadmap', '/store', '/support', '/profile', '/admin', '/api/status', '/sitemap.xml', '/careers', '/careers/apply', '/partners/application']) {
    if (!routes.includes(`'${route}'`) && !routes.includes(`"${route}"`)) throw new Error(`Missing route ${route}`);
}
const mobileBreakpoints = {};
for (const relative of ['public/assets/css/remaster.css', 'public/assets/css/remaster-pages.css']) {
    const css = fs.readFileSync(path.join(root, relative), 'utf8');
    const widths = [...css.matchAll(/@media\s*\([^)]*max-width\s*:\s*(\d+)px\s*\)/gi)].map((match) => Number(match[1]));
    const mobileWidths = [...new Set(widths.filter((width) => width >= 320 && width <= 768))];
    if (mobileWidths.length === 0) throw new Error(`Mobile breakpoint missing: ${relative}`);
    mobileBreakpoints[path.basename(relative)] = mobileWidths;
}
const envExample = fs.readFileSync(path.join(root, '.env.example'), 'utf8');
for (const key of ['DISCORD_CLIENT_SECRET', 'DB_PASSWORD']) {
    const line = envExample.split(/\r?\n/).find((item) => item.startsWith(`${key}=`));
    const value = line?.slice(key.length + 1).trim() ?? '';
    if (value !== '' && value !== 'change_me') throw new Error(`Use an empty or placeholder ${key} in .env.example`);
}
console.log(JSON.stringify({
    result: 'PASS', phpLinted: phpFiles.length, requiredAssetsChecked: required.length, lazyChunks: chunks.length,
    mobileBreakpoints, skippedDirectories: [...ignoredDirectories],
    scope: 'Local source, PHP syntax, route and build-asset presence checks; no browser or live-service assertions.',
}, null, 2));
