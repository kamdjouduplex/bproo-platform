@if ($rows->hasPages())
    <div class="pager">
        @if ($rows->previousPageUrl())
            <a class="btn secondary" href="{{ $rows->previousPageUrl() }}">Précédent</a>
        @endif
        <span>Page {{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>
        @if ($rows->nextPageUrl())
            <a class="btn secondary" href="{{ $rows->nextPageUrl() }}">Suivant</a>
        @endif
    </div>
@endif
