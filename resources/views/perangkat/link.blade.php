@extends('perangkat.layout')
@section('title', 'Hubungkan perangkat')
@section('content')
    <div class="acs-head">
        <div><h1>Hubungkan perangkat</h1><div class="muted">Pilih pelanggan yang benar-benar menggunakan router ini.</div></div>
        <a class="acs-btn" href="{{ route('genieacs.index') }}">← Kembali</a>
    </div>
    <section class="acs-panel acs-info">
        <h2>Identitas router</h2>
        <dl>
            <div><dt>Model</dt><dd>{{ trim(($device['manufacturer'] ?? '').' '.($device['model'] ?? '')) ?: '—' }}</dd></div>
            <div><dt>Serial number</dt><dd>{{ $device['serial'] ?? '—' }}</dd></div>
            <div><dt>ID GenieACS</dt><dd>{{ $device['id'] }}</dd></div>
            <div><dt>Inform terakhir</dt><dd>{{ $device['last_inform'] ?? '—' }}</dd></div>
        </dl>
    </section>
    <div class="acs-alert">Cocokkan serial number pada data pemasangan atau stiker router. Jangan menebak hubungan pelanggan. Satu router hanya bisa dipetakan ke satu pelanggan pada tahap ini.</div>
    <section class="acs-panel">
        <div class="acs-toolbar"><form class="acs-search" method="GET" action="{{ route('genieacs.link') }}">
            <input type="hidden" name="device" value="{{ $device['id'] }}"><input type="search" name="customer_search" value="{{ $search }}" placeholder="Cari nama pelanggan…" aria-label="Nama pelanggan"><button class="acs-btn acs-blue">Cari</button>
        </form></div>
        @if($customers->isEmpty())<div class="acs-empty">Tidak ada pelanggan yang belum dipetakan.</div>@else
            <div class="acs-table-wrap"><table class="acs-table">
                <thead><tr><th>Pelanggan</th><th>Alamat</th><th>Konfirmasi &amp; aksi</th></tr></thead>
                <tbody>@foreach($customers as $customer)<tr>
                    <td class="acs-identity">{{ $customer->customer_name }}</td><td>{{ $customer->address ?? '—' }}</td>
                    <td><form method="POST" action="{{ route('genieacs.store') }}" class="acs-choice">
                        @csrf <input type="hidden" name="device_id" value="{{ $device['id'] }}"><input type="hidden" name="customer_id" value="{{ $customer->id }}">
                        <label class="acs-confirm"><input type="checkbox" name="confirmed" value="1" required>Router ini milik pelanggan tersebut.</label><button type="submit" class="acs-btn acs-blue">Hubungkan</button>
                    </form></td>
                </tr>@endforeach</tbody>
            </table></div>
        @endif
        <div class="acs-footer"><small>Halaman {{ $customers->currentPage() }} / {{ $customers->lastPage() }}</small><div class="acs-tabs" style="margin:0">@if($customers->previousPageUrl())<a class="acs-btn" href="{{ $customers->previousPageUrl() }}">← Sebelumnya</a>@endif @if($customers->nextPageUrl())<a class="acs-btn" href="{{ $customers->nextPageUrl() }}">Selanjutnya →</a>@endif</div></div>
    </section>
@endsection
