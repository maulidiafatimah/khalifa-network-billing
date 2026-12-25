@extends('perangkat.layout')
@section('content')
    <div class="acs-head">
        <div><h1>Perangkat jaringan</h1><div class="muted">Pantau router GenieACS dan hubungkan perangkat dengan data pelanggan.</div></div>
        <a class="acs-btn acs-blue" href="{{ route('genieacs.index', ['mode'=>$mode,'search'=>$search,'page'=>$page]) }}">↻ Muat ulang</a>
    </div>
    <div class="acs-stats">
        <div class="acs-stat"><small>Koneksi GenieACS</small>
            @if($result === null)<div class="acs-val status">Pemetaan lokal</div><small>Buka daftar GenieACS untuk cek koneksi</small>
            @elseif($result['connected'])<div class="acs-val status green">Terhubung</div><small>API NBI merespons</small>
            @else<div class="acs-val status amber">Tidak terhubung</div><small>Periksa layanan NBI lokal</small>@endif
        </div>
        <div class="acs-stat"><small>{{ $search !== '' ? 'Hasil pencarian GenieACS' : 'Total perangkat GenieACS' }}</small><div class="acs-val">{{ $result['total'] ?? '—' }}</div><small>Bukan jumlah pelanggan billing</small></div>
        <div class="acs-stat"><small>Perangkat dipetakan</small><div class="acs-val">{{ $linkedCount }}</div><small>Relasi router dan pelanggan</small></div>
    </div>
    <div class="acs-tabs">
        <a class="acs-btn {{ $mode === 'devices' ? 'acs-blue' : '' }}" href="{{ route('genieacs.index') }}">Daftar GenieACS</a>
        <a class="acs-btn {{ $mode === 'linked' ? 'acs-blue' : '' }}" href="{{ route('genieacs.index',['mode'=>'linked']) }}">Pemetaan pelanggan</a>
    </div>
    <section class="acs-panel">
        <div class="acs-toolbar">
            <form method="GET" action="{{ route('genieacs.index') }}" class="acs-search">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <input type="search" name="search" value="{{ $search }}" maxlength="512" aria-label="Cari perangkat" placeholder="{{ $mode === 'linked' ? 'Cari nama pelanggan atau ID perangkat' : 'Masukkan serial number / ID perangkat lengkap' }}">
                <button class="acs-btn acs-blue" type="submit">Cari</button>
                @if($search !== '')<a class="acs-btn" href="{{ route('genieacs.index',['mode'=>$mode]) }}">Reset</a>@endif
            </form>
        </div>
        @if($mode==='devices')
            @if(!$result['connected'])
                <div class="acs-empty"><h2>GenieACS belum bisa diakses</h2><p>Pastikan genieacs-nbi berjalan di Ubuntu dan API lokal dapat dibuka dari Windows. Data perangkat tidak ditampilkan sebagai nol ketika koneksi gagal.</p><a href="{{ route('genieacs.index',['mode'=>'linked']) }}">Lihat pemetaan yang tersimpan</a></div>
            @elseif(count($result['items']) === 0)
                <div class="acs-empty"><h2>{{ $search !== '' || $page>1 ? 'Tidak ada hasil pada halaman ini' : 'Belum ada perangkat terdaftar' }}</h2><p>{{ $search !== '' || $page>1 ? 'Coba serial number yang tepat atau kembali ke daftar.' : 'API sudah terhubung. Router akan muncul setelah berhasil melakukan komunikasi TR-069 ke GenieACS.' }}</p></div>
            @else
                <div class="acs-table-wrap"><table class="acs-table">
                    <thead><tr><th>Perangkat</th><th>Serial number</th><th>Komunikasi terakhir</th><th>Pelanggan</th>@if($canManage)<th>Aksi</th>@endif</tr></thead>
                    <tbody>
                        @foreach($result['items'] as $device)
                            @php($mapping = $links->get($device['key']))
                            <tr>
                                <td><div class="acs-identity">{{ trim(($device['manufacturer'] ?? '').' '.($device['model'] ?? '')) ?: 'Router' }}</div><div class="acs-id">{{ $device['id'] }}</div></td>
                                <td>{{ $device['serial'] ?? '—' }}</td>
                                <td><span class="acs-pill {{ $device['state'] }}">{{ match($device['state']) {'recent'=>'Baru melapor','stale'=>'Lama tidak melapor',default=>'Belum diketahui'} }}</span><div class="acs-id">{{ $device['last_inform'] ?? '—' }}</div></td>
                                <td>{{ $mapping?->customer?->customer_name ?? 'Belum dipetakan' }}</td>
                                @if($canManage)<td>@if($mapping)<a href="{{ route('genieacs.index',['mode'=>'linked','search'=>$device['id']]) }}" class="acs-btn">Lihat pemetaan</a>@elseif(strlen($device['id'])<=512)<a class="acs-btn acs-blue" href="{{ route('genieacs.link',['device'=>$device['id']]) }}">Hubungkan</a>@else<span class="muted">ID terlalu panjang</span>@endif</td>@endif
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            @endif
            @if($result['connected'])
                <div class="acs-footer"><small>Halaman {{ $page }} · Status berdasarkan Inform dalam {{ $recentMinutes }} menit terakhir, bukan koneksi internet real-time.</small><div class="acs-tabs" style="margin:0">
                    @if($page>1)<a class="acs-btn" href="{{ route('genieacs.index',['search'=>$search,'page'=>$page-1]) }}">← Sebelumnya</a>@endif
                    @if($result['total'] !== null ? $page*25 < $result['total'] : count($result['items'])===25)<a class="acs-btn" href="{{ route('genieacs.index',['search'=>$search,'page'=>$page+1]) }}">Selanjutnya →</a>@endif
                </div></div>
            @endif
        @else
            @if($linked->isEmpty())<div class="acs-empty"><h2>Belum ada pemetaan yang cocok</h2><p>Admin dapat menghubungkan router dari daftar GenieACS.</p></div>
            @else<div class="acs-table-wrap"><table class="acs-table">
                <thead><tr><th>Pelanggan</th><th>ID perangkat GenieACS</th><th>Dihubungkan</th>@if($canManage)<th>Aksi</th>@endif</tr></thead>
                <tbody>@foreach($linked as $mapping)<tr>
                    <td class="acs-identity">{{ $mapping->customer?->customer_name ?? '—' }}</td><td><div class="acs-id">{{ $mapping->device_id }}</div></td><td>{{ $mapping->created_at?->format('d M Y H:i') }}</td>
                    @if($canManage)<td><form action="{{ route('genieacs.destroy',$mapping->id) }}" method="POST" onsubmit="return confirm('Lepas hubungan perangkat dari pelanggan? Router tidak akan dihapus atau diubah.')">@csrf @method('DELETE')<button class="acs-btn acs-danger" type="submit">Lepaskan</button></form></td>@endif
                </tr>@endforeach</tbody>
            </table></div>@endif
            <div class="acs-footer"><small>Halaman {{ $linked->currentPage() }} / {{ $linked->lastPage() }}</small><div class="acs-tabs" style="margin:0">@if($linked->previousPageUrl())<a class="acs-btn" href="{{ $linked->previousPageUrl() }}">← Sebelumnya</a>@endif @if($linked->nextPageUrl())<a class="acs-btn" href="{{ $linked->nextPageUrl() }}">Selanjutnya →</a>@endif</div></div>
        @endif
    </section>
@endsection
