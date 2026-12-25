@if($deposits->hasPages())
    <div class="pay-pagination">
        <span class="pay-muted">{{ $deposits->firstItem() }}–{{ $deposits->lastItem() }} dari {{ $deposits->total() }} setoran</span>
        <div class="pay-actions">
            @if($deposits->previousPageUrl())
                <a class="pay-btn secondary" href="{{ $deposits->previousPageUrl() }}">Sebelumnya</a>
            @endif
            @if($deposits->nextPageUrl())
                <a class="pay-btn secondary" href="{{ $deposits->nextPageUrl() }}">Berikutnya</a>
            @endif
        </div>
    </div>
@endif
