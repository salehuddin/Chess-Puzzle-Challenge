import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
    DEFAULT_THEME,
    STORAGE_KEY,
    THEMES,
    getTheme,
    normalizeTheme,
    saveTheme,
    syncCredit,
    themeFor,
} from '../../resources/js/board/themes.js';

const storage = () => {
    const data = new Map();

    return {
        data,
        getItem: (key) => data.get(key) ?? null,
        setItem: (key, value) => data.set(key, value),
    };
};

describe('board themes', () => {
    it('lists Classic, Wood and Ocean with one key each', () => {
        assert.deepEqual(THEMES.map((theme) => theme.key), ['classic', 'wood', 'ocean']);
        assert.deepEqual(THEMES.map((theme) => theme.label), ['Classic', 'Wood', 'Ocean']);
        assert.equal(DEFAULT_THEME, 'classic');
        assert.equal(STORAGE_KEY, 'cpc-board-theme');

        for (const theme of THEMES) {
            assert.ok(theme.piecesUrl, theme.key);
            assert.match(theme.cssClass, /^cpc-[a-z]+$/, theme.key);
            assert.ok(theme.credit.name && theme.credit.license && theme.credit.url, theme.key);
        }
        assert.notEqual(new Set(THEMES.map((theme) => theme.piecesUrl)).size, 1);
    });

    it('reads back a saved choice and defaults to Classic', () => {
        const store = storage();

        assert.equal(getTheme(store), 'classic');

        store.setItem(STORAGE_KEY, 'wood');
        assert.equal(getTheme(store), 'wood');

        store.setItem(STORAGE_KEY, 'ocean');
        assert.equal(getTheme(store), 'ocean');
    });

    it('treats an unknown or empty saved value as Classic', () => {
        const store = storage();

        for (const raw of ['', 'staunty', 'WOOD', 'null', '{"key":"wood"}']) {
            store.setItem(STORAGE_KEY, raw);
            assert.equal(getTheme(store), 'classic', raw);
            assert.equal(normalizeTheme(raw), 'classic', raw);
        }
        assert.equal(normalizeTheme(undefined), 'classic');
        assert.equal(normalizeTheme(null), 'classic');
        assert.equal(getTheme(null), 'classic');
    });

    it('saves the choice and never throws when storage is blocked', () => {
        const store = storage();
        assert.equal(saveTheme('ocean', store), 'ocean');
        assert.equal(store.data.get(STORAGE_KEY), 'ocean');
        assert.equal(saveTheme('staunty', store), 'classic');
        assert.equal(store.data.get(STORAGE_KEY), 'classic');

        const blocked = {
            getItem: () => {
                throw new Error('blocked');
            },
            setItem: () => {
                throw new Error('blocked');
            },
        };

        assert.equal(getTheme(blocked), 'classic');
        assert.doesNotThrow(() => saveTheme('wood', blocked));
        assert.equal(saveTheme('wood', blocked), 'wood');
    });

    it('knows the pieces and credit for each key', () => {
        assert.match(themeFor('wood').piecesUrl, /wood\.svg$/);
        assert.match(themeFor('ocean').piecesUrl, /ocean\.svg$/);
        assert.match(themeFor('classic').piecesUrl, /standard\.svg$/);
        assert.equal(themeFor('nonsense').key, 'classic');
        assert.match(themeFor('wood').credit.name, /Celtic/);
        assert.match(themeFor('ocean').credit.name, /Chessnut/);
    });

    it('rewrites the credit text to the set shown', () => {
        const makeCredit = () => {
            const name = { textContent: '' };
            const license = { textContent: '', href: '' };

            return {
                name,
                license,
                element: { querySelector: (selector) => (selector === '[data-credit-name]' ? name : license) },
            };
        };
        const credit = makeCredit();
        const root = { querySelectorAll: () => [credit.element] };

        syncCredit('wood', root);
        assert.equal(credit.name.textContent, 'Celtic by Maurizio Monge');
        assert.equal(credit.license.textContent, 'MIT');
        assert.equal(credit.license.href, 'https://github.com/maurimo/chess-art');

        syncCredit('ocean', root);
        assert.equal(credit.name.textContent, 'Chessnut by Alexis Luengas');
        assert.equal(credit.license.textContent, 'Apache 2.0');

        syncCredit('classic', root);
        assert.equal(credit.name.textContent, 'Cburnett and Rfc1394');
        assert.equal(credit.license.textContent, 'CC BY-SA 3.0');
    });
});
