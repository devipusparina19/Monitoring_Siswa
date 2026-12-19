<?php

namespace App\Services;

use App\Models\Development;
use App\Models\Guru;
use App\Models\Student;
use App\Models\WaReminder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TeacherReminderService
{
    /** Toleransi keterlambatan kirim otomatis (menit), kalau scheduler sempat mati. */
    private const GRACE_MINUTES = 60;

    /**
     * Dipanggil scheduler tiap menit.
     *
     * @return array{processed:int, lines:string[]}
     */
    public function sendDue(): array
    {
        $now   = now();
        $today = $now->toDateString();
        $lines = [];
        $count = 0;

        $lines[] = 'Waktu sekarang: ' . $now->format('Y-m-d H:i:s') . ' (' . config('app.timezone') . ')';

        $reminders = WaReminder::where('is_active', true)->get();

        foreach ($reminders as $reminder) {
            $nama = "[{$reminder->title}]";

            if (! $reminder->isScheduledToday()) {
                $lines[] = "$nama lewat: bukan hari jadwalnya.";
                continue;
            }

            if ($reminder->sentToday()) {
                $lines[] = "$nama lewat: sudah terkirim hari ini.";
                continue;
            }

            $at = $reminder->scheduledAtToday();

            if ($now->lt($at)) {
                $lines[] = "$nama lewat: belum jam {$at->format('H:i')}.";
                continue;
            }

            if ($now->gt($at->copy()->addMinutes(self::GRACE_MINUTES))) {
                $lines[] = "$nama lewat: jam {$at->format('H:i')} sudah terlalu lama terlewat.";
                continue;
            }

            // Klaim atomik: hanya satu proses yang berhasil, mencegah kirim dobel
            $claimed = WaReminder::whereKey($reminder->id)
                ->where(function ($q) use ($today) {
                    $q->whereNull('last_sent_on')->orWhereDate('last_sent_on', '<', $today);
                })
                ->update(['last_sent_on' => $today]);

            if (! $claimed) {
                $lines[] = "$nama lewat: sudah diklaim proses lain.";
                continue;
            }

            try {
                $hasil = $this->deliver($reminder);
                $count++;
                $lines[] = "$nama DIKIRIM: terkirim {$hasil['sent']}, dilewati {$hasil['skipped']}, gagal {$hasil['failed']}.";
                Log::info("WA reminder otomatis $nama", $hasil);
            } catch (\Throwable $e) {
                $lines[] = "$nama ERROR: " . $e->getMessage();
                Log::error("WA reminder $nama error: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            }
        }

        return ['processed' => $count, 'lines' => $lines];
    }

    /**
     * Dipakai tombol "Kirim sekarang". Menandai terkirim hari ini lalu mengirim.
     *
     * @return array{sent:int, skipped:int, failed:int}
     */
    public function send(WaReminder $reminder): array
    {
        $reminder->forceFill(['last_sent_on' => now()->toDateString()])->save();

        return $this->deliver($reminder);
    }

    /**
     * Proses kirim ke semua guru yang memenuhi syarat.
     *
     * @return array{sent:int, skipped:int, failed:int}
     */
    private function deliver(WaReminder $reminder): array
    {
        @set_time_limit(0);
        ignore_user_abort(true);

        $result = ['sent' => 0, 'skipped' => 0, 'failed' => 0];

        $start = now()->startOfWeek();
        $end   = now()->endOfWeek();

        $gurus = Guru::with('assignments')->get();

        foreach ($gurus as $guru) {
            try {
                $target = $guru->wa_number;

                if (! $target) {
                    $result['skipped']++;
                    Log::warning("WA reminder: nomor guru #{$guru->id} ({$guru->nama}) kosong/tidak valid.");
                    continue;
                }

                $belum = $this->siswaBelumDinilai($guru, $start, $end);

                if ($reminder->only_unfilled && $belum->isEmpty()) {
                    $result['skipped']++;
                    continue;
                }

                $message = $this->render($reminder->message, $guru, $belum);

                if ($this->kirim($target, $message)) {
                    $result['sent']++;
                } else {
                    $result['failed']++;
                }

                sleep(2); // jeda antar pesan supaya nomor sekolah tidak mudah diblokir
            } catch (\Throwable $e) {
                $result['failed']++;
                Log::error("WA reminder guru #{$guru->id} ({$guru->nama}) error: " . $e->getMessage());
            }
        }

        return $result;
    }

    /**
     * Siswa di kelas yang diampu guru ini, yang belum dinilai minggu ini.
     * Kolom: assignments.classroom_id, developments.teacher_id, students.classroom_id
     */
    private function siswaBelumDinilai(Guru $guru, $start, $end)
    {
        $classroomIds = $guru->assignments->pluck('classroom_id')->filter()->unique();

        if ($classroomIds->isEmpty()) {
            return collect();
        }

        $sudah = Development::where('teacher_id', $guru->id)
            ->whereBetween('monitoring_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('student_id');

        return Student::whereIn('classroom_id', $classroomIds)
            ->whereNotIn('id', $sudah)
            ->get()
            ->sortBy(fn ($s) => $s->nama ?? $s->name ?? '')
            ->values();
    }

    private function render(string $template, Guru $guru, $belum): string
    {
        $daftar = $belum->isEmpty()
            ? '- (semua siswa sudah dinilai) ✅'
            : $belum->values()
                ->map(fn ($s, $i) => ($i + 1) . '. ' . ($s->nama ?? $s->name ?? '-'))
                ->implode("\n");

        return strtr($template, [
            '{nama}'    => $guru->nama,
            '{tanggal}' => now()->locale('id')->translatedFormat('l, d F Y'),
            '{jumlah}'  => $belum->count(),
            '{daftar}'  => $daftar,
            '{link}'    => route('dashboard'), // ganti ke route form penilaian kalau ada
        ]);
    }

    private function kirim(string $target, string $message): bool
    {
        $token = config('services.fonnte.token');

        if (! $token) {
            Log::error('FONNTE_TOKEN belum diisi di .env');
            return false;
        }

        try {
            $res = Http::timeout(20)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post(config('services.fonnte.url'), [
                    'target'      => $target,
                    'message'     => $message,
                    'countryCode' => '62',
                ]);

            $ok = $res->successful() && $res->json('status') === true;

            if (! $ok) {
                Log::warning('Fonnte gagal', ['target' => $target, 'body' => $res->body()]);
            }

            return $ok;
        } catch (\Throwable $e) {
            Log::error('Fonnte error: ' . $e->getMessage());
            return false;
        }
    }
}