<?php

namespace App\Http\Controllers;

use App\Models\CollectorPaymentSubmission as Submission;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Services\CustomerPortalInvoiceService;
use App\Services\WhatsAppReminderService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class CustomerPortalPagesController extends Controller
{
    public function __construct(private WhatsAppReminderService $reminders,
        private CustomerPortalInvoiceService $invoices) {}

    private function brand(): string
    {
        return (string) (\App\Support\PagePerformance::setting('company_name') ?? 'Khalifa Network');
    }

    private function customer(Request $request): Pelanggan
    {
        $customer = $request->attributes->get('portalCustomer');
        abort_unless($customer instanceof Pelanggan, 403);
        return $customer;
    }

    private function payments(Pelanggan $customer)
    {
        return Pembayaran::where('customer_id', $customer->id)->where('status_payment', 'Lunas');
    }

    public function home(Request $request)
    {
        $customer = $this->customer($request)->load('paket');
        $today = $this->reminders->now();
        $due = $this->reminders->dueDate($customer, $today);
        $paid = \App\Support\PagePerformance::period($this->payments($customer), 'payment_date', $today->year, $today->month)->orderByDesc('payment_date')->orderByDesc('id')->first();
        $submission = $paid ? null : \App\Support\PagePerformance::period(Submission::open(), 'payment_date', $today->year, $today->month)
            ->where('customer_id', $customer->id)->orderByDesc('id')->first();
        $period = $today->copy()->locale('id')->translatedFormat('F Y');
        $company = $this->brand();
        return view('customer-portal.home', compact('customer', 'today', 'due', 'paid', 'submission', 'period', 'company'));
    }

    public function history(Request $request)
    {
        $customer = $this->customer($request);
        $rawYear = $request->query('year', '');
        $rawMonth = $request->query('month', '');
        $year = is_string($rawYear) && preg_match('/^[1-9][0-9]{3}$/D', $rawYear) ? (int) $rawYear : null;
        $month = is_string($rawMonth) && preg_match('/^(0?[1-9]|1[0-2])$/D', $rawMonth) ? (int) $rawMonth : null;

        // Year options and all counts also use the authenticated customer's scope.
        $years = $this->payments($customer)->selectRaw('YEAR(payment_date) AS payment_year')
            ->distinct()->orderByDesc('payment_year')->pluck('payment_year')->map(fn ($value) => (int) $value)->filter()->values();
        $years = $years->merge([$this->reminders->now()->year])->unique()->sortDesc()->values();
        if ($year !== null && !$years->containsStrict($year)) $year = null;
        $query = $this->payments($customer)
            ->when($year !== null && $year < 9999, fn ($q) => \App\Support\PagePerformance::period($q, 'payment_date', $year, $month))
            ->when($year === 9999, fn ($q) => $q->whereYear('payment_date', $year))
            ->when(($year === null || $year === 9999) && $month !== null, fn ($q) => $q->whereMonth('payment_date', $month));
        $total = (clone $query)->sum('amount_paid');
        $payments = $query->orderByDesc('payment_date')->orderByDesc('id')->paginate(12);
        $payments->appends(array_filter(['year'=>$year, 'month'=>$month], fn ($v) => $v !== null));
        $submissions = Submission::where('customer_id', $customer->id)
            ->where('status', Submission::APPROVED)->whereIn('payment_id', $payments->getCollection()->pluck('id'))
            ->get(['payment_id','warung_name'])->keyBy('payment_id');
        $groups = $payments->getCollection()->groupBy(fn ($payment) => \Carbon\Carbon::parse($payment->payment_date)->format('Y-m'));
        $months = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $company = $this->brand();
        return view('customer-portal.history', compact('customer','company','payments','groups','years','year','month','months','total','submissions'));
    }

    public function account(Request $request)
    {
        $customer = $this->customer($request);
        return view('customer-portal.account', ['customer'=>$customer, 'company'=>$this->brand()]);
    }

    private function invoiceResponse(Request $request, string $payment, bool $download)
    {
        $customer = $this->customer($request);
        // Reject other customer IDs or non-lunas payments as not found before
        // rendering. The service rechecks ownership under a database lock.
        $this->payments($customer)->findOrFail($payment);
        try {
            $file = $this->invoices->build($customer, $payment);
        } catch (ModelNotFoundException $error) {
            throw $error;
        } catch (\Throwable $error) {
            return redirect()->route('customer-portal.history')->with('invoice_error', 'Invoice belum dapat dibuka. Coba kembali atau hubungi Admin.');
        }
        return response($file['bytes'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$file['filename'].'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function invoice(Request $request, string $payment)
    {
        return $this->invoiceResponse($request, $payment, false);
    }

    public function downloadInvoice(Request $request, string $payment)
    {
        return $this->invoiceResponse($request, $payment, true);
    }
}
