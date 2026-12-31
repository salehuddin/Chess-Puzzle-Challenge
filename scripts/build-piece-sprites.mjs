// Rebuilds resources/js/board/pieces/{wood,ocean}.svg from the original piece SVGs.
//
//   node scripts/build-piece-sprites.mjs <celtic-dir> <chessnut-dir>
//
// Sources: "celtic" by Maurizio Monge (MIT, https://github.com/maurimo/chess-art) and
// "chessnut" by Alexis Luengas (Apache 2.0, https://github.com/LexLuengas/chessnut-pieces).
// Each 40x40 tile is wrapped in a group with the piece id (wk, wq, ...), the same layout
// as cm-chessboard's standard.svg. Every inner id, class and reference is prefixed with
// the tile id, because the sprite is inlined into the page and celtic reuses names such
// as "fillGradient" and ".base" in every piece.
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const outDir = join(root, 'resources/js/board/pieces');
const TILE = 40;
const ORDER = ['wK', 'wQ', 'wR', 'wB', 'wN', 'wP', 'bK', 'bQ', 'bR', 'bB', 'bN', 'bP'];

function prefixCeltic(inner, id) {
    const p = `${id}-`;
    const prefix = (name) => `${p}${name}`;

    // The <style> block is document-wide once the sprite is inlined, so its selectors
    // must be scoped per piece too.
    inner = inner.replace(/<style\b[^>]*>[\s\S]*?<\/style>/g, (block) =>
        block.replace(/([.#])([A-Za-z_][\w-]*)/g, (_, sigil, name) => `${sigil}${prefix(name)}`),
    );
    // References first, then declarations, so a prefixed name is never prefixed twice.
    inner = inner.replace(/\burl\(#([^)]+)\)/g, (__, name) => `url(#${prefix(name)})`);
    inner = inner.replace(/(\b(?:xlink:)?href=")#([^"]+)"/g, (__, attr, name) => `${attr}#${prefix(name)}"`);
    inner = inner.replace(/\bid="([^"]+)"/g, (__, name) => `id="${prefix(name)}"`);
    inner = inner.replace(/\bclass="([^"]+)"/g, (__, names) => `class="${names.split(/\s+/).map(prefix).join(' ')}"`);

    return inner;
}

function buildSprite(dir, { license, transform, prefixer }) {
    const tiles = ORDER.map((name) => {
        const id = name.toLowerCase();
        const source = readFileSync(join(dir, `${name}.svg`), 'utf8');
        const open = source.match(/<svg\b([^>]*)>/);
        const viewBox = open?.[1].match(/viewBox="([^"]+)"/)?.[1];
        if (!viewBox) throw new Error(`${name}.svg has no viewBox`);
        const size = Math.max(...viewBox.trim().split(/[\s,]+/).slice(2).map(Number));
        const inner = source.slice(source.indexOf('>', open.index) + 1, source.lastIndexOf('</svg>')).trim();
        const scale = (TILE / size).toFixed(6).replace(/0+$/, '').replace(/\.$/, '');

        return `    <g id="${id}" transform="${transform.replace('$SCALE', scale)}">${prefixer(inner, id)}</g>`;
    });

    return `<?xml version="1.0" encoding="UTF-8"?>
<!--
${license}
-->
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="${TILE}px" height="${TILE}px" viewBox="0 0 ${TILE} ${TILE}" version="1.1">
${tiles.join('\n')}
</svg>
`;
}

const MIT_LICENSE = `Celtic chess pieces by Maurizio Monge (https://github.com/maurimo/chess-art).
MIT License

Copyright (c) Maurizio Monge

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.

Modified for Chess Puzzle Challenge: tiles rearranged into a 40x40 sprite and ids/classes prefixed per piece.`;

const APACHE_NOTICE = `Chessnut chess pieces by Alexis Luengas (https://github.com/LexLuengas/chessnut-pieces).
Copyright 2015 Alexis Luengas

Licensed under the Apache License, Version 2.0 (the "License");
you may not use this file except in compliance with the License.
You may obtain a copy of the License at

    http://www.apache.org/licenses/LICENSE-2.0

Unless required by applicable law or agreed to in writing, software
distributed under the License is distributed on an "AS IS" BASIS,
WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
See the License for the specific language governing permissions and
limitations under the License.

Modified for Chess Puzzle Challenge: tiles rearranged into a 40x40 sprite.`;

const [celticDir, chessnutDir] = process.argv.slice(2);
if (!celticDir || !chessnutDir) {
    console.error('Usage: node scripts/build-piece-sprites.mjs <celtic-dir> <chessnut-dir>');
    process.exit(1);
}

const noPrefix = (inner) => inner;
mkdirSync(outDir, { recursive: true });
writeFileSync(join(outDir, 'wood.svg'), buildSprite(resolve(celticDir), { license: MIT_LICENSE, transform: 'scale($SCALE)', prefixer: prefixCeltic }));
writeFileSync(join(outDir, 'ocean.svg'), buildSprite(resolve(chessnutDir), { license: APACHE_NOTICE, transform: 'scale($SCALE)', prefixer: noPrefix }));
console.log('Wrote resources/js/board/pieces/wood.svg and ocean.svg');
