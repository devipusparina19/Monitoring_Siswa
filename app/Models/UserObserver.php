<?php

namespace App\Observers;

use App\Models\Guru;
use App\Models\User;

/**
 * Menjaga profil guru selalu sinkron dengan akun login.
 *
 * - Akun berperan guru dibuat   -> baris di tabel gurus ikut dibuat.
 * - Nama akun guru diubah       -> gurus.nama ikut diperbarui.
 * - Peran berubah dari guru     -> profil guru dilepas (jika belum dipakai).
 * - Akun dihapus                -> profil guru ikut dihapus (jika belum dipakai).
 *
 * Event ini berjalan di dalam transaction milik controller,
 * jadi akun dan profil tidak mungkin tersimpan setengah-setengah.
 */
class UserObserver
{
    public function created(User $user): void
    {
        if ($user->role === 'guru') {
            $this->pastikanProfilGuru($user);
        }
    }

    public function updated(User $user): void
    {
        if ($user->role === 'guru') {
            if ($user->wasChanged(['role', 'name'])) {
                $this->pastikanProfilGuru($user);
            }

            return;
        }

        if ($user->wasChanged('role')) {
            $this->lepasProfilGuru($user);
        }
    }

    public function deleting(User $user): void
    {
        $this->lepasProfilGuru($user);
    }

    private function pastikanProfilGuru(User $user): void
    {
        $guru = Guru::firstOrNew(['user_id' => $user->id]);
        $guru->nama = $user->nama_tampil;
        $guru->save();
    }

    private function lepasProfilGuru(User $user): void
    {
        $guru = Guru::where('user_id', $user->id)->first();

        // Profil yang sudah punya penugasan / monitoring / video tidak disentuh.
        if ($guru && ! $guru->isDipakai()) {
            $guru->delete();
        }
    }
}