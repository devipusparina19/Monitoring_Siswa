<?php

namespace App\Console\Commands;

use App\Services\TeacherReminderService;
use Illuminate\Console\Command;

class SendTeacherReminders extends Command
{
    protected $signature = 'wa:send-reminders';

    protected $description = 'Kirim pengingat WhatsApp terjadwal ke guru (penilaian mingguan)';

    public function handle(TeacherReminderService $service): int
    {
        $hasil = $service->sendDue();

        foreach ($hasil['lines'] as $line) {
            $this->line($line);
        }

        $this->info("{$hasil['processed']} pengingat diproses.");

        return self::SUCCESS;
    }
}