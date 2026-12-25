<?php

namespace App\Http\Controllers;

use App\Models\ServicePoint;
use App\Models\Collector;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServicePointController extends Controller
{
    public function index(Request $request)
    {
        $query = ServicePoint::withCount([
            'collectors',
            'pelanggan'
        ]);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('point')) {
            $query->where('id', $request->point);
        }

        // Titik layanan terbaru tampil paling atas
        $servicePoints = $query
            ->orderByDesc('id')
            ->get();

        $allServicePoints = ServicePoint::orderBy('name')->get();

        // Statistik keseluruhan, tidak terpengaruh filter
        $totalTitik = ServicePoint::count();

        $totalPelanggan = Pelanggan::whereNotNull('service_point_id')
            ->count();

        $totalKolektor = Collector::count();

        $totalPendapatan = \App\Support\PagePerformance::period(Pembayaran::query(), 'payment_date', now()->year, now()->month)
            ->sum('amount_paid');

        return view('service_points.index', compact(
            'servicePoints',
            'allServicePoints',
            'totalTitik',
            'totalPelanggan',
            'totalKolektor',
            'totalPendapatan'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:service_points,name',
        ]);

        $servicePoint = ServicePoint::create($data);

        return redirect()
            ->route('service-points.index', \App\Support\UxReturnContext::query('service-points.index', ['search', 'point'], []))
            ->with('success', 'Titik layanan berhasil ditambahkan.')
            ->with('highlight_service_point_id', $servicePoint->id)
            ->with('highlight_label', 'BARU DITAMBAHKAN');
    }

    public function update(Request $request, $id)
    {
        $servicePoint = ServicePoint::findOrFail($id);

        // Supaya modal edit tetap terbuka jika validasi gagal
        $request->merge([
            'editing_service_point_id' => $id
        ]);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('service_points', 'name')->ignore($servicePoint->id),
            ],
        ]);

        $servicePoint->update($data);

        return redirect()
            ->route('service-points.index', \App\Support\UxReturnContext::query('service-points.index', ['search', 'point'], []))
            ->with('success', 'Titik layanan berhasil diperbarui.')
            ->with('highlight_service_point_id', $servicePoint->id)
            ->with('highlight_label', 'BARU DIPERBARUI');
    }

    public function destroy($id)
    {
        $servicePoint = ServicePoint::findOrFail($id);

        // Jangan hapus titik layanan yang masih digunakan
        if (
            $servicePoint->pelanggan()->exists() ||
            $servicePoint->collectors()->exists()
        ) {
            return redirect()
                ->route('service-points.index', \App\Support\UxReturnContext::query('service-points.index', ['search', 'point'], []))
                ->with('error', 'Titik layanan tidak bisa dihapus karena masih memiliki pelanggan atau kolektor.');
        }

        $servicePoint->delete();

        return redirect()
            ->route('service-points.index', \App\Support\UxReturnContext::query('service-points.index', ['search', 'point'], []))
            ->with('success', 'Titik layanan berhasil dihapus.');
    }

    public function show($id)
    {
        $servicePoint = ServicePoint::with([
            'collectors.user',
            'pelanggan.paket',
            'pelanggan.collectors.user'
        ])->findOrFail($id);

        return view('service_points.show', compact('servicePoint'));
    }
}