<?php

namespace App\Http\Controllers;

use App\Models\CollectorPaymentSubmission as Submission;
use App\Models\Pembayaran;
use App\Models\Pelanggan;
use App\Services\WhatsAppReminderService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PembayaranController extends Controller
{
    private function collector($user)
    {
        abort_unless($user->role === 'kolektor' && $user->collector, 403, 'Data kolektor tidak tersedia.');
        return $user->collector;
    }

    private function guardAdmin()
    {
        abort_unless(auth()->user()->role === 'admin', 403);
    }

    private function dateNow()
    {
        return Carbon::now('Asia/Jakarta');
    }

    private function eligibleCustomers($user, $bulan, $tahun)
    {
        $waitingIds = \App\Support\PagePerformance::period(Submission::open(), 'payment_date', (int) $tahun, (int) $bulan)->select('customer_id');

        $query = $user->role === 'kolektor'
            ? $this->collector($user)->pelanggan()
            : Pelanggan::query();

        return $query->with('paket')
            ->whereDoesntHave('pembayaran', function ($q) use ($bulan, $tahun) {
                \App\Support\PagePerformance::period($q, 'payment_date', (int) $tahun, (int) $bulan);
            })
            ->whereNotIn('customers.id', $waitingIds);
    }

    private function alreadyPaid($customerId, $date)
    {
        return Pembayaran::where('customer_id', $customerId)
            ->whereMonth('payment_date', $date->month)
            ->whereYear('payment_date', $date->year)->exists();
    }

    private function waiting($customerId, $date, $exceptId = null)
    {
        return Submission::open()->period($date->month, $date->year)
            ->where('customer_id', $customerId)
            ->when($exceptId !== null, fn($q) => $q->where('id', '!=', $exceptId))
            ->exists();
    }

    private function amountMatches($amount, $expected): bool
    {
        return round((float) $amount, 2) === round((float) $expected, 2);
    }

    private function notifyPaymentAfterCommit(Pembayaran $payment): void
    {
        $paymentId = (int) $payment->id;
        $adminId = auth()->id();

        // Notifikasi dijalankan hanya setelah transaksi keuangan berhasil
        // commit. Masalah WA tidak boleh menggagalkan atau mengulang pembayaran.
        DB::afterCommit(function () use ($paymentId,$adminId) {
            try {
                app(WhatsAppReminderService::class)->onPaymentRecorded($paymentId,$adminId);
            } catch (\Throwable $error) {
                report($error);
                // Admin masih dapat menyiapkan invoice secara manual di WA Gateway.
            }
        });
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'kolektor']), 403);
        $now = $this->dateNow();
        $eligible = $this->eligibleCustomers($user, $now->month, $now->year);
        $limit = 30;
        if ($request->query('lookup') === 'customers') {
            $keyword = \App\Support\PagePerformance::text($request->query('search'));
            $query = clone $eligible;
            if ($keyword !== '') {
                $query->where(function ($q) use ($keyword) {
                    $needle = '%'.$keyword.'%';
                    $q->where('customers.customer_name', 'like', $needle)
                        ->orWhereRaw('CAST(customers.id AS CHAR) LIKE ?', [$needle])
                        ->orWhereRaw("CONCAT('#', customers.id + 88290) LIKE ?", [$needle])
                        ->orWhereHas('paket', fn ($p) => $p->where('package_name', 'like', $needle));
                });
            }
            $matches = $query->orderBy('customers.customer_name')->orderBy('customers.id')->limit($limit + 1)->get();
            return response()->json([
                'customers' => $matches->take($limit)->map(fn ($customer) => [
                    'id' => $customer->id,
                    'name' => $customer->customer_name,
                    'package' => $customer->paket->package_name ?? 'Belum ada paket',
                    'amount' => $customer->paket->price ?? 0,
                ])->values(),
                'more' => $matches->count() > $limit,
            ])->header('Cache-Control', 'private, no-store');
        }

        $eligibleCount = (clone $eligible)->count();
        $pelanggans = (clone $eligible)->orderBy('customers.customer_name')->orderBy('customers.id')->limit($limit)->get();
        $selectedId = old('customer_id', $request->query('customer_id'));
        $selected_customer = null;
        if ((is_string($selectedId) || is_int($selectedId)) && ctype_digit((string) $selectedId)) {
            $selected_customer = $pelanggans->firstWhere('id', (int) $selectedId)
                ?? (clone $eligible)->where('customers.id', (int) $selectedId)->first();
            if ($selected_customer && !$pelanggans->contains('id', $selected_customer->id)) {
                $pelanggans->prepend($selected_customer);
            }
        }
        $pendingCount = $user->role === 'admin' ? \App\Support\PagePerformance::paymentQueue() : 0;

        return view('pembayaran.index', compact('pelanggans', 'eligibleCount', 'selected_customer', 'pendingCount', 'now'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'kolektor']), 403);
        $isCollector = $user->role === 'kolektor';
        $collector = $isCollector ? $this->collector($user) : null;
        $now = $this->dateNow();

        $data = $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'amount_paid' => 'required|numeric|min:1|max:9999999999999.99',
            'payment_method' => $isCollector ? 'nullable' : 'required|in:cash,transfer',
            'payment_date' => $isCollector ? 'nullable' : 'required|date_format:Y-m-d|after_or_equal:'.$now->copy()->startOfMonth()->toDateString().'|before_or_equal:'.$now->toDateString(),
        ]);

        $date = $isCollector ? $now : Carbon::parse($data['payment_date'], 'Asia/Jakarta');

        DB::transaction(function () use ($data, $user, $collector, $date, $now, $isCollector) {
            // Semua penulisan transaksi melalui controller ini mengunci pelanggan yang sama.
            // Cek ganda di server tetap berjalan meskipun dua browser menekan Simpan bersamaan.
            $customer = Pelanggan::with('paket')->lockForUpdate()->findOrFail($data['customer_id']);

            if ($isCollector) {
                abort_unless($collector->pelanggan()->where('customers.id', $customer->id)->exists(), 403,
                    'Pelanggan bukan tanggung jawab kolektor ini.');
            }

            if ($this->alreadyPaid($customer->id, $date) || $this->waiting($customer->id, $date)) {
                throw ValidationException::withMessages([
                    'customer_id' => 'Pelanggan sudah bayar atau sedang dalam proses validasi bulan ini.',
                ]);
            }

            if (!$customer->paket || (float) $customer->paket->price <= 0) {
                throw ValidationException::withMessages(['customer_id' => 'Paket/tagihan pelanggan belum tersedia.']);
            }

            $expected = $customer->paket->price;

            if ($isCollector) {
                Submission::create([
                    'customer_id' => $customer->id,
                    'collector_id' => $collector->id,
                    'collector_name' => $user->name,
                    'warung_name' => $collector->warung_name,
                    'amount_paid' => $data['amount_paid'],
                    'expected_amount' => $expected,
                    'payment_date' => $date->toDateString(),
                    'payment_time' => $now->format('H:i:s'),
                    'status' => Submission::PENDING,
                ]);
            } else {
                // Pertahankan alur admin: pembayaran langsung tercatat lunas.
                // Sistem ini mencatat tagihan penuh, bukan pembayaran cicilan.
                if (!$this->amountMatches($data['amount_paid'], $expected)) {
                    throw ValidationException::withMessages([
                        'amount_paid' => 'Nominal pembayaran harus sesuai tagihan paket pelanggan.',
                    ]);
                }

                $payment = Pembayaran::create([
                    'customer_id' => $customer->id,
                    'amount_paid' => $data['amount_paid'],
                    'payment_method' => $data['payment_method'],
                    'payment_date' => $date->toDateString(),
                    'payment_time' => $now->format('H:i:s'),
                    'status_payment' => 'Lunas',
                ]);
                $this->notifyPaymentAfterCommit($payment);
            }
        }, 3);

        if ($isCollector) {
            return redirect()->route('kolektor.riwayat')
                ->with('success', 'Pembayaran diajukan. Menunggu validasi admin.');
        }

        return redirect()->route('pembayaran.history')
            ->with('success', 'Pembayaran berhasil dicatat sebagai lunas.');
    }

    public function validationIndex(Request $request)
    {
        $this->guardAdmin();
        $status = (string) $request->query('status', Submission::PENDING);
        $allowed = [Submission::PENDING, Submission::APPROVED, Submission::CORRECTION, Submission::CANCELLED, 'all'];
        if (!in_array($status, $allowed, true)) {
            $status = Submission::PENDING;
        }

        $search = trim((string) $request->query('search', ''));
        $counts = Submission::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $submissions = Submission::with(['pelanggan.paket', 'validator'])
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($s) use ($search) {
                    $s->where('collector_name', 'like', '%'.$search.'%')
                        ->orWhere('warung_name', 'like', '%'.$search.'%')
                        ->orWhereHas('pelanggan', fn($p) => $p->where('customer_name', 'like', '%'.$search.'%'));
                });
            })
            ->orderByDesc('payment_date')->orderByDesc('payment_time')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('pembayaran.validasi', compact('submissions', 'counts', 'search', 'status'));
    }

    public function validateSubmission(Request $request, $id)
    {
        $this->guardAdmin();
        $data = $request->validate([
            'decision' => 'required|in:approve,correction,cancel',
            'validation_note' => 'nullable|required_if:decision,correction,cancel|string|max:500',
        ]);

        $initial = Submission::findOrFail($id);

        DB::transaction(function () use ($initial, $data) {
            $customer = Pelanggan::lockForUpdate()->findOrFail($initial->customer_id);
            $submission = Submission::lockForUpdate()->findOrFail($initial->id);

            if (!in_array($submission->status, [Submission::PENDING, Submission::CORRECTION], true)) {
                throw ValidationException::withMessages(['decision' => 'Pengajuan ini sudah selesai diproses.']);
            }

            $changes = [
                'validated_by' => auth()->id(),
                'validated_at' => now(),
                'validation_note' => $data['validation_note'] ?? null,
            ];

            if ($data['decision'] === 'approve') {
                if ($this->alreadyPaid($customer->id, $submission->payment_date) ||
                    $this->waiting($customer->id, $submission->payment_date, $submission->id)) {
                    throw ValidationException::withMessages(['decision' => 'Sudah ada transaksi lain pada periode ini. Periksa atau batalkan pengajuan.']);
                }

                if (!$this->amountMatches($submission->amount_paid, $submission->expected_amount)) {
                    throw ValidationException::withMessages(['decision' => 'Nominal belum sesuai tagihan. Minta kolektor melakukan koreksi.']);
                }

                // Invoice lama membaca payments; baru sekarang transaksi resmi dibuat.
                $payment = Pembayaran::create([
                    'customer_id' => $customer->id,
                    'amount_paid' => $submission->amount_paid,
                    'payment_date' => $submission->payment_date->toDateString(),
                    'payment_time' => $submission->payment_time,
                    'payment_method' => 'cash',
                    'status_payment' => 'Lunas',
                ]);

                $changes['status'] = Submission::APPROVED;
                $changes['payment_id'] = $payment->id;
            } elseif ($data['decision'] === 'correction') {
                $changes['status'] = Submission::CORRECTION;
            } else {
                $changes['status'] = Submission::CANCELLED;
            }

            $submission->update($changes);

            if ($data['decision'] === 'approve') {
                $this->notifyPaymentAfterCommit($payment);
            }
        }, 3);

        return back()->with('success', 'Status pengajuan berhasil diperbarui.');
    }

    public function resubmit(Request $request, $id)
    {
        $collector = $this->collector(auth()->user());
        $data = $request->validate([
            'amount_paid' => 'required|numeric|min:1|max:9999999999999.99',
            'collector_note' => 'required|string|max:500',
        ]);
        $initial = Submission::where('collector_id', $collector->id)->findOrFail($id);

        DB::transaction(function () use ($initial, $data, $collector) {
            Pelanggan::lockForUpdate()->findOrFail($initial->customer_id);
            $submission = Submission::where('collector_id', $collector->id)->lockForUpdate()->findOrFail($initial->id);

            if ($submission->status !== Submission::CORRECTION) {
                throw ValidationException::withMessages(['amount_paid' => 'Pengajuan ini tidak sedang menunggu koreksi.']);
            }

            if ($this->alreadyPaid($submission->customer_id, $submission->payment_date)) {
                throw ValidationException::withMessages(['amount_paid' => 'Pelanggan sudah tercatat lunas. Hubungi admin untuk membatalkan pengajuan ini.']);
            }

            $submission->update([
                'amount_paid' => $data['amount_paid'],
                'collector_note' => $data['collector_note'],
                'status' => Submission::PENDING,
            ]);
        }, 3);

        return back()->with('success', 'Koreksi dikirim kembali ke admin.');
    }

    public function struk($id)
    {
        $collector = $this->collector(auth()->user());
        // Hanya transaksi yang benar-benar diajukan kolektor ini dan telah disetujui.
        $submission = Submission::where('collector_id', $collector->id)
            ->where('status', Submission::APPROVED)->where('payment_id', $id)->firstOrFail();
        $pembayaran = Pembayaran::with('pelanggan.paket')
            ->where('status_payment', 'Lunas')->findOrFail($submission->payment_id);
        return view('pembayaran.struk', compact('pembayaran'));
    }

    public function indexInvoice(Request $request)
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'manager']), 403);
        $search = \App\Support\PagePerformance::text($request->query('search'));
        $yearText = $request->query('year', '');
        $monthText = $request->query('month', '');
        $year = is_string($yearText) && preg_match('/^[0-9]{4}$/D', $yearText)
            && (int) $yearText >= 1000 && (int) $yearText <= 9998 ? (int) $yearText : null;
        $month = is_string($monthText) && preg_match('/^(0?[1-9]|1[0-2])$/D', $monthText)
            ? (int) $monthText : null;
        $query = Pembayaran::query()->where('status_payment', 'Lunas');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $needle = '%'.$search.'%';
                $q->whereHas('pelanggan', function ($customer) use ($needle) {
                    $customer->where('customer_name', 'like', $needle)
                        ->orWhereHas('paket', fn ($package) => $package->where('package_name', 'like', $needle));
                })->orWhereRaw("CONCAT('INV-', LPAD(CAST(payments.id AS CHAR), GREATEST(5, CHAR_LENGTH(CAST(payments.id AS CHAR))), '0')) LIKE ?", [strtoupper($needle)]);
            });
        }
        if ($year !== null) \App\Support\PagePerformance::period($query, 'payment_date', $year, $month);
        elseif ($month !== null) $query->whereMonth('payment_date', $month);

        $invoiceGroups = (clone $query)->selectRaw("DATE_FORMAT(payment_date, '%Y-%m') AS period_key, COUNT(*) AS invoice_count, SUM(amount_paid) AS invoice_total")
            ->groupByRaw("DATE_FORMAT(payment_date, '%Y-%m')")
            ->orderByDesc('period_key')->get()->keyBy('period_key');
        $totalInvoices = $invoiceGroups->sum('invoice_count');
        $totalAmount = $invoiceGroups->sum('invoice_total');
        $availableYears = Pembayaran::where('status_payment', 'Lunas')
            ->selectRaw('YEAR(payment_date) AS invoice_year')->distinct()
            ->orderByDesc('invoice_year')->pluck('invoice_year')->filter()->values();
        $filters = array_filter(['search'=>$search, 'month'=>$month === null ? '' : str_pad((string) $month, 2, '0', STR_PAD_LEFT), 'year'=>$year], fn ($value) => $value !== '' && $value !== null);
        $requested = $request->query('period');
        $openPeriod = is_string($requested) && $invoiceGroups->has($requested) ? $requested : null;
        if ($requested === null && $filters) $openPeriod = $invoiceGroups->keys()->first();

        $selectedInvoices = null;
        if ($openPeriod !== null) {
            $periodYear = (int) substr($openPeriod, 0, 4);
            $periodMonth = (int) substr($openPeriod, 5, 2);
            $selectedInvoices = \App\Support\PagePerformance::period((clone $query), 'payment_date', $periodYear, $periodMonth)
                ->with('pelanggan.paket')->orderByDesc('payment_date')->orderByDesc('id')
                ->paginate(20)->appends(array_merge($filters, ['period'=>$openPeriod]));
        }
        return view('invoice.index', compact('search','year','month','filters','invoiceGroups','totalInvoices','totalAmount','availableYears','openPeriod','selectedInvoices'));
    }

    public function print($id)
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'manager']), 403);
        $pembayaran = Pembayaran::with('pelanggan.paket')
            ->where('status_payment', 'Lunas')->findOrFail($id);
        return view('invoice.print', compact('pembayaran'));
    }

    public function destroy($id)
    {
        $this->guardAdmin();
        $initial = Pembayaran::findOrFail($id);
        DB::transaction(function () use ($initial) {
            Pelanggan::lockForUpdate()->findOrFail($initial->customer_id);
            $payment = Pembayaran::lockForUpdate()->findOrFail($initial->id);

            if (Submission::where('payment_id', $payment->id)->exists()) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran hasil validasi tidak boleh dihapus langsung agar riwayat kolektor tetap sinkron.']);
            }

            $payment->delete();
        }, 3);
        \App\Support\SecurityAudit::record('payment.deleted', [
            'actor_id'=>(int) auth()->id(), 'role'=>'admin',
            'target_id'=>(int) $id, 'customer_id'=>(int) $initial->customer_id,
        ]);
        return back()->with('success', 'Data berhasil dihapus!');
    }

    public function history(Request $request)
    {
        $now = $this->dateNow();
        $filter = $request->validate([
            'bulan' => 'nullable|integer|between:1,12',
            'tahun' => 'nullable|integer|between:2000,2100',
        ]);
        $bulan = $filter['bulan'] ?? $now->month;
        $tahun = $filter['tahun'] ?? $now->year;
        $user = auth()->user();

        if ($user->role === 'kolektor') {
            $collector = $this->collector($user);
            $query = \App\Support\PagePerformance::period(Submission::where('collector_id', $collector->id), 'payment_date', (int) $tahun, (int) $bulan);
            $submissions = (clone $query)->with('pelanggan.paket')->orderByDesc('payment_date')
                ->orderByDesc('payment_time')->orderByDesc('id')->paginate(20)->withQueryString();
            $counts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
            $total_pendapatan = (clone $query)->where('status', Submission::APPROVED)->sum('amount_paid');
            $belum_bayar = $this->eligibleCustomers($user, $bulan, $tahun)->orderBy('customers.customer_name')->orderBy('customers.id')->paginate(20, ['*'], 'unpaid_page')->withQueryString();
            return view('pembayaran.kolektor-history', compact(
                'submissions', 'counts', 'total_pendapatan', 'belum_bayar', 'bulan', 'tahun'
            ));
        }

        abort_unless(in_array($user->role, ['admin', 'manager']), 403);

        // Retain the original definitions of paid, pending and eligible customers.
        $paidQuery = \App\Support\PagePerformance::period(
            Pembayaran::where('status_payment', 'Lunas'), 'payment_date', (int) $tahun, (int) $bulan
        );
        $pendingQuery = \App\Support\PagePerformance::period(
            Submission::open(), 'payment_date', (int) $tahun, (int) $bulan
        );
        $unpaidQuery = $this->eligibleCustomers($user, $bulan, $tahun);
        $total_pendapatan = (clone $paidQuery)->sum('amount_paid');
        $paidTotal = (clone $paidQuery)->count();
        $pendingTotal = (clone $pendingQuery)->count();
        $unpaidTotal = (clone $unpaidQuery)->count();
        $search = \App\Support\PagePerformance::text($request->query('search'));
        if ($search !== '') {
            $needle = '%'.$search.'%';
            $customerMatch = fn ($q) => $q->where('customer_name', 'like', $needle)
                ->orWhereHas('paket', fn ($p) => $p->where('package_name', 'like', $needle));
            $paidQuery->where(function ($q) use ($customerMatch, $needle) {
                $q->whereHas('pelanggan', $customerMatch)->orWhere('payment_method', 'like', $needle);
            });
            $pendingQuery->where(function ($q) use ($customerMatch, $needle) {
                $q->whereHas('pelanggan', $customerMatch)->orWhere('collector_name', 'like', $needle)
                    ->orWhere('warung_name', 'like', $needle);
            });
            $unpaidQuery->where(function ($q) use ($needle) {
                $q->where('customers.customer_name', 'like', $needle)
                    ->orWhereHas('paket', fn ($p) => $p->where('package_name', 'like', $needle));
            });
        }
        $sudah_bayar = $paidQuery->with('pelanggan.paket')->orderByDesc('payment_date')->orderByDesc('id')
            ->paginate(20, ['*'], 'paid_page')->withQueryString();
        $pending = $pendingQuery->with('pelanggan.paket')->orderByDesc('payment_date')->orderByDesc('payment_time')->orderByDesc('id')
            ->paginate(20, ['*'], 'pending_page')->withQueryString();
        $belum_bayar = $unpaidQuery->orderBy('customers.customer_name')->orderBy('customers.id')
            ->paginate(20, ['*'], 'unpaid_page')->withQueryString();
        $protectedPaymentIds = Submission::where('status', Submission::APPROVED)
            ->whereIn('payment_id', $sudah_bayar->pluck('id'))->pluck('payment_id')->all();

        return view('pembayaran.history', compact(
            'sudah_bayar', 'belum_bayar', 'pending', 'protectedPaymentIds', 'total_pendapatan', 'bulan', 'tahun', 'paidTotal', 'pendingTotal', 'unpaidTotal', 'search'
        ));
    }
}
