<?php

namespace App\Console\Commands;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Guru;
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
            ->where(function ($q) use ($now) {
                $q->whereNull('day_of_week')
                    ->orWhere('day_of_week', $now->dayOfWeekIso);
            })
            ->whereTime('send_time', '<=', $now->format('H:i:s'))
            ->where(function ($q) use ($now) {
                $q->whereNull('last_sent_on')
                    ->orWhere('last_sent_on', '<', $now->toDateString());
            })
            ->get();

        if ($reminders->isEmpty()) {
            return self::SUCCESS;
        }

        // Ambil nomor kontak guru dari tabel gurus.
        $teachers = Guru::whereNotNull('nomor_kontak')
            ->whereHas('user', function ($query) {
                $query->where('role', 'guru')
                    ->where('status_akun', 'aktif');
            })
            ->get();

        foreach ($reminders as $reminder) {
            foreach ($teachers->values() as $i => $guru) {
                $pesan = "Selamat pagi, Bapak/Ibu {$guru->nama}.\n\n"
                    . "{$reminder->message}\n\n"
                    . "_Pengingat otomatis sistem monitoring UPTD SDN Kandangan Baru._";

                SendWhatsAppMessage::dispatch(
                    $guru->nomor_kontak,
                    $pesan,
                    'reminder'
                )->delay(
                    now()->addSeconds($i * random_int(8, 15))
                );
            }

            // Tandai pengingat sudah diproses hari ini.
            $reminder->update([
                'last_sent_on' => $now->toDateString()
            ]);
        }

        return self::SUCCESS;
    }
}