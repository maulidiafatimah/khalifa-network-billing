<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Support\PagePerformance;
use Illuminate\Http\Request;

class InvoiceArchiveQuery
{
    public function filters(Request $request): array
    {
        $now = now('Asia/Jakarta');
        $yearText = $request->query('year', (string)$now->year);
        $monthText = $request->query('month', (string)$now->month);
        $year = in_array($yearText, ['all', '', null], true) ? null :
            (is_string($yearText) && preg_match('/^[0-9]{4}$/D', $yearText) && (int)$yearText >= 1000 && (int)$yearText <= 9998 ? (int)$yearText : $now->year);
        $month = in_array($monthText, ['all', '', null], true) ? null :
            (is_string($monthText) && preg_match('/^(0?[1-9]|1[0-2])$/D', $monthText) ? (int)$monthText : $now->month);
        return [PagePerformance::text($request->query('search')), $year, $month];
    }

    public function query(string $search, ?int $year, ?int $month)
    {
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
        if ($year !== null) PagePerformance::period($query, 'payment_date', $year, $month);
        elseif ($month !== null) $query->whereMonth('payment_date', $month);
        return $query;
    }
}
