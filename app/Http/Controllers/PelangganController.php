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
        abort_unless($request->user()->isAdmin(), 403);
        $request->merge(['kn_customer_form'=>'import']);
        $validated = $request->validate([
            'file_excel' => 'required|file|mimes:csv,txt|max:2048',
            'service_point_id' => 'required|exists:service_points,id',
        ]);
        $file = fopen($request->file('file_excel')->getRealPath(), 'rb');
        if (!$file) return back()->withErrors(['file_excel'=>'File CSV tidak dapat dibaca.'])->withInput();
        try {
            $first = fgets($file);
            if ($first === false) return back()->withErrors(['file_excel'=>'File CSV kosong.'])->withInput();
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $expected = ['customer_name','phone','address','package_id'];
            $delimiter = str_contains($first, ';') ? ';' : ',';
            $header = array_map(fn($v)=>strtolower(trim((string)$v)), str_getcsv(trim($first), $delimiter, '"', ''));
            if (count($header)!==4 || array_diff($expected,$header) || count(array_unique($header))!==4) {
                return back()->withErrors(['file_excel'=>'Header tidak cocok. Unduh template baru: customer_name, phone, address, package_id.'])->withInput();
            }
            $records = []; $line = 1; $invalid = 0; $issues = [];
            $packages = Paket::pluck('id')->map(fn($id)=>(string)$id)->flip();
            while (($fields = fgetcsv($file, 0, $delimiter, '"', '')) !== false) {
                $line++;
                if ($line > 5001) return back()->withErrors(['file_excel'=>'Maksimal 5.000 baris per file. Belum ada data yang diimpor.'])->withInput();
                if (!array_filter($fields,fn($v)=>trim((string)$v)!=='')) continue;
                $reason = null;
                if (count($fields)!==4) $reason = 'Jumlah kolom tidak sesuai.';
                else {
                    $data = array_combine($header,array_map(fn($v)=>trim((string)$v),$fields));
                    if (!mb_check_encoding(implode('', $data),'UTF-8')) $reason = 'Gunakan CSV UTF-8.';
                    elseif ($data['customer_name']==='' || mb_strlen($data['customer_name'])>255) $reason = 'Nama wajib diisi, maksimal 255 karakter.';
                    elseif (!ctype_digit($data['package_id']) || !$packages->has($data['package_id'])) $reason = 'ID paket tidak ditemukan.';
                    elseif (mb_strlen($data['phone'])>30 || mb_strlen($data['address'])>1000) $reason = 'Nomor atau alamat terlalu panjang.';
                }
                if ($reason) { $invalid++; if(count($issues)<20) $issues[] = "Baris $line: $reason"; continue; }
                $records[] = $data;
            }
        } finally { fclose($file); }

        [$count,$duplikat] = \Illuminate\Support\Facades\DB::transaction(function () use ($records,$validated) {
            ServicePoint::lockForUpdate()->findOrFail($validated['service_point_id']);
            $access = app(\App\Services\CustomerPortalAccess::class);
            $count = $duplikat = 0;
            foreach ($records as $record) {
                $phone = $record['phone'];
                $canonical = $access->phone($phone);
                $exists = Pelanggan::where('customer_name',$record['customer_name'])->get(['phone'])
                    ->contains(fn($c)=>($canonical !== null && $canonical === $access->phone($c->phone)) || trim((string)$c->phone)===$phone);
                if ($exists) { $duplikat++; continue; }
                Pelanggan::create([
                    'customer_name'=>$record['customer_name'],
                    'phone'=>$phone,
                    'address'=>$record['address']==='' ? null : $record['address'],
                    'package_id'=>(int)$record['package_id'],
                    'service_point_id'=>$validated['service_point_id'],
                ]);
                $count++;
            }
            return [$count,$duplikat];
        },3);
        return back()->with('success', "$count pelanggan diimpor, $duplikat duplikat, $invalid baris tidak valid.")
            ->with('kn_import_summary', ['added'=>$count,'duplicate'=>$duplikat,'invalid'=>$invalid,'issues'=>$issues]);
    }

    public function downloadTemplate()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        return response()->streamDownload(function () {
            $out = fopen('php://output','wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['customer_name','phone','address','package_id'], ',', '"', '');
            fclose($out);
        }, 'format_pelanggan.csv', ['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
