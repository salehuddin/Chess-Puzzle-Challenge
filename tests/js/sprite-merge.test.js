import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { PIECES, mergeSprite } from '../../resources/js/board/sprite-merge.js';

// Just enough of an element for mergeSprite: attributes, children and removal.
function element(tagName, attrs = {}, children = []) {
    const node = { tagName, id: attrs.id ?? '', attrs: { ...attrs }, children: [], childNodes: [] };
    node.getAttributeNames = () => Object.keys(node.attrs);
    node.getAttribute = (name) => (name in node.attrs ? node.attrs[name] : null);
    node.setAttribute = (name, value) => {
        node.attrs[name] = String(value);
    };
    node.hasAttribute = (name) => name in node.attrs;
    node.removeAttribute = (name) => {
        delete node.attrs[name];
    };
    node.remove = () => {
        if (node.parent) node.parent.children = node.parent.children.filter((child) => child !== node);
    };
    node.appendChild = (child) => {
        node.children.push(child);
        node.childNodes.push(child);
    };
    node.replaceChildren = (...nodes) => {
        node.childNodes = [...nodes];
        node.children = nodes.filter((child) => child.isElement);
        nodes.forEach((child) => {
            child.parent = node;
        });
    };
    node.add = (child) => {
        child.parent = node;
        node.children.push(child);
        node.childNodes.push(child);

        return child;
    };
    children.forEach((child) => node.add(child));

    return node;
}

const piece = (id, attrs = {}) => {
    const g = element('g', { id, ...attrs });
    g.isElement = true;

    return g;
};

const adopt = (node) => node;

function sprites() {
    const current = element('', { viewBox: '0 0 40 40' });
    current.isElement = true;
    const wk = piece('wk', { transform: 'scale(1)', stale: 'old' });
    const inner = element('', { fill: '#fff' });
    inner.isElement = true;
    wk.add(inner);
    const wp = piece('wp', { transform: 'scale(1)' });
    const defs = element('defs', { id: 'old-defs' });
    defs.isElement = true;
    current.add(defs);
    current.add(wk);
    current.add(wp);

    const incoming = element('', { viewBox: '0 0 40 40', width: '40px' });
    incoming.isElement = true;
    const newWk = piece('wk', { transform: 'scale(2)', fill: 'blank' });
    const newInner = element('', { fill: '#000' });
    newInner.isElement = true;
    const text = element('', {});
    newWk.add(newInner);
    newWk.childNodes.push(text); // a text node counts as a child node too
    const newWp = piece('wp', { transform: 'scale(3)' });
    const newDefs = element('defs', { id: 'new-defs' });
    newDefs.isElement = true;
    incoming.add(newDefs);
    incoming.add(newWk);
    incoming.add(newWp);

    return { current, incoming, wk, wp, defs, newDefs, newInner, newWp };
}

describe('sprite merge', () => {
    it('keeps the existing piece elements, so every <use> follows the swap', () => {
        const { current, incoming, wk, wp, newDefs, newInner, newWp } = sprites();

        assert.equal(mergeSprite(current, incoming, PIECES, adopt), true);

        // Same objects, not replacements.
        assert.equal(current.children.includes(wk), true);
        assert.equal(current.children.includes(wp), true);
        assert.equal(wk.attrs.transform, 'scale(2)');
        assert.equal(wk.attrs.fill, 'blank');
        assert.equal('stale' in wk.attrs, false);
        assert.equal(wk.children[0], newInner);
        assert.equal(wk.childNodes.length, 2);
        assert.equal(wp.attrs.transform, 'scale(3)');

        // Root attributes follow the new sprite, and non-piece nodes are replaced.
        assert.equal(current.attrs.width, '40px');
        assert.equal(current.attrs.viewBox, '0 0 40 40');
        assert.equal(current.children.some((child) => child.id === 'old-defs'), false);
        assert.equal(current.children.includes(newDefs), true);
    });

    it('adopts every node it moves into the page', () => {
        const { current, incoming } = sprites();
        const adopted = [];
        mergeSprite(current, incoming, PIECES, (node) => {
            adopted.push(node);

            return node;
        });

        // defs + the inner element + text node of wk + wp has no child nodes.
        assert.ok(adopted.includes(incoming.children.find((child) => child.id === 'new-defs')));
        assert.ok(adopted.some((node) => node.attrs?.fill === '#000'));
    });

    it('leaves missing pieces alone and ignores extra incoming pieces', () => {
        const current = element('', {});
        current.isElement = true;
        const wk = piece('wk', { transform: 'old' });
        current.add(wk);
        const incoming = element('', {});
        incoming.isElement = true;
        const newWk = piece('wk', { transform: 'new' });
        incoming.add(newWk);
        incoming.add(piece('bq', {}));

        assert.equal(mergeSprite(current, incoming, PIECES, adopt), true);
        assert.equal(wk.attrs.transform, 'new');
        assert.deepEqual(current.children.map((child) => child.id), ['wk']);
    });

    it('refuses incomplete input', () => {
        assert.equal(mergeSprite(null, element('', {}), PIECES, adopt), false);
        assert.equal(mergeSprite(element('', {}), null, PIECES, adopt), false);
    });
});
