// The try-it puzzle in the home page hero: wires the state to the page. Loaded on
// demand by app.js, so it never delays the heading. Talks to no server.
import { createBoard } from './board/board';
import { getTheme } from './board/themes';
import { createHomePuzzle } from './home-puzzle-state';
import './board/board.css';

// Not an attribute: Livewire restores a page from its HTML, which needs a fresh start.
const mounted = new WeakSet();

export function mountHomePuzzle(root) {
    if (mounted.has(root)) return;
    mounted.add(root);

    const el = (name) => root.querySelector(`[data-hp="${name}"]`);
    const show = (name, visible) => (el(name).hidden = !visible);
    const input = el('input');
    let lastSeq = 0;
    let wasSolved = false;
    let wasRevealed = false;

    const render = (state) => {
        el('counter').textContent = `Puzzle ${state.index + 1} of ${state.total}`;
        el('task').textContent = state.task;

        if (state.seq !== lastSeq) {
            lastSeq = state.seq;
            const message = el('message');
            message.dataset.type = state.messageType;
            // Emptied first, so screen readers announce a repeated message again.
            message.textContent = '';
            requestAnimationFrame(() => (message.textContent = state.message));

            const frame = el('frame');
            frame.classList.remove('board-shake');
            if (state.messageType === 'wrong') {
                void frame.offsetWidth; // restart the animation
                frame.classList.add('board-shake');
            }
        }

        // Read before anything is hidden or disabled. Focus moves only if it is still ours.
        const focused = document.activeElement;
        const hadFocus = el('actions').contains(focused) || (state.revealed && focused === el('task'));
        // Keep the height (an open move form is taller), so the page does not move.
        el('area').style.minHeight = state.solved ? `${el('area').offsetHeight}px` : '';
        show('actions', !state.solved);
        show('success', state.solved);
        show('solution', state.canShowSolution && !state.revealed);
        el('hint').disabled = state.busy;
        el('solution').disabled = state.busy;
        el('submit').disabled = state.busy;
        el('hint').textContent = state.hintLevel === 1 ? 'Show the target' : 'Hint';
        el('pieces').textContent = `White: ${state.pieces.white.join(', ')}. Black: ${state.pieces.black.join(', ')}.`;

        // Keep keyboard users in place when the buttons they used are hidden or disabled.
        if (state.solved && !wasSolved && hadFocus) el('next').focus({ preventScroll: true });
        else if (state.revealed && !wasRevealed && hadFocus) el('task').focus({ preventScroll: true });
        wasSolved = state.solved;
        wasRevealed = state.revealed;
    };

    let puzzle;
    try {
        puzzle = createHomePuzzle({
            puzzles: JSON.parse(root.dataset.puzzles),
            createBoard: (handlers) => createBoard(el('board'), handlers, { theme: getTheme(), followTheme: true }),
            render,
        });
    } catch (error) {
        show('failed', true);
        throw error;
    }

    show('controls', true);

    const reload = (action) => () => {
        input.value = '';
        action();
        el('task').focus({ preventScroll: true });
        // On a phone these buttons sit below the board, so bring the whole puzzle back.
        root.scrollIntoView({ block: 'nearest' });
    };

    el('hint').addEventListener('click', () => puzzle.hint());
    el('reset').addEventListener('click', () => puzzle.reset());
    el('solution').addEventListener('click', () => puzzle.showSolution());
    el('next').addEventListener('click', reload(() => puzzle.next()));
    el('again').addEventListener('click', reload(() => puzzle.reset()));
    el('type-toggle').addEventListener('click', () => {
        const open = el('form').hidden;
        show('form', open);
        el('type-toggle').setAttribute('aria-expanded', String(open));
        if (open) input.focus();
    });
    el('form').addEventListener('submit', (event) => {
        event.preventDefault();
        if (puzzle.submit(input.value)) input.value = '';
    });
}
