<?php

namespace App\Http\Controllers;

use App\Models\CollectorPaymentSubmission as Submission;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Services\CustomerPortalAccess;
use App\Services\CustomerPortalOtp;
use App\Services\WhatsAppReminderService;
use Illuminate\Http\Request;

class CustomerPortalController extends Controller
{
    public function __construct(private CustomerPortalAccess $access, private CustomerPortalOtp $otp,
        private WhatsAppReminderService $reminders) {}

    private function brand(): string
    {
        return (string) (Setting::where('key', 'company_name')->value('value') ?? 'Khalifa Network');
    }

    private function signedIn(Request $request): bool
    {
        return (bool) $this->access->sessionCustomer($request->session()->get('customer_portal.identity'));
    }

    public function login(Request $request)
    {
        if ($this->signedIn($request)) return redirect()->route('customer-portal.home');
        return view('customer-portal.login', ['company' => $this->brand()]);
    }

    public function requestOtp(Request $request)
    {
        if ($this->signedIn($request)) return redirect()->route('customer-portal.home');
        $data = $request->validate(['phone'=>['required','string','max:32']]);
        $phone = $this->access->phone($data['phone']);
        if (!$phone) return back()->withErrors(['phone'=>'Masukkan nomor WhatsApp Indonesia yang valid.'])->withInput();
        $request->session()->forget('customer_portal.identity');
        if (!$this->otp->requestAllowed($phone, (string) $request->ip())) {
            return back()->withErrors(['phone'=>'Terlalu banyak permintaan. Tunggu sebelum mencoba kembali.'])->withInput();
        }
        if (random_int(1, 40) === 1) $this->otp->cleanup();
        $challenge = $this->otp->issue($phone);
        $request->session()->put('customer_portal.challenge', [
            'id'=>$challenge, 'phone'=>$phone, 'requested_at'=>time(),
        ]);
        return redirect()->route('customer-portal.verify');
    }

    public function verifyPage(Request $request)
    {
        if ($this->signedIn($request)) return redirect()->route('customer-portal.home');
        $challenge = $request->session()->get('customer_portal.challenge');
        if (!$challenge || time() - $challenge['requested_at'] >= 300) {
            return redirect()->route('customer-portal.login')->with('notice','Minta kode login baru.');
        }
        $phone = $challenge['phone'];
        return view('customer-portal.verify', [
            'company'=>$this->brand(), 'phone'=>$phone,
            'maskedPhone'=>'+62 •••• ••• '.substr($phone,-4),
            'resendAfter'=>max(0, 60 - (time()-$challenge['requested_at'])),
        ]);
    }

    public function verifyOtp(Request $request)
    {
        if ($this->signedIn($request)) return redirect()->route('customer-portal.home');
        $code = $request->input('code');
        if (!is_string($code) || !preg_match('/^[0-9]{6}$/D', $code)) {
            return redirect()->route('customer-portal.verify')->withErrors(['code'=>'Masukkan 6 digit kode login.']);
        }
        $challenge = $request->session()->get('customer_portal.challenge');
        if (!$challenge || time()-$challenge['requested_at']>=300) {
            return redirect()->route('customer-portal.login')->with('notice','Kode sudah kedaluwarsa. Minta kode baru.');
        }
        if (!$this->otp->verifyAllowed((string) $request->ip())) return back()->withErrors(['code'=>'Terlalu banyak percobaan. Coba lagi nanti.']);
        $customer = $this->otp->verify($challenge['id'], $challenge['phone'], $code);
        // Never keep OTP in Laravel's flashed old input/session.
        if (!$customer) return redirect()->route('customer-portal.verify')->withErrors(['code'=>'Kode salah, kedaluwarsa, atau tidak lagi berlaku.']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('customer_portal.identity', [
            'id'=>$customer->id, 'phone'=>$challenge['phone'], 'last'=>time(), 'until'=>time()+43200,
        ]);
        return redirect()->route('customer-portal.home');
    }

    public function home(Request $request)
    {
        $customer = $request->attributes->get('portalCustomer')->load('paket');
        $today = $this->reminders->now();
        $due = $this->reminders->dueDate($customer, $today);
        $paid = Pembayaran::where('customer_id', $customer->id)->where('status_payment','Lunas')
            ->whereYear('payment_date',$today->year)->whereMonth('payment_date',$today->month)
            ->orderByDesc('payment_date')->orderByDesc('id')->first();
        $submission = $paid ? null : Submission::open()->period($today->month,$today->year)
            ->where('customer_id',$customer->id)->orderByDesc('id')->first();
        $recent = Pembayaran::where('customer_id',$customer->id)->where('status_payment','Lunas')
            ->orderByDesc('payment_date')->orderByDesc('id')->limit(3)->get();
        $period = $today->copy()->locale('id')->translatedFormat('F Y');
        $company = $this->brand();
        return view('customer-portal.home', compact('customer','today','due','paid','submission','recent','period','company'));
    }

    public function history(Request $request)
    {
        $customer = $request->attributes->get('portalCustomer');
        $payments = Pembayaran::where('customer_id',$customer->id)->where('status_payment','Lunas')
            ->orderByDesc('payment_date')->orderByDesc('id')->paginate(15);
        return view('customer-portal.history', ['customer'=>$customer,'payments'=>$payments,'company'=>$this->brand()]);
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('customer-portal.login');
    }
}
