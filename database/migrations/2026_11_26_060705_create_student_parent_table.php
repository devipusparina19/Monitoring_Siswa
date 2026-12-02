<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_parent', function (Blueprint $table) {
            $table->id();

            // Relasi ke data siswa
            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();

            // Relasi ke profil orang tua
            $table->foreignId('parent_id')
                ->constrained('orang_tuas')
                ->cascadeOnDelete();

            $table->timestamps();

            // Mencegah orang tua yang sama terhubung dua kali ke siswa
            $table->unique(['student_id', 'parent_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_parent');
    }
};