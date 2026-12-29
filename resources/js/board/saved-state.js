// Half-solved puzzles kept in localStorage. Old or invalid data is ignored.
const VERSION = 2;
const MAX_AGE = 24 * 60 * 60 * 1000;

export const storageKey = (scope, puzzleId) => `cpc-puzzle:v${VERSION}:${scope}:${puzzleId}`;

export function readState(storage, key, now = Date.now()) {
    try {
        const state = JSON.parse(storage.getItem(key));

        if (state?.v !== VERSION || !Array.isArray(state.played)) {
            return null;
        }

        // A solve that still has to reach the server never expires.
        if (!state.unsaved && now - state.savedAt > MAX_AGE) {
            storage.removeItem(key);

            return null;
        }

        return state;
    } catch {
        return null;
    }
}

/** Puzzles of this page whose solve has not reached the server. */
export function unsavedPuzzleIds(storage, scope) {
    const prefix = storageKey(scope, '');

    try {
        return Array.from({ length: storage.length }, (_, i) => storage.key(i))
            .filter((key) => key?.startsWith(prefix) && readState(storage, key)?.unsaved)
            .map((key) => Number(key.slice(prefix.length)));
    } catch {
        return [];
    }
}

export function writeState(storage, key, state, now = Date.now()) {
    try {
        storage.setItem(key, JSON.stringify({ ...state, v: VERSION, savedAt: now }));
    } catch {
        // storage full or blocked: playing still works
    }
}

export function clearState(storage, key) {
    try {
        storage.removeItem(key);
    } catch {
        // ignore
    }
}
