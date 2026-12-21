import { readFileSync, writeFileSync } from 'node:fs';

// Conservative class-coverage purge for app.css.
// A rule is dropped only when EVERY class token in EVERY selector of the rule
// is unused AND no token matches the dynamic/unknown prefixes (safelists).
// @media blocks are recursed; rules declaring custom properties, :root,
// @keyframes referenced by kept CSS, @font-face and element/attribute-only
// selectors are always kept. Run: node tools/css-purge.mjs [--write]

const cssPath = 'public/assets/css/app.css';
const usedPath = 'storage/used-classes.txt';
const write = process.argv.includes('--write');

const used = new Set(readFileSync(usedPath, 'utf8').split('\n').map((l) => l.trim()).filter(Boolean));

// Tokens that appear dynamically (JS state, per-entity classes, admin pages
// also load app.min.css, future content classes) — never considered dead.
const DYNAMIC_PREFIXES = ['is-', 'has-', 'js-', 'status-', 'doc-', 'admin-', 'mode-', 'chart-', 'u-', 'zone-', 'promo-', 'cart-', 'profile-', 'support-', 'ticket-', 'auth-', 'seo-', 'server-', 'news-', 'store-', 'event-', 'faq-', 'partners-', 'opportunity-', 'season-', 'anarchy-', 'survival-', 'krai-', 'smp-', 'stalker-', 'franchise-', 'sponsorship-', 'careers-'];
const ALWAYS_KEEP_SELECTORS = [/^:root/, /^html/, /^body/, /^\*/, /^::/, /^@/];

function classNameTokens(selector) {
    return selector.match(/\.([a-zA-Z0-9_-]+)/g)?.map((t) => t.slice(1)) ?? [];
}

function tokenAlive(token) {
    if (used.has(token)) return true;
    return DYNAMIC_PREFIXES.some((p) => token.startsWith(p));
}

function selectorAlive(selector) {
    const s = selector.trim();
    if (s === '' || ALWAYS_KEEP_SELECTORS.some((re) => re.test(s))) return true;
    if (!s.includes('.')) return true; // element/attribute/pseudo-only selector
    const tokens = classNameTokens(s);
    if (tokens.length === 0) return true;
    // Attribute selectors on unknown inputs, e.g. [type=...] with a class are
    // covered by tokens; selectors like input:checked without classes stay.
    return tokens.some(tokenAlive);
}

function ruleAlive(selectorList) {
    // alive if ANY selector in the list is alive
    return selectorList.split(',').some(selectorAlive);
}

function bodyHasCustomProps(body) {
    return /--[\w-]+\s*:/.test(body);
}

// Split a chunk into rules at brace level 0 (comments preserved with rules).
function parseRules(chunk) {
    const rules = [];
    let depth = 0;
    let current = '';
    for (let i = 0; i < chunk.length; i++) {
        const ch = chunk[i];
        current += ch;
        if (ch === '{') depth++;
        else if (ch === '}') {
            depth--;
            if (depth === 0) {
                rules.push(current);
                current = '';
            }
        }
    }
    if (current.trim() !== '') rules.push(current); // trailing junk: keep
    return rules;
}

function splitSelectorAndBody(rule) {
    const index = rule.indexOf('{');
    if (index === -1) return null;
    return { selector: rule.slice(0, index).trim(), body: rule.slice(index + 1, rule.lastIndexOf('}')) };
}

function isAtBlock(rule) {
    return rule.trim().startsWith('@');
}

function processRules(rules, atContext = '') {
    let kept = 0;
    let dropped = 0;
    let out = '';
    for (const rule of rules) {
        const parsed = splitSelectorAndBody(rule);
        if (parsed === null) {
            out += rule; // stray text, keep
            continue;
        }
        const { selector, body } = parsed;

        if (selector.startsWith('@keyframes') || selector.startsWith('@font-face') || selector.startsWith('@supports') || selector.startsWith('@-webkit')) {
            out += rule;
            kept++;
            continue;
        }
        if (selector.startsWith('@media')) {
            const inner = processRules(parseRules(body), selector);
            out += selector + '{' + inner.css + '}';
            kept++;
            continue;
        }
        if (selector.startsWith('@')) {
            out += rule; // unknown at-rules: keep
            kept++;
            continue;
        }
        const alive = ruleAlive(selector) || bodyHasCustomProps(body) || atContext !== '';
        if (alive) {
            out += rule;
            kept++;
        } else {
            dropped++;
        }
    }
    return { css: out, kept, dropped };
}

const source = readFileSync(cssPath, 'utf8');
// Preserve comment blocks attached before rules: our parse keeps them inside
// the preceding text? Comments outside rules get attached to the next chunk —
// simpler: strip nothing, comments travel with the rule text that follows
// them because they sit between rules. To keep it safe, treat a comment
// directly preceding a rule as part of that rule by re-attaching below.
const header = source.slice(0, source.indexOf('\n') <= 0 ? 0 : source.indexOf('\n') + 1);
const rules = parseRules(source);

// Re-attach leading comments to the following rule so they die together.
const attached = [];
let pendingComment = '';
for (const rule of rules) {
    const trimmed = rule.trimStart();
    if (trimmed.startsWith('/*')) {
        pendingComment += rule;
        continue;
    }
    attached.push(pendingComment + rule);
    pendingComment = '';
}
if (pendingComment !== '') attached.push(pendingComment);

const result = processRules(attached);
const output = result.css;
const originalKb = Math.round(Buffer.byteLength(source) / 1024);
const newKb = Math.round(Buffer.byteLength(output) / 1024);

console.log(`original: ${originalKb}KB, purged: ${newKb}KB, saved: ${originalKb - newKb}KB (${Math.round(100 - (newKb / originalKb) * 100)}%)`);
console.log(`rules kept: ${result.kept}, dropped: ${result.dropped}`);

if (write) {
    writeFileSync(cssPath + '.bak', source);
    writeFileSync(cssPath, output);
    console.log('written app.css (backup at app.css.bak)');
}
