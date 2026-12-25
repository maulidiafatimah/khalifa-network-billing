@php $mitra = $submissions->get($payment->id); @endphp
<article class="receipt-item">
    <div class="payment-row">
        <span class="payment-icon" aria-hidden="true">@include('partials.kn-icon',['name'=>'file'])</span>
        <div class="payment-info">
            <div class="payment-title">INV-{{ str_pad((string) $payment->id, 5, '0', STR_PAD_LEFT) }}</div>
            <div class="payment-meta">{{ \Carbon\Carbon::parse($payment->payment_date)->locale('id')->translatedFormat('d F Y') }}</div>
            <div class="payment-meta">{{ ['cash'=>'Tunai','transfer'=>'Transfer Bank'][strtolower((string)$payment->payment_method)] ?? $payment->payment_method }} · {{ $mitra ? ($mitra->warung_name ?: 'Mitra Kolektor') : 'Admin' }}</div>
        </div>
        <div class="payment-amount">Rp{{ number_format($payment->amount_paid, 0, ',', '.') }}<div style="margin-top:5px"><span class="pill pill-green">Lunas</span></div></div>
    </div>
    <div class="receipt-actions">
        <a class="btn btn-secondary" href="{{ route('customer-portal.invoice', $payment->id) }}" target="_blank" rel="noopener">Lihat invoice</a>
        <a class="btn btn-primary" href="{{ route('customer-portal.invoice.download', $payment->id) }}" data-no-loading>Unduh PDF</a>
    </div>
</article>
