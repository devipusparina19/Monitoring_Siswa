<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wali_kelas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tahun_ajaran_id')
                ->constrained('tahun_ajaran')
                ->cascadeOnDelete();

            $table->foreignId('classroom_id')
                ->constrained('classrooms')
                ->cascadeOnDelete();

            $table->foreignId('guru_id')
                ->constrained('gurus')
                ->restrictOnDelete();

            $table->timestamps();

            // Satu kelas hanya punya satu wali per tahun ajaran.
            $table->unique(['tahun_ajaran_id', 'classroom_id'], 'wali_kelas_unik_per_kelas');

            // Satu guru hanya menjadi wali di satu kelas per tahun ajaran.
            $table->unique(['tahun_ajaran_id', 'guru_id'], 'wali_kelas_unik_per_guru');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wali_kelas');
    }
};