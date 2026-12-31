// The board theme picker: native radios in a disclosure, remembered in localStorage.
// Works on any page that renders <x-board-theme-picker />, with no server call.
import { STORAGE_KEY, getTheme, normalizeTheme, saveTheme, themeFor } from './board/themes.js';

const PICKER = '[data-board-theme-picker]';
// Ask the boards to swap; board.js answers with "cpc-board-theme-applied" once the new
// sprite is on screen (or with the old theme if it failed), or with
// "cpc-board-theme-unavailable" when no pieces could be loaded at all.
const CHANGE_EVENT = 'cpc-board-theme';
const APPLIED_EVENT = 'cpc-board-theme-applied';
const UNAVAILABLE_EVENT = 'cpc-board-theme-unavailable';
const RETRY_EVENT = 'cpc-board-theme-retry';

const pickers = () => Array.from(document.querySelectorAll(PICKER));

function fillPiece(placeholder) {
    if (placeholder.firstElementChild) return;
    const theme = themeFor(placeholder.dataset.themePiece);
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 40 40');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    svg.setAttribute('class', 'h-7 w-7 drop-shadow-[0_1px_1px_rgba(0,0,0,0.35)]');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
    use.setAttribute('href', `${theme.piecesUrl}#wn`);
    svg.appendChild(use);
    placeholder.appendChild(svg);
}

function syncPickers(key) {
    const theme = themeFor(key);

    for (const picker of pickers()) {
        for (const radio of picker.querySelectorAll('input[name="board-theme"]')) {
            radio.checked = radio.value === theme.key;
        }
        for (const label of picker.querySelectorAll('[data-theme-current]')) {
            label.textContent = theme.label;
        }
    }
}

function announce(key, source) {
    document.dispatchEvent(new CustomEvent(CHANGE_EVENT, { detail: { key, source } }));
}

function initPickers() {
    for (const picker of pickers()) {
        picker.hidden = false;
        picker.querySelectorAll('[data-theme-piece]').forEach(fillPiece);
    }
    syncPickers(getTheme());
}

document.addEventListener('change', (event) => {
    const radio = event.target;
    if (!(radio instanceof HTMLInputElement) || radio.name !== 'board-theme' || !radio.checked) return;
    if (!radio.closest(PICKER)) return;

    const key = saveTheme(radio.value);
    syncPickers(key);
    announce(key, 'picker');
});

function showLoadError(visible) {
    document.querySelectorAll('[data-board-theme-error]').forEach((element) => {
        element.hidden = !visible;
    });
}

// True while a retry started from the Try again button and its outcome is pending.
let retryFromButton = false;

function focusAfterRetry() {
    if (!retryFromButton) return;
    retryFromButton = false;
    const target =
        Array.from(document.querySelectorAll('[data-theme-focus]')).find((element) => element.offsetParent !== null) ??
        document.querySelector('[data-hp="task"]');
    target?.focus({ preventScroll: true });
}

document.addEventListener(APPLIED_EVENT, (event) => {
    syncPickers(event.detail?.key);
    showLoadError(false);
    focusAfterRetry();
});

document.addEventListener(UNAVAILABLE_EVENT, () => {
    showLoadError(true);
    if (!retryFromButton) return;
    // The retry failed again: keep keyboard users on the button so they can retry.
    retryFromButton = false;
    const button = Array.from(document.querySelectorAll('[data-board-theme-retry]')).find((el) => el.offsetParent !== null);
    button?.focus({ preventScroll: true });
});

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-board-theme-retry]') : null;
    if (!button) return;
    event.preventDefault();
    // On keyboard (and most browsers) the clicked button has focus; remember that so
    // focus can be placed somewhere useful when the pieces come back.
    retryFromButton = document.activeElement === button;
    // Hide the message while loading; if the retry fails, UNAVAILABLE_EVENT shows it
    // again, so its role="alert" is announced a second time.
    showLoadError(false);
    document.dispatchEvent(new CustomEvent(RETRY_EVENT));
});

// Another tab changed the theme. Its localStorage write is the saved value already.
window.addEventListener('storage', (event) => {
    if (event.key !== STORAGE_KEY && event.key !== null) return;

    const key = normalizeTheme(event.key === null ? null : event.newValue);
    syncPickers(key);
    announce(key, 'storage');
});

initPickers();
document.addEventListener('livewire:navigated', initPickers);
document.addEventListener('DOMContentLoaded', initPickers);
