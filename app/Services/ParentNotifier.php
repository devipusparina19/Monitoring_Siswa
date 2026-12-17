<?php

namespace App\Services;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Student;
use Illuminate\Support\Str;

class ParentNotifier
{
    /**
     * Mengirim notifikasi WhatsApp otomatis kepada orang tua siswa.
     *
     * Dipanggil setelah guru menyimpan data monitoring.
     */
    public function notify(
        Student $student,
        string $type,
        string $message
    ): array {
        // Mengambil seluruh orang tua yang terhubung
        // dengan siswa yang sedang dimonitor.
        $parents = $student->parents()
            ->whereNotNull('orang_tuas.nomor_kontak')
            ->where('orang_tuas.nomor_kontak', '!=', '')
            ->get();

        $totalParents = $parents->count();
        $queued = 0;
        $failed = 0;

        foreach ($parents->values() as $i => $parent) {
            try {
                // Mengirim pesan melalui antrean WhatsApp.
                SendWhatsAppMessage::dispatch(
                    $parent->nomor_kontak,
                    $message,
                    $type
                )->delay(
                    now()->addSeconds(
                        $i === 0 ? 0 : random_int(8, 15) * $i
                    )
                );

                $queued++;
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }

        return [
            'total_parents' => $totalParents,
            'queued' => $queued,
            'failed' => $failed,
            'skipped' => $totalParents === 0 ? 1 : 0,
        ];
    }

    /**
     * Mempertahankan fungsi notifikasi perkembangan
     * yang mungkin masih digunakan oleh bagian sistem lain.
     */
    public function progress(
        Student $student,
        string $catatan,
        string $namaGuru
    ): void {
        $parents = $student->parents()
            ->whereNotNull('orang_tuas.nomor_kontak')
            ->where('orang_tuas.nomor_kontak', '!=', '')
            ->get();

        foreach ($parents->values() as $i => $parent) {
            $pesan = "Yth. Bapak/Ibu {$parent->nama},\n\n"
                . "Perkembangan belajar *{$student->name}* "
                . "telah diperbarui oleh {$namaGuru} "
                . "pada " . now()->translatedFormat('d F Y') . ".\n\n"
                . "Catatan guru: " . Str::limit($catatan, 150) . "\n\n"
                . "Rincian lengkap dapat dilihat setelah login "
                . "di sistem monitoring sekolah.\n"
                . "_Pesan otomatis UPTD SDN Kandangan Baru._";

            SendWhatsAppMessage::dispatch(
                $parent->nomor_kontak,
                $pesan,
                'progress'
            )->delay(
                now()->addSeconds(
                    $i === 0 ? 0 : random_int(8, 15) * $i
                )
            );
        }
    }

    /**
     * Membuat keterangan hasil pemrosesan notifikasi.
     */
    public static function describe(array $summary): string
    {
        $total = $summary['total_parents'] ?? 0;
        $queued = $summary['queued'] ?? 0;
        $failed = $summary['failed'] ?? 0;

        if ($total === 0) {
            return 'Tidak ada orang tua dengan nomor WhatsApp terdaftar.';
        }

        if ($queued === 0) {
            return 'Notifikasi WhatsApp belum berhasil dimasukkan ke antrean.';
        }

        if ($failed > 0) {
            return "{$queued} notifikasi masuk antrean, {$failed} gagal diproses.";
        }

        return "{$queued} notifikasi WhatsApp berhasil masuk antrean pengiriman.";
    }
}