<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

final class RestoreTicket
{
    public function issue(Request $request, string $file): string
    {
        return Crypt::encryptString(json_encode([
            'purpose'=>'khalifa-restore-v1',
            'actor'=>(int)$request->user()->id,
            'session'=>$request->session()->getId(),
            'file'=>hash('sha256',$file),
            'expires'=>time()+300,
        ], JSON_THROW_ON_ERROR));
    }

    public function decode(mixed $ticket): array
    {
        if (!is_string($ticket) || strlen($ticket)>4096) throw new RuntimeException('Preview diperlukan.');
        $value = json_decode(Crypt::decryptString($ticket), true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($value) || ($value['purpose']??null)!=='khalifa-restore-v1'
            || !is_int($value['expires']??null) || $value['expires']<time() || $value['expires']>time()+300
            || !is_int($value['actor']??null) || !is_string($value['session']??null)
            || !is_string($value['file']??null)) throw new RuntimeException('Preview kedaluwarsa.');
        return $value;
    }

    public function verify(Request $request, string $file): void
    {
        $value = $this->decode($request->input('restore_ticket'));
        if ($value['actor']!==(int)$request->user()->id
            || !hash_equals($value['session'],$request->session()->getId())
            || !hash_equals($value['file'],hash('sha256',$file))) throw new RuntimeException('Preview tidak sesuai.');
    }
}
