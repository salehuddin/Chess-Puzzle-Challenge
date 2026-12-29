import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { PuzzleDataError, PuzzleEngine, parseMoves } from '../../resources/js/board/puzzle-engine.js';

// Lichess puzzle 00008: black is the opponent, white solves.
const LICHESS = {
    fen: 'r6k/pp2r2p/4Rp1Q/3p4/8/1N1P2R1/PqP2bPP/7K b - - 0 24',
    moves: 'f2g3 e6e7 b2b1 b3c1 b1c1 h6c1',
};
// After ...b5 both Qd8# (stored) and Ra8# mate.
const TWO_MATES = { fen: '6k1/5ppp/1p6/8/8/8/8/R2Q2K1 b - - 0 1', moves: ['b6b5', 'd1d8'] };
// Knight underpromotion, ending with an opponent move.
const UNDERPROMOTION = { fen: '8/1q2P1k1/8/8/8/8/6K1/8 b - - 0 1', moves: ['b7a6', 'e7e8n', 'g7f7'] };
const CASTLING = { fen: 'r3k2r/8/8/8/8/8/8/R3K2R b KQkq - 0 1', moves: ['a8b8', 'e1g1'] };
const EN_PASSANT = { fen: '4k3/3p4/8/4P3/8/8/8/4K3 b - - 0 1', moves: ['d7d5', 'e5d6'] };

const start = (puzzle) => {
    const engine = new PuzzleEngine(puzzle);
    engine.playOpponent();

    return engine;
};

describe('loading', () => {
    it('reads moves as an array, a JSON string or a split string, in UCI or SAN', () => {
        assert.deepEqual(parseMoves(['e2e4', ' e7e5 ']), ['e2e4', 'e7e5']);
        assert.deepEqual(parseMoves('["e4","e5"]'), ['e4', 'e5']);
        assert.deepEqual(parseMoves('e2e4, e7e5  g1f3'), ['e2e4', 'e7e5', 'g1f3']);

        const san = new PuzzleEngine({ fen: LICHESS.fen, moves: 'Bxg3 Rxe7 Qb1+ Nc1 Qxc1+ Qxc1' });
        assert.deepEqual(san.line.map((m) => m.uci), LICHESS.moves.split(' '));
    });

    it('lets the opponent move first and the player answer', () => {
        const engine = new PuzzleEngine(LICHESS);
        assert.equal(engine.playerColor, 'w');
        assert.equal(engine.isPlayerTurn, false);
        assert.deepEqual(engine.legalDestinations('g3'), []);

        assert.equal(engine.playOpponent().san, 'Bxg3');
        assert.equal(engine.isPlayerTurn, true);
        assert.equal(engine.playOpponent(), null);
    });

    it('rejects corrupt data', () => {
        for (const bad of [
            { fen: LICHESS.fen, moves: [] },
            { fen: LICHESS.fen, moves: ['f2g3'] },
            { fen: LICHESS.fen, moves: null },
            { fen: LICHESS.fen, moves: ['f2g3', 'e6a1'] },
            { fen: LICHESS.fen, moves: 'nonsense here' },
            { fen: 'not a fen', moves: LICHESS.moves },
            { fen: null, moves: LICHESS.moves },
        ]) {
            assert.throws(() => new PuzzleEngine(bad), PuzzleDataError);
        }
    });
});

describe('solving', () => {
    it('plays a whole line', () => {
        const engine = start(LICHESS);

        assert.equal(engine.tryMove('e6', 'e7').result, 'correct');
        assert.equal(engine.playOpponent().san, 'Qb1+');
        assert.equal(engine.tryMove('b3', 'c1').solved, false);
        engine.playOpponent();
        const last = engine.tryMove('h6', 'c1');
        assert.deepEqual([last.result, last.solved], ['correct', true]);
        assert.equal(engine.playOpponent(), null);
        assert.deepEqual(engine.remainingLine(), []);
    });

    it('treats a legal but different move as wrong and keeps the position', () => {
        const engine = start(LICHESS);
        const fen = engine.fen;

        assert.equal(engine.tryMove('h6', 'h7').result, 'wrong');
        assert.equal(engine.fen, fen);
        assert.equal(engine.index, 1);
    });

    it('treats an illegal move as no attempt', () => {
        const engine = start(LICHESS);

        assert.equal(engine.tryMove('e6', 'a1').result, 'illegal');
        assert.equal(engine.tryMove('a8', 'b8').result, 'illegal');
    });

    it('accepts any legal checkmate', () => {
        const engine = start(TWO_MATES);
        const answer = engine.tryMove('a1', 'a8');

        assert.deepEqual([answer.result, answer.solved], ['correct', true]);
        assert.equal(engine.isSolved, true);
        assert.deepEqual(engine.remainingLine(), []);
        assert.equal(engine.playNext(), null);
    });

    it('wants the right promotion piece; a queen is wrong here', () => {
        const engine = start(UNDERPROMOTION);

        assert.equal(engine.needsPromotion('e7', 'e8'), true);
        assert.equal(engine.needsPromotion('g2', 'g3'), false);
        // Cancelling the dialog means no move at all.
        assert.equal(engine.index, 1);
        assert.equal(engine.tryMove('e7', 'e8').result, 'illegal');
        assert.equal(engine.tryMove('e7', 'e8', 'q').result, 'wrong');
        assert.equal(engine.tryMove('e7', 'e8', 'n').result, 'correct');
    });

    it('is solved at the last player move and still plays the trailing reply', () => {
        const engine = start(UNDERPROMOTION);

        assert.equal(engine.tryMove('e7', 'e8', 'n').solved, true);
        assert.equal(engine.isOpponentTurn, true);
        assert.equal(engine.playOpponent().uci, 'g7f7');
        assert.equal(engine.isSolved, true);
    });

    it('handles castling', () => {
        const engine = start(CASTLING);

        assert.ok(engine.legalDestinations('e1').some((m) => m.to === 'g1'));
        assert.equal(engine.tryMove('e1', 'g1').result, 'correct');
        assert.match(engine.fen, /R4RK1 /);
    });

    it('handles en passant', () => {
        const engine = start(EN_PASSANT);

        assert.equal(engine.tryMove('e5', 'd6').result, 'correct');
        assert.equal(engine.fen.split(' ')[0], '4k3/8/3P4/8/8/8/8/4K3');
    });

    it('reads typed input in SAN or UCI', () => {
        const engine = start(LICHESS);

        for (const typed of ['Re7', 'e6e7', 'e6-e7', 'rxe7', 'Rxe7']) {
            assert.equal(engine.parseInput(typed)?.uci, 'e6e7', typed);
        }
        assert.equal(engine.parseInput('Ke9'), null);
        assert.equal(engine.parseInput(''), null);

        const promotion = start(UNDERPROMOTION);
        assert.equal(promotion.parseInput('e8=N').uci, 'e7e8n');
        assert.equal(promotion.parseInput('e7e8q').uci, 'e7e8q');
        assert.equal(promotion.parseInput('e7e8'), null);
    });

    it('gives the hint and the remaining line', () => {
        const engine = start(LICHESS);

        assert.equal(engine.hint().from, 'e6');
        assert.deepEqual(engine.remainingLine(), ['Rxe7', 'Qb1+', 'Nc1', 'Qxc1+', 'Qxc1']);
        while (engine.playNext());
        assert.equal(engine.isSolved, true);
        assert.equal(engine.hint(), null);
    });
});

describe('undo, reset and restore', () => {
    it('undoes one round and never the opening move', () => {
        const engine = start(LICHESS);
        const first = engine.fen;

        assert.equal(engine.undo(), false);
        engine.tryMove('e6', 'e7');
        engine.playOpponent();
        assert.equal(engine.undo(), true);
        assert.equal(engine.fen, first);
        assert.equal(engine.canUndo, false);
    });

    it('undoes a move that has no reply yet', () => {
        const engine = start(LICHESS);
        const first = engine.fen;

        engine.tryMove('e6', 'e7');
        assert.equal(engine.undo(), true);
        assert.equal(engine.fen, first);
    });

    it('resets to the starting position', () => {
        const engine = start(LICHESS);
        engine.tryMove('e6', 'e7');
        engine.reset();

        assert.equal(engine.index, 0);
        assert.equal(engine.fen, new PuzzleEngine(LICHESS).fen);
    });

    it('restores a serialised position', () => {
        const engine = start(LICHESS);
        engine.tryMove('e6', 'e7');
        engine.playOpponent();
        const data = JSON.parse(JSON.stringify(engine.serialize()));
        const restored = new PuzzleEngine(LICHESS);

        assert.equal(restored.restore(data), true);
        assert.equal(restored.fen, engine.fen);
        assert.equal(restored.index, 3);
    });

    it('restores an alternate mate as solved', () => {
        const engine = start(TWO_MATES);
        engine.tryMove('a1', 'a8');
        const restored = new PuzzleEngine(TWO_MATES);

        assert.equal(restored.restore(engine.serialize()), true);
        assert.equal(restored.isSolved, true);
    });

    it('ignores corrupt or foreign saved data', () => {
        const engine = start(LICHESS);
        const good = engine.serialize();
        const fresh = new PuzzleEngine(LICHESS);

        for (const bad of [
            null,
            'text',
            {},
            { ...good, fen: CASTLING.fen },
            { ...good, line: ['e2e4'] },
            { ...good, played: ['e2e4'] },
            { ...good, played: ['f2g3', 'h6h7'] },
            { ...good, played: ['f2g3', 'junk'] },
            { ...good, played: Array(20).fill('f2g3') },
        ]) {
            assert.equal(fresh.restore(bad), false);
            assert.equal(fresh.index, 0);
        }
    });
});
