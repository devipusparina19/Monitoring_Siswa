<?php

namespace App\Services;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Student;
use Illuminate\Support\Str;

class ParentNotifier
{
    public function progress(Student $student, string $catatan, string $namaGuru): void
    {
        // Sesuaikan nama relasi dengan modelmu (pivot student_parent)
        $parents = $student->parents()->whereNotNull('phone')->get();

        foreach ($parents->values() as $i => $parent) {
            $pesan = "Yth. Bapak/Ibu {$parent->name},\n\n"
                   . "Perkembangan belajar *{$student->name}* telah diperbarui oleh {$namaGuru} "
                   . "pada " . now()->translatedFormat('d F Y') . ".\n\n"
                   . "Catatan guru: " . Str::limit($catatan, 150) . "\n\n"
                   . "Rincian lengkap dapat dilihat setelah login di sistem monitoring sekolah.\n"
                   . "_Pesan otomatis UPTD SDN Kandangan Baru._";

            // Jeda acak antar pesan supaya tidak terlihat seperti blast
            SendWhatsAppMessage::dispatch($parent->phone, $pesan, 'progress')
                ->delay(now()->addSeconds($i * random_int(8, 15)));
        }
    }
}