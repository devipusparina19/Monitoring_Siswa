<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menyamakan data lama dengan aturan baru:
 * setiap akun berperan guru HARUS punya baris di tabel gurus.
 *
 * - Akun guru tanpa profil   -> profil dibuat (NIP & kontak dikosongkan).
 * - Akun guru yang sudah ada -> users.name disamakan dengan gurus.nama
 *   (nama di Data Guru dianggap paling benar karena diisi manual).
 */
return new class extends Migration
{
    public function up(): void
    {
        $users = DB::table('users')->where('role', 'guru')->get();

        foreach ($users as $u) {
            $guru = DB::table('gurus')->where('user_id', $u->id)->first();

            if ($guru) {
                if (filled($guru->nama) && $guru->nama !== $u->name) {
                    DB::table('users')->where('id', $u->id)->update(['name' => $guru->nama]);
                }

                continue;
            }

            $nama = filled($u->name)
                ? $u->name
                : Str::of(Str::before($u->email, '@'))
                    ->replace(['.', '_', '-', '+'], ' ')
                    ->squish()
                    ->title()
                    ->toString();

            DB::table('gurus')->insert([
                'user_id'    => $u->id,
                'nama'       => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (blank($u->name)) {
                DB::table('users')->where('id', $u->id)->update(['name' => $nama]);
            }
        }
    }

    public function down(): void
    {
        // Data hasil sinkronisasi sengaja tidak dihapus.
    }
};