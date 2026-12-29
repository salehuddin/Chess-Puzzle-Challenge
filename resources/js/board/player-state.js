// The play screen's state: joins the solving engine, the board adapter and the
// Livewire actions. The browser parts are passed in, so this runs in Node too.
import { PuzzleEngine } from './puzzle-engine.js';
import { clearState, readState, storageKey, unsavedPuzzleIds, writeState } from './saved-state.js';

const REPLY_DELAY = 500;
const SOLUTION_DELAY = 700;
const AUTO_ADVANCE_DELAY = 2500;

// Livewire answers these when the login has gone (403 comes from the component's guard).
const SIGNED_OUT = [401, 403, 419];

const colorName = (color) => (color === 'w' ? 'White' : 'Black');

/**
 * @param {{ preview?: boolean }} options  preview never talks to a server or to storage
 * @param {{ createBoard: Function, storage: () => Storage, path: () => string, reload: () => void,
 *           setTimeout?: Function, clearTimeout?: Function }} env
 */
export function createPlayer({ preview = false } = {}, env) {
    const startTimer = env.setTimeout ?? ((callback, delay) => setTimeout(callback, delay));
    const stopTimer = env.clearTimeout ?? ((id) => clearTimeout(id));
    // Kept out of Alpine's reactive state: chess.js and the board must not be proxied.
    let engine = null;
    let board = null;
    let boardElement = null;
    let recordedHints = new Set();
    let timers = [];
    let unintercept = [];
    // Changes when another puzzle is loaded, so late server replies are ignored.
    let generation = 0;
    // Whether a puzzle has been on screen before, so focus only moves on a change.
    let hasLoaded = false;
    // Set once Livewire tries to send us to the login page. Only a reload undoes it.
    let signedOut = false;
    const waiting = new Set();

    // A redirect we stop leaves Livewire's promise unsettled, so that case rejects here.
    const ask = (call) => new Promise((resolve, reject) => {
        if (signedOut) {
            reject(new Error('signed out'));

            return;
        }
        waiting.add(reject);
        call().then(resolve, reject).finally(() => waiting.delete(reject));
    });

    const later = (callback, delay) => timers.push(startTimer(callback, delay));
    const clearTimers = () => {
        timers.forEach(stopTimer);
        timers = [];
    };

    return {
        puzzleId: null,
        number: 0,
        themes: [],

        dataError: '',
        playerColor: 'w',
        opponentMove: '',
        solved: false,
        /** Solved and still on screen: the next puzzle from the server waits for the player. */
        holding: false,
        saveStatus: 'idle', // idle | saving | saved | failed
        sessionExpired: false,
        /** The player already went through login for this solve. */
        loginTried: false,
        /** Continuing past a puzzle with broken data. */
        continuing: false,
        continueError: '',
        /** The pieces in words, for screen readers. */
        position: { white: [], black: [] },
        helpUsed: false,
        busy: false, // opponent about to reply, or the solution is playing
        canUndo: false,
        wrongCount: 0,
        hintLevel: 0,
        stayed: false,
        shake: false,
        message: '',
        messageType: 'info', // info | correct | wrong
        announcement: '',
        showTyped: false,
        typed: '',

        init() {
            if (preview) return;

            // Handle failed saves ourselves instead of Livewire's error dialog.
            for (const action of ['solvePuzzle', 'solveWithHelp', 'skipPuzzle', 'selectPuzzle', 'recordAttempt', 'recordHint']) {
                unintercept.push(this.$wire.$intercept(action, ({ onError }) => {
                    onError(({ response, preventDefault }) => {
                        preventDefault();
                        if (SIGNED_OUT.includes(response?.status)) this.sessionExpired = true;
                    });
                }));

                // With the login gone, the auth middleware redirects and Livewire would
                // follow it at once. Stay, keep the solve and offer to log in.
                unintercept.push(this.$wire.$interceptRequest(action, ({ onRedirect }) => {
                    onRedirect(({ url, preventDefault }) => {
                        if (!/\/login(\?|$)/.test(url)) return;
                        preventDefault();
                        signedOut = true;
                        this.sessionExpired = true;
                        waiting.forEach((reject) => reject(new Error('signed out')));
                        waiting.clear();
                    });
                }));
            }

            this.$nextTick(() => this.start());
        },

        /**
         * First load. A solve that never reached the server may belong to another
         * puzzle than the one shown (free mode), so go back to it first.
         */
        async start() {
            const scope = env.path();
            const solved = this.$wire.solvedPuzzleIds ?? [];
            let pending = null;

            for (const id of unsavedPuzzleIds(env.storage(), scope)) {
                if (solved.includes(id)) clearState(env.storage(), storageKey(scope, id));
                else pending ??= id;
            }

            if (pending !== null && !this.$wire.isComplete && pending !== this.$wire.currentPuzzleId) {
                try {
                    await ask(() => this.$wire.selectPuzzle(pending));
                } catch {
                    // carry on with the current puzzle
                }
            }

            this.onPuzzleLoaded();
        },

        destroy() {
            generation++;
            clearTimers();
            unintercept.forEach((off) => off?.());
            unintercept = [];
            board?.destroy();
            board = null;
        },

        /** Alpine's "puzzle-loaded" handler. Ignored while a solved puzzle is still on screen. */
        onPuzzleLoaded() {
            if (this.holding || this.$wire.isComplete || !this.$wire.currentPuzzleId) return;
            if (this.$wire.currentPuzzleId === this.puzzleId && board) return;

            this.load({
                id: this.$wire.currentPuzzleId,
                fen: this.$wire.currentFen,
                moves: this.$wire.currentMoves,
                themes: this.$wire.currentPuzzleThemes,
                number: this.$wire.orderedPuzzleIds.indexOf(this.$wire.currentPuzzleId) + 1,
            });
        },

        load({ id, fen, moves, themes = [], number = 0 }) {
            generation++;
            clearTimers();
            Object.assign(this, {
                puzzleId: id,
                number,
                themes: (themes ?? []).map((theme) => String(theme)),
                dataError: '',
                opponentMove: '',
                solved: false,
                holding: false,
                saveStatus: 'idle',
                helpUsed: false,
                busy: true,
                canUndo: false,
                wrongCount: 0,
                hintLevel: 0,
                stayed: false,
                shake: false,
                message: '',
                messageType: 'info',
                typed: '',
                sessionExpired: false,
                loginTried: false,
                continuing: false,
                continueError: '',
                position: { white: [], black: [] },
            });
            recordedHints = new Set();
            const moved = hasLoaded;
            hasLoaded = true;

            try {
                engine = new PuzzleEngine({ fen, moves });
            } catch (error) {
                engine = null;
                board?.destroy();
                board = null;
                this.dataError = error.message;
                this.announce(`Puzzle ${number || ''} could not be loaded.`);
                if (moved) this.focus('errorHeading');

                return;
            }

            this.playerColor = engine.playerColor;
            // The admin panel can replace the board element when it re-renders.
            if (board && boardElement !== this.$refs.board) {
                board.destroy();
                board = null;
            }
            boardElement = this.$refs.board;
            board ??= env.createBoard(boardElement, {
                destinations: (from) => (this.busy || this.solved ? [] : engine?.legalDestinations(from) ?? []),
                move: (from, to, promotion) => this.play(from, to, promotion),
            });
            board.load(engine.fen, engine.playerColor);
            this.showPosition();
            if (moved && !preview) this.focus('heading');

            const saved = preview ? null : readState(env.storage(), this.key());
            if (saved && engine.restore(saved) && engine.index > 0) {
                this.resume(saved);
            } else {
                engine.reset();
                if (saved) {
                    this.wrongCount = Number(saved.wrong) || 0;
                }
                later(() => this.reply(), REPLY_DELAY);
            }
        },

        resume(saved) {
            this.wrongCount = Number(saved.wrong) || 0;
            this.helpUsed = Boolean(saved.help);
            this.loginTried = Boolean(saved.loginTried);
            recordedHints = new Set(Array.isArray(saved.hinted) ? saved.hinted : []);
            board.setPosition(engine.fen, { animate: false });
            this.syncMoves();

            if (this.helpUsed && !engine.isSolved) {
                this.showSolution();
            } else if (engine.isSolved) {
                this.busy = false;
                this.onSolved();
                if (engine.isOpponentTurn) later(() => this.reply(), REPLY_DELAY);
            } else if (engine.isOpponentTurn) {
                later(() => this.reply(), REPLY_DELAY);
            } else {
                this.allowMove();
            }
        },

        key() {
            return storageKey(env.path(), this.puzzleId);
        },

        persist() {
            if (preview || !engine) return;
            writeState(env.storage(), this.key(), {
                ...engine.serialize(),
                wrong: this.wrongCount,
                hinted: [...recordedHints],
                help: this.helpUsed,
                loginTried: this.loginTried,
                unsaved: this.solved && this.saveStatus !== 'saved',
            });
        },

        syncMoves() {
            const last = engine.lastMove;
            this.opponentMove = engine.lastOpponentMove?.san ?? '';
            this.canUndo = engine.canUndo;
            board.setLastMove(last);
            this.showPosition();
        },

        showPosition() {
            this.position = engine.pieces();
        },

        /** Move keyboard and screen reader users to the new task without scrolling. */
        focus(ref) {
            this.$nextTick(() => this.$refs[ref]?.focus({ preventScroll: true }));
        },

        allowMove() {
            this.busy = false;
            board.setInput(engine.isPlayerTurn);
        },

        announce(text) {
            this.announcement = '';
            this.$nextTick(() => {
                this.announcement = text;
            });
        },

        say(type, text, announce = text) {
            this.messageType = type;
            this.message = text;
            if (announce) this.announce(announce);
        },

        reply() {
            const move = engine?.playOpponent();
            if (move) {
                board.setPosition(engine.fen);
                this.syncMoves();
                this.persist();
                if (!this.solved) this.announce(`${colorName(move.color)} played ${move.san}. Your turn.`);
            }
            if (!this.solved) this.allowMove();
        },

        play(from, to, promotion) {
            if (!engine || this.busy || this.solved) return;

            const { result, solved, move } = engine.tryMove(from, to, promotion);
            board.setPosition(engine.fen);

            if (result === 'illegal') {
                this.say('wrong', "That move isn't legal here.");

                return;
            }

            if (result === 'wrong') {
                this.wrong();

                return;
            }

            this.hintLevel = 0;
            board.setHint([]);
            board.setInput(false);
            this.syncMoves();

            if (solved) {
                this.onSolved();
            } else {
                this.busy = true;
                this.say('correct', 'Correct', `${move.san} is correct.`);
                this.persist();
            }

            if (engine.isOpponentTurn) later(() => this.reply(), REPLY_DELAY);
        },

        wrong() {
            this.wrongCount++;
            this.say('wrong', 'Not the best move. Try again.');
            this.shake = false;
            this.$nextTick(() => {
                this.shake = true;
                later(() => (this.shake = false), 400);
            });
            this.persist();
            if (!preview) this.$wire.recordAttempt(this.puzzleId)?.catch(() => {});
        },

        submitTyped() {
            if (!engine || this.busy || this.solved || !this.typed.trim()) return;

            const move = engine.parseInput(this.typed);
            if (!move) {
                this.say('wrong', `"${this.typed.trim()}" isn't a legal move here. Type it like Nf3, g1f3 or e8=Q.`);

                return;
            }

            this.typed = '';
            board.cancelInput();
            this.play(move.from, move.to, move.promotion);
        },

        hint() {
            const move = engine?.hint();
            if (!move || this.busy) return;

            this.hintLevel = Math.min(this.hintLevel + 1, 2);
            board.setHint(this.hintLevel === 2 ? [move.from, move.to] : [move.from]);
            this.say(
                'info',
                this.hintLevel === 2 ? `Move it from ${move.from} to ${move.to}.` : `Look at the piece on ${move.from}.`,
            );

            if (!recordedHints.has(engine.index)) {
                recordedHints.add(engine.index);
                this.persist();
                if (!preview) this.$wire.recordHint(this.puzzleId)?.catch(() => {});
            }
        },

        undo() {
            if (!engine || this.busy || this.solved || !engine.undo()) return;

            this.hintLevel = 0;
            this.message = '';
            board.cancelInput();
            board.setHint([]);
            board.setPosition(engine.fen);
            this.syncMoves();
            this.allowMove();
            this.persist();
        },

        reset() {
            if (!engine || this.solved) return;

            clearTimers();
            engine.reset();
            this.helpUsed = false;
            this.hintLevel = 0;
            this.message = '';
            this.opponentMove = '';
            this.canUndo = false;
            this.busy = true;
            board.load(engine.fen, engine.playerColor);
            this.showPosition();
            this.persist();
            later(() => this.reply(), REPLY_DELAY);
        },

        get revealAfter() {
            return preview ? 3 : this.$wire.revealAfter || 3;
        },

        showSolution() {
            if (!engine || this.solved) return;

            clearTimers();
            this.busy = true;
            this.helpUsed = true;
            this.hintLevel = 0;
            board.cancelInput();
            board.setInput(false);
            board.setHint([]);
            this.say('info', 'Showing the solution.');
            this.persist();

            const step = () => {
                const move = engine.playNext();
                if (move) {
                    board.setPosition(engine.fen);
                    this.syncMoves();
                    this.persist();
                    this.announce(`${colorName(move.color)} played ${move.san}.`);
                    later(step, SOLUTION_DELAY);
                } else {
                    this.busy = false;
                    this.onSolved();
                }
            };
            later(step, SOLUTION_DELAY);
        },

        onSolved() {
            this.solved = true;
            this.holding = true;
            this.message = '';
            this.hintLevel = 0;
            this.canUndo = false;
            board.setInput(false);
            board.setHint([]);
            this.announce('Solved.');
            this.save();
        },

        /** Save at once. The player moves on only after the server has the solve. */
        async save() {
            if (preview || this.saveStatus === 'saving') return;

            const id = this.puzzleId;
            const current = generation;
            this.saveStatus = 'saving';
            this.sessionExpired = false;
            this.persist();
            const key = this.key();

            let ok = false;
            try {
                await ask(() => this.$wire[this.helpUsed ? 'solveWithHelp' : 'solvePuzzle'](id));
                ok = this.$wire.solvedPuzzleIds.includes(id);
            } catch {
                ok = false;
                if (signedOut) this.sessionExpired = true;
            }

            if (ok) clearState(env.storage(), key);
            if (current !== generation) return;

            if (!ok) {
                this.saveStatus = 'failed';
                // Only an immediate refusal means logging in didn't help.
                if (!this.sessionExpired) this.loginTried = false;
                this.announce(this.sessionExpired ? "You've been signed out." : "Couldn't save.");

                return;
            }

            this.saveStatus = 'saved';
            if (!this.stayed) later(() => this.advance(), AUTO_ADVANCE_DELAY);
        },

        retrySave() {
            this.saveStatus = 'idle';
            this.save();
        },

        /**
         * Reloading this page sends a signed-out player to the login form and back
         * here, where the stored solve is restored and sent.
         */
        logIn() {
            this.loginTried = true;
            this.persist();
            env.reload();
        },

        /** A puzzle with broken data: pass it, so it doesn't block the challenge. */
        async continueBroken() {
            if (preview || this.continuing) return;

            const id = this.puzzleId;
            const current = generation;
            this.continuing = true;
            this.continueError = '';
            this.sessionExpired = false;

            let ok = false;
            try {
                await ask(() => this.$wire.solveWithHelp(id));
                ok = this.$wire.solvedPuzzleIds.includes(id);
            } catch {
                ok = false;
                if (signedOut) this.sessionExpired = true;
            }

            if (current !== generation) return;
            this.continuing = false;

            if (!ok) {
                this.continueError = this.sessionExpired ? "You've been signed out. Log in to carry on." : "Couldn't save. Try again.";

                return;
            }

            this.$nextTick(() => this.onPuzzleLoaded());
        },

        stay() {
            this.stayed = true;
            clearTimers();
        },

        advance() {
            clearTimers();
            this.holding = false;
            this.solved = false;
            this.puzzleId = null;
            this.$nextTick(() => this.onPuzzleLoaded());
        },

        async skip() {
            if (preview || this.holding) return;

            const id = this.puzzleId;
            this.sessionExpired = false;
            try {
                await ask(() => this.$wire.skipPuzzle(id));
                if (this.$wire.currentPuzzleId !== id) clearState(env.storage(), storageKey(env.path(), id));
            } catch {
                this.say('wrong', signedOut || this.sessionExpired ? "You've been signed out. Reload the page to log in." : "Couldn't skip. Check your connection and try again.");
            }
        },

        /** Free mode: jump to another puzzle, leaving a solved one behind. */
        select(id) {
            clearTimers();
            this.holding = false;
            this.sessionExpired = false;
            ask(() => this.$wire.selectPuzzle(id)).catch(() => {
                this.say('wrong', signedOut || this.sessionExpired ? "You've been signed out. Reload the page to log in." : "Couldn't open that puzzle. Try again.");
            });
        },
    };
}
