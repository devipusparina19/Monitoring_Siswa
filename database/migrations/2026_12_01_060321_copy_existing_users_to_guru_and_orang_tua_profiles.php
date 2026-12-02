
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')
            ->whereIn('role', ['guru', 'orang_tua'])
            ->get();

        foreach ($users as $user) {
            $now = now();

            if ($user->role === 'guru') {
                DB::table('gurus')->updateOrInsert(
                    ['user_id' => $user->id],
                    [
                        // ID dibuat sama dengan ID user lama
                        // agar relasi lama bisa dipertahankan
                        'id' => $user->id,
                        'nama' => $user->name,
                        'nip' => null,
                        'nomor_kontak' => $user->whatsapp,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            if ($user->role === 'orang_tua') {
                DB::table('orang_tuas')->updateOrInsert(
                    ['user_id' => $user->id],
                    [
                        'id' => $user->id,
                        'nama' => $user->name,
                        'nomor_kontak' => $user->whatsapp,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        DB::table('gurus')->delete();
        DB::table('orang_tuas')->delete();
    }
};