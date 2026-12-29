import puzzlePlayer from './puzzle-player';

function puzzlePreviewPanel(initialPuzzle = null) {
    // preview: true keeps the player away from the server and from saved progress.
    const player = puzzlePlayer({ preview: true });
    const destroyPlayer = player.destroy;
    let onSelect = null;

    return {
        ...player,
        selected: initialPuzzle,

        init() {
            this.$nextTick(() => {
                if (this.selected) {
                    this.loadSelectedPuzzle(this.selected);
                    this.applyRowHighlight(this.selected.id);
                }
            });

            onSelect = (event) => {
                const payload = event.detail;
                if (!payload?.id || !payload?.fen || !payload?.moves) {
                    return;
                }

                this.loadSelectedPuzzle(payload);
                this.applyRowHighlight(payload.id);
                this.syncPreviewQuery(payload.id);
            };
            window.addEventListener('puzzle-preview-select', onSelect);
        },

        destroy() {
            window.removeEventListener('puzzle-preview-select', onSelect);
            destroyPlayer.call(this);
        },

        loadSelectedPuzzle(payload) {
            this.selected = payload;

            // The board element appears with the panel, one tick later.
            this.$nextTick(() => {
                this.load({
                    id: payload.id,
                    fen: payload.fen,
                    moves: payload.moves,
                    number: payload.lichessId,
                });
            });
        },

        applyRowHighlight(id) {
            const rowClassList = ['cpc-preview-row'];

            document.querySelectorAll('.fi-ta-row, .fi-ta-record').forEach((row) => {
                row.classList.remove(...rowClassList);
            });

            const sourceCell = document.querySelector(`[data-preview-id="${String(id)}"]`);
            sourceCell?.closest('.fi-ta-row, .fi-ta-record')?.classList.add(...rowClassList);
        },

        syncPreviewQuery(id) {
            const url = new URL(window.location.href);
            url.searchParams.set('preview', String(id));
            window.history.replaceState({}, '', url);
        },

        formatRating(value) {
            const num = Number(value ?? 0);

            return Number.isFinite(num) ? num.toLocaleString() : '0';
        },
    };
}

function parsePreviewPayloadFromElement(element) {
    if (!element) {
        return null;
    }

    const themesRaw = atob(element.getAttribute('data-preview-themes') ?? btoa('[]'));
    let themes = [];

    try {
        themes = JSON.parse(themesRaw);
    } catch {
        themes = [];
    }

    const movesRaw = atob(element.getAttribute('data-preview-moves') ?? btoa('[]'));

    return {
        id: Number(element.getAttribute('data-preview-id')),
        lichessId: element.getAttribute('data-preview-lichess-id') ?? '',
        fen: element.getAttribute('data-preview-fen') ?? '',
        moves: movesRaw,
        rating: Number(element.getAttribute('data-preview-rating') ?? 0),
        themes: Array.isArray(themes) ? themes : [],
    };
}

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    // Only react when the click originates from the preview payload cell itself.
    const source = event.target.closest('[data-preview-id]');
    if (!source) {
        return;
    }

    const payload = parsePreviewPayloadFromElement(source);
    if (!payload?.id || !payload.fen || !payload.moves) {
        return;
    }

    // Only stop the default navigation – don't block sorting, filters, etc.
    event.preventDefault();

    window.dispatchEvent(new CustomEvent('puzzle-preview-select', {
        detail: payload,
    }));
});

if (window.Alpine) {
    window.Alpine.data('puzzlePlayer', puzzlePlayer);
    window.Alpine.data('puzzlePreviewPanel', puzzlePreviewPanel);
} else {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('puzzlePlayer', puzzlePlayer);
        window.Alpine.data('puzzlePreviewPanel', puzzlePreviewPanel);
    });
}
