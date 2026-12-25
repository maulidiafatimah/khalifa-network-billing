<div class="kn-pager" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;padding:14px 20px;border-top:1px solid var(--kn-line);font-size:12px;color:var(--kn-muted)">
    <span>Menampilkan {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} dari {{ $paginator->total() }} {{ $unit ?? 'data' }}</span>
    @if($paginator->hasPages())
        <nav aria-label="Navigasi halaman {{ $unit ?? 'data' }}" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
            @if($paginator->previousPageUrl())
                <a class="kn-btn secondary" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>
            @endif
            <span>Halaman {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if($paginator->nextPageUrl())
                <a class="kn-btn secondary" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>
            @endif
        </nav>
    @endif
</div>
