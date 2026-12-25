<details style="margin-top:8px">
    <summary class="pay-btn secondary" style="list-style:none;cursor:pointer">Rincian {{ $deposit->items->count() }} pembayaran</summary>
    <div style="margin-top:10px;border:1px solid #e6ebf2;border-radius:9px;max-height:210px;overflow:auto;min-width:215px">
        @foreach($deposit->items as $item)
            <div style="display:flex;justify-content:space-between;gap:12px;padding:10px;border-bottom:1px solid #e6ebf2">
                <div>
                    <strong style="font-size:11px">{{ $item->customer_name }}</strong>
                    <div class="pay-hint">{{ $item->payment_date->format('d/m/Y') }}</div>
                </div>
                <span style="font-size:11px;font-weight:700;white-space:nowrap">{{ $rupiah($item->amount) }}</span>
            </div>
        @endforeach
    </div>
</details>
