<?php

namespace App\Http\Controllers;

use App\Models\{Pelanggan, Pembayaran, Collector, User};
use App\Services\InvoiceArchiveQuery;
use App\Support\PagePerformance;
use Illuminate\Http\Request;

class StatisticDetailController extends Controller
{
    public function show(Request $request, string $scope, string $kind, InvoiceArchiveQuery $archive)
    {
        $role = $request->user()->role;
        abort_unless(in_array($role, ['admin','manager'], true), 403);
        if (in_array($scope, ['collectors','users'], true)) abort_unless($role === 'admin', 403);
        $needle = PagePerformance::text($request->query('q'));
        $like = '%'.$needle.'%';
        $money = fn($v) => 'Rp '.number_format($v,0,',','.');
        $customerRow = fn($c) => [$c->customer_name, $c->paket?->package_name ?? '—', $c->servicePoint?->name ?? '—'];
        $paymentRow = fn($p) => ['INV-'.str_pad((string)$p->id,5,'0',STR_PAD_LEFT), $p->pelanggan?->customer_name ?? '—', (string)$p->payment_date, $money($p->amount_paid)];
        if ($scope === 'dashboard' && in_array($kind,['all','paid','unpaid','income'],true)) {
            $start = now('Asia/Jakarta')->startOfMonth();
            $end = $start->copy()->addMonth();
            $paid = fn($q) => $q->where('status_payment','Lunas')->where('payment_date','>=',$start->toDateString())->where('payment_date','<',$end->toDateString());
            if ($kind === 'income') {
                $query = $paid(Pembayaran::query())->with('pelanggan');
                if ($needle !== '') $query->whereHas('pelanggan',fn($c)=>$c->where('customer_name','like',$like));
                $columns = ['Invoice','Pelanggan','Tanggal bayar','Nominal'];
                $row = $paymentRow;
                $query->orderByDesc('payment_date')->orderByDesc('id');
            } else {
                $query = Pelanggan::with(['paket','servicePoint']);
                if ($kind === 'paid') $query->whereHas('pembayaran',$paid);
                if ($kind === 'unpaid') $query->whereDoesntHave('pembayaran',$paid);
                if ($needle !== '') $query->where('customer_name','like',$like);
                $columns = ['Pelanggan','Paket','Titik layanan'];
                $row = $customerRow;
                $query->orderBy('customer_name')->orderBy('id');
            }
        } elseif ($scope === 'collectors' && in_array($kind,['all','assigned','unassigned'],true)) {
            if ($kind === 'all') {
                $query = Collector::with(['user','servicePoint']);
                if ($needle !== '') $query->where(fn($q)=>$q->where('warung_name','like',$like)->orWhereHas('user',fn($u)=>$u->where('name','like',$like)));
                $columns = ['Kolektor','Mitra / Warung','Titik layanan'];
                $row = fn($c)=>[$c->user?->name ?? '—',$c->warung_name,$c->servicePoint?->name ?? '—'];
                $query->orderBy('warung_name')->orderBy('id');
            } else {
                $query = Pelanggan::with(['paket','servicePoint','collectors.user']);
                $kind === 'assigned' ? $query->whereHas('collectors') : $query->whereDoesntHave('collectors');
                if ($needle !== '') $query->where('customer_name','like',$like);
                $columns = ['Pelanggan','Paket','Titik layanan','Kolektor'];
                $row = fn($c)=>array_merge($customerRow($c),[$c->collectors->map(fn($x)=>$x->user?->name ?? $x->warung_name)->implode(', ') ?: '—']);
                $query->orderBy('customer_name')->orderBy('id');
            }
        } elseif ($scope === 'users' && in_array($kind,['admin','manager','kolektor','pelanggan'],true)) {
            $query = User::query()->where('role',$kind);
            if ($needle !== '') $query->where(fn($q)=>$q->where('name','like',$like)->orWhere('username','like',$like));
            $columns = ['Nama','Username','Role'];
            $row = fn($u)=>[$u->name,$u->username,ucfirst($u->role)];
            $query->orderBy('name')->orderBy('id');
        } elseif ($scope === 'invoice' && in_array($kind,['count','amount','periods'],true)) {
            [$search,$year,$month] = $archive->filters($request);
            $query = $archive->query($search,$year,$month);
            if ($kind === 'periods') {
                if ($needle !== '') $query->whereRaw("DATE_FORMAT(payment_date, '%Y-%m') LIKE ?",[$like]);
                $query->selectRaw("DATE_FORMAT(payment_date, '%Y-%m') AS period_key, COUNT(*) AS invoice_count, SUM(amount_paid) AS invoice_total")
                    ->groupByRaw("DATE_FORMAT(payment_date, '%Y-%m')")->orderByDesc('period_key');
                $columns = ['Periode (tahun-bulan)','Invoice','Total'];
                $row = fn($p)=>[$p->period_key,(string)$p->invoice_count,$money($p->invoice_total)];
            } else {
                if ($needle !== '') $query->where(fn($q)=>$q->whereHas('pelanggan',fn($c)=>$c->where('customer_name','like',$like))->orWhereRaw("CONCAT('INV-', LPAD(CAST(payments.id AS CHAR), GREATEST(5, CHAR_LENGTH(CAST(payments.id AS CHAR))), '0')) LIKE ?",[strtoupper($like)]));
                $query->with('pelanggan')->orderByDesc('payment_date')->orderByDesc('id');
                $columns = ['Invoice','Pelanggan','Tanggal bayar','Nominal'];
                $row = $paymentRow;
            }
        } else {
            abort(404);
        }
        $page = $query->paginate(20);
        return response()->json(['columns'=>$columns,'rows'=>$page->getCollection()->map($row)->values(),'page'=>$page->currentPage(),'last'=>$page->lastPage(),'total'=>$page->total()])->header('Cache-Control','private, no-store');
    }
}
