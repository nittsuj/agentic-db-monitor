{{-- Usage: {{ $paginator->links('partials.pagination') }} --}}
@if ($paginator->hasPages())
    <nav class="od-row small" style="justify-content:space-between;gap:12px" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="btn sm ghost" aria-disabled="true" style="opacity:.5">← Sebelumnya</span>
        @else
            <a class="btn sm ghost" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Sebelumnya</a>
        @endif

        <span class="muted">
            Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            · {{ $paginator->total() }} hasil
        </span>

        @if ($paginator->hasMorePages())
            <a class="btn sm ghost" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya →</a>
        @else
            <span class="btn sm ghost" aria-disabled="true" style="opacity:.5">Berikutnya →</span>
        @endif
    </nav>
@endif
