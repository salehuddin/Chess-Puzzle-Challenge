import './bootstrap';
import './theme-picker';
import { startReveals } from './reveal';

startReveals();

// The home page puzzle brings the board and the chess rules, so only that page loads them.
const mountHomePuzzle = () => {
    const root = document.querySelector('[data-home-puzzle]');
    if (!root) return;

    import('./home-puzzle')
        .then((module) => module.mountHomePuzzle(root))
        .catch((error) => {
            root.querySelector('[data-hp="failed"]').hidden = false;
            console.error(error);
        });
};

mountHomePuzzle();
document.addEventListener('livewire:navigated', mountHomePuzzle);
