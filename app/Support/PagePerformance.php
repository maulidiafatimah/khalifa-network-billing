<?php

namespace App\Support;

use App\Models\CollectorDeposit;
use App\Models\CollectorPaymentSubmission;
use App\Models\Setting;
use Carbon\Carbon;

/**
 * Only reuse data within the current HTTP request.
 * No persistent cache and no cached authorization or payment status.
 */
final class PagePerformance
{
    private static function once(string $key, callable $lookup)
    {
        $attributes = request()->attributes;
        $key = 'kn.performance.' . $key;

        if (!$attributes->has($key)) {
            $attributes->set($key, $lookup());
        }

        return $attributes->get($key);
    }

    public static function setting(string $key)
    {
        $values = self::once('settings', fn () => Setting::query()
            ->whereIn('key', ['company_name', 'loading_message', 'due_date'])
            ->pluck('value', 'key'));

        return $values->get($key);
    }

    public static function paymentQueue(): int
    {
        return self::once('paymentQueue', fn () => CollectorPaymentSubmission::where(
            'status', CollectorPaymentSubmission::PENDING
        )->count());
    }

    public static function depositQueue(): int
    {
        return self::once('depositQueue', fn () => CollectorDeposit::where(
            'status', CollectorDeposit::PENDING
        )->count());
    }

    /** Half-open date range: includes whole last day, works with indexed date columns. */
    public static function period($query, string $column, int $year, ?int $month = null)
    {
        // MySQL DATE supports only four-digit years. Preserve legacy date filters at boundaries.
        if ($year < 1000 || $year >= 9999) {
            $query->whereYear($column, $year);
            return $month === null ? $query : $query->whereMonth($column, $month);
        }

        $start = Carbon::create($year, $month ?? 1, 1, 0, 0, 0, 'Asia/Jakarta');
        $end = $month === null ? $start->copy()->addYear() : $start->copy()->addMonth();

        return $query->where($column, '>=', $start->toDateString())
            ->where($column, '<', $end->toDateString());
    }

    public static function text($value, int $limit = 120): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $limit) : '';
    }
}
