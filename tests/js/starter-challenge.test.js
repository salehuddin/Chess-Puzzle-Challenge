import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { describe, it } from 'node:test';
import { Chess } from 'chess.js';
import { PuzzleEngine } from '../../resources/js/board/puzzle-engine.js';

const { puzzles } = JSON.parse(readFileSync(new URL('../../database/data/beginner-checkmates.json', import.meta.url), 'utf8'));
const homePuzzles = JSON.parse(execFileSync('php', ['-r', 'echo json_encode((require "config/home_puzzles.php")["puzzles"]);'], { encoding: 'utf8' }));

const toUci = (move) => move.from + move.to + (move.promotion ?? '');

const mateLength = (puzzle) => puzzle.moves.length / 2;

// The position after the opponent's opening move, with the solver to move.
function afterTrigger(puzzle) {
    const token = puzzle.moves[0];
    const chess = new Chess(puzzle.fen);
    const move = chess.move({ from: token.slice(0, 2), to: token.slice(2, 4), promotion: token[4] });
    assert.ok(move, `${puzzle.lichess_id}: the opponent's move ${token} must be legal`);
    assert.equal(move.san !== undefined, true);

    return chess;
}

// Every legal move for the side to move that gives checkmate, as UCI.
function matingMoves(fen) {
    const chess = new Chess(fen);
    const mates = [];

    for (const move of chess.moves({ verbose: true })) {
        chess.move({ from: move.from, to: move.to, promotion: move.promotion });
        if (chess.isCheckmate()) {
            mates.push(toUci(move));
        }
        chess.undo();
    }

    return mates;
}

// Every legal first move for the solver that forces mate on the next move
// against all of the opponent's replies.
function forcingMateInTwo(fen) {
    const chess = new Chess(fen);
    const player = chess.turn();
    const keys = [];

    for (const first of chess.moves({ verbose: true })) {
        chess.move({ from: first.from, to: first.to, promotion: first.promotion });

        if (!chess.isCheckmate()) {
            const replies = chess.moves({ verbose: true });
            let forces = replies.length > 0;

            for (const reply of replies) {
                chess.move({ from: reply.from, to: reply.to, promotion: reply.promotion });
                const stillMateInOne = !chess.isCheckmate()
                    && chess.turn() === player
                    && matingMoves(chess.fen()).length > 0;
                chess.undo();

                if (!stillMateInOne) {
                    forces = false;
                    break;
                }
            }

            if (forces) {
                keys.push(toUci(first));
            }
        }

        chess.undo();
    }

    return keys;
}

describe('the Beginner Checkmates starter puzzles', () => {
    it('are 12 different puzzles with only the stored fields, none from the home page', () => {
        assert.equal(puzzles.length, 12);
        assert.equal(new Set(puzzles.map((p) => p.lichess_id)).size, 12);
        assert.equal(new Set(puzzles.map((p) => p.fen)).size, 12);

        const homeIds = new Set(homePuzzles.map((p) => p.id));

        for (const puzzle of puzzles) {
            assert.deepEqual(
                Object.keys(puzzle).sort(),
                ['fen', 'game_url', 'lichess_id', 'moves', 'plays', 'rating', 'themes'],
                'only the Lichess fields we mean to store, no player details',
            );
            assert.match(puzzle.lichess_id, /^[A-Za-z0-9]{5}$/);
            assert.match(puzzle.game_url, /^https:\/\/lichess\.org\/[A-Za-z0-9]+(\/black)?#\d+$/);
            assert.equal(Number.isInteger(puzzle.rating), true);
            assert.equal(Number.isInteger(puzzle.plays), true);
            assert.equal(Array.isArray(puzzle.themes), true);
            assert.equal(puzzle.themes.length > 0, true);
            assert.equal(homeIds.has(puzzle.lichess_id), false, `${puzzle.lichess_id} is already a home page puzzle`);
            assert.equal([2, 4].includes(puzzle.moves.length), true, `${puzzle.lichess_id}: 2 or 4 moves expected`);
        }
    });

    it('go mate in 1 for the first eight and mate in 2 for the last four, easiest first', () => {
        const first = puzzles.slice(0, 8);
        const last = puzzles.slice(8);

        for (const puzzle of first) {
            assert.equal(puzzle.moves.length, 2);
            assert.equal(puzzle.themes.includes('mateIn1'), true, puzzle.lichess_id);
            assert.equal(puzzle.rating >= 500 && puzzle.rating <= 950, true, `${puzzle.lichess_id} rating ${puzzle.rating}`);
        }

        for (const puzzle of last) {
            assert.equal(puzzle.moves.length, 4);
            assert.equal(puzzle.themes.includes('mateIn2'), true, puzzle.lichess_id);
            assert.equal(puzzle.rating >= 800 && puzzle.rating <= 1150, true, `${puzzle.lichess_id} rating ${puzzle.rating}`);
        }

        for (const group of [first, last]) {
            for (let i = 1; i < group.length; i++) {
                assert.equal(group[i].rating >= group[i - 1].rating, true, `${group[i].lichess_id} is harder than the puzzle before it`);
            }

            const sides = new Set(group.map((puzzle) => new Chess(puzzle.fen).turn() === 'b' ? 'white' : 'black'));
            assert.deepEqual([...sides].sort(), ['black', 'white'], 'both colours must have puzzles to solve');
        }
    });

    it('link to the Lichess game at the right ply, with /black only when the solver is Black', () => {
        const anchor = (fen) => {
            const [, side, , , , fullmove] = fen.split(' ');

            return 2 * (Number(fullmove) - 1) + (side === 'b' ? 1 : 0) + 1;
        };

        // FEN side b on move 24 gives ply 48; FEN side w on move 27 gives ply 53.
        assert.equal(anchor('8/8/8/8/8/8/8/8 b - - 0 24'), 48);
        assert.equal(anchor('8/8/8/8/8/8/8/8 w - - 0 27'), 53);

        // White to solve (FEN side b): no colour suffix.
        assert.equal(puzzles[0].lichess_id, 'teBjd');
        assert.equal(puzzles[0].game_url, 'https://lichess.org/zXpPZzQJ#66');
        // Black to solve (FEN side w): /black.
        assert.equal(puzzles[1].lichess_id, 'nFMKo');
        assert.equal(puzzles[1].game_url, 'https://lichess.org/1lVoVBsL/black#27');

        for (const puzzle of puzzles) {
            const [, side] = puzzle.fen.split(' ');
            const solverIsBlack = side === 'w';
            const match = /^https:\/\/lichess\.org\/([A-Za-z0-9]+)(\/black)?#(\d+)$/.exec(puzzle.game_url);

            assert.ok(match, `${puzzle.lichess_id}: unexpected game_url ${puzzle.game_url}`);
            assert.equal(match[2] === '/black', solverIsBlack, `${puzzle.lichess_id}: /black only when the solver is Black`);
            assert.equal(Number(match[3]), anchor(puzzle.fen), `${puzzle.lichess_id}: anchor is the ply of the opponent's move`);
        }
    });

    it('play through PuzzleEngine to checkmate in the claimed number of moves', () => {
        for (const puzzle of puzzles) {
            const engine = new PuzzleEngine(puzzle);
            const playerColor = new Chess(puzzle.fen).turn() === 'b' ? 'w' : 'b';

            assert.equal(engine.playerColor, playerColor, puzzle.lichess_id);

            engine.playOpponent();
            assert.equal(engine.played[0].uci, puzzle.moves[0], puzzle.lichess_id);

            let playerMoves = 0;

            while (!engine.isSolved) {
                const next = engine.hint();
                assert.ok(next, `${puzzle.lichess_id}: expected a move for the player`);
                const result = engine.tryMove(next.from, next.to, next.promotion);
                assert.equal(result.result, 'correct', `${puzzle.lichess_id} move ${playerMoves + 1}`);
                playerMoves++;
                engine.playOpponent();
            }

            assert.equal(playerMoves, mateLength(puzzle), `${puzzle.lichess_id} mate in ${mateLength(puzzle)}`);
            assert.equal(playerMoves, 1 + (puzzle.moves.length === 4 ? 1 : 0));
            assert.equal(engine.index, puzzle.moves.length, puzzle.lichess_id);
            assert.equal(engine.chess.isCheckmate(), true, `${puzzle.lichess_id} must end in checkmate`);
        }
    });

    it('have one unique solution: a single mating move, or a single move that forces mate', () => {
        for (const puzzle of puzzles) {
            const position = afterTrigger(puzzle);

            if (mateLength(puzzle) === 1) {
                assert.deepEqual(matingMoves(position.fen()), [puzzle.moves[1]], `${puzzle.lichess_id} has one mating move`);
                continue;
            }

            assert.deepEqual(forcingMateInTwo(position.fen()), [puzzle.moves[1]], `${puzzle.lichess_id} has one forcing first move`);

            // The stored line is a legal reply and checkmate for every move in it.
            const chess = new Chess(position.fen());
            chess.move({ from: puzzle.moves[1].slice(0, 2), to: puzzle.moves[1].slice(2, 4), promotion: puzzle.moves[1][4] });
            const reply = chess.move({ from: puzzle.moves[2].slice(0, 2), to: puzzle.moves[2].slice(2, 4), promotion: puzzle.moves[2][4] });
            assert.ok(reply, `${puzzle.lichess_id}: the stored reply is legal`);
            chess.move({ from: puzzle.moves[3].slice(0, 2), to: puzzle.moves[3].slice(2, 4), promotion: puzzle.moves[3][4] });
            assert.equal(chess.isCheckmate(), true, `${puzzle.lichess_id}: the stored line ends in checkmate`);
        }
    });
});
