<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_assignment_subject', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_assignment_id')
                ->constrained('teacher_assignments')
                ->cascadeOnDelete();
            $table->foreignId('subject_id')
                ->constrained('subjects')
                ->cascadeOnDelete();

            $table->unique(['teacher_assignment_id', 'subject_id'], 'tas_unique');
        });

        // Pindahkan data lama ke tabel penghubung.
        $baris = [];

        // 1) Guru mapel: mapel lamanya jadi isi tabel penghubung.
        DB::table('teacher_assignments')
            ->where('type', 'subject')
            ->whereNotNull('subject_id')
            ->get(['id', 'subject_id'])
            ->each(function ($row) use (&$baris) {
                $baris[] = [
                    'teacher_assignment_id' => $row->id,
                    'subject_id'            => $row->subject_id,
                ];
            });

        // 2) Wali kelas lama: dulu otomatis semua mapel, jadi diberi semua mapel
        //    supaya akses mereka tidak berubah.
        $semuaMapel = DB::table('subjects')->pluck('id');

        DB::table('teacher_assignments')
            ->where('type', 'homeroom')
            ->pluck('id')
            ->each(function ($id) use (&$baris, $semuaMapel) {
                foreach ($semuaMapel as $mapelId) {
                    $baris[] = [
                        'teacher_assignment_id' => $id,
                        'subject_id'            => $mapelId,
                    ];
                }
            });

        foreach (array_chunk($baris, 500) as $potong) {
            DB::table('teacher_assignment_subject')->insert($potong);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_assignment_subject');
    }
};