<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('developments', function (Blueprint $table) {
            $table->id();

            // Relasi ke siswa
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();

            // Relasi ke profil guru
            $table->foreignId('teacher_id')
                ->nullable()
                ->constrained('gurus')
                ->nullOnDelete();

            // Tanggal pemantauan
            $table->date('monitoring_date');

            // Mata pelajaran
            $table->string('subject');

            // Kemampuan yang dipantau
            $table->text('ability');

            // Perkembangan belajar siswa
            $table->text('development');

            // Catatan tambahan
            $table->text('note')->nullable();

            // Rekomendasi untuk tindak lanjut
            $table->text('suggestion')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('developments');
    }
};