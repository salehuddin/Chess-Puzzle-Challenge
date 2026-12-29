import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { clearState, readState, storageKey, writeState } from '../../resources/js/board/saved-state.js';

const storage = () => {
    const data = new Map();

    return {
        getItem: (key) => data.get(key) ?? null,
        setItem: (key, value) => data.set(key, value),
        removeItem: (key) => data.delete(key),
    };
};

const DAY = 24 * 60 * 60 * 1000;

describe('saved state', () => {
    const key = storageKey('/play/1', 7);

    it('round-trips with a versioned key', () => {
        const store = storage();
        writeState(store, key, { played: ['e2e4'] });

        assert.match(key, /^cpc-puzzle:v2:/);
        assert.deepEqual(readState(store, key).played, ['e2e4']);
        clearState(store, key);
        assert.equal(readState(store, key), null);
    });

    it('ignores old-format and invalid data', () => {
        const store = storage();

        for (const raw of ['{', 'null', '"x"', '{"puzzleId":7,"fen":"x","currentMoveIndex":1}', '{"v":2}']) {
            store.setItem(key, raw);
            assert.equal(readState(store, key), null, raw);
        }
    });

    it('expires after a day, but never while a solve is unsaved', () => {
        const store = storage();

        writeState(store, key, { played: [] }, 0);
        assert.equal(readState(store, key, DAY + 1), null);

        writeState(store, key, { played: [], unsaved: true }, 0);
        assert.ok(readState(store, key, 10 * DAY));
    });

    it('survives storage that throws', () => {
        const broken = {
            getItem: () => { throw new Error('blocked'); },
            setItem: () => { throw new Error('full'); },
            removeItem: () => { throw new Error('blocked'); },
        };

        assert.doesNotThrow(() => writeState(broken, key, { played: [] }));
        assert.doesNotThrow(() => clearState(broken, key));
        assert.equal(readState(broken, key), null);
    });
});
