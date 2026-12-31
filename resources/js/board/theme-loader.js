// Decides which sprite is on screen when the theme changes, without races:
// - the new sprite is loaded and applied first, so the pieces never vanish;
// - a late answer for an older choice is dropped;
// - a failed swap keeps the theme that is on screen;
// - if nothing can be shown on first load, Classic is tried again twice with a short
//   delay and then `onUnavailable` is called, so the page can offer "Try again".
// `load(key)` resolves to the sprite text or rejects; `apply(html)` puts it on screen
// synchronously and returns false if the text was not a usable sprite; `onApplied(key)`
// hears which theme is really on screen (start, success, switch back, recovery).
import { DEFAULT_THEME, normalizeTheme } from './themes.js';

const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

export function createThemeLoader(
    {
        load,
        apply,
        onApplied,
        onUnavailable,
        retries = 2,
        retryDelay = 350,
        wait = pause,
    },
    initialTheme,
) {
    let displayed = null;
    let desired = normalizeTheme(initialTheme);
    let loading = null;
    let requestId = 0;
    let attempts = 0;
    let failed = false;
    let destroyed = false;

    const report = () => onApplied(displayed ?? DEFAULT_THEME);

    function giveUp() {
        loading = null;
        failed = true;
        if (onUnavailable) onUnavailable();
    }

    function failedOnce(key) {
        loading = null;

        if (displayed !== null) {
            // A swap failed: keep the theme on screen, as before.
            desired = displayed;
            attempts = 0;
            report();

            return;
        }
        if (key !== DEFAULT_THEME) {
            // Nothing is on screen yet: fall back to Classic first.
            attempts = 0;
            run(DEFAULT_THEME, true);

            return;
        }
        // Classic failed too: retry it twice with a short delay before giving up.
        if (attempts < retries) {
            attempts++;
            const id = requestId;
            wait(retryDelay).then(() => {
                if (id !== requestId || destroyed) return;
                run(DEFAULT_THEME, true);
            });

            return;
        }
        giveUp();
    }

    function commit(key, html) {
        if (!apply(html)) {
            failedOnce(key);

            return;
        }
        displayed = key;
        loading = null;
        attempts = 0;
        failed = false;
        report();
    }

    // `fallback`: loading Classic while the player's choice stays `desired`.
    function run(key, fallback = false) {
        const id = ++requestId;
        loading = key;

        Promise.resolve()
            .then(() => load(key))
            .then(
                (html) => {
                    if (id !== requestId || destroyed) return;
                    if (!fallback && desired !== key) return;
                    try {
                        commit(key, html);
                    } catch {
                        failedOnce(key);
                    }
                },
                () => {
                    if (id !== requestId || destroyed) return;
                    if (!fallback && desired !== key) return;
                    failedOnce(key);
                },
            );
    }

    /** The player chose `key` (or the board asks for the saved choice on build). */
    function choose(key) {
        const next = normalizeTheme(key);

        if (next === desired && !failed && (loading === next || displayed === next)) return;
        if (next === displayed) {
            // Back to the theme already on screen: drop the pending load.
            desired = next;
            loading = null;
            attempts = 0;
            failed = false;
            requestId++;
            report();

            return;
        }
        desired = next;
        failed = false;
        attempts = 0;
        run(next);
    }

    /** The player pressed "Try again", or a rebuilt board asks again after a give-up. */
    function retry() {
        if (destroyed || loading !== null) return;
        if (displayed !== null) {
            failed = false;
            report();

            return;
        }
        failed = false;
        attempts = 0;
        run(desired);
    }

    return {
        choose,
        retry,
        get displayed() {
            return displayed;
        },
        get desired() {
            return desired;
        },
        get failed() {
            return failed;
        },
        /** Tries again to show the wanted theme, e.g. after the board is rebuilt. */
        resume() {
            if (failed) {
                retry();

                return;
            }
            choose(desired);
        },
        /** The board is gone: drop any load or retry still in flight. */
        cancel() {
            destroyed = true;
            requestId++;
            loading = null;
        },
    };
}
