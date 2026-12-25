<?php

namespace App\Http\Controllers;

use App\Models\GenieAcsDeviceLink;
use App\Models\Pelanggan;
use App\Models\Setting;
use App\Services\GenieAcsClient;
use Illuminate\Http\Request;

class CustomerPortalDeviceController extends Controller
{
    public function show(Request $request, GenieAcsClient $acs)
    {
        $customer = $request->attributes->get('portalCustomer');
        abort_unless($customer instanceof Pelanggan, 403);
        // No customer/device identifier is accepted from the browser.
        $link = GenieAcsDeviceLink::where('customer_id', $customer->id)->first();
        $result = $link ? $acs->device($link->device_id) : null;
        $company = Setting::where('key', 'company_name')->value('value') ?? 'Khalifa Network';
        $recentMinutes = $acs->recentMinutes();
        return view('customer-portal.device', compact('customer', 'company', 'link', 'result', 'recentMinutes'));
    }
}
