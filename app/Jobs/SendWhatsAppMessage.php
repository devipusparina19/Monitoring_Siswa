<?php

namespace App\Jobs;

use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(
        public ?string $phone,
        public string $message,
        public string $type = 'manual',
    ) {}

    public function handle(WhatsAppService $wa): void
    {
        if (empty($this->phone)) {
            return;
        }

        $wa->send(
            $this->phone,
            $this->message,
            $this->type
        );
    }
}