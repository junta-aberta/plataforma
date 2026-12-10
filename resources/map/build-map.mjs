/*
 * Builds public/map/: what the map of the issue form needs, served by the
 * installation (no request to third parties when a page is open).
 *
 *   npm run build:map
 *
 * - MapLibre GL JS (BSD-3-Clause): the module and its worker, side by side
 *   (MapLibre finds the worker next to its own file), and its CSS;
 * - PMTiles (BSD-3-Clause): reads the freguesia's map.pmtiles with HTTP ranges;
 * - style.json: the layers of @protomaps/basemaps (BSD-3-Clause, the "light"
 *   flavour, names in Portuguese), for the tiles of the Protomaps builds of
 *   OpenStreetMap; the page sets the tiles, glyphs and sprite URLs;
 * - fonts/ and sprites/: the glyphs (Noto Sans, OFL, only the Latin ranges)
 *   and the icons of the style, from protomaps/basemaps-assets, at a fixed
 *   commit. Downloaded only when missing (they are in the repository).
 *
 * The map tiles themselves are not here: each freguesia has its own extract,
 * made by `php bin/nata.php freguesia_map` (public/tenants/<id>/map/).
 */
import { copyFileSync, existsSync, mkdirSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { layers, namedFlavor } from '@protomaps/basemaps';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const target = join(root, 'public', 'map');
const modules = join(root, 'node_modules');
const assetsCommit = '028c18f713baecad011301ff7a69acc39bcc2ae7';
const assetsBase = `https://raw.githubusercontent.com/protomaps/basemaps-assets/${assetsCommit}`;
const fonts = ['Noto Sans Regular', 'Noto Sans Medium', 'Noto Sans Italic'];
// Basic Latin, Latin-1, Latin Extended-A/B and the general punctuation (–, ’, …).
const glyphRanges = ['0-255', '256-511', '8192-8447'];
const sprites = ['light.json', 'light.png', 'light@2x.json', 'light@2x.png'];

mkdirSync(target, { recursive: true });

for (const [from, to] of [
    ['maplibre-gl/dist/maplibre-gl.mjs', 'maplibre-gl.mjs'],
    ['maplibre-gl/dist/maplibre-gl-worker.mjs', 'maplibre-gl-worker.mjs'],
    ['maplibre-gl/dist/maplibre-gl.css', 'maplibre-gl.css'],
    ['pmtiles/dist/pmtiles.js', 'pmtiles.js'],
]) {
    copyFileSync(join(modules, from), join(target, to));
}

const style = {
    version: 8,
    // Absolute URLs are set by public/js/issue-map.js (MapLibre needs them).
    glyphs: '/map/fonts/{fontstack}/{range}.pbf',
    sprite: '/map/sprites/light',
    sources: {
        protomaps: {
            type: 'vector',
            url: '',
            attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        },
    },
    layers: layers('protomaps', namedFlavor('light'), { lang: 'pt' }),
};
writeFileSync(join(target, 'style.json'), JSON.stringify(style));

async function download(path, file) {
    if (existsSync(file)) {
        return;
    }
    const response = await fetch(`${assetsBase}/${path.split('/').map(encodeURIComponent).join('/')}`);
    if (!response.ok) {
        throw new Error(`${path}: HTTP ${response.status}`);
    }
    mkdirSync(dirname(file), { recursive: true });
    writeFileSync(file, Buffer.from(await response.arrayBuffer()));
}

for (const font of fonts) {
    for (const range of glyphRanges) {
        await download(`fonts/${font}/${range}.pbf`, join(target, 'fonts', font, `${range}.pbf`));
    }
}
await download('fonts/OFL.txt', join(target, 'fonts', 'OFL.txt'));
for (const sprite of sprites) {
    await download(`sprites/v4/${sprite}`, join(target, 'sprites', sprite));
}

console.log('public/map/ pronto.');
