<?php

namespace App\Services;

use App\Models\WhatsappLog;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    /** 08123456789 / +62 812-3456-789 -> 628123456789 */
    public static function normalize(?string $phone): ?string
    {
        $n = preg_replace('/\D+/', '', (string) $phone);

        if ($n === '') return null;
        if (str_starts_with($n, '0')) $n = '62' . substr($n, 1);
        if (str_starts_with($n, '8')) $n = '62' . $n;

        return (strlen($n) >= 10 && str_starts_with($n, '62')) ? $n : null;
    }

    /**
     * true  = terkirim
     * false = nomor tidak valid (tidak perlu dicoba ulang)
     * throw = gagal dari provider (job akan mencoba ulang)
     */
    public function send(?string $phone, string $message, string $type = 'manual'): bool
    {
        $to = self::normalize($phone);

        if (! $to) {
            WhatsappLog::create([
                'type' => $type, 'target' => (string) $phone, 'message' => $message,
                'status' => 'failed', 'response' => 'Nomor tidak valid',
            ]);
            return false;
        }

        $log = WhatsappLog::create(['type' => $type, 'target' => $to, 'message' => $message]);

        try {
            $res = Http::withHeaders(['Authorization' => config('whatsapp.token')])
                ->asForm()
                ->timeout(20)
                ->post(config('whatsapp.url'), [
                    'target'      => $to,
                    'message'     => $message,
                    'countryCode' => '62',
                    'typing'      => 'true', // meniru orang mengetik, lebih natural
                ]);

            $ok  = $res->successful() && $res->json('status') === true;
            $raw = $res->body();
        } catch (\Throwable $e) {
            $ok  = false;
            $raw = $e->getMessage();
        }

        $log->update(['status' => $ok ? 'sent' : 'failed', 'response' => $raw]);

        if (! $ok) {
            throw new \RuntimeException("Gagal kirim WA ke {$to}: {$raw}");
        }

        return true;
    }
}