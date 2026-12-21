const fs = require('fs');
let c = fs.readFileSync('resources/assets/app.js', 'utf8');
const lines = c.split('\n');
const start = lines.findIndex((l) => l.startsWith('function initNetworkSphere'));
const end = lines.findIndex((l) => l.startsWith('function initSliders'));
if (start < 0 || end < 0 || end <= start) { console.error('bounds not found'); process.exit(1); }

const orb = `function initNetworkSphere() {
    const wrap = $('[data-network-sphere]');
    if (!wrap || !wrap.getContext) return;
    const canvas = wrap;
    const host = canvas.parentElement;
    const ctx = canvas.getContext('2d');
    const DPR = Math.min(2, window.devicePixelRatio || 1);
    let W = 0; let H = 0; let R = 0;

    /* point cloud: graphite base + sprinkled cyan/violet */
    const N = 1600; const pts = [];
    for (let i = 0; i < N; i++) {
        const y = 1 - (i / (N - 1)) * 2;
        const r = Math.sqrt(Math.max(0, 1 - y * y));
        const th = i * 2.39996323;
        const roll = (i * 2654435761 % 1000) / 1000;
        const tint = roll > .965 ? 'c' : (roll > .93 ? 'v' : 'b');
        pts.push({ x: Math.cos(th) * r, y, z: Math.sin(th) * r, t: tint });
    }

    /* data nodes from DOM chips (directions) */
    const chips = $$('.k-chip', host);
    const nodes = chips.map((chip) => {
        const lat = parseFloat(chip.dataset.lat || '49') * Math.PI / 180;
        const lon = parseFloat(chip.dataset.lon || '32') * Math.PI / 180;
        return {
            chip,
            x: Math.cos(lat) * Math.cos(lon),
            y: Math.sin(lat),
            z: Math.cos(lat) * Math.sin(lon),
        };
    });

    const resize = () => {
        const r = host.getBoundingClientRect();
        W = r.width; H = r.height;
        canvas.width = W * DPR; canvas.height = H * DPR;
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
        R = W * 0.415;
    };
    if ('ResizeObserver' in window) new ResizeObserver(resize).observe(host);
    window.addEventListener('resize', resize);
    resize();

    let yaw = -0.6; let pitch = 0.3;
    let velYaw = reducedMotion ? 0 : 0.0022;
    let tYaw = yaw; let tPitch = pitch;
    let mx = 0; let my = 0; let tmx = 0; let tmy = 0;
    let dragging = false; let dragId = null; let lastX = 0; let lastY = 0; let idleFrames = 0;
    let run = true; let t = 0;

    host.addEventListener('pointermove', (e) => {
        if (dragging) return;
        const r = canvas.getBoundingClientRect();
        tmx = ((e.clientX - r.left) / r.width - 0.5) * 0.3;
        tmy = ((e.clientY - r.top) / r.height - 0.5) * 0.2;
    });
    host.addEventListener('pointerdown', (e) => {
        if (e.target.closest('.k-chip')) return;
        dragging = true; dragId = e.pointerId; lastX = e.clientX; lastY = e.clientY; idleFrames = 0;
        host.setPointerCapture?.(dragId);
    });
    const endDrag = (e) => {
        if (!dragging || (e.pointerId !== undefined && e.pointerId !== dragId)) return;
        dragging = false; dragId = null;
    };
    host.addEventListener('pointermove', (e) => {
        if (!dragging) return;
        tYaw += (e.clientX - lastX) * 0.006;
        tPitch = Math.max(-1.1, Math.min(1.1, tPitch + (e.clientY - lastY) * 0.004));
        lastX = e.clientX; lastY = e.clientY; idleFrames = 0;
    });
    host.addEventListener('pointerup', endDrag);
    host.addEventListener('pointercancel', endDrag);
    host.addEventListener('lostpointercapture', endDrag);

    /* tap-to-pin popovers (mobile) */
    chips.forEach((chip) => chip.addEventListener('click', (e) => {
        if (chip.classList.contains('is-back')) return;
        const wasPinned = chip.classList.contains('is-pinned');
        chips.forEach((o) => o.classList.remove('is-pinned'));
        if (!wasPinned) { chip.classList.add('is-pinned'); e.preventDefault(); }
    }));
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.k-chip')) chips.forEach((o) => o.classList.remove('is-pinned'));
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') chips.forEach((o) => o.classList.remove('is-pinned'));
    });

    const io = new IntersectionObserver((entries) => {
        run = entries[0].isIntersecting;
        if (run) loop();
    }, { threshold: 0 });
    io.observe(canvas);

    function project(p, cy, sy, cx, sx) {
        const x1 = p.x * cy + p.z * sy;
        const z1 = -p.x * sy + p.z * cy;
        const y1 = p.y * cx - z1 * sx;
        const z1b = p.y * sx + z1 * cx;
        return { x: W / 2 + x1 * R, y: H / 2 - y1 * R * 0.98, z: z1b };
    }

    function loop() {
        if (!run) return;
        t += 1;
        idleFrames += 1;
        mx += (tmx - mx) * 0.06;
        my += (tmy - my) * 0.06;
        const autoVel = reducedMotion ? 0 : (dragging || idleFrames < 90 ? 0 : velYaw * Math.min(1, (idleFrames - 60) / 120));
        tYaw += autoVel;
        yaw += (tYaw - yaw) * 0.08;
        pitch += (tPitch - pitch) * 0.08;
        const cy = Math.cos(yaw + mx); const sy = Math.sin(yaw + mx);
        const cx = Math.cos(pitch + my); const sx = Math.sin(pitch + my);

        ctx.clearRect(0, 0, W, H);

        /* ambient indigo glow */
        const g = ctx.createRadialGradient(W / 2, H / 2, R * 0.4, W / 2, H / 2, R * 1.35);
        g.addColorStop(0, 'rgba(94,110,190,.20)');
        g.addColorStop(0.6, 'rgba(77,120,255,.07)');
        g.addColorStop(1, 'rgba(77,120,255,0)');
        ctx.fillStyle = g;
        ctx.beginPath(); ctx.arc(W / 2, H / 2, R * 1.35, 0, Math.PI * 2); ctx.fill();

        /* base sphere fill (graphite) */
        const core = ctx.createRadialGradient(W / 2 - R * 0.3, H / 2 - R * 0.35, R * 0.1, W / 2, H / 2, R);
        core.addColorStop(0, 'rgba(30,40,66,.9)');
        core.addColorStop(1, 'rgba(10,14,26,.9)');
        ctx.fillStyle = core;
        ctx.beginPath(); ctx.arc(W / 2, H / 2, R, 0, Math.PI * 2); ctx.fill();

        /* thin orbit rings: blue + violet */
        ctx.lineWidth = 1;
        ctx.strokeStyle = 'rgba(91,140,255,.14)';
        ctx.beginPath(); ctx.ellipse(W / 2, H / 2, R * 1.02, R * 1.02 * 0.36, -0.35, 0, Math.PI * 2); ctx.stroke();
        ctx.strokeStyle = 'rgba(124,108,255,.12)';
        ctx.beginPath(); ctx.ellipse(W / 2, H / 2, R * 1.14, R * 1.14 * 0.4, 0.5, 0, Math.PI * 2); ctx.stroke();

        /* point cloud */
        for (const p of pts) {
            const pr = project(p, cy, sy, cx, sx);
            const s = (pr.z + 2) / 3;
            const a = 0.10 + s * 0.55;
            ctx.fillStyle = p.t === 'c' ? 'rgba(77,227,232,' + (a + .15).toFixed(3) + ')'
                : p.t === 'v' ? 'rgba(124,108,255,' + (a + .12).toFixed(3) + ')'
                : 'rgba(126,154,214,' + a.toFixed(3) + ')';
            ctx.beginPath(); ctx.arc(pr.x, pr.y, 0.55 + s * 1.25, 0, Math.PI * 2); ctx.fill();
        }

        /* data nodes: pulse + projected DOM chips */
        for (let i = 0; i < nodes.length; i++) {
            const pr = project(nodes[i], cy, sy, cx, sx);
            const front = (pr.z + 1) / 2;
            const pulse = 0.5 + 0.5 * Math.sin(t * 0.03 + i * 1.7);
            const chip = nodes[i].chip;
            if (front > 0.18) {
                const dot = chip.querySelector('.dot');
                const col = dot ? getComputedStyle(dot).color : '#5b8cff';
                ctx.globalAlpha = 0.4 + front * 0.6;
                ctx.fillStyle = col; ctx.shadowColor = col; ctx.shadowBlur = 9 * front;
                ctx.beginPath(); ctx.arc(pr.x, pr.y, 2.6 + front * 1.8, 0, Math.PI * 2); ctx.fill();
                ctx.shadowBlur = 0;
                ctx.globalAlpha = (0.2 + pulse * 0.33) * front;
                ctx.strokeStyle = col; ctx.lineWidth = 1;
                ctx.beginPath(); ctx.arc(pr.x, pr.y, (5 + pulse * 5) + front * 3, 0, Math.PI * 2); ctx.stroke();
                ctx.globalAlpha = 1;
            }
            /* position chip at projected point; fade on back hemisphere */
            const cw = chip.offsetWidth || 120;
            const chh = chip.offsetHeight || 34;
            chip.style.transform = 'translate3d(' + (pr.x - cw / 2).toFixed(1) + 'px,' + (pr.y - chh - 16).toFixed(1) + 'px,0)';
            chip.classList.toggle('is-back', front < 0.3);
            chip.classList.add('is-projected');
        }
        requestAnimationFrame(loop);
    }
    loop();
}

`;

lines.splice(start, end - start, ...orb.split('\n'));
fs.writeFileSync('resources/assets/app.js', lines.join('\n'));
console.log('BrandOrb hero installed');
