<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Collector;
use App\Models\ServicePoint;
use App\Models\Pelanggan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KolektorMitraController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        if ($request->has('assignment_collector')) {
            $input = $request->validate(['assignment_collector'=>'required|integer|min:1']);
            $collector = Collector::findOrFail($input['assignment_collector']);
            $selected = $collector->pelanggan()->pluck('customers.id')
                ->mapWithKeys(fn ($id) => [(int) $id => true]);
            $customers = Pelanggan::with('paket:id,package_name')
                ->where('service_point_id', $collector->service_point_id)
                ->orderBy('customer_name')->orderBy('id')
                ->get(['id', 'customer_name', 'package_id']);

            return response()->json([
                'customers' => $customers->map(fn ($customer) => [
                    'id' => $customer->id,
                    'name' => $customer->customer_name,
                    'package' => $customer->paket->package_name ?? 'Paket belum ditentukan',
                    'selected' => $selected->has((int) $customer->id),
                ])->values(),
            ])->header('Cache-Control', 'private, no-store');
        }

        $collectors = Collector::with([
            'user',
            'servicePoint'
        ])
        ->withCount('pelanggan')
        ->orderByDesc('id')
        ->get();

        $servicePoints = ServicePoint::orderBy('name')->get();

        $totalCollectors = $collectors->count();

        $assignedCustomers = DB::table('collector_customers')
            ->distinct()
            ->count('customer_id');

        $unassignedCustomers = Pelanggan::whereNotIn(
            'id',
            DB::table('collector_customers')->select('customer_id')
        )->count();

        return view('kolektor_mitra.index', compact(
            'collectors',
            'servicePoints',
            'totalCollectors',
            'assignedCustomers',
            'unassignedCustomers'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'password' => \App\Support\SecurityAudit::newPasswordRules(),
            'warung_name' => 'required|string|max:255',
            'service_point_id' => 'required|exists:service_points,id',
        ]);

        $collector = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['username'] . '@khalifa.com',
                'password' => $data['password'],
                'role' => 'kolektor',
            ]);

            return Collector::create([
                'user_id' => $user->id,
                'warung_name' => $data['warung_name'],
                'service_point_id' => $data['service_point_id'],
            ]);
        });

        return redirect()
            ->route('kolektor-mitra.index')
            ->with('success', 'Akun Kolektor berhasil ditambahkan.')
            ->with('highlight_collector_id', $collector->id)
            ->with('highlight_label', 'BARU DITAMBAHKAN');
    }

    public function update(Request $request, $id)
    {
        $collector = Collector::with('user')->findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'warung_name' => 'required|string|max:255',
            'service_point_id' => 'required|exists:service_points,id',
        ]);

        // Titik layanan tidak boleh dipindah selama masih ada pelanggan yang ditugaskan.
        if (
            (int) $data['service_point_id'] !== (int) $collector->service_point_id &&
            $collector->pelanggan()->exists()
        ) {
            return back()
                ->withErrors([
                    'service_point_id' => 'Titik layanan tidak dapat diubah karena kolektor masih memiliki pelanggan. Atur ulang penugasan pelanggan terlebih dahulu.'
                ])
                ->withInput();
        }

        DB::transaction(function () use ($collector, $data) {
            $collector->user()->update([
                'name' => $data['name'],
            ]);

            $collector->update([
                'warung_name' => $data['warung_name'],
                'service_point_id' => $data['service_point_id'],
            ]);
        });

        return redirect()
            ->route('kolektor-mitra.index')
            ->with('success', 'Data Kolektor berhasil diperbarui.')
            ->with('highlight_collector_id', $collector->id)
            ->with('highlight_label', 'BARU DIPERBARUI');
    }

    public function updateCustomers(Request $request, $id)
    {
        $data = $request->validate([
            'customer_ids' => 'nullable|array',
            'customer_ids.*' => 'integer|exists:customers,id',
        ]);

        $collector = Collector::findOrFail($id);

        $customerIds = collect($data['customer_ids'] ?? [])
            ->map(fn ($customerId) => (int) $customerId)
            ->unique()
            ->values()
            ->all();

        // Pastikan seluruh pelanggan berasal dari titik layanan kolektor.
        $validIds = Pelanggan::whereIn('id', $customerIds)
            ->where('service_point_id', $collector->service_point_id)
            ->pluck('id')
            ->map(fn ($customerId) => (int) $customerId)
            ->all();

        if (count($validIds) !== count($customerIds)) {
            return back()->withErrors([
                'customer_ids' => 'Pelanggan yang dipilih harus berasal dari titik layanan Kolektor.'
            ]);
        }

        DB::transaction(function () use ($collector, $customerIds) {

    // Lepaskan pelanggan terpilih dari kolektor sebelumnya.
    if (!empty($customerIds)) {
        DB::table('collector_customers')
            ->whereIn('customer_id', $customerIds)
            ->delete();
    }

    // Pasangkan pelanggan yang dicentang ke kolektor ini.
    $collector->pelanggan()->sync($customerIds);

});

        return redirect()
            ->route('kolektor-mitra.index')
            ->with('success', 'Penugasan pelanggan berhasil disimpan.')
            ->with('highlight_collector_id', $collector->id)
            ->with('highlight_label', 'PENUGASAN DIPERBARUI');
    }
}