<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_assignments', function (Blueprint $table) {
            $table->id();

            // Mengarah ke profil guru
            $table->foreignId('teacher_id')
                ->constrained('gurus')
                ->cascadeOnDelete();

            // Mengarah ke kelas
            $table->foreignId('classroom_id')
                ->constrained('classrooms')
                ->cascadeOnDelete();

            // Kosong untuk wali kelas, terisi untuk guru mapel
            $table->foreignId('subject_id')
                ->nullable()
                ->constrained('subjects')
                ->cascadeOnDelete();

            // Jenis penugasan guru
            $table->enum('type', ['homeroom', 'subject']);

            // Menjamin satu kelas hanya memiliki satu wali kelas
            $table->unsignedBigInteger('homeroom_classroom_id')
                ->nullable()
                ->unique();

            $table->timestamps();

            // Mencegah penugasan yang sama tercatat dua kali
            $table->unique(
                ['teacher_id', 'classroom_id', 'subject_id', 'type'],
                'teacher_assignments_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_assignments');
    }
};