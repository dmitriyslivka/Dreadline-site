// Natural Earth 1:110m land, public domain:
// https://github.com/nvkelso/natural-earth-vector/tree/master/geojson
// Regenerate the small runtime dataset with: node tools/build-globe-land.mjs
import { readFileSync, writeFileSync } from 'node:fs';

const input = JSON.parse(readFileSync(new URL('../resources/data/ne_110m_land.geojson', import.meta.url), 'utf8'));
const tolerance = 0.27;
const squareTolerance = tolerance * tolerance;

function distanceSquared(point, start, end) {
    const dx = end[0] - start[0];
    const dy = end[1] - start[1];
    const length = dx * dx + dy * dy;
    if (length === 0) return (point[0] - start[0]) ** 2 + (point[1] - start[1]) ** 2;
    const t = Math.max(0, Math.min(1, ((point[0] - start[0]) * dx + (point[1] - start[1]) * dy) / length));
    return (point[0] - start[0] - t * dx) ** 2 + (point[1] - start[1] - t * dy) ** 2;
}

function simplify(points) {
    if (points.length < 5) return points;
    const selected = new Set([0, points.length - 1]);
    const segments = [[0, points.length - 1]];
    while (segments.length) {
        const [first, last] = segments.pop();
        let furthest = -1;
        let maxDistance = squareTolerance;
        for (let index = first + 1; index < last; index++) {
            const distance = distanceSquared(points[index], points[first], points[last]);
            if (distance > maxDistance) { maxDistance = distance; furthest = index; }
        }
        if (furthest !== -1) {
            selected.add(furthest);
            segments.push([first, furthest], [furthest, last]);
        }
    }
    return [...selected].sort((a, b) => a - b).map((index) => points[index]);
}

const polygons = [];
for (const feature of input.features || []) {
    const geometry = feature.geometry || {};
    const polygonSets = geometry.type === 'MultiPolygon' ? geometry.coordinates : geometry.type === 'Polygon' ? [geometry.coordinates] : [];
    for (const polygon of polygonSets) {
        const outer = polygon[0] || [];
        if (outer.length < 4) continue;
        const normalized = simplify(outer.map(([lon, lat]) => [Math.round(lon * 10) / 10, Math.round(lat * 10) / 10]));
        const ring = normalized.filter((point, index) => index === 0 || point[0] !== normalized[index - 1][0] || point[1] !== normalized[index - 1][1]);
        if (ring.length >= 4) polygons.push(ring);
    }
}

const output = `// Generated from Natural Earth 1:110m land (public domain). Do not edit by hand.\nexport default ${JSON.stringify(polygons)};\n`;
writeFileSync(new URL('../resources/assets/globe-land.js', import.meta.url), output);
console.log(`${polygons.length} land polygons, ${polygons.reduce((sum, ring) => sum + ring.length, 0)} vertices, ${Buffer.byteLength(output)} bytes`);
