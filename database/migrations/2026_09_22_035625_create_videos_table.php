<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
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

            // Judul video
            $table->string('title');

            // URL video YouTube
            $table->string('youtube_url');

            // Materi pembelajaran
            $table->string('material');

            // Deskripsi video
            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};