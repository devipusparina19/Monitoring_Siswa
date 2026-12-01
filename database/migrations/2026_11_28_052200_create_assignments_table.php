<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->timestamps();

            // Satu guru tidak boleh tercatat dua kali di kelas yang sama
            $table->unique(['teacher_id', 'classroom_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};