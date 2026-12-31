// The only JavaScript that talks to cm-chessboard. Player code uses this adapter.
import { BORDER_TYPE, Chessboard, COLOR, INPUT_EVENT_TYPE } from 'cm-chessboard/src/Chessboard.js';
import { Markers } from 'cm-chessboard/src/extensions/markers/Markers.js';
import { PROMOTION_DIALOG_RESULT_TYPE, PromotionDialog } from 'cm-chessboard/src/extensions/promotion-dialog/PromotionDialog.js';
import markersUrl from 'cm-chessboard/assets/extensions/markers/markers.svg?url&no-inline';
import { PIECES, mergeSprite } from './sprite-merge.js';
import { createThemeLoader } from './theme-loader.js';
import { THEMES, normalizeTheme, syncCredit, themeFor } from './themes.js';

const LAST_MOVE = { class: 'cpc-last', slice: 'markerSquare' };
const HINT_EDGE = { class: 'cpc-hint-edge', slice: 'markerCircle' };
const HINT = { class: 'cpc-hint', slice: 'markerCircle' };

const SPRITE_ID = 'cm-chessboard-sprite';

const boards = new WeakMap();
// Sprite text per URL, so switching back to a theme is instant.
const spriteCache = new Map();

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** The library appends its sprite to the body and skips its own XHR when the div exists. */
function spriteDiv() {
    let div = document.getElementById(SPRITE_ID);

    if (!div) {
        div = document.createElement('div');
        div.id = SPRITE_ID;
        div.style.transform = 'scale(0)';
        div.style.position = 'absolute';
        div.setAttribute('aria-hidden', 'true');
        document.body.appendChild(div);
    }

    return div;
}

function loadSprite(url) {
    if (spriteCache.has(url)) return Promise.resolve(spriteCache.get(url));

    return fetch(url, { credentials: 'same-origin' }).then((response) => {
        if (!response.ok) throw new Error(`Sprite ${url}: HTTP ${response.status}`);

        return response.text().then((text) => {
            if (!/<svg[\s>]/i.test(text)) throw new Error(`Sprite ${url} is not SVG`);
            spriteCache.set(url, text);

            return text;
        });
    });
}

/**
 * Puts the sprite text into the page. The existing <g id="piece"> elements stay in
 * place (see mergeSprite), so the board, the dragged piece and the promotion dialog all
 * follow the new pieces at once.
 */
function applySprite(html) {
    const template = document.createElement('template');
    template.innerHTML = html.trim();
    const incoming = template.content.querySelector('svg');
    if (!incoming) return false;

    const div = spriteDiv();
    const current = div.querySelector('svg');
    if (!current) {
        div.replaceChildren(template.content);

        return true;
    }

    return mergeSprite(current, incoming, PIECES, (node) => document.importNode(node, true));
}

function paintThemeClass(svg, key) {
    if (!svg) return;
    for (const theme of THEMES) svg.classList.remove(theme.cssClass);
    svg.classList.add(themeFor(key).cssClass);
}

/**
 * @param {HTMLElement} element  square container, sized by CSS
 * @param {{ destinations: (from: string) => Array<{from:string,to:string,promotion?:string}>,
 *           move: (from: string, to: string, promotion?: string) => void }} handlers
 * @param {{ theme?: string, followTheme?: boolean }} [options]
 *        followTheme: follow the picker and other tabs. The admin preview leaves it off
 *        and passes Classic, so it never reads the saved choice.
 */
export function createBoard(element, handlers, { theme = 'classic', followTheme = false } = {}) {
    boards.get(element)?.destroy();

    let chessboard = null;
    let orientation = COLOR.white;
    let inputEnabled = false;
    let promoting = false;
    let lastMove = null;
    let hint = [];
    let commitTimer = null;
    let destroyed = false;

    const paint = (key) => {
        if (destroyed) return;
        if (chessboard) {
            chessboard.props.style.pieces.file = themeFor(key).piecesUrl;
            paintThemeClass(chessboard.view?.svg, key);
        }
        syncCredit(key);
        document.dispatchEvent(new CustomEvent('cpc-board-theme-applied', { detail: { key } }));
    };

    const themeLoader = createThemeLoader(
        {
            load: (key) => loadSprite(themeFor(key).piecesUrl),
            apply: applySprite,
            onApplied: paint,
            onUnavailable: () => {
                if (destroyed) return;
                document.dispatchEvent(new CustomEvent('cpc-board-theme-unavailable', { detail: { key: themeLoader.desired } }));
            },
        },
        theme,
    );

    const commit = (from, to, promotion) => {
        clearTimeout(commitTimer);
        // Run after the library has finished moving the piece.
        commitTimer = setTimeout(() => {
            commitTimer = null;
            handlers.move(from, to, promotion);
        }, 0);
    };

    function onInput(event) {
        switch (event.type) {
            case INPUT_EVENT_TYPE.moveInputStarted: {
                if (promoting) return false;
                const moves = handlers.destinations(event.squareFrom);
                chessboard.removeLegalMovesMarkers();
                if (!moves.length) return false;
                chessboard.addLegalMovesMarkers(moves);

                return true;
            }
            case INPUT_EVENT_TYPE.validateMoveInput: {
                chessboard.removeLegalMovesMarkers();
                const matches = handlers.destinations(event.squareFrom).filter((move) => move.to === event.squareTo);
                if (!matches.length) return false;

                if (matches.some((move) => move.promotion)) {
                    askPromotion(event.squareFrom, event.squareTo, event.piece.charAt(0));
                } else {
                    commit(event.squareFrom, event.squareTo);
                }

                return true;
            }
            case INPUT_EVENT_TYPE.moveInputCanceled:
            case INPUT_EVENT_TYPE.moveInputFinished:
                chessboard.removeLegalMovesMarkers?.();
        }

        return undefined;
    }

    function askPromotion(from, to, color) {
        const before = chessboard.getPosition();
        const current = chessboard;
        promoting = true;

        chessboard.showPromotionDialog(to, color, (result) => {
            promoting = false;
            if (current !== chessboard) return;

            if (result.type === PROMOTION_DIALOG_RESULT_TYPE.pieceSelected) {
                chessboard.setPiece(to, result.piece);
                commit(from, to, result.piece.charAt(1));
            } else {
                chessboard.setPosition(before, false);
            }
        });
    }

    function drawMarkers() {
        chessboard.removeMarkers(LAST_MOVE);
        chessboard.removeMarkers(HINT_EDGE);
        chessboard.removeMarkers(HINT);
        if (lastMove) {
            chessboard.addMarker(LAST_MOVE, lastMove.from);
            chessboard.addMarker(LAST_MOVE, lastMove.to);
        }
        for (const square of hint) {
            chessboard.addMarker(HINT_EDGE, square);
            chessboard.addMarker(HINT, square);
        }
    }

    function applyInput() {
        if (!chessboard) return;
        if (inputEnabled && !chessboard.isMoveInputEnabled()) {
            chessboard.enableMoveInput(onInput, orientation);
        } else if (!inputEnabled && chessboard.isMoveInputEnabled()) {
            chessboard.disableMoveInput();
        }
    }

    function onThemeChange(event) {
        adapter.setTheme(event.detail?.key);
    }

    function onThemeRetry() {
        try {
            themeLoader.retry();
        } catch {
            // Ignore: the regular retry path reports failures through onUnavailable.
        }
    }

    function removeBoard() {
        clearTimeout(commitTimer);
        commitTimer = null;
        promoting = false;
        chessboard?.destroy();
        chessboard = null;
        element.replaceChildren();
    }

    function build(fen) {
        removeBoard();
        const shown = themeLoader.displayed;
        let piecesFile = themeFor('classic').piecesUrl;
        try {
            // Create the sprite holder first, so the library skips its own uncancellable XHR.
            spriteDiv();
            piecesFile = themeFor(shown ?? themeLoader.desired).piecesUrl;
        } catch {
            // A theme failure must never stop the position from loading.
        }

        chessboard = new Chessboard(element, {
            position: fen,
            orientation,
            assetsCache: true,
            style: {
                cssClass: 'cpc',
                showCoordinates: true,
                // Coordinates sit in the frame, so pieces never cover them.
                borderType: BORDER_TYPE.frame,
                pieces: { file: piecesFile },
                animationDuration: reducedMotion() ? 0 : 200,
            },
            extensions: [
                { class: Markers, props: { autoMarkers: null, sprite: markersUrl } },
                { class: PromotionDialog, props: { language: 'en' } },
            ],
        });
        element.querySelector('svg.cm-chessboard')?.setAttribute(
            'aria-label',
            `Chess board, ${orientation === COLOR.white ? 'White' : 'Black'} at the bottom`,
        );
        try {
            if (shown !== null) {
                const cached = spriteCache.get(themeFor(shown).piecesUrl);
                if (cached) applySprite(cached);
                paintThemeClass(chessboard.view.svg, shown);
            }
            themeLoader.resume();
        } catch {
            // A sprite or theme problem must never stop drawMarkers/applyInput or the
            // caller (player-state schedules the opponent's reply after load()).
        }
        drawMarkers();
        applyInput();
    }

    const adapter = {
        /** Show a new position from scratch: clears markers, selection and any open dialog. */
        load(fen, side) {
            if (destroyed) return;
            orientation = side === 'b' ? COLOR.black : COLOR.white;
            lastMove = null;
            hint = [];
            inputEnabled = false;
            build(fen);
        },

        setPosition(fen, { animate = true } = {}) {
            if (!chessboard) return;
            if (promoting) {
                build(fen);

                return;
            }
            chessboard.setPosition(fen, animate && !reducedMotion());
        },

        setInput(enabled) {
            inputEnabled = enabled;
            applyInput();
        },

        /** Swap the piece set live. Position, orientation, markers, dialog and input stay as they are. */
        setTheme(key) {
            if (destroyed) return;
            try {
                themeLoader.choose(normalizeTheme(key));
            } catch {
                // A failed swap keeps whatever is on screen.
            }
        },

        /** Drop a selected or dragged piece, for changes that don't come from the player's move. */
        cancelInput() {
            clearTimeout(commitTimer);
            commitTimer = null;
            chessboard?.cancelMoveInput();
            chessboard?.removeLegalMovesMarkers();
        },

        setLastMove(move) {
            lastMove = move ? { from: move.from, to: move.to } : null;
            if (chessboard) drawMarkers();
        },

        setHint(squares) {
            hint = squares;
            if (chessboard) drawMarkers();
        },

        destroy() {
            if (destroyed) return;
            destroyed = true;
            themeLoader.cancel();
            document.removeEventListener('livewire:navigating', adapter.destroy);
            document.removeEventListener('cpc-board-theme-retry', onThemeRetry);
            if (followTheme) document.removeEventListener('cpc-board-theme', onThemeChange);
            removeBoard();
            boards.delete(element);
            // The library keeps its sprites in the body; they are reloaded on demand.
            document.getElementById(SPRITE_ID)?.remove();
            document.getElementById('cm-chessboard-markers')?.remove();
        },
    };

    document.addEventListener('livewire:navigating', adapter.destroy);
    document.addEventListener('cpc-board-theme-retry', onThemeRetry);
    if (followTheme) document.addEventListener('cpc-board-theme', onThemeChange);
    boards.set(element, adapter);

    return adapter;
}
