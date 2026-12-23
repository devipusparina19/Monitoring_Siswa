<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kenaikan_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('dari_classroom_id');
            $table->unsignedBigInteger('ke_classroom_id');
            $table->string('tahun_ajaran', 9);
            $table->string('status', 10); // naik | tinggal
            $table->unsignedBigInteger('diproses_oleh');
            $table->timestamps();

            // satu siswa hanya diproses sekali per tahun ajaran
            $table->unique(['student_id', 'tahun_ajaran']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kenaikan_kelas');
    }
};