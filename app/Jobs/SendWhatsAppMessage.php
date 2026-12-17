<?php

namespace App\Jobs;

use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    /**
     * Jumlah maksimal percobaan pengiriman.
     */
    public int $tries = 3;

    /**
     * Jeda sebelum percobaan ulang.
     */
    public array $backoff = [60, 300];

    /**
     * Batas waktu proses pengiriman.
     */
    public int $timeout = 60;

    public function __construct(
        public ?string $phone,
        public string $message,
        public string $type = 'manual',
    ) {}

    /**
     * Proses pengiriman pesan WhatsApp.
     */
    public function handle(WhatsAppService $wa): void
    {
        if (empty($this->phone)) {
            throw new \RuntimeException(
                'Nomor WhatsApp penerima tidak tersedia.'
            );
        }

        // Pengiriman diteruskan ke WhatsAppService.
        // Jika API mengalami kegagalan, service harus
        // melempar exception agar antrean dapat mencoba ulang.
        $wa->send(
            $this->phone,
            $this->message,
            $this->type
        );
    }

    /**
     * Mencatat kegagalan setelah seluruh percobaan habis.
     */
    public function failed(Throwable $exception): void
    {
        report($exception);
    }
}