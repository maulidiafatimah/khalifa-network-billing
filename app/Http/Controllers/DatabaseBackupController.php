<?php

namespace App\Http\Controllers;

use App\Services\DatabaseBackupService;
use App\Services\RestoreTicket;
use App\Models\User;
use App\Support\SecurityAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash};

class DatabaseBackupController extends Controller
{
    private function check(Request $request): string
    {
        abort_unless($request->user()?->isAdmin(),403);
        $data = $request->validate(['password'=>'required|string|max:255']);
        if (!Hash::check($data['password'],$request->user()->password)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['password'=>'Password Admin tidak sesuai.']);
        }
        return $data['password'];
    }

    public function download(Request $request, DatabaseBackupService $service)
    {
        $this->check($request);
        try {
            $contents = $service->backup();
            SecurityAudit::record('backup.created',['actor_id'=>(int)$request->user()->id,'role'=>'admin']);
            return response($contents,200,[
                'Content-Type'=>'application/octet-stream',
                'Content-Disposition'=>'attachment; filename="khalifa-'.now('Asia/Jakarta')->format('Ymd-His').'.knbackup"',
                'Cache-Control'=>'private, no-store',
                'X-Content-Type-Options'=>'nosniff',
            ]);
        } catch (\Throwable $e) {
            SecurityAudit::record('backup.failed',['actor_id'=>(int)$request->user()->id,'role'=>'admin']);
            return back()->with('error','Backup gagal. Periksa struktur, ukuran database dan layanan MySQL.');
        }
    }

    private function uploaded(Request $request): string
    {
        $request->validate(['backup_file'=>'required|file|max:16384']);
        $contents = file_get_contents($request->file('backup_file')->getRealPath());
        if (!is_string($contents) || $contents==='') throw new \RuntimeException('File tidak dapat dibaca.');
        return $contents;
    }

    public function preview(Request $request, DatabaseBackupService $service, RestoreTicket $tickets)
    {
        $password = $this->check($request);
        abort_unless($service->available(),403);
        try {
            $file = $this->uploaded($request);
            $summary = $service->preview($file,$request->user(),$password);
            return response()->json(['summary'=>$summary,'ticket'=>$tickets->issue($request,$file)])
                ->header('Cache-Control','private, no-store');
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
            return response()->json(['message'=>'Backup tidak cocok, rusak, atau akun Admin di backup berbeda. Gunakan file .knbackup dari sistem, database, dan APP_KEY yang sama.'],422)
                ->header('Cache-Control','private, no-store');
        }
    }

    public function restore(Request $request, DatabaseBackupService $service, RestoreTicket $tickets)
    {
        $password = $this->check($request);
        abort_unless($service->available(),403);
        $request->validate(['backup_file'=>'required|file|max:16384','restore_ticket'=>'required|string|max:4096','confirmation'=>'required|in:RESTORE','agree'=>'accepted']);
        $admin = $request->user();
        try {
            $file = $this->uploaded($request);
            $tickets->verify($request,$file);
            // The exclusive middleware lock was obtained before opening the
            // session. Check identity and password again against the live DB.
            $fresh = User::find($admin->id);
            if (!$fresh?->isAdmin() || !Hash::check($password,$fresh->password)
                || !DB::table(config('session.table','sessions'))->where('id',$request->session()->getId())->exists()) {
                throw new \RuntimeException('Sesi atau akun Admin berubah.');
            }
            $service->restore($file,$fresh,$password);
        } catch (\Throwable $e) {
            SecurityAudit::record('backup.restore_failed',['actor_id'=>(int)$admin->id,'role'=>'admin']);
            return back()->with('error','Restore tidak berhasil. Pastikan file dan preview masih sesuai, gateway WA dapat dijangkau dan tidak sedang mengirim, serta ruang backup cukup. Data transaksi tidak diganti jika transaksi restore gagal.');
        }
        SecurityAudit::record('backup.restored',['actor_id'=>(int)$admin->id,'role'=>'admin']);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success','Restore berhasil. Login kembali. Pengiriman WA otomatis dan izin penerima dinonaktifkan; periksa sebelum mengaktifkannya kembali.');
    }
}
