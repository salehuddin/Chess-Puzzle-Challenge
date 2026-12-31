// The board piece themes: the one list of choices and how the player's choice is kept.
// No DOM is needed to read or save a choice, so the tests run this file in Node.
export const STORAGE_KEY = 'cpc-board-theme';
export const DEFAULT_THEME = 'classic';

export const THEMES = [
    {
        key: 'classic',
        label: 'Classic',
        piecesUrl: new URL('../../../node_modules/cm-chessboard/assets/pieces/standard.svg', import.meta.url).href,
        cssClass: 'cpc-classic',
        credit: {
            name: 'Cburnett and Rfc1394',
            license: 'CC BY-SA 3.0',
            url: 'https://creativecommons.org/licenses/by-sa/3.0/',
        },
    },
    {
        key: 'wood',
        label: 'Wood',
        piecesUrl: new URL('./pieces/wood.svg', import.meta.url).href,
        cssClass: 'cpc-wood',
        credit: {
            name: 'Celtic by Maurizio Monge',
            license: 'MIT',
            url: 'https://github.com/maurimo/chess-art',
        },
    },
    {
        key: 'ocean',
        label: 'Ocean',
        piecesUrl: new URL('./pieces/ocean.svg', import.meta.url).href,
        cssClass: 'cpc-ocean',
        credit: {
            name: 'Chessnut by Alexis Luengas',
            license: 'Apache 2.0',
            url: 'https://www.apache.org/licenses/LICENSE-2.0',
        },
    },
];

/** Any unknown, missing or odd value becomes Classic. */
export function normalizeTheme(key) {
    return THEMES.some((theme) => theme.key === key) ? key : DEFAULT_THEME;
}

export function themeFor(key) {
    const wanted = normalizeTheme(key);

    return THEMES.find((theme) => theme.key === wanted) ?? THEMES[0];
}

function browserStorage() {
    try {
        return globalThis.localStorage ?? null;
    } catch {
        return null;
    }
}

/** The saved choice, or Classic when nothing is saved or storage is blocked. */
export function getTheme(storage = browserStorage()) {
    try {
        return normalizeTheme(storage?.getItem(STORAGE_KEY));
    } catch {
        return DEFAULT_THEME;
    }
}

/** Saves the choice. Blocked or full storage is ignored, never thrown. */
export function saveTheme(key, storage = browserStorage()) {
    const value = normalizeTheme(key);

    try {
        storage?.setItem(STORAGE_KEY, value);
    } catch {
        // Storage blocked: the theme still applies on this page.
    }

    return value;
}

/** Rewrites the piece credits next to the board so they name the set actually shown. */
export function syncCredit(key, root = typeof document === 'undefined' ? null : document) {
    if (!root) return;

    const { credit } = themeFor(key);

    root.querySelectorAll('[data-board-theme-credit]').forEach((element) => {
        const name = element.querySelector('[data-credit-name]');
        const license = element.querySelector('[data-credit-license]');
        if (name) name.textContent = credit.name;
        if (license) {
            license.textContent = credit.license;
            license.href = credit.url;
        }
    });
}
