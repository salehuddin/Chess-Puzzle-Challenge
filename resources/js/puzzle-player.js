// The Alpine component: the play screen's state wired to the real board and browser.
import { createBoard } from './board/board';
import { createPlayer } from './board/player-state';

export default function puzzlePlayer(options = {}) {
    return createPlayer(options, {
        createBoard,
        storage: () => window.localStorage,
        path: () => window.location.pathname,
        reload: () => window.location.assign(window.location.href),
    });
}
