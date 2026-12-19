<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah kolom hanya jika belum ada (aman dijalankan ulang)
        if (! Schema::hasColumn('wa_reminders', 'only_unfilled')) {
            Schema::table('wa_reminders', function (Blueprint $table) {
                // true = hanya kirim ke guru yang masih punya siswa belum dinilai minggu ini
                $table->boolean('only_unfilled')->default(false)->after('send_time');
            });
        }

        if (! Schema::hasColumn('wa_reminders', 'last_sent_on')) {
            Schema::table('wa_reminders', function (Blueprint $table) {
                // tanggal terakhir terkirim, supaya tidak terkirim dua kali dalam sehari
                $table->date('last_sent_on')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['only_unfilled', 'last_sent_on'] as $kolom) {
            if (Schema::hasColumn('wa_reminders', $kolom)) {
                Schema::table('wa_reminders', fn (Blueprint $table) => $table->dropColumn($kolom));
            }
        }
    }
};