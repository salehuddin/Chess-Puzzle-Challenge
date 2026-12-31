import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { describe, it } from 'node:test';
import { PuzzleEngine } from '../../resources/js/board/puzzle-engine.js';
import { createHomePuzzle, taskText } from '../../resources/js/home-puzzle-state.js';

// The real config, so the test fails if a puzzle there is wrong.
const puzzles = JSON.parse(execFileSync('php', ['-r', 'echo json_encode((require "config/home_puzzles.php")["puzzles"]);'], { encoding: 'utf8' }));

function setup() {
    const timers = [];
    const board = {
        input: false,
        hint: [],
        load() {},
        setPosition() {},
        setLastMove() {},
        cancelInput() {},
        setInput(on) { this.input = on; },
        setHint(squares) { this.hint = squares; },
    };
    let handlers;
    let view;
    const demo = createHomePuzzle({
        puzzles,
        createBoard: (given) => {
            handlers = given;

            return board;
        },
        render: (state) => (view = state),
        setTimeout: (callback) => timers.push(callback),
        clearTimeout: () => timers.splice(0),
    });
    const flush = () => {
        while (timers.length) timers.shift()();
    };
    const move = (uci) => handlers.move(uci.slice(0, 2), uci.slice(2, 4), uci[4]);

    flush();

    return { demo, board, flush, move, view: () => view };
}

describe('the home page puzzles', () => {
    it('are three different puzzles that play through to the end', () => {
        assert.equal(puzzles.length, 3);
        assert.equal(new Set(puzzles.map((p) => p.id)).size, 3);

        for (const puzzle of puzzles) {
            const engine = new PuzzleEngine(puzzle);
            engine.playOpponent();

            while (!engine.isSolved) {
                const next = engine.hint();
                assert.equal(engine.tryMove(next.from, next.to, next.promotion).result, 'correct', puzzle.id);
                engine.playOpponent();
            }

            assert.equal(engine.index, puzzle.moves.length, puzzle.id);
            assert.equal(engine.chess.isCheckmate(), puzzle.goal === 'mate', puzzle.id);
        }
    });

    it('name the side to move and the goal', () => {
        assert.equal(taskText('w', 'mate'), 'White to move. Find the checkmate.');
        assert.equal(taskText('b', 'best'), 'Black to move. Find the best move.');
    });
});

describe('the try-it puzzle', () => {
    it('solves all three, one after another, and wraps round', () => {
        const { demo, move, flush, view } = setup();

        for (const [i, puzzle] of puzzles.entries()) {
            assert.equal(view().index, i);
            for (let ply = 1; ply < puzzle.moves.length; ply += 2) {
                move(puzzle.moves[ply]);
                flush();
            }
            assert.equal(view().solved, true, puzzle.id);
            assert.equal(view().revealed, false);
            assert.equal(view().messageType, 'solved');
            demo.next();
            flush();
        }

        assert.equal(view().index, 0);
    });

    it('keeps the position on a wrong move and offers the solution after three', () => {
        const { demo, move, flush, view, board } = setup();

        for (let i = 1; i <= 3; i++) {
            move('h2g1');
            assert.equal(view().messageType, 'wrong');
            assert.equal(view().canShowSolution, i >= 3);
        }

        demo.showSolution();
        flush();
        assert.equal(view().solved, true);
        assert.equal(view().revealed, true);
        assert.equal(board.input, false);
    });

    it('hints in two steps, accepts typed moves and resets', () => {
        const { demo, board, flush, view } = setup();

        demo.hint();
        assert.deepEqual(board.hint, ['f4']);
        demo.hint();
        assert.deepEqual(board.hint, ['f4', 'h6']);

        assert.equal(demo.submit('zz9'), false);
        assert.equal(view().messageType, 'wrong');

        assert.equal(demo.submit('Qh6'), true);
        assert.equal(view().solved, true);

        demo.reset();
        flush();
        assert.equal(view().solved, false);
        assert.equal(view().wrong, 0);
        assert.equal(board.input, true);
    });

    it('takes no moves until the opponent has played', () => {
        const { demo, view } = setup();

        demo.reset();
        assert.equal(view().busy, true);
        assert.equal(demo.submit('Qh6'), false);
    });
});
