<?php

namespace App\Services;

use App\Models\WhatsappLog;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class WhatsAppService
{
    /**
     * Mengubah format nomor Indonesia menjadi 62.
     *
     * Contoh:
     * 08123456789     menjadi 628123456789
     * +62 8123456789  menjadi 628123456789
     */
    public static function normalize(?string $phone): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $phone);

        if ($number === '') {
            return null;
        }

        if (str_starts_with($number, '0')) {
            $number = '62' . substr($number, 1);
        } elseif (str_starts_with($number, '8')) {
            $number = '62' . $number;
        }

        if (
            !str_starts_with($number, '62') ||
            strlen($number) < 10 ||
            strlen($number) > 15
        ) {
            return null;
        }

        return $number;
    }

    /**
     * Mengirim pesan WhatsApp melalui Fonnte API.
     *
     * true  = provider menerima pesan.
     * false = nomor tidak valid.
     * throw = terjadi kegagalan pengiriman.
     */
    public function send(
        ?string $phone,
        string $message,
        string $type = 'manual'
    ): bool {
        $to = self::normalize($phone);

        // Nomor tidak valid tidak perlu dicoba ulang.
        if (!$to) {
            WhatsappLog::create([
                'type' => $type,
                'target' => (string) $phone,
                'message' => $message,
                'status' => 'failed',
                'response' => 'Nomor WhatsApp tidak valid.',
            ]);

            return false;
        }

        $url = config('whatsapp.url');
        $token = config('whatsapp.token');

        // Periksa konfigurasi sebelum menghubungi provider.
        if (empty($url) || empty($token)) {
            throw new RuntimeException(
                'Konfigurasi WhatsApp API belum lengkap. Periksa URL dan token Fonnte.'
            );
        }

        $log = WhatsappLog::create([
            'type' => $type,
            'target' => $to,
            'message' => $message,
            'status' => 'pending',
            'response' => 'Menunggu respons Fonnte.',
        ]);

        try {
            $response = Http::withHeaders([
                    'Authorization' => $token,
                ])
                ->asForm()
                ->connectTimeout(10)
                ->timeout(30)
                ->post($url, [
                    'target' => $to,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            $raw = $response->body();

            $providerStatus = $response->json('status');

            $success = $response->successful()
                && in_array($providerStatus, [true, 1, 'true', '1'], true);

            $log->update([
                'status' => $success ? 'sent' : 'failed',
                'response' => $raw,
            ]);

            if (!$success) {
                throw new RuntimeException(
                    "Fonnte gagal mengirim pesan ke {$to}: {$raw}"
                );
            }

            return true;

        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'response' => mb_substr($e->getMessage(), 0, 5000),
            ]);

            throw $e;
        }
    }
}