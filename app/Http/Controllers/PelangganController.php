<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Paket;
use App\Models\ServicePoint;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PelangganController extends Controller
{
    public function index(Request $request)
    {
        $search = \App\Support\PagePerformance::text($request->query('search'));
        $status = $request->query('status');
        $status = in_array($status, ['AKTIF', 'NONAKTIF'], true) ? $status : '';
        $packageId = $request->query('package');
        $packageId = is_string($packageId) && ctype_digit($packageId) ? $packageId : '';
        $pointId = $request->query('point');
        $pointId = is_string($pointId) && ctype_digit($pointId) ? $pointId : '';

        $query = Pelanggan::with(['paket', 'servicePoint']);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $needle = '%'.$search.'%';
                $q->where('customer_name', 'like', $needle)
                    ->orWhere('phone', 'like', $needle)
                    ->orWhereRaw('CAST(customers.id AS CHAR) LIKE ?', [$needle])
                    ->orWhereRaw("CONCAT('#', customers.id + 88290) LIKE ?", [$needle]);
            });
        }

        // Preserve the same display rule as the old table: null, AKTIF, ACTIVE are active.
        if ($status === 'AKTIF') {
            $query->whereRaw("UPPER(COALESCE(status, 'AKTIF')) IN ('AKTIF', 'ACTIVE')");
        } elseif ($status === 'NONAKTIF') {
            $query->whereRaw("UPPER(COALESCE(status, 'AKTIF')) NOT IN ('AKTIF', 'ACTIVE')");
        }
        if ($packageId !== '') $query->where('package_id', $packageId);
        if ($pointId !== '') $query->where('service_point_id', $pointId);

        $perPage = 15;
        $page = null;
        $highlight = (int) session('highlight_customer_id', 0);
        if (!$request->has('page') && $highlight > 0
            && (clone $query)->where('customers.id', $highlight)->exists()) {
            $page = (int) floor((clone $query)->where('customers.id', '>', $highlight)->count() / $perPage) + 1;
        }
        $pelanggans = (clone $query)->orderByDesc('id')->paginate($perPage, ['*'], 'page', $page)
            ->appends(['search'=>$search, 'status'=>$status, 'package'=>$packageId, 'point'=>$pointId]);
        if ($pelanggans->currentPage() > $pelanggans->lastPage()) {
            $pelanggans = (clone $query)->orderByDesc('id')->paginate($perPage, ['*'], 'page', $pelanggans->lastPage())
                ->appends(['search'=>$search, 'status'=>$status, 'package'=>$packageId, 'point'=>$pointId]);
        }
        $pakets = Paket::orderBy('package_name')->get();
        $servicePoints = ServicePoint::orderBy('name')->get();

        return view('pelanggan.index', compact(
            'pelanggans', 'pakets', 'servicePoints', 'search', 'status', 'packageId', 'pointId'
        ));
    }

    public function store(Request $request)
    {
        $request->merge(['kn_customer_form'=>'customer', 'kn_editing_customer'=>'']);
        $data = $request->validate([
            'customer_name' => 'required|string|max:255',
            'package_id' => 'required|exists:packages,id',
            'address' => 'required|string|max:1000',
            'phone' => [
                'required',
                'string',
                'max:30',
                Rule::unique('customers', 'phone')
                    ->where(fn ($query) =>
                        $query->where(
                            'customer_name',
                            $request->input('customer_name')
                        )
                    ),
            ],
            'service_point_id' =>
                'required|exists:service_points,id',

            'status' => 'sometimes|nullable|string|max:50',
            'due_date' => 'sometimes|nullable|date',
        ], [
            'phone.unique' =>
                'Pelanggan dengan nama dan nomor WhatsApp ini sudah terdaftar.',
            'service_point_id.required' =>
                'Titik layanan pelanggan wajib dipilih.',
            'service_point_id.exists' =>
                'Titik layanan yang dipilih tidak valid.',
        ]);

        $pelanggan = Pelanggan::create($data);

        return redirect()
            ->route('pelanggan', \App\Support\UxReturnContext::query('pelanggan', ['search', 'status', 'package', 'point', 'page'], ['page'=>1]))
            ->with('success', 'Pelanggan berhasil ditambahkan!')
            ->with('highlight_customer_id', $pelanggan->id)
            ->with('highlight_label', 'BARU DITAMBAHKAN');

        return back()->with(
            'success',
            'Pelanggan berhasil ditambahkan!'
        );
    }

    public function update(Request $request, $id)
    {
        $pelanggan = Pelanggan::findOrFail($id);
        $request->merge(['kn_customer_form'=>'customer', 'kn_editing_customer'=>(string) $id]);

        $data = $request->validate([
            'customer_name' => 'required|string|max:255',
            'package_id' => 'required|exists:packages,id',
            'address' => 'required|string|max:1000',
            'phone' => [
                'required',
                'string',
                'max:30',
                Rule::unique('customers', 'phone')
                    ->where(fn ($query) =>
                        $query->where(
                            'customer_name',
                            $request->input('customer_name')
                        )
                    )
                    ->ignore($pelanggan->id),
            ],
            'service_point_id' =>
                'required|exists:service_points,id',

            'status' => 'sometimes|nullable|string|max:50',
            'due_date' => 'sometimes|nullable|date',
        ]);

        $pelanggan->update($data);

    return redirect()
        ->route('pelanggan', \App\Support\UxReturnContext::query('pelanggan', ['search', 'status', 'package', 'point', 'page'], ['page'=>1]))
        ->with('success', 'Data pelanggan berhasil diperbarui!')
        ->with('highlight_customer_id', $pelanggan->id)
        ->with('highlight_label', 'BARU DIPERBARUI');

        return back()->with(
            'success',
            'Data pelanggan berhasil diperbarui!'
        );
    }

    public function destroy($id)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $removed = \Illuminate\Support\Facades\DB::transaction(function () use ($id) {
            // Same customer row lock as payment submission/approval.
            $customer = Pelanggan::lockForUpdate()->findOrFail($id);
            if ($customer->pembayaran()->exists()
                || \App\Models\CollectorPaymentSubmission::where('customer_id', $customer->id)->exists()) {
                return false;
            }
            $customer->delete();
            return true;
        }, 3);

        if (!$removed) {
            return back()->with('error', 'Pelanggan memiliki riwayat pembayaran atau pengajuan Kolektor. Gunakan status nonaktif, bukan hapus.');
        }

        \App\Support\SecurityAudit::record('customer.deleted', [
            'actor_id'=>(int) auth()->id(), 'role'=>'admin', 'customer_id'=>(int) $id,
        ]);
        return redirect()->route('pelanggan', \App\Support\UxReturnContext::query('pelanggan', ['search', 'status', 'package', 'point', 'page'], ['page'=>1]))->with('success', 'Pelanggan berhasil dihapus!');
    }

    public function import(Request $request)
    {
        $request->merge(['kn_customer_form'=>'import']);
        $request->validate([
            'file_excel' => 'required|file|mimes:csv,txt',
            'service_point_id' =>
                'required|exists:service_points,id',
        ], [
            'service_point_id.required' =>
                'Pilih titik layanan untuk data yang akan diimport.',
        ]);

        $file = fopen(
            $request->file('file_excel')->getRealPath(),
            'r'
        );

        if (!$file) {
            return back()->withErrors([
                'file_excel' => 'File CSV tidak dapat dibaca.',
            ])->withInput($request->only('kn_customer_form', 'service_point_id'));
        }

        fgetcsv($file, 1000, ',');

        $count = 0;
        $duplikat = 0;

        while (($data = fgetcsv($file, 1000, ',')) !== false) {
            if (empty(trim($data[0] ?? ''))) {
                continue;
            }

            $nama = trim($data[0]);
            $phone = trim($data[1] ?? '0');
            $address = trim($data[2] ?? '-');
            $packageId = (int) ($data[3] ?? 1);

            $exists = Pelanggan::where('customer_name', $nama)
                ->where('phone', $phone)
                ->exists();

            if ($exists) {
                $duplikat++;
                continue;
            }

            if (!Paket::whereKey($packageId)->exists()) {
                $duplikat++;
                continue;
            }

            Pelanggan::create([
                'customer_name' => $nama,
                'phone' => $phone,
                'address' => $address,
                'package_id' => $packageId,
                'service_point_id' => $request->service_point_id,
            ]);

            $count++;
        }

        fclose($file);

        return back()->with(
            'success',
            "$count pelanggan berhasil diimport, $duplikat data dilewati."
        );
    }

    public function downloadTemplate()
    {
        $path = public_path('templates/format_pelanggan.csv');

        if (file_exists($path)) {
            return response()->download($path);
        }

        return back()->with(
            'error',
            'File template tidak ditemukan.'
        );
    }
}