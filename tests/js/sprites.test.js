import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { describe, it } from 'node:test';

const PIECES = ['wk', 'wq', 'wr', 'wb', 'wn', 'wp', 'bk', 'bq', 'br', 'bb', 'bn', 'bp'];
const sprites = {
    wood: readFileSync(new URL('../../resources/js/board/pieces/wood.svg', import.meta.url), 'utf8'),
    ocean: readFileSync(new URL('../../resources/js/board/pieces/ocean.svg', import.meta.url), 'utf8'),
};

describe('piece sprites', () => {
    for (const [name, svg] of Object.entries(sprites)) {
        it(`${name}: has all 12 pieces as 40x40 tiles at the top level`, () => {
            assert.match(svg, /viewBox="0 0 40 40"/);
            for (const id of PIECES) {
                assert.match(svg, new RegExp(`<g id="${id}"[^>]*transform="scale\\(`), `${name} ${id}`);
            }
            const topLevel = [...svg.matchAll(/<g id="([a-z]{2})"/g)].map((match) => match[1]);
            assert.deepEqual(topLevel, PIECES, name);
        });

        it(`${name}: ids are unique, so pieces cannot take each other's gradients`, () => {
            const ids = [...svg.matchAll(/\bid="([^"]+)"/g)].map((match) => match[1]);
            const duplicates = ids.filter((id, index) => ids.indexOf(id) !== index);
            assert.deepEqual(duplicates, [], name);
            // No id from one piece may be shared with another piece's inner name.
            for (const legacy of ['fillGradient', 'main-gradient', 'stop0', 'stop1', 'style-base']) {
                assert.ok(!ids.includes(legacy), `${name} kept unprefixed id ${legacy}`);
            }
        });

        it(`${name}: has no scripts, external references or missing local ones`, () => {
            assert.doesNotMatch(svg, /<script/i);
            assert.doesNotMatch(svg, /<image\b/i);
            assert.doesNotMatch(svg, /@import/i);
            assert.doesNotMatch(svg, /<foreignObject/i);
            // Every href and url(#...) must be a local fragment of this file.
            const ids = new Set([...svg.matchAll(/\bid="([^"]+)"/g)].map((match) => match[1]));
            const refs = [
                ...[...svg.matchAll(/\burl\(([^)]+)\)/g)].map((match) => match[1].replace(/['"]/g, '').trim()),
                ...[...svg.matchAll(/\bxlink:href="([^"]+)"/g)].map((match) => match[1]),
                ...[...svg.matchAll(/(?<!xlink:)\bhref="([^"]+)"/g)].map((match) => match[1]),
            ];
            for (const ref of refs) {
                assert.ok(ref.startsWith('#'), `${name}: external reference ${ref}`);
                assert.ok(ids.has(ref.slice(1)), `${name}: missing id ${ref}`);
            }
            // Comments hold the licence links and xmlns is a namespace, not a request;
            // nothing else in the markup may point at another host.
            const markup = svg
                .replace(/<!--[\s\S]*?-->/g, '')
                .replace(/xmlns(:\w+)?="http:\/\/www\.w3\.org\/[^"]*"/g, '');
            assert.doesNotMatch(markup, /https?:\/\//i, `${name} has an external URL`);
        });
    }

    it('celtic classes in the stylesheet match the prefixed classes on the pieces', () => {
        const svg = sprites.wood;
        const selectors = [...svg.matchAll(/\.([a-z]{2}-[a-z-]+)\s*\{/g)].map((match) => match[1]);
        const used = [...svg.matchAll(/\bclass="([^"]+)"/g)].flatMap((match) => match[1].split(/\s+/));
        assert.ok(selectors.length > 0);
        for (const name of used) {
            const piece = name.slice(0, 2);
            assert.ok(PIECES.includes(piece), `unprefixed class ${name}`);
        }
        // Every piece brings its own copy of the three style rules, under its own prefix.
        for (const piece of PIECES) {
            for (const rule of ['base', 'stroke-color', 'stroke-medium']) {
                assert.ok(selectors.includes(`${piece}-${rule}`), `missing .${piece}-${rule}`);
            }
        }
    });

    it('both sprites keep their licence in a comment', () => {
        assert.match(sprites.wood, /MIT License/);
        assert.match(sprites.wood, /Maurizio Monge/);
        assert.match(sprites.ocean, /Apache License/);
        assert.match(sprites.ocean, /Alexis Luengas/);
        assert.doesNotMatch(sprites.wood + sprites.ocean, /Staunty|GPL|AGPL/i);
    });
});
