<?php

namespace App\Http\Controllers;

use App\Models\GenieAcsDeviceLink;
use App\Models\Pelanggan;
use App\Services\GenieAcsClient;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class GenieAcsController extends Controller
{
    public function summary(GenieAcsClient $acs)
    {
        return response()->json($acs->summary())->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request, GenieAcsClient $acs)
    {
        $canManage = $request->user()->isAdmin();
        $mode = $request->query('mode') === 'linked' ? 'linked' : 'devices';
        $search = $request->query('search', '');
        $search = is_string($search) ? mb_substr(trim($search), 0, 512) : '';
        $page = max(1, min(1000000, (int) $request->query('page', 1)));
        if ($mode === 'linked') {
            // Local mapping remains accessible if the NBI/router disappears.
            $linked = GenieAcsDeviceLink::with('customer:id,customer_name')
                ->when($search !== '', fn ($q) => $q->where(function ($q) use ($search) {
                    $q->where('device_id', $search)->orWhereHas('customer', fn ($q) => $q->where('customer_name', 'like', '%'.$search.'%'));
                }))
                ->orderByDesc('id')->paginate(25)->withQueryString();
            $result = null;
            $links = collect();
        } else {
            $result = $acs->page($page, $search);
            $links = GenieAcsDeviceLink::with('customer:id,customer_name')
                ->whereIn('device_key', array_column($result['items'], 'key'))->get()->keyBy('device_key');
            $linked = null;
        }
        $linkedCount = GenieAcsDeviceLink::count();
        $recentMinutes = $acs->recentMinutes();
        return view('perangkat.index', compact('canManage', 'mode', 'search', 'page', 'result', 'links', 'linked', 'linkedCount', 'recentMinutes'));
    }

    public function linkForm(Request $request, GenieAcsClient $acs)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $id = $request->query('device');
        abort_unless(is_string($id) && $id !== '' && strlen($id) <= 512, 404);
        $result = $acs->device($id);
        if (!$result['connected'] || !$result['device']) {
            return redirect()->route('genieacs.index')->with('acs_error', 'Perangkat tidak tersedia. Periksa koneksi GenieACS.');
        }
        if (GenieAcsDeviceLink::where('device_key', GenieAcsClient::key($id))->exists()) {
            return redirect()->route('genieacs.index', ['mode' => 'linked'])->with('acs_error', 'Perangkat sudah terhubung. Lepaskan pemetaan lama terlebih dahulu.');
        }
        $search = $request->query('customer_search', '');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';
        $customers = Pelanggan::query()
            ->whereNotIn('id', GenieAcsDeviceLink::select('customer_id'))
            ->when($search !== '', fn ($q) => $q->where('customer_name', 'like', '%'.$search.'%'))
            ->orderBy('customer_name')->orderBy('id')->paginate(20)->withQueryString();
        $device = $result['device'];
        return view('perangkat.link', compact('device', 'customers', 'search'));
    }

    public function store(Request $request, GenieAcsClient $acs)
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:512'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'confirmed' => ['accepted'],
        ]);
        $id = $data['device_id'];
        $result = $acs->device($id);
        $back = fn ($message) => redirect()->route('genieacs.index')->with('acs_error', $message);
        if (strlen($id) > 512 || !$result['connected'] || !$result['device']) {
            return $back('Perangkat tidak dapat diverifikasi di GenieACS. Tidak ada data yang diubah.');
        }
        try {
            // Both unique indexes make concurrent mappings fail safely.
            GenieAcsDeviceLink::create([
                'customer_id' => $data['customer_id'],
                'device_id' => $id,
                'device_key' => GenieAcsClient::key($id),
            ]);
        } catch (QueryException) {
            return $back('Pemetaan gagal. Periksa apakah pelanggan atau perangkat sudah terhubung.');
        }
        return redirect()->route('genieacs.index', ['mode' => 'linked'])->with('acs_success', 'Perangkat berhasil dihubungkan ke pelanggan.');
    }

    public function destroy(Request $request, int $link)
    {
        abort_unless($request->user()->isAdmin(), 403);
        GenieAcsDeviceLink::findOrFail($link)->delete();
        return redirect()->route('genieacs.index', ['mode' => 'linked'] + \App\Support\UxReturnContext::query('genieacs.index', ['search','page']))->with('acs_success', 'Pemetaan dilepas. Perangkat di GenieACS tidak dihapus atau diubah.');
    }
}
