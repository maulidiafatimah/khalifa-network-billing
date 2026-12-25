<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\User;
use App\Models\Collector;
use App\Models\Pelanggan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function usersIndex()
    {
        $users = User::orderByDesc('id')->get();

        $roleTotals = User::query()->selectRaw('role, COUNT(*) AS total')->groupBy('role')->pluck('total', 'role');
        $userCounts = [
            'admin' => (int) $roleTotals->get('admin', 0),
            'manager' => (int) $roleTotals->get('manager', 0),
            'kolektor' => (int) $roleTotals->get('kolektor', 0),
            'pelanggan' => (int) $roleTotals->get('pelanggan', 0),
        ];

        return view('pengguna.index', compact(
            'users',
            'userCounts'
        ));
    }

    public function index()
    {
        $companyName = Setting::where('key', 'company_name')->first();
        $dueDate = Setting::where('key', 'due_date')->first();

        $loadingMessage = \App\Support\PagePerformance::setting('loading_message') ?? 'Loading, sabar ya...';

        return view('settings', compact(
            'companyName',
            'dueDate',
            'loadingMessage'
        ));
    }

    public function updateName(Request $request)
    {
        $data = $request->validate([
            'company_name' => 'required|string|max:255',
        ]);

        Setting::updateOrCreate(
            ['key' => 'company_name'],
            ['value' => $data['company_name']]
        );

        return back()->with('success', 'Nama PT berhasil diperbarui.');
    }

    public function userStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username',
            'password' => \App\Support\SecurityAudit::newPasswordRules(),
            'role' => 'required|in:admin,manager,pelanggan',
        ]);

        $user = DB::transaction(function () use ($data) {
            return User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'password' => Hash::make($data['password']),
                'role' => $data['role'],
                'email' => $data['username'] . '@khalifa.com',
            ]);
        });

        return redirect()
            ->route('pengguna.index')
            ->with('success', 'Akun pengguna berhasil ditambahkan.')
            ->with('highlight_user_id', $user->id)
            ->with('highlight_label', 'BARU DITAMBAHKAN');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        abort_unless(in_array($user->role, ['admin','manager'], true), 403);

        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'Role akun yang sedang digunakan tidak dapat diubah.');
        }

        $data = $request->validate([
            'role' => 'required|in:admin,manager',
        ]);

        // Hindari sistem kehilangan seluruh akun Admin.
        if (
            $user->role === 'admin' &&
            $data['role'] !== 'admin' &&
            User::where('role', 'admin')->count() <= 1
        ) {
            return back()->with('error', 'Tidak dapat mengubah role Admin terakhir.');
        }

        $user->update([
            'role' => $data['role'],
        ]);

        return redirect()
            ->route('pengguna.index')
            ->with('success', 'Role pengguna berhasil diperbarui.')
            ->with('highlight_user_id', $user->id)
            ->with('highlight_label', 'ROLE DIPERBARUI');
    }

    public function userDestroy($id)
    {
        $user = User::findOrFail($id);

        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
        }

        if ($user->role === 'kolektor') {
            return back()->with('error', 'Akun Kolektor dikelola melalui menu Kolektor & Mitra.');
        }

        if (
            $user->role === 'admin' &&
            User::where('role', 'admin')->count() <= 1
        ) {
            return back()->with('error', 'Admin terakhir tidak dapat dihapus.');
        }

        $user->delete();

        return redirect()
            ->route('pengguna.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }

    public function updateCollectorCustomers(Request $request, $id)
    {
        $data = $request->validate([
            'customer_ids' => ['nullable', 'array'],
            'customer_ids.*' => ['integer', 'exists:customers,id'],
        ]);

        $collector = Collector::with('servicePoint')->findOrFail($id);

        $customerIds = collect($data['customer_ids'] ?? [])
            ->map(fn ($customerId) => (int) $customerId)
            ->unique()
            ->values()
            ->all();

        $validCustomerIds = Pelanggan::whereIn('id', $customerIds)
            ->where('service_point_id', $collector->service_point_id)
            ->pluck('id')
            ->map(fn ($customerId) => (int) $customerId)
            ->all();

        if (count($validCustomerIds) !== count($customerIds)) {
            return back()->withErrors([
                'customer_ids' => 'Pelanggan harus berasal dari titik layanan Kolektor.'
            ]);
        }

        DB::transaction(function () use ($collector, $customerIds) {
            if (!empty($customerIds)) {
                DB::table('collector_customers')
                    ->whereIn('customer_id', $customerIds)
                    ->delete();
            }

            $collector->pelanggan()->sync($customerIds);
        });

        return back()->with('success', 'Pembagian pelanggan Kolektor berhasil diperbarui.');
    }

    public function updateDueDate(Request $request)
    {
        $data = $request->validate([
            'due_date' => 'required|integer|between:1,31',
        ]);

        Setting::updateOrCreate(
            ['key' => 'due_date'],
            ['value' => $data['due_date']]
        );

        Pelanggan::query()->update([
            'due_date' => $data['due_date']
        ]);

        return back()->with(
            'success',
            'Jatuh tempo global berhasil diperbarui ke tanggal ' . $data['due_date']
        );
    }

    public function updateLoadingMessage(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $data = $request->validate([
            'loading_message' => 'required|string|max:100',
        ]);

        Setting::updateOrCreate(
            ['key' => 'loading_message'],
            ['value' => trim($data['loading_message'])]
        );

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pesan loading berhasil diperbarui!');
    }
}