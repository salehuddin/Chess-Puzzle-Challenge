// The only JavaScript that talks to cm-chessboard. Player code uses this adapter.
import { BORDER_TYPE, Chessboard, COLOR, INPUT_EVENT_TYPE } from 'cm-chessboard/src/Chessboard.js';
import { Markers } from 'cm-chessboard/src/extensions/markers/Markers.js';
import { PROMOTION_DIALOG_RESULT_TYPE, PromotionDialog } from 'cm-chessboard/src/extensions/promotion-dialog/PromotionDialog.js';
import piecesUrl from 'cm-chessboard/assets/pieces/standard.svg?url&no-inline';
import markersUrl from 'cm-chessboard/assets/extensions/markers/markers.svg?url&no-inline';

const LAST_MOVE = { class: 'cpc-last', slice: 'markerSquare' };
const HINT_EDGE = { class: 'cpc-hint-edge', slice: 'markerCircle' };
const HINT = { class: 'cpc-hint', slice: 'markerCircle' };

const boards = new WeakMap();

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * @param {HTMLElement} element  square container, sized by CSS
 * @param {{ destinations: (from: string) => Array<{from:string,to:string,promotion?:string}>,
 *           move: (from: string, to: string, promotion?: string) => void }} handlers
 */
export function createBoard(element, handlers) {
    boards.get(element)?.destroy();

    let chessboard = null;
    let orientation = COLOR.white;
    let inputEnabled = false;
    let promoting = false;
    let lastMove = null;
    let hint = [];
    let commitTimer = null;
    let destroyed = false;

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
        chessboard = new Chessboard(element, {
            position: fen,
            orientation,
            assetsCache: true,
            style: {
                cssClass: 'cpc',
                showCoordinates: true,
                // Coordinates sit in the frame, so pieces never cover them.
                borderType: BORDER_TYPE.frame,
                pieces: { file: piecesUrl },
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
            document.removeEventListener('livewire:navigating', adapter.destroy);
            removeBoard();
            boards.delete(element);
            // The library keeps its sprites in the body; they are reloaded on demand.
            document.getElementById('cm-chessboard-sprite')?.remove();
            document.getElementById('cm-chessboard-markers')?.remove();
        },
    };

    document.addEventListener('livewire:navigating', adapter.destroy);
    boards.set(element, adapter);

    return adapter;
}
