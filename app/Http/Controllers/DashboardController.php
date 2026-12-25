<?php

namespace App\Http\Controllers;

use App\Models\CollectorDeposit;
use App\Models\CollectorPaymentSubmission;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $now = Carbon::now('Asia/Jakarta');
        $period = $now->copy()->startOfMonth();
        $end = $period->copy()->addMonth();
        $paid = fn ($q) => $q->where('status_payment', 'Lunas')
            ->where('payment_date', '>=', $period->toDateString())
            ->where('payment_date', '<', $end->toDateString());
        $totalPelanggan = Pelanggan::count();
        $paidCount = Pelanggan::whereHas('pembayaran', $paid)->count();
        $unpaidCount = $totalPelanggan - $paidCount;
        $payments = $paid(Pembayaran::query());
        $totalPemasukan = (clone $payments)->sum('amount_paid');
        $recentPayments = (clone $payments)->with('pelanggan')
            ->orderByDesc('payment_date')->orderByDesc('payment_time')->orderByDesc('id')->limit(5)->get();

        $yearInput = $request->query('chart_year');
        $year = is_string($yearInput) && ctype_digit($yearInput) && (int)$yearInput >= 2000 && (int)$yearInput <= $now->year ? (int)$yearInput : $now->year;
        $yearStart = Carbon::create($year, 1, 1, 0, 0, 0, 'Asia/Jakarta');
        $monthly = Pembayaran::where('status_payment', 'Lunas')
            ->where('payment_date', '>=', $yearStart->toDateString())
            ->where('payment_date', '<', $yearStart->copy()->addYear()->toDateString())
            ->selectRaw('MONTH(payment_date) AS month_no, SUM(amount_paid) AS revenue')
            ->groupByRaw('MONTH(payment_date)')->pluck('revenue', 'month_no');
        $chartValues = [];
        for ($i = 1; $i <= 12; $i++) {
            $chartValues[] = $year === $now->year && $i > $now->month ? null : (float) ($monthly[$i] ?? 0);
        }
        $chartTotal = array_sum($chartValues);
        $pendingCount = \App\Support\PagePerformance::paymentQueue();
        $depositCount = \App\Support\PagePerformance::depositQueue();
        return view('dashboard', compact('now','totalPelanggan','paidCount','unpaidCount','totalPemasukan','recentPayments','chartValues','chartTotal','year','pendingCount','depositCount'));
    }
}
