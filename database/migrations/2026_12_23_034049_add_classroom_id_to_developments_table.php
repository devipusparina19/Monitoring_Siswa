<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('developments', function (Blueprint $table) {
            $table->unsignedBigInteger('classroom_id')->nullable()->after('student_id')->index();
        });

        // Data lama: isi dengan kelas siswa sekarang
        DB::table('developments')->update([
            'classroom_id' => DB::raw('(select classroom_id from students where students.id = developments.student_id)'),
        ]);

        // Siswa yang sudah terlanjur naik: catatan sebelum naik dikembalikan ke kelas lama
        $riwayat = DB::table('kenaikan_kelas')
            ->where('status', 'naik')
            ->orderByDesc('created_at')
            ->get();

        foreach ($riwayat as $k) {
            DB::table('developments')
                ->where('student_id', $k->student_id)
                ->where('created_at', '<=', $k->created_at)
                ->update(['classroom_id' => $k->dari_classroom_id]);
        }
    }

    public function down(): void
    {
        Schema::table('developments', function (Blueprint $table) {
            $table->dropColumn('classroom_id');
        });
    }
};