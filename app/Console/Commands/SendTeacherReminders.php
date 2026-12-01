<?php

namespace App\Console\Commands;

use App\Jobs\SendWhatsAppMessage;
use App\Models\User;
use App\Models\WaReminder;
use Illuminate\Console\Command;

class SendTeacherReminders extends Command
{
    protected $signature = 'wa:send-reminders';
    protected $description = 'Kirim pengingat WhatsApp terjadwal ke guru';

    public function handle(): int
    {
        $now = now();

        $reminders = WaReminder::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('day_of_week')->orWhere('day_of_week', $now->dayOfWeekIso))
            ->whereTime('send_time', '<=', $now->format('H:i:s'))
            ->where(fn ($q) => $q->whereNull('last_sent_on')->orWhere('last_sent_on', '<', $now->toDateString()))
            ->get();

        if ($reminders->isEmpty()) return self::SUCCESS;

        $teachers = User::where('role', 'guru')->whereNotNull('phone')->get();

        foreach ($reminders as $reminder) {
            foreach ($teachers->values() as $i => $guru) {
                $pesan = "Selamat pagi, Bapak/Ibu {$guru->name}.\n\n{$reminder->message}\n\n"
                       . "_Pengingat otomatis sistem monitoring UPTD SDN Kandangan Baru._";

                SendWhatsAppMessage::dispatch($guru->phone, $pesan, 'reminder')
                    ->delay(now()->addSeconds($i * random_int(8, 15)));
            }

            // Tandai sudah terkirim hari ini agar tidak terkirim dua kali
            $reminder->update(['last_sent_on' => $now->toDateString()]);
        }

        return self::SUCCESS;
    }
}