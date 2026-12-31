// The Alpine component: the play screen's state wired to the real board and browser.
import { createBoard } from './board/board';
import { createPlayer } from './board/player-state';
import { boardThemeOptions } from './board/theme-options';

export default function puzzlePlayer(options = {}) {
    return createPlayer(options, {
        createBoard: (element, handlers) => createBoard(element, handlers, boardThemeOptions(options)),
        storage: () => window.localStorage,
        path: () => window.location.pathname,
        reload: () => window.location.assign(window.location.href),
    });
}
