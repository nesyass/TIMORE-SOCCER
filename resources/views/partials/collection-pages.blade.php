@if($items->hasPages())
    <nav class="collection-pages" aria-label="Halaman daftar">
        @if($items->previousPageUrl())
            <a class="site-button" rel="prev" href="{{ $items->previousPageUrl() }}">Sebelumnya</a>
        @endif
        <span>{{ $items->currentPage() }} dari {{ $items->lastPage() }}</span>
        @if($items->nextPageUrl())
            <a class="site-button" rel="next" href="{{ $items->nextPageUrl() }}">Berikutnya</a>
        @endif
    </nav>
@endif
