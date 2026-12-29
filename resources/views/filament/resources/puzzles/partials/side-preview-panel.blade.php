@php
    $previewPuzzle = $this->getPreviewPuzzle();
    $initialPuzzlePayload = $previewPuzzle
        ? [
            'id' => (int) $previewPuzzle->id,
            'lichessId' => (string) $previewPuzzle->lichess_id,
            'fen' => (string) $previewPuzzle->fen,
            'moves' => is_array($previewPuzzle->moves) ? json_encode($previewPuzzle->moves) : (string) $previewPuzzle->moves,
            'rating' => (int) ($previewPuzzle->rating ?? 0),
            'themes' => is_array($previewPuzzle->themes) ? $previewPuzzle->themes : [],
        ]
        : null;
@endphp

<div style="position: sticky; top: 1rem;" x-data="puzzlePreviewPanel(@js($initialPuzzlePayload))">
    <template x-if="!selected">
        <div class="cpc-preview-panel cpc-preview-panel--empty">
            <h3 class="cpc-preview-panel__title">Puzzle Preview</h3>
            <p class="cpc-preview-panel__hint">Click a puzzle row in the table to load its preview here.</p>
        </div>
    </template>

    <template x-if="selected">
        <div class="cpc-preview-panel">
            <h3 class="cpc-preview-panel__title" x-text="'Puzzle ' + selected.lichessId"></h3>

            <div class="cpc-preview-panel__chips">
                <span class="cpc-preview-panel__chip cpc-preview-panel__chip--rating" x-text="'Rating ' + formatRating(selected.rating)"></span>

                <template x-for="theme in selected.themes" :key="theme">
                    <span class="cpc-preview-panel__chip" x-text="theme"></span>
                </template>
            </div>

            <div class="cpc-preview-panel__fen">
                <div class="cpc-preview-panel__fen-label">FEN</div>
                <code class="cpc-preview-panel__fen-code" x-text="selected.fen"></code>
            </div>

            <p class="cpc-preview-panel__hint">Interact with the board exactly as a user would. Nothing you do here is saved.</p>

            <div class="cpc-preview-panel__board-row">
                <div class="cpc-preview-panel__board-frame">
                    <div x-ref="board" wire:ignore class="cpc-preview-panel__board"></div>
                </div>

                <div class="cpc-preview-panel__side">
                    <div x-show="dataError" x-cloak class="cpc-preview-panel__error" x-text="dataError"></div>
                    <div x-show="!dataError" class="w-full text-center">
                        <p class="cpc-preview-panel__turn">
                            <span x-text="solved ? 'Solved' : `Find the best move for ${playerColor === 'w' ? 'White' : 'Black'}`"></span>
                        </p>
                        <p x-show="opponentMove" x-cloak class="cpc-preview-panel__opponent">
                            Opponent played <span class="cpc-preview-panel__opponent-move" x-text="opponentMove"></span>
                        </p>
                        <p x-show="message" x-cloak x-text="message" role="status"></p>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
