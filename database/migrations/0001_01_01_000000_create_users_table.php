<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menambah kolom "name" hanya jika belum ada (bawaan Laravel biasanya sudah ada).
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('name', 100)->nullable()->after('id');
            });
        }
    }

    public function down(): void
    {
        // Sengaja dikosongkan agar kolom bawaan tidak ikut terhapus.
    }
};