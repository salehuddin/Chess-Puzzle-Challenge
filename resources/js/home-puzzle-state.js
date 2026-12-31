// The state of the try-it puzzle on the home page. No DOM and no server calls: the
// board and the view are passed in, so it runs in Node for the tests.
import { PuzzleEngine } from './board/puzzle-engine.js';

const REPLY_DELAY = 500;
const SOLUTION_DELAY = 700;
const SOLUTION_AFTER = 3;

const colorName = (color) => (color === 'w' ? 'White' : 'Black');

export const taskText = (color, goal) => `${colorName(color)} to move. Find the ${goal === 'mate' ? 'checkmate' : 'best move'}.`;

/**
 * @param {{ puzzles: Array<{fen:string,moves:string[],goal:string}>, createBoard: Function,
 *           render: (state: object) => void, setTimeout?: Function, clearTimeout?: Function }} env
 *        createBoard receives the { destinations, move } handlers and returns a board.
 */
export function createHomePuzzle(env) {
    const startTimer = env.setTimeout ?? ((callback, delay) => setTimeout(callback, delay));
    const stopTimer = env.clearTimeout ?? ((id) => clearTimeout(id));
    const state = { seq: 0 };
    let engine = null;
    let timers = [];

    const board = env.createBoard({
        destinations: (from) => (state.busy || state.solved ? [] : engine.legalDestinations(from)),
        move: (from, to, promotion) => play(from, to, promotion),
    });

    const later = (callback, delay) => timers.push(startTimer(callback, delay));
    const clearTimers = () => {
        timers.forEach(stopTimer);
        timers = [];
    };

    const render = () => env.render({ ...state, pieces: engine.pieces() });

    /** `seq` changes with every message, so a repeated one is announced again. */
    const say = (type, message) => {
        state.messageType = type;
        state.message = message;
        state.seq++;
        render();
    };

    function load(index) {
        clearTimers();
        const puzzle = env.puzzles[index];
        engine = new PuzzleEngine(puzzle);
        Object.assign(state, {
            index,
            total: env.puzzles.length,
            task: taskText(engine.playerColor, puzzle.goal),
            busy: true,
            solved: false,
            revealed: false,
            wrong: 0,
            canShowSolution: false,
            hintLevel: 0,
        });
        board.load(engine.fen, engine.playerColor);
        say('info', '');
        later(reply, REPLY_DELAY);
    }

    function reply() {
        const move = engine.playOpponent();
        if (move) {
            board.setPosition(engine.fen);
            board.setLastMove(move);
        }
        state.busy = false;
        board.setInput(engine.isPlayerTurn);
        if (move) say(state.messageType === 'correct' ? 'correct' : 'info', `${colorName(move.color)} played ${move.san}. Your turn.`);
        else render();
    }

    function finish() {
        state.busy = false;
        state.solved = true;
        state.hintLevel = 0;
        board.setInput(false);
        board.setHint([]);
        say(state.revealed ? 'info' : 'solved', state.revealed ? "That's the solution." : 'Solved! Well played.');
    }

    function play(from, to, promotion) {
        if (state.busy || state.solved) return;

        const { result, solved, move } = engine.tryMove(from, to, promotion);
        board.setPosition(engine.fen);

        if (result === 'illegal') {
            say('wrong', "That move isn't legal here.");

            return;
        }

        if (result === 'wrong') {
            state.wrong++;
            state.canShowSolution = state.wrong >= SOLUTION_AFTER;
            say('wrong', `${move.san} isn't it. Try again.`);

            return;
        }

        state.hintLevel = 0;
        board.setHint([]);
        board.setLastMove(move);
        board.setInput(false);

        if (solved) {
            finish();

            return;
        }

        state.busy = true;
        say('correct', `${move.san} is correct.`);
        later(reply, REPLY_DELAY);
    }

    function submit(text) {
        if (state.busy || state.solved || !String(text).trim()) return false;

        const move = engine.parseInput(text);
        if (!move) {
            say('wrong', `"${String(text).trim()}" isn't a legal move here. Type it like Nf3 or g1f3.`);

            return false;
        }

        board.cancelInput();
        play(move.from, move.to, move.promotion);

        return true;
    }

    function hint() {
        const move = state.busy ? null : engine.hint();
        if (!move) return;

        state.hintLevel = Math.min(state.hintLevel + 1, 2);
        board.setHint(state.hintLevel === 2 ? [move.from, move.to] : [move.from]);
        say('info', state.hintLevel === 2 ? `Move it from ${move.from} to ${move.to}.` : `Look at the piece on ${move.from}.`);
    }

    function showSolution() {
        if (state.solved || state.revealed) return;

        clearTimers();
        state.busy = true;
        state.revealed = true;
        state.hintLevel = 0;
        board.cancelInput();
        board.setInput(false);
        board.setHint([]);
        say('info', 'Showing the solution.');

        const step = () => {
            const move = engine.playNext();
            if (!move) {
                finish();

                return;
            }
            board.setPosition(engine.fen);
            board.setLastMove(move);
            say('info', `${colorName(move.color)} played ${move.san}.`);
            later(step, SOLUTION_DELAY);
        };
        later(step, SOLUTION_DELAY);
    }

    load(0);

    return {
        state,
        submit,
        hint,
        showSolution,
        reset: () => load(state.index),
        next: () => load((state.index + 1) % env.puzzles.length),
    };
}
