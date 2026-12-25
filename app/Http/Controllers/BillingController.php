<?php

namespace App\Http\Controllers;

use App\Models\CollectorPaymentSubmission as Submission;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $start = $today->copy()->startOfMonth()->toDateString();
        $end = $today->copy()->startOfMonth()->addMonth()->toDateString();
        $period = fn ($q) => $q->where('payment_date', '>=', $start)->where('payment_date', '<', $end);
        $paid = fn ($q) => $period($q)->where('status_payment', 'Lunas');
        $open = \App\Support\PagePerformance::period(Submission::open(), 'payment_date', $today->year, $today->month);
        $openIds = (clone $open)->select('customer_id');
        $all = Pelanggan::query();
        $outstanding = (clone $all)->whereDoesntHave('pembayaran', $paid);
        $paidCount = (clone $all)->whereHas('pembayaran', $paid)->count();
        $outstandingCount = (clone $outstanding)->count();
        $pendingCount = (clone $outstanding)->whereIn('customers.id', clone $openIds)->count();
        $unpaidCount = $outstandingCount - $pendingCount;
        $monthlyIncome = $paid(Pembayaran::query())->sum('amount_paid');
        $dailyIncome = Pembayaran::where('status_payment','Lunas')->where('payment_date', '>=', $today->toDateString())->where('payment_date','<',$today->copy()->addDay()->toDateString())->sum('amount_paid');
        // Estimated monthly fees for all customers without a settled payment,
        // including pending collector applications. Never count them as revenue.
        $remaining = (clone $outstanding)->leftJoin('packages','customers.package_id','=','packages.id')->sum('packages.price');
        $search = $request->query('search', '');
        $search = is_string($search) ? mb_substr(trim($search),0,120) : '';
        $status = $request->query('status', 'outstanding');
        if (!in_array($status, ['all','outstanding','unpaid','pending','paid'], true)) $status='outstanding';
        $query = Pelanggan::query()->with(['paket','pembayaran'=>fn ($q) => $period($q)->orderByDesc('payment_date')->orderByDesc('payment_time')->orderByDesc('id')]);
        if ($status==='paid') $query->whereHas('pembayaran',$paid);
        elseif ($status!=='all') {
            $query->whereDoesntHave('pembayaran',$paid);
            if ($status==='pending') $query->whereIn('customers.id', clone $openIds);
            if ($status==='unpaid') $query->whereNotIn('customers.id', clone $openIds);
        }
        if ($search!=='') $query->where(function($q) use($search){
            $q->where('customer_name','like','%'.$search.'%')->orWhere('phone','like','%'.$search.'%');
            if(ctype_digit(ltrim($search,'#'))) {
                $number=(int) ltrim($search,'#');
                $q->orWhere('customers.id',$number);
                if($number>88290) $q->orWhere('customers.id',$number-88290);
            }
        });
        $customers = $query->orderBy('customer_name')->orderBy('customers.id')->paginate(15)->withQueryString();
        $submissions = (clone $open)->whereIn('customer_id',$customers->pluck('id'))->orderByDesc('id')->get()->unique('customer_id')->keyBy('customer_id');
        $globalDue = Setting::where('key','due_date')->value('value');
        return view('billing.index', compact('today','customers','submissions','globalDue','dailyIncome','monthlyIncome','remaining','paidCount','unpaidCount','outstandingCount','pendingCount','search','status'));
    }
}
