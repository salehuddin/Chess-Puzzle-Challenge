// Scroll reveal for server-rendered pages. Do not use it inside Livewire components:
// morphing drops the classes added here.
const SELECTOR = '.reveal, .reveal-scale, .reveal-left, .reveal-right';
const CLASSES = ['reveal', 'reveal-scale', 'reveal-left', 'reveal-right', 'reveal-visible'];

export function createRevealer({ Observer, later = setTimeout }) {
    const seen = new WeakSet();

    // Drops the reveal classes, so the element's own hover transitions take over with no delay.
    const finish = (el) => {
        el.classList.remove(...CLASSES);
        el.style.removeProperty('--reveal-delay');
    };

    const show = (el) => {
        el.classList.add('reveal-visible');

        const done = (event) => {
            if (event && (event.target !== el || event.propertyName !== 'opacity')) return;
            el.removeEventListener('transitionend', done);
            finish(el);
        };

        el.addEventListener('transitionend', done);
        // In case transitionend never fires (hidden tab, reduced motion). Delay 240 + duration 500.
        later(() => done(), 900);
    };

    const observer = new Observer((entries) => {
        entries.forEach((entry) => {
            const passed = entry.boundingClientRect.bottom <= 0;
            if (!entry.isIntersecting && !passed) return;
            observer.unobserve(entry.target);
            // Already scrolled past (anchor link, restored position): no animation to watch.
            if (passed) finish(entry.target);
            else show(entry.target);
        });
    }, { threshold: 0, rootMargin: '0px 0px -60px 0px' }); // threshold 0 also catches very tall elements

    return (root) => {
        root.querySelectorAll(SELECTOR).forEach((el) => {
            if (seen.has(el)) return;
            seen.add(el);
            observer.observe(el);
        });
    };
}

export function startReveals(win = window, doc = document) {
    if (!('IntersectionObserver' in win)) {
        doc.documentElement.classList.remove('js');
        return;
    }

    const observe = createRevealer({ Observer: win.IntersectionObserver, later: win.setTimeout.bind(win) });

    const run = () => {
        if (!doc.querySelector(SELECTOR)) return;
        // wire:navigate may replace the <html> attributes, so set both again.
        doc.documentElement.classList.add('js', 'reveal-ready');
        observe(doc);
    };

    run();
    doc.addEventListener('livewire:navigated', run);
}
