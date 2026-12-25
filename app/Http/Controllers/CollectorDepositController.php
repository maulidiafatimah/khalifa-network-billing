<?php

namespace App\Http\Controllers;

use App\Models\Collector;
use App\Models\CollectorDeposit as Deposit;
use App\Models\CollectorDepositItem as Item;
use App\Models\CollectorPaymentSubmission as Submission;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CollectorDepositController extends Controller
{
    private function collector()
    {
        $user = auth()->user();
        abort_unless($user->role === 'kolektor' && $user->collector, 403, 'Data kolektor tidak tersedia.');
        return $user->collector;
    }

    private function guardAdmin(): void
    {
        abort_unless(auth()->user()->role === 'admin', 403);
    }

    private function eligible($collectorId)
    {
        return Submission::query()
            ->where('collector_id', $collectorId)
            ->where('status', Submission::APPROVED)
            ->whereNotNull('payment_id')
            ->whereHas('pembayaran', fn($q) => $q->where('status_payment', 'Lunas'))
            ->whereNotIn('id', Item::where('active', true)->select('submission_id'));
    }

    // Hitung dengan satuan sen (bukan floating point) untuk total setoran.
    private function cents($amount): int
    {
        $parts = explode('.', (string) $amount, 2);
        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }

    private function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public function index(Request $request)
    {
        $collector = $this->collector();

        // Jangan membatasi transaksi yang belum disetor ke bulan berjalan.
        // Setoran Desember boleh mencakup pembayaran November yang belum disetor.
        $available = $this->eligible($collector->id)->with('pelanggan.paket')
            ->orderBy('payment_date')->orderBy('id')->get();
        $availableTotal = $this->decimal($available->sum(fn($s) => $this->cents($s->amount_paid)));

        $own = Deposit::where('collector_id', $collector->id);
        $pendingTotal = (clone $own)->where('status', Deposit::PENDING)->sum('amount');
        $receivedTotal = (clone $own)->where('status', Deposit::APPROVED)->sum('amount');

        $filter = $request->validate([
            'bulan' => 'nullable|integer|between:1,12',
            'tahun' => 'nullable|integer|between:2000,2100',
        ]);
        $now = Carbon::now('Asia/Jakarta');
        $bulan = (int) ($filter['bulan'] ?? $now->month);
        $tahun = (int) ($filter['tahun'] ?? $now->year);
        $deposits = \App\Support\PagePerformance::period((clone $own)->with(['items', 'validator']), 'deposit_date', $tahun, $bulan)
            ->orderByDesc('deposit_date')->orderByDesc('deposit_time')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('setoran.kolektor', compact(
            'collector', 'available', 'availableTotal', 'pendingTotal', 'receivedTotal',
            'deposits', 'bulan', 'tahun'
        ));
    }

    public function store(Request $request)
    {
        $collector = $this->collector();
        $data = $request->validate([
            'submission_ids' => 'required|array|min:1|max:500',
            'submission_ids.*' => 'required|integer|distinct|min:1',
            'collector_note' => 'nullable|string|max:500',
        ]);
        $ids = array_map('intval', $data['submission_ids']);

        DB::transaction(function () use ($collector, $data, $ids) {
            // Mengunci orang yang sama untuk pengajuan maupun validasi, agar
            // dua tab tidak dapat menyetorkan transaksi yang sama.
            Collector::lockForUpdate()->findOrFail($collector->id);

            $items = $this->eligible($collector->id)->whereIn('id', $ids)
                ->with('pelanggan')->orderBy('id')->lockForUpdate()->get();

            if ($items->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'submission_ids' => 'Ada pembayaran yang tidak tersedia atau sudah diajukan. Pilih ulang daftar terbaru.',
                ]);
            }

            $amount = $this->decimal($items->sum(fn($s) => $this->cents($s->amount_paid)));
            $now = Carbon::now('Asia/Jakarta');

            $deposit = Deposit::create([
                'collector_id' => $collector->id,
                'collector_name' => auth()->user()->name,
                'warung_name' => $collector->warung_name,
                'amount' => $amount,
                'deposit_date' => $now->toDateString(),
                'deposit_time' => $now->format('H:i:s'),
                'status' => Deposit::PENDING,
                'collector_note' => $data['collector_note'] ?? null,
            ]);

            foreach ($items as $submission) {
                $deposit->items()->create([
                    'submission_id' => $submission->id,
                    'customer_name' => $submission->pelanggan->customer_name ?? 'Pelanggan',
                    'payment_date' => $submission->payment_date->toDateString(),
                    'amount' => $submission->amount_paid,
                    'active' => true,
                ]);
            }
        }, 3);

        return redirect()->route('kolektor.setoran', \App\Support\UxReturnContext::query('kolektor.setoran', ['bulan','tahun','page']))
            ->with('success', 'Setoran diajukan. Menunggu konfirmasi penerimaan uang dari admin.');
    }

    public function adminIndex(Request $request)
    {
        $this->guardAdmin();
        $filter = $request->validate([
            'status' => 'nullable|in:all,Pending,Approved,Rejected',
            'search' => 'nullable|string|max:150',
            'periode' => 'nullable|date_format:Y-m',
        ]);
        $status = $filter['status'] ?? Deposit::PENDING;
        $search = trim($filter['search'] ?? '');
        $periode = $filter['periode'] ?? '';

        $pendingTotal = Deposit::where('status', Deposit::PENDING)->sum('amount');
        $receivedTotal = Deposit::where('status', Deposit::APPROVED)->sum('amount');
        $pendingCount = \App\Support\PagePerformance::depositQueue();

        $deposits = Deposit::with(['items', 'validator'])
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->when($periode !== '', function ($q) use ($periode) {
                [$year, $month] = explode('-', $periode);
                if ((int) $year < 9999) \App\Support\PagePerformance::period($q, 'deposit_date', (int) $year, (int) $month);
                else $q->whereYear('deposit_date', (int) $year)->whereMonth('deposit_date', (int) $month);
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($s) use ($search) {
                    $s->where('collector_name', 'like', '%'.$search.'%')
                        ->orWhere('warung_name', 'like', '%'.$search.'%')
                        ->orWhereHas('items', fn($i) => $i->where('customer_name', 'like', '%'.$search.'%'));
                });
            })
            ->orderByDesc('deposit_date')->orderByDesc('deposit_time')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('setoran.admin', compact(
            'deposits', 'pendingCount', 'pendingTotal', 'receivedTotal', 'status', 'search', 'periode'
        ));
    }

    public function validateDeposit(Request $request, $id)
    {
        $this->guardAdmin();
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'validation_note' => 'nullable|required_if:decision,reject|string|max:500',
        ]);
        $initial = Deposit::findOrFail($id);

        DB::transaction(function () use ($initial, $data) {
            Collector::lockForUpdate()->findOrFail($initial->collector_id);
            $deposit = Deposit::lockForUpdate()->findOrFail($initial->id);
            if ($deposit->status !== Deposit::PENDING) {
                throw ValidationException::withMessages(['decision' => 'Setoran sudah selesai diproses.']);
            }

            $items = $deposit->items()->orderBy('id')->lockForUpdate()->get();
            if ($items->isEmpty() || $items->contains(fn($i) => !$i->active)) {
                throw ValidationException::withMessages(['decision' => 'Rincian setoran tidak konsisten. Hubungi pengelola sistem.']);
            }

            if ($data['decision'] === 'approve') {
                $expected = $items->sum(fn($i) => $this->cents($i->amount));
                if ($expected !== $this->cents($deposit->amount)) {
                    throw ValidationException::withMessages(['decision' => 'Nominal setoran tidak konsisten.']);
                }
                $validCount = Submission::whereIn('id', $items->pluck('submission_id'))
                    ->where('collector_id', $deposit->collector_id)
                    ->where('status', Submission::APPROVED)
                    ->whereHas('pembayaran', fn($q) => $q->where('status_payment', 'Lunas'))->count();
                if ($validCount !== $items->count()) {
                    throw ValidationException::withMessages(['decision' => 'Ada transaksi yang tidak lagi memenuhi syarat. Tolak dan periksa kembali.']);
                }
            } else {
                // Bebaskan transaksi untuk diajukan ulang; baris riwayat tidak dihapus.
                $deposit->items()->update(['active' => null]);
            }

            $deposit->update([
                'status' => $data['decision'] === 'approve' ? Deposit::APPROVED : Deposit::REJECTED,
                'validated_by' => auth()->id(),
                'validated_at' => now(),
                'validation_note' => $data['validation_note'] ?? null,
            ]);
        }, 3);

        return back()->with('success', 'Status setoran berhasil diperbarui.');
    }
}
