import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { createPlayer } from '../../resources/js/board/player-state.js';
import { readState, storageKey, writeState } from '../../resources/js/board/saved-state.js';

// White answers 1...b5 with Qd8 mate; the second puzzle is the same position again.
const FEN = '6k1/5ppp/1p6/8/8/8/8/R2Q2K1 b - - 0 1';
const MOVES = ['b6b5', 'd1d8'];
const PATH = '/play/1';

const fakeStorage = () => {
    const data = new Map();

    return {
        getItem: (key) => data.get(key) ?? null,
        setItem: (key, value) => data.set(key, value),
        removeItem: (key) => data.delete(key),
        key: (i) => [...data.keys()][i] ?? null,
        get length() {
            return data.size;
        },
    };
};

function fakeClock() {
    let now = 0;
    let next = 1;
    const timers = new Map();

    return {
        setTimeout: (callback, delay) => {
            timers.set(next, { callback, at: now + delay });

            return next++;
        },
        clearTimeout: (id) => timers.delete(id),
        async advance(ms) {
            const end = now + ms;
            for (;;) {
                await settle();
                const due = [...timers].filter(([, t]) => t.at <= end).sort((a, b) => a[1].at - b[1].at)[0];
                if (!due) break;
                timers.delete(due[0]);
                now = due[1].at;
                due[1].callback();
            }
            now = end;
            await settle();
        },
    };
}

const settle = () => new Promise((resolve) => setImmediate(resolve));

/** A stand-in for the Livewire component with puzzles 1..count. */
function fakeWire({ count = 2, moves = {}, mode = 'strict' } = {}) {
    const wire = {
        calls: [],
        /** null: succeed. 'offline', 'refused' (silently), 'redirect' (to login), or an HTTP status. */
        fail: null,
        /** When set, solves wait for wire.release(). */
        slow: false,
        interceptors: {},
        requestInterceptors: {},
        $interceptRequest(action, callback) {
            this.requestInterceptors[action] = callback;

            return () => delete this.requestInterceptors[action];
        },
        isComplete: false,
        revealAfter: 3,
        orderedPuzzleIds: Array.from({ length: count }, (_, i) => i + 1),
        solvedPuzzleIds: [],
        currentPuzzleThemes: [],
        onLoaded: () => {},
        $intercept(action, callback) {
            this.interceptors[action] = callback;

            return () => delete this.interceptors[action];
        },
        show(id) {
            this.currentPuzzleId = id;
            this.currentFen = id === null ? null : FEN;
            this.currentMoves = id === null ? null : moves[id] ?? MOVES;
        },
        async request(action, id, apply) {
            this.calls.push([action, id]);
            if (this.slow) await new Promise((resolve) => (this.release = resolve));
            if (this.fail === 'offline') throw new Error('offline');
            if (this.fail === 'redirect') {
                this.requestInterceptors[action]?.({
                    onRedirect: (cb) => cb({ url: 'https://example.test/login', preventDefault: () => (this.stayed = true) }),
                });

                // Livewire never settles the action once the redirect is stopped.
                return new Promise(() => {});
            }
            if (typeof this.fail === 'number') {
                this.interceptors[action]?.({
                    onError: (cb) => cb({ response: { status: this.fail }, preventDefault: () => {} }),
                });
                throw new Error(`status ${this.fail}`);
            }
            if (this.fail !== 'refused') apply();
        },
        solve(action, id) {
            return this.request(action, id, () => {
                this.solvedPuzzleIds = [...new Set([...this.solvedPuzzleIds, id])];
                const next = this.orderedPuzzleIds.find((other) => !this.solvedPuzzleIds.includes(other)) ?? null;
                this.isComplete = next === null;
                this.show(next);
                this.onLoaded();
            });
        },
        solvePuzzle(id) {
            return this.solve('solvePuzzle', id);
        },
        solveWithHelp(id) {
            return this.solve('solveWithHelp', id);
        },
        selectPuzzle(id) {
            return this.request('selectPuzzle', id, () => {
                if (mode !== 'free') return;
                this.show(id);
                this.onLoaded();
            });
        },
        skipPuzzle(id) {
            return this.request('skipPuzzle', id, () => {});
        },
        recordAttempt(id) {
            return this.request('recordAttempt', id, () => {});
        },
        recordHint(id) {
            return this.request('recordHint', id, () => {});
        },
    };
    wire.show(1);

    return wire;
}

const fakeBoard = () => {
    const board = { calls: [], destroyed: false };
    for (const name of ['load', 'setPosition', 'setInput', 'cancelInput', 'setLastMove', 'setHint']) {
        board[name] = (...args) => board.calls.push([name, ...args]);
    }
    board.destroy = () => (board.destroyed = true);

    return board;
};

async function setup({ storage = fakeStorage(), wire = fakeWire(), start = true } = {}) {
    const clock = fakeClock();
    const board = fakeBoard();
    const focused = [];
    let reloads = 0;
    const player = createPlayer({}, {
        createBoard: () => board,
        storage: () => storage,
        path: () => PATH,
        reload: () => reloads++,
        setTimeout: clock.setTimeout,
        clearTimeout: clock.clearTimeout,
    });
    Object.assign(player, {
        $wire: wire,
        $refs: { board: {}, heading: { focus: () => focused.push('heading') }, errorHeading: { focus: () => focused.push('error') } },
        $nextTick: (callback) => queueMicrotask(callback),
    });
    wire.onLoaded = () => player.onPuzzleLoaded();

    if (start) {
        player.init();
        await clock.advance(600); // the opponent's opening move
    }

    return { player, wire, storage, clock, board, focused, reloads: () => reloads };
}

const solve = async ({ player, clock }) => {
    player.play('d1', 'd8');
    await clock.advance(0);
};

const key = (id) => storageKey(PATH, id);

describe('holding and saving', () => {
    it('saves at once and holds the next puzzle until the player moves on', async () => {
        const t = await setup();
        await solve(t);

        assert.deepEqual(t.wire.calls, [['solvePuzzle', 1]]);
        assert.equal(t.wire.currentPuzzleId, 2);
        assert.equal(t.player.puzzleId, 1, 'puzzle-loaded is ignored during the hold');
        assert.deepEqual([t.player.holding, t.player.solved, t.player.saveStatus], [true, true, 'saved']);
        assert.equal(t.storage.getItem(key(1)), null);

        t.player.onPuzzleLoaded();
        assert.equal(t.player.puzzleId, 1);

        await t.clock.advance(2500);
        assert.equal(t.player.puzzleId, 2);
        assert.equal(t.player.holding, false);
        assert.deepEqual(t.focused, ['heading'], 'focus moves to the new task, not on first load');
    });

    it('does not advance by itself after Stay here', async () => {
        const t = await setup();
        await solve(t);
        t.player.stay();
        await t.clock.advance(10000);
        assert.equal(t.player.puzzleId, 1);

        t.player.advance();
        await t.clock.advance(0);
        assert.equal(t.player.puzzleId, 2);
    });

    it('keeps the solve when saving fails and sends it on retry', async () => {
        for (const failure of ['offline', 'refused']) {
            const t = await setup();
            t.wire.fail = failure;
            await solve(t);

            assert.equal(t.player.saveStatus, 'failed', failure);
            assert.equal(t.player.sessionExpired, false);
            assert.equal(readState(t.storage, key(1)).unsaved, true);
            await t.clock.advance(10000);
            assert.equal(t.player.puzzleId, 1);

            t.wire.fail = null;
            t.player.retrySave();
            await t.clock.advance(0);
            assert.equal(t.player.saveStatus, 'saved');
            assert.equal(t.storage.getItem(key(1)), null);
        }
    });

    it('sends a restored unsaved solve after a reload', async () => {
        const first = await setup();
        first.wire.fail = 'offline';
        await solve(first);

        const t = await setup({ storage: first.storage });
        assert.deepEqual(t.wire.calls, [['solvePuzzle', 1]]);
        assert.equal(t.player.saveStatus, 'saved');
    });

    it('goes back to an unsaved solve on another puzzle in free mode', async () => {
        const storage = fakeStorage();
        writeState(storage, key(2), { fen: FEN, line: MOVES, played: MOVES, unsaved: true });

        const t = await setup({ storage, wire: fakeWire({ count: 3, mode: 'free' }) });
        assert.deepEqual(t.wire.calls, [['selectPuzzle', 2], ['solvePuzzle', 2]]);
        assert.deepEqual(t.wire.solvedPuzzleIds, [2]);
        assert.equal(storage.getItem(key(2)), null);
    });

    it('ignores a late reply for a puzzle that is no longer shown', async () => {
        const t = await setup({ wire: fakeWire({ count: 3, mode: 'free' }) });
        t.wire.slow = true;
        await solve(t);
        const release = t.wire.release;

        t.wire.slow = false;
        t.player.select(3);
        await t.clock.advance(600);
        assert.equal(t.player.puzzleId, 3);

        t.wire.fail = 'offline';
        release();
        await t.clock.advance(5000);
        assert.deepEqual([t.player.puzzleId, t.player.saveStatus, t.player.solved], [3, 'idle', false]);
        assert.equal(readState(t.storage, key(1)).unsaved, true);
    });

    it('holds the final puzzle and does not load anything after it', async () => {
        const t = await setup({ wire: fakeWire({ count: 1 }) });
        await solve(t);

        assert.equal(t.wire.isComplete, true);
        assert.deepEqual([t.player.holding, t.player.puzzleId, t.player.saveStatus], [true, 1, 'saved']);
        await t.clock.advance(2500);
        assert.equal(t.player.holding, false);
        assert.equal(t.player.puzzleId, null);
    });
});

describe('expired session', () => {
    for (const status of [401, 403, 419]) {
        it(`treats ${status} as signed out and saves after logging in`, async () => {
            const t = await setup();
            t.wire.fail = status;
            await solve(t);
            assert.deepEqual([t.player.saveStatus, t.player.sessionExpired, t.player.loginTried], ['failed', true, false]);

            t.player.logIn();
            assert.equal(t.reloads(), 1);
            assert.equal(readState(t.storage, key(1)).loginTried, true);

            const after = await setup({ storage: t.storage });
            assert.equal(after.player.saveStatus, 'saved');
            assert.equal(after.storage.getItem(key(1)), null);
        });
    }

    it('stays on the page when Livewire is redirected to the login', async () => {
        const t = await setup();
        t.wire.fail = 'redirect';
        await solve(t);

        assert.equal(t.wire.stayed, true);
        assert.deepEqual([t.player.saveStatus, t.player.sessionExpired], ['failed', true]);
        assert.equal(readState(t.storage, key(1)).unsaved, true);
    });

    it('still says so when an earlier wrong move met the redirect first', async () => {
        const t = await setup();
        t.wire.fail = 'redirect';
        t.player.play('d1', 'd2');
        await t.clock.advance(500);
        await solve(t);

        assert.deepEqual([t.player.saveStatus, t.player.sessionExpired], ['failed', true]);
        assert.deepEqual(t.wire.calls.map(([action]) => action), ['recordAttempt'], 'no request that could hang');
    });

    it('knows when logging in did not help', async () => {
        const t = await setup();
        t.wire.fail = 403;
        await solve(t);
        t.player.logIn();

        const wire = fakeWire();
        wire.fail = 403;
        const after = await setup({ storage: t.storage, wire });
        assert.deepEqual([after.player.sessionExpired, after.player.loginTried], [true, true]);
    });
});

describe('broken puzzle', () => {
    const broken = () => fakeWire({ moves: { 1: ['b6b5', 'zz'] } });

    it('can be passed so it does not block the challenge', async () => {
        const t = await setup({ wire: broken() });
        assert.notEqual(t.player.dataError, '');

        await t.player.continueBroken();
        await t.clock.advance(600);
        assert.deepEqual(t.wire.calls, [['solveWithHelp', 1]]);
        assert.deepEqual([t.player.puzzleId, t.player.dataError], [2, '']);
        assert.deepEqual(t.focused, ['heading']);
    });

    it('says why when it cannot be passed', async () => {
        const t = await setup({ wire: broken() });
        t.wire.fail = 403;
        await t.player.continueBroken();
        assert.match(t.player.continueError, /signed out/);

        t.wire.fail = 'offline';
        await t.player.continueBroken();
        assert.match(t.player.continueError, /Try again/);
    });
});

describe('position in words', () => {
    it('lists the pieces and follows each move', async () => {
        const t = await setup();
        assert.deepEqual(t.player.position.white, ['King on g1', 'Queen on d1', 'Rook on a1']);
        assert.ok(t.player.position.black.includes('Pawn on b5'));

        await solve(t);
        assert.ok(t.player.position.white.includes('Queen on d8'));
    });
});
