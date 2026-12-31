import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { createThemeLoader } from '../../resources/js/board/theme-loader.js';

const tick = () => new Promise((done) => setTimeout(done, 0));

// A loader with hand-resolved loads, so the order of answers can be chosen per test.
function setup(initial = 'classic', options = {}) {
    const pending = new Map();
    const applied = [];
    const reports = [];
    const requests = [];
    const unavailable = [];
    const loader = createThemeLoader(
        {
            load: (key) => {
                requests.push(key);

                return new Promise((resolve, reject) => {
                    const list = pending.get(key) ?? [];
                    list.push({ resolve, reject });
                    pending.set(key, list);
                });
            },
            apply: (html) => {
                if (html === 'invalid') return false;
                applied.push(html);

                return true;
            },
            onApplied: (key) => reports.push(key),
            onUnavailable: () => unavailable.push(loader.desired),
            retryDelay: 0,
            wait: () => Promise.resolve(),
            ...options,
        },
        initial,
    );
    const settle = async (key, html, fail = false) => {
        await tick();
        const list = pending.get(key);
        assert.ok(list?.length, `nothing loading for ${key} (requests: ${requests.join(',')})`);
        const { resolve, reject } = list.shift();
        if (fail) reject(new Error('blocked'));
        else resolve(html);
        await tick();
    };

    return { loader, pending, applied, reports, requests, unavailable, settle, tick, options };
}

describe('theme loader', () => {
    it('shows the first theme once its sprite arrives', async () => {
        const { loader, applied, reports, settle } = setup('wood');

        loader.resume();
        assert.deepEqual(applied, []);
        assert.deepEqual(reports, []);

        await settle('wood', '<svg>wood</svg>');
        assert.deepEqual(applied, ['<svg>wood</svg>']);
        assert.deepEqual(reports, ['wood']);
        assert.equal(loader.displayed, 'wood');
    });

    it('swaps live and lets only the newest choice win', async () => {
        const { loader, applied, reports, settle } = setup('classic');
        loader.resume();
        await settle('classic', 'classic');

        loader.choose('wood');
        loader.choose('ocean');
        // The newer ocean answer arrives first; the older wood answer must not win.
        await settle('ocean', 'ocean');
        await settle('wood', 'wood');

        assert.deepEqual(applied, ['classic', 'ocean']);
        assert.deepEqual(reports, ['classic', 'ocean']);
        assert.equal(loader.displayed, 'ocean');
    });

    it('a late answer for a cancelled choice is ignored', async () => {
        const { loader, applied, reports, settle } = setup('classic');
        loader.resume();
        await settle('classic', 'classic');

        loader.choose('wood');
        loader.choose('classic');
        await settle('wood', 'wood');

        assert.deepEqual(applied, ['classic']);
        assert.deepEqual(reports, ['classic', 'classic']);
        assert.equal(loader.displayed, 'classic');
    });

    it('a failed load keeps the theme on screen', async () => {
        const { loader, applied, reports, settle } = setup('classic');
        loader.resume();
        await settle('classic', 'classic');

        loader.choose('wood');
        await settle('wood', null, true);

        assert.deepEqual(applied, ['classic']);
        assert.equal(loader.displayed, 'classic');
        assert.deepEqual(reports, ['classic', 'classic']);

        // Choosing it again retries.
        loader.choose('wood');
        await settle('wood', 'wood');
        assert.deepEqual(applied, ['classic', 'wood']);
        assert.equal(loader.displayed, 'wood');
    });

    it('a broken sprite counts as a failed load', async () => {
        const { loader, applied, reports, settle } = setup('classic');
        loader.resume();
        await settle('classic', 'classic');

        loader.choose('ocean');
        await settle('ocean', 'invalid');

        assert.deepEqual(applied, ['classic']);
        assert.equal(loader.displayed, 'classic');
        assert.deepEqual(reports, ['classic', 'classic']);
    });

    it('falls back to Classic when the first sprite cannot load', async () => {
        const { loader, applied, reports, requests, unavailable, settle } = setup('wood');
        loader.resume();
        await settle('wood', null, true);
        assert.deepEqual(requests, ['wood', 'classic']);
        await settle('classic', 'classic');

        assert.deepEqual(applied, ['classic']);
        assert.equal(loader.displayed, 'classic');
        assert.equal(loader.desired, 'wood');
        assert.deepEqual(reports, ['classic']);
        assert.deepEqual(unavailable, []);
    });

    it('retries Classic twice, then reports unavailable; Try again recovers the choice', async () => {
        const { loader, applied, requests, unavailable, settle } = setup('wood');

        loader.resume();
        await settle('wood', null, true);
        await settle('classic', null, true);
        await settle('classic', null, true);
        await settle('classic', null, true);

        assert.deepEqual(requests, ['wood', 'classic', 'classic', 'classic']);
        assert.deepEqual(applied, []);
        assert.deepEqual(unavailable, ['wood']);
        assert.equal(loader.failed, true);
        assert.equal(loader.displayed, null);

        // The Try again button.
        loader.retry();
        await tick();
        assert.deepEqual(requests, ['wood', 'classic', 'classic', 'classic', 'wood']);
        await settle('wood', 'wood');

        assert.deepEqual(applied, ['wood']);
        assert.equal(loader.displayed, 'wood');
        assert.equal(loader.failed, false);
        assert.deepEqual(unavailable, ['wood']);
    });

    it('recovers on the second retry without asking the player', async () => {
        const { loader, applied, requests, unavailable, settle } = setup('classic');

        loader.resume();
        await settle('classic', null, true);
        await settle('classic', null, true);
        await settle('classic', 'classic');

        assert.deepEqual(requests, ['classic', 'classic', 'classic']);
        assert.deepEqual(applied, ['classic']);
        assert.equal(loader.displayed, 'classic');
        assert.deepEqual(unavailable, []);
    });

    it('Try again retries Classic when Classic was the saved choice', async () => {
        const { loader, applied, requests, unavailable, settle } = setup('classic');

        loader.resume();
        await settle('classic', null, true);
        await settle('classic', null, true);
        await settle('classic', null, true);
        assert.deepEqual(unavailable, ['classic']);

        loader.retry();
        await tick();
        await settle('classic', 'classic');

        assert.deepEqual(requests, ['classic', 'classic', 'classic', 'classic']);
        assert.deepEqual(applied, ['classic']);
        assert.equal(loader.displayed, 'classic');
    });

    it('resume() after giving up retries without throwing (still blocked, then unblocked)', async () => {
        const { loader, applied, requests, unavailable, settle } = setup('wood');

        loader.resume();
        await settle('wood', null, true);
        await settle('classic', null, true);
        await settle('classic', null, true);
        await settle('classic', null, true);
        assert.deepEqual(unavailable, ['wood']);
        assert.equal(loader.failed, true);

        // A rebuilt board (Reset, Next puzzle) asks again while the sprites are still blocked.
        assert.doesNotThrow(() => loader.resume());
        await settle('wood', null, true);
        await settle('classic', null, true);
        await settle('classic', null, true);
        await settle('classic', null, true);
        assert.deepEqual(requests, ['wood', 'classic', 'classic', 'classic', 'wood', 'classic', 'classic', 'classic']);
        assert.deepEqual(unavailable, ['wood', 'wood']);
        assert.equal(loader.failed, true);
        assert.equal(loader.displayed, null);

        // The sprites are reachable again: resume() recovers the wanted theme.
        loader.resume();
        await tick();
        assert.deepEqual(requests.slice(-1), ['wood']);
        await settle('wood', 'wood');
        assert.deepEqual(applied, ['wood']);
        assert.equal(loader.displayed, 'wood');
        assert.equal(loader.failed, false);
    });

    it('resume() after giving up retries Classic when Classic is the wanted theme', async () => {
        const { loader, applied, requests, settle } = setup('classic');

        loader.resume();
        await settle('classic', null, true);
        await settle('classic', null, true);
        await settle('classic', null, true);
        assert.equal(loader.failed, true);

        assert.doesNotThrow(() => loader.resume());
        await tick();
        await settle('classic', 'classic');

        assert.deepEqual(requests, ['classic', 'classic', 'classic', 'classic']);
        assert.deepEqual(applied, ['classic']);
        assert.equal(loader.displayed, 'classic');
    });

    it('Try again while a retry is already loading does nothing', async () => {
        const { loader, requests, settle } = setup('classic');
        loader.resume();
        await settle('classic', null, true);
        await settle('classic', null, true);
        await settle('classic', null, true);

        loader.retry();
        loader.retry();
        await tick();
        await settle('classic', 'classic');

        assert.deepEqual(requests, ['classic', 'classic', 'classic', 'classic']);
    });

    it('does not reload the theme already on screen', async () => {
        const { loader, requests, settle, tick } = setup('classic');
        loader.resume();
        await settle('classic', 'classic');
        loader.choose('classic');
        loader.resume();
        await tick();

        assert.deepEqual(requests, ['classic']);
    });

    it('ignores answers and retries after cancel', async () => {
        const { loader, applied, requests, unavailable, settle, tick } = setup('classic');
        loader.resume();
        await tick();
        assert.deepEqual(requests, ['classic']);
        loader.cancel();
        await settle('classic', 'classic');

        assert.deepEqual(applied, []);
        assert.equal(loader.displayed, null);
        assert.deepEqual(unavailable, []);

        // A retry that was loading when the board went away must not apply either.
        const second = setup('classic');
        second.loader.resume();
        await second.settle('classic', null, true);
        assert.deepEqual(second.requests, ['classic', 'classic']);
        second.loader.cancel();
        await second.settle('classic', 'classic');

        assert.deepEqual(second.applied, []);
        assert.equal(second.loader.displayed, null);
        assert.deepEqual(second.unavailable, []);

        // Trying again after cancel is also ignored.
        second.loader.retry();
        await tick();
        assert.deepEqual(second.requests, ['classic', 'classic']);
    });
});
