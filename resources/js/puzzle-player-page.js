import puzzlePlayer from './puzzle-player';
import './board/board.css';

window.puzzlePlayer = puzzlePlayer;

if (window.Alpine) {
    window.Alpine.data('puzzlePlayer', puzzlePlayer);
} else {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('puzzlePlayer', puzzlePlayer);
    });
}
