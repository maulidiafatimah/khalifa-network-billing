<?php

namespace Tests\Unit;

use App\Services\InvoiceArchiveQuery;
use Illuminate\Http\Request;
use Tests\TestCase;

class InvoiceArchiveFilterTest extends TestCase
{
    public function test_default_uses_current_jakarta_period(): void
    {
        $now = now('Asia/Jakarta');
        $this->assertSame(['',$now->year,$now->month],(new InvoiceArchiveQuery)->filters(Request::create('/invoice')));
    }

    public function test_explicit_all_and_custom_filters_stay_selected(): void
    {
        $service = new InvoiceArchiveQuery;
        $this->assertSame(['',null,null],$service->filters(Request::create('/invoice?year=all&month=all')));
        $this->assertSame(['Rina',2025,1],$service->filters(Request::create('/invoice?year=2025&month=01&search=Rina')));
        $this->assertSame(['',2025,null],$service->filters(Request::create('/invoice?year=2025&month=all')));
    }
}
