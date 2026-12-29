// Puzzle solving logic. No DOM, Alpine or Livewire: it runs in Node for the tests.
import { Chess } from 'chess.js';

const UCI = /^([a-h][1-8])([a-h][1-8])([qrbn])?$/i;

export class PuzzleDataError extends Error {
    constructor(message) {
        super(message);
        this.name = 'PuzzleDataError';
    }
}

/** Accepts an array, a JSON string or a string split by spaces or commas. */
export function parseMoves(raw) {
    let parsed = raw;

    if (typeof parsed === 'string') {
        try {
            parsed = JSON.parse(parsed);
        } catch {
            parsed = parsed.split(/[\s,]+/);
        }
        // A JSON string holding the split form, e.g. "\"e2e4 e7e5\"".
        if (typeof parsed === 'string') {
            parsed = parsed.split(/[\s,]+/);
        }
    }

    if (!Array.isArray(parsed)) {
        return [];
    }

    return parsed.map((move) => String(move ?? '').trim()).filter(Boolean);
}

const toUci = (move) => move.from + move.to + (move.promotion ?? '');

const describe = (move) => ({
    from: move.from,
    to: move.to,
    promotion: move.promotion,
    san: move.san,
    uci: toUci(move),
    color: move.color,
});

/** Play a UCI or SAN token on a chess.js board. Returns the move or null. */
function applyToken(chess, token) {
    const text = String(token ?? '').trim();
    const uci = UCI.exec(text);

    if (uci) {
        try {
            return chess.move({ from: uci[1].toLowerCase(), to: uci[2].toLowerCase(), promotion: uci[3]?.toLowerCase() });
        } catch {
            // fall through: the token may still be valid SAN
        }
    }

    try {
        return chess.move(text);
    } catch {
        return null;
    }
}

export class PuzzleEngine {
    /**
     * Lichess format: the side to move in the FEN is the opponent, who plays
     * moves[0]. The player answers from moves[1].
     */
    constructor({ fen, moves }) {
        const tokens = parseMoves(moves);

        if (tokens.length < 2) {
            throw new PuzzleDataError('The puzzle has no solution moves.');
        }

        let chess;
        try {
            chess = new Chess(fen);
        } catch {
            throw new PuzzleDataError('The starting position is not valid.');
        }

        this.startFen = chess.fen();
        this.opponentColor = chess.turn();
        this.playerColor = this.opponentColor === 'w' ? 'b' : 'w';

        this.line = tokens.map((token, i) => {
            const move = applyToken(chess, token);

            if (!move) {
                throw new PuzzleDataError(`Move ${i + 1} of the solution cannot be played.`);
            }

            return describe(move);
        });

        this.reset();
    }

    reset() {
        this.chess = new Chess(this.startFen);
        this.played = [];
        this.mated = false;
    }

    get fen() {
        return this.chess.fen();
    }

    /** Number of plies played so far. */
    get index() {
        return this.played.length;
    }

    /** True once the player has no move left to find (or has mated). */
    get isSolved() {
        const lastPlayerPly = this.line.length % 2 === 0 ? this.line.length - 1 : this.line.length - 2;

        return this.mated || this.index > lastPlayerPly;
    }

    get isPlayerTurn() {
        return !this.isSolved && this.chess.turn() === this.playerColor;
    }

    get isOpponentTurn() {
        return !this.mated && this.index < this.line.length && this.chess.turn() === this.opponentColor;
    }

    get lastMove() {
        return this.played.at(-1) ?? null;
    }

    get lastOpponentMove() {
        return this.played.findLast((move) => move.color === this.opponentColor) ?? null;
    }

    get canUndo() {
        return this.index > 1;
    }

    /** Where every piece stands, in words: { white: ['King on g1', ...], black: [...] }. */
    pieces() {
        const names = { k: 'King', q: 'Queen', r: 'Rook', b: 'Bishop', n: 'Knight', p: 'Pawn' };
        const order = Object.keys(names);
        const all = this.chess.board().flat().filter(Boolean)
            .sort((a, b) => order.indexOf(a.type) - order.indexOf(b.type) || a.square.localeCompare(b.square));
        const side = (color) => all.filter((p) => p.color === color).map((p) => `${names[p.type]} on ${p.square}`);

        return { white: side('w'), black: side('b') };
    }

    /** Legal moves, verbose, optionally from one square. Only on the player's turn. */
    legalDestinations(from) {
        if (!this.isPlayerTurn) {
            return [];
        }

        return this.chess.moves({ verbose: true, ...(from ? { square: from } : {}) }).map(describe);
    }

    needsPromotion(from, to) {
        return this.legalDestinations(from).some((move) => move.to === to && move.promotion);
    }

    /**
     * Try a move by the player. Returns { result: 'correct' | 'wrong' | 'illegal', solved, move }.
     * A wrong move leaves the position unchanged; an illegal one is not an attempt.
     */
    tryMove(from, to, promotion) {
        const legal = this.legalDestinations(from).find(
            (move) => move.to === to && (!move.promotion || move.promotion === String(promotion ?? '').toLowerCase()),
        );

        if (!legal) {
            return { result: 'illegal', solved: this.isSolved, move: null };
        }

        const expected = this.line[this.index];
        this.chess.move({ from, to, promotion: legal.promotion });
        const isMate = this.chess.isCheckmate();

        // Any legal checkmate solves the puzzle, even if it isn't the stored move.
        if (!isMate && legal.uci !== expected?.uci) {
            this.chess.undo();

            return { result: 'wrong', solved: false, move: legal };
        }

        this.played.push(legal);
        this.mated = isMate;

        return { result: 'correct', solved: this.isSolved, move: legal };
    }

    /** Read typed input ("Nf3", "g1f3", "e8=N") as a legal move for the player. */
    parseInput(text) {
        if (!this.isPlayerTurn) {
            return null;
        }

        const typed = String(text ?? '').trim().replace(/0-0-0/g, 'O-O-O').replace(/0-0/g, 'O-O');
        if (!typed) {
            return null;
        }

        const uci = UCI.exec(typed.replace(/[-=\s]/g, ''));
        if (uci) {
            const [, from, to, promotion] = uci.map((part) => part?.toLowerCase());
            // Coordinates are exact: chess.js would otherwise guess a promotion piece.
            return this.legalDestinations(from).find(
                (move) => move.to === to && (move.promotion ?? undefined) === promotion,
            ) ?? null;
        }

        // Lower-case piece letters ("nf3") are accepted when they are not ambiguous with a file.
        for (const candidate of [typed, typed.replace(/^[nrqk]/, (c) => c.toUpperCase())]) {
            const move = applyToken(new Chess(this.fen), candidate);
            if (move) {
                return describe(move);
            }
        }

        return null;
    }

    /** Play the opponent's stored reply. Returns the move or null. */
    playOpponent() {
        return this.isOpponentTurn ? this.playNext() : null;
    }

    /** Play the next stored ply, whoever's turn it is (used to show the solution). */
    playNext() {
        const next = this.line[this.index];
        if (!next || this.mated) {
            return null;
        }

        const move = describe(this.chess.move({ from: next.from, to: next.to, promotion: next.promotion }));
        this.played.push(move);
        this.mated = this.chess.isCheckmate();

        return move;
    }

    /** The stored move the player should find now. */
    hint() {
        return this.isPlayerTurn ? this.line[this.index] : null;
    }

    /** Take back one round, to the player's previous turn. The opening move stays. */
    undo() {
        if (!this.canUndo) {
            return false;
        }

        do {
            this.chess.undo();
            this.played.pop();
        } while (this.index > 1 && this.chess.turn() !== this.playerColor);

        this.mated = false;

        return true;
    }

    /** The stored moves still to be played, in SAN. */
    remainingLine() {
        return this.mated ? [] : this.line.slice(this.index).map((move) => move.san);
    }

    serialize() {
        return {
            fen: this.startFen,
            line: this.line.map((move) => move.uci),
            played: this.played.map((move) => move.uci),
        };
    }

    /**
     * Restore a serialised position. Returns false (and stays reset) when the data
     * is missing, corrupt or belongs to a different puzzle.
     */
    restore(data) {
        this.reset();

        if (
            !data
            || data.fen !== this.startFen
            || !Array.isArray(data.played)
            || !Array.isArray(data.line)
            || data.line.join() !== this.line.map((move) => move.uci).join()
            || data.played.length > this.line.length
        ) {
            return false;
        }

        for (let i = 0; i < data.played.length; i++) {
            const move = this.mated ? null : applyToken(this.chess, data.played[i]);
            const uci = move ? toUci(move) : null;

            // Only the last ply may differ from the stored line, and only as a checkmate.
            const isAlternateMate = move && i === data.played.length - 1
                && move.color === this.playerColor && this.chess.isCheckmate();

            if (!move || (uci !== this.line[i].uci && !isAlternateMate)) {
                this.reset();

                return false;
            }

            this.played.push(describe(move));
            this.mated = this.chess.isCheckmate();
        }

        return true;
    }
}
