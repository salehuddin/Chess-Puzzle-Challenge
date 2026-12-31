import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { boardThemeOptions } from '../../resources/js/board/theme-options.js';
import { STORAGE_KEY } from '../../resources/js/board/themes.js';

const storage = (value) => {
    const reads = [];
    const data = value === undefined ? new Map() : new Map([[STORAGE_KEY, value]]);

    return {
        reads,
        getItem: (key) => {
            reads.push(key);

            return data.get(key) ?? null;
        },
    };
};

describe('board theme options', () => {
    it('the admin preview always starts Classic and never reads the saved choice', () => {
        const store = storage('wood');

        const preview = boardThemeOptions({ preview: true }, store);

        assert.deepEqual(preview, { theme: 'classic', followTheme: false });
        assert.deepEqual(store.reads, []);
    });

    it('a player board follows the saved choice and the picker', () => {
        assert.deepEqual(boardThemeOptions({}, storage('ocean')), { theme: 'ocean', followTheme: true });
        assert.deepEqual(boardThemeOptions(undefined, storage()), { theme: 'classic', followTheme: true });
        assert.deepEqual(boardThemeOptions({ preview: false }, storage('staunty')), { theme: 'classic', followTheme: true });
    });

    it('a player board with blocked storage still follows the picker and starts Classic', () => {
        const blocked = {
            getItem: () => {
                throw new Error('blocked');
            },
        };

        assert.deepEqual(boardThemeOptions({}, blocked), { theme: 'classic', followTheme: true });
    });
});
