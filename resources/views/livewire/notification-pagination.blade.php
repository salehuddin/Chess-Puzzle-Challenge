<div>
    @if ($paginator->hasPages())
        <nav class="flex items-center justify-between gap-3" aria-label="Pagination">
            <button type="button" class="btn btn-outline" wire:click="previousPage('{{ $paginator->getPageName() }}')" @disabled($paginator->onFirstPage())>Previous</button>
            <p class="text-sm text-neutral-600">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</p>
            <button type="button" class="btn btn-outline" wire:click="nextPage('{{ $paginator->getPageName() }}')" @disabled(! $paginator->hasMorePages())>Next</button>
        </nav>
    @endif
</div>
