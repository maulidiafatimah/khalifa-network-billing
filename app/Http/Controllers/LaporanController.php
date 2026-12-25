<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pembayaran;
use App\Models\Setting;
use Carbon\Carbon;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(
            in_array($request->user()->role, ['admin', 'manager']),
            403
        );

        $filters = $request->validate([
            'period' => 'nullable|in:monthly,yearly',
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|between:2000,2100',
        ]);

        $period = $filters['period'] ?? 'monthly';
        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);

        $monthNames = [
            'Januari', 'Februari', 'Maret', 'April',
            'Mei', 'Juni', 'Juli', 'Agustus',
            'September', 'Oktober', 'November', 'Desember'
        ];

        $baseQuery = \App\Support\PagePerformance::period(
            Pembayaran::query(), 'payment_date', $year, $period === 'monthly' ? $month : null
        );

        // Screen uses one page. The explicit print version loads the entire period.
        $printMode = $request->query('print') === '1';
        $orderedPayments = (clone $baseQuery)->with('pelanggan.paket')
            ->orderByDesc('payment_date')->orderByDesc('payment_time')->orderByDesc('id');
        $payments = $printMode ? $orderedPayments->get()
            : $orderedPayments->paginate(30)->appends(['period'=>$period, 'month'=>$month, 'year'=>$year]);

        $paidQuery = (clone $baseQuery)->where('status_payment', 'Lunas');

        // Same Lunas/method definitions, aggregate via one query instead of six.
        $summary = (clone $paidQuery)->selectRaw("
            COUNT(*) AS paid_count,
            COALESCE(SUM(amount_paid), 0) AS total_income,
            COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN amount_paid ELSE 0 END), 0) AS cash_income,
            COALESCE(SUM(CASE WHEN payment_method = 'transfer' THEN amount_paid ELSE 0 END), 0) AS transfer_income,
            COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN 1 ELSE 0 END), 0) AS cash_count,
            COALESCE(SUM(CASE WHEN payment_method = 'transfer' THEN 1 ELSE 0 END), 0) AS transfer_count
        ")->first();
        $totalTransactions = $printMode ? $payments->count() : $payments->total();
        $totalPaid = (int) $summary->paid_count;
        $totalOther = $totalTransactions - $totalPaid;
        $totalIncome = $summary->total_income;
        $cashIncome = $summary->cash_income;
        $transferIncome = $summary->transfer_income;
        $cashTransactions = (int) $summary->cash_count;
        $transferTransactions = (int) $summary->transfer_count;

        // Grafik bulanan / tahunan
        $chartLabels = [];
        $chartData = [];

        if ($period === 'monthly') {

            $dailyTotals = (clone $paidQuery)
                ->selectRaw(
                    'DAY(payment_date) as periode, SUM(amount_paid) as total'
                )
                ->groupByRaw('DAY(payment_date)')
                ->pluck('total', 'periode');

            $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

            for ($day = 1; $day <= $daysInMonth; $day++) {
                $chartLabels[] = str_pad($day, 2, '0', STR_PAD_LEFT);
                $chartData[] = (float) ($dailyTotals[$day] ?? 0);
            }

            $chartTitle = 'Pendapatan Harian';
            $periodName = 'Laporan Bulanan';
            $periodDescription = $monthNames[$month - 1] . ' ' . $year;

            $reportCode = 'KN-LAP-BUL-' . $year . str_pad($month, 2, '0', STR_PAD_LEFT);

        } else {

            $monthlyTotals = (clone $paidQuery)
                ->selectRaw(
                    'MONTH(payment_date) as periode, SUM(amount_paid) as total'
                )
                ->groupByRaw('MONTH(payment_date)')
                ->pluck('total', 'periode');

            foreach ($monthNames as $index => $name) {
                $chartLabels[] = substr($name, 0, 3);
                $chartData[] = (float) ($monthlyTotals[$index + 1] ?? 0);
            }

            $chartTitle = 'Pendapatan Bulanan';
            $periodName = 'Laporan Tahunan';
            $periodDescription = 'Tahun ' . $year;

            $reportCode = 'KN-LAP-TAH-' . $year;
        }

        // Daftar tahun yang mempunyai transaksi
        $years = Pembayaran::query()
            ->selectRaw('YEAR(payment_date) as tahun')
            ->whereNotNull('payment_date')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($value) => (int) $value)
            ->push($year)
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        // Identitas perusahaan
        $companyName = Setting::where('key', 'company_name')
            ->value('value') ?: 'Khalifa Network Solution';

        $generatedAt = now();

        return view('pelaporan.index', compact(
            'period',
            'month',
            'year',
            'years',
            'monthNames',
            'payments',
            'totalTransactions',
            'totalPaid',
            'totalOther',
            'totalIncome',
            'cashIncome',
            'transferIncome',
            'cashTransactions',
            'transferTransactions',
            'chartLabels',
            'chartData',
            'chartTitle',
            'periodName',
            'periodDescription',
            'reportCode',
            'companyName',
            'generatedAt',
            'printMode'
        ));
    }
}