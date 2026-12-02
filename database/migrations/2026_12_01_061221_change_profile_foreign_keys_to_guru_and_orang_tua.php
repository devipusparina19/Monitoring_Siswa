<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Relasi Orang Tua
        |--------------------------------------------------------------------------
        */

        Schema::table('student_parent', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
        });

        Schema::table('student_parent', function (Blueprint $table) {
            $table->foreign('parent_id')
                ->references('id')
                ->on('orang_tuas')
                ->cascadeOnDelete();
        });

        /*
        |--------------------------------------------------------------------------
        | 2. Relasi Guru pada Penugasan
        |--------------------------------------------------------------------------
        */

        Schema::table('teacher_assignments', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::table('teacher_assignments', function (Blueprint $table) {
            $table->foreign('teacher_id')
                ->references('id')
                ->on('gurus')
                ->cascadeOnDelete();
        });

        /*
        |--------------------------------------------------------------------------
        | 3. Relasi Guru pada Perkembangan Belajar
        |--------------------------------------------------------------------------
        */

        Schema::table('developments', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::table('developments', function (Blueprint $table) {
            $table->foreign('teacher_id')
                ->references('id')
                ->on('gurus')
                ->nullOnDelete();
        });

        /*
        |--------------------------------------------------------------------------
        | 4. Relasi Guru pada Video Pembelajaran
        |--------------------------------------------------------------------------
        */

        Schema::table('videos', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->foreign('teacher_id')
                ->references('id')
                ->on('gurus')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Kembalikan Relasi Video ke Users
        |--------------------------------------------------------------------------
        */

        Schema::table('videos', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->foreign('teacher_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        /*
        |--------------------------------------------------------------------------
        | 2. Kembalikan Relasi Perkembangan ke Users
        |--------------------------------------------------------------------------
        */

        Schema::table('developments', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::table('developments', function (Blueprint $table) {
            $table->foreign('teacher_id')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });

        /*
        |--------------------------------------------------------------------------
        | 3. Kembalikan Relasi Penugasan ke Users
        |--------------------------------------------------------------------------
        */

        Schema::table('teacher_assignments', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::table('teacher_assignments', function (Blueprint $table) {
            $table->foreign('teacher_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });

        /*
        |--------------------------------------------------------------------------
        | 4. Kembalikan Relasi Orang Tua ke Users
        |--------------------------------------------------------------------------
        */

        Schema::table('student_parent', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
        });

        Schema::table('student_parent', function (Blueprint $table) {
            $table->foreign('parent_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }
};