<?php

namespace App\Console\Commands;

use App\Models\Guru;
use App\Models\Development;
use App\Models\Notification;
use App\Services\FonnteService;
use Illuminate\Console\Command;
use Carbon\Carbon;

class SendWeeklyReminder extends Command
{
    protected $signature = 'monitoring:reminder';

    protected $description =
        'Mengirim pengingat WhatsApp kepada guru yang belum mengisi monitoring minggu berjalan';

    public function handle(FonnteService $fonnte): int
    {
        $startOfWeek = Carbon::now()->startOfWeek();
        $endOfWeek = Carbon::now()->endOfWeek();

        // Ambil data guru dari tabel gurus.
        $teachers = Guru::whereNotNull('nomor_kontak')
            ->whereHas('user', function ($query) {
                $query->where('role', 'guru')
                    ->where('status_akun', 'aktif');
            })
            ->get();

        foreach ($teachers as $teacher) {

            // teacher_id pada developments mengarah ke ID gurus.
            $hasMonitoring = Development::where(
                    'teacher_id',
                    $teacher->id
                )
                ->whereBetween(
                    'monitoring_date',
                    [
                        $startOfWeek->toDateString(),
                        $endOfWeek->toDateString()
                    ]
                )
                ->exists();

            if ($hasMonitoring) {
                $this->info("Lewat: {$teacher->nama}");
                continue;
            }

            $message =
                "Pengingat Monitoring Belajar\n\n" .
                "Halo {$teacher->nama},\n\n" .
                "Anda belum melakukan pencatatan " .
                "perkembangan belajar siswa pada minggu " .
                "berjalan.\n\n" .
                "Silakan masuk ke sistem untuk " .
                "melakukan monitoring siswa.\n\n" .
                "Terima kasih.";

            $result = $fonnte->send(
                $teacher->nomor_kontak,
                $message
            );

            // user_id tetap menggunakan ID akun users.
            Notification::create([
                'user_id' => $teacher->user_id,
                'student_id' => null,
                'type' => 'teacher_reminder',
                'message' => $message,
                'status' => $result['status']
                    ? 'sent'
                    : 'failed',
                'sent_at' => $result['status']
                    ? now()
                    : null,
            ]);

            $this->info("Reminder dikirim ke {$teacher->nama}");
        }

        return self::SUCCESS;
    }
}