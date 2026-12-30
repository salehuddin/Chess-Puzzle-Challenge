import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { createRevealer, startReveals } from '../../resources/js/reveal.js';

const element = (...names) => {
    const classes = new Set(names);
    const listeners = new Map();

    return {
        classes,
        listeners,
        style: { removeProperty() {} },
        classList: {
            add: (...n) => n.forEach((c) => classes.add(c)),
            remove: (...n) => n.forEach((c) => classes.delete(c)),
            contains: (c) => classes.has(c),
        },
        addEventListener: (type, fn) => listeners.set(type, fn),
        removeEventListener: (type) => listeners.delete(type),
    };
};

const setup = () => {
    const observed = [];
    const timers = [];
    let callback;

    class Observer {
        constructor(fn) { callback = fn; }
        observe(el) { observed.push(el); }
        unobserve() {}
    }

    const observe = createRevealer({ Observer, later: (fn) => timers.push(fn) });
    const see = (target, isIntersecting, bottom = 500) =>
        callback([{ target, isIntersecting, boundingClientRect: { bottom } }]);

    return { observe, observed, timers, see };
};

describe('scroll reveal', () => {
    it('observes each element only once', () => {
        const { observe, observed } = setup();
        const el = element('reveal');
        const root = { querySelectorAll: () => [el] };

        observe(root);
        observe(root);

        assert.equal(observed.length, 1);
    });

    it('removes the reveal classes when the transition ends', () => {
        const { observe, see } = setup();
        const el = element('reveal', 'card');
        observe({ querySelectorAll: () => [el] });

        see(el, true);
        assert.ok(el.classes.has('reveal-visible'));

        el.listeners.get('transitionend')({ target: {}, propertyName: 'opacity' });
        assert.ok(el.classes.has('reveal'), 'a child transition must not finish it');

        el.listeners.get('transitionend')({ target: el, propertyName: 'opacity' });
        assert.deepEqual([...el.classes], ['card']);
    });

    it('finishes on a timer if transitionend never fires', () => {
        const { observe, see, timers } = setup();
        const el = element('reveal-left');
        observe({ querySelectorAll: () => [el] });

        see(el, true);
        timers.forEach((fn) => fn());

        assert.equal(el.classes.size, 0);
    });

    it('shows content that was scrolled past and leaves content below alone', () => {
        const { observe, see } = setup();
        const above = element('reveal');
        const below = element('reveal');
        observe({ querySelectorAll: () => [above, below] });

        see(above, false, -20);
        see(below, false, 2000);

        assert.equal(above.classes.size, 0);
        assert.deepEqual([...below.classes], ['reveal']);
    });

    it('un-hides everything without IntersectionObserver', () => {
        const root = element('js');
        startReveals({}, { documentElement: root });

        assert.ok(!root.classes.has('js'));
    });
});
