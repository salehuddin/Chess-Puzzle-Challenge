// Merges a newly loaded piece sprite into the one already in the page.
//
// The existing <g id="piece"> elements stay where they are and only their attributes and
// children change: the board, the dragged piece and the promotion dialog point at them
// with <use>, and a <use> follows edits to its target, while a replaced element would
// leave it pointing at nothing. The element operations are passed in as `adopt`, so the
// merge can be tested in Node with plain objects.
export const PIECES = ['wk', 'wq', 'wr', 'wb', 'wn', 'wp', 'bk', 'bq', 'br', 'bb', 'bn', 'bp'];

export function mergeSprite(current, incoming, pieces, adopt) {
    if (!current || !incoming) return false;

    const isPiece = (child) => pieces.includes(child.id);
    const pieceOf = (parent, id) => Array.from(parent.children).find((child) => child.id === id);

    for (const name of incoming.getAttributeNames()) {
        current.setAttribute(name, incoming.getAttribute(name));
    }
    for (const child of Array.from(current.children)) {
        if (!isPiece(child)) child.remove();
    }
    for (const child of Array.from(incoming.children)) {
        if (!isPiece(child)) current.appendChild(adopt(child));
    }
    for (const id of pieces) {
        const to = pieceOf(current, id);
        const from = pieceOf(incoming, id);
        if (!to || !from) continue;
        for (const name of to.getAttributeNames()) {
            if (!from.hasAttribute(name)) to.removeAttribute(name);
        }
        for (const name of from.getAttributeNames()) {
            to.setAttribute(name, from.getAttribute(name));
        }
        to.replaceChildren(...Array.from(from.childNodes, (node) => adopt(node)));
    }

    return true;
}
