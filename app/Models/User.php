<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    public const ROLES = [
        'admin'     => 'Administrator',
        'guru'      => 'Guru',
        'orang_tua' => 'Orang Tua',
    ];

    public const ROLE_DESC = [
        'admin'     => 'Akses penuh ke seluruh menu, termasuk mengelola akun pengguna.',
        'guru'      => 'Mengakses menu yang berkaitan dengan kegiatan mengajar.',
        'orang_tua' => 'Hanya dapat melihat informasi yang berkaitan dengan anaknya.',
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status_akun',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /* ---------- Relasi Profil ---------- */

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'user_id');
    }

    public function orangTua(): HasOne
    {
        return $this->hasOne(OrangTua::class, 'user_id');
    }

    /* ---------- Peran ---------- */

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'guru';
    }

    public function isParent(): bool
    {
        return $this->role === 'orang_tua';
    }

    public function isActive(): bool
    {
        return $this->status_akun === 'aktif';
    }

    /* ---------- Tampilan ---------- */

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? 'Tidak diketahui';
    }

    // Nama untuk ditampilkan; jika kolom name kosong, pakai email.
    public function getNamaTampilAttribute(): string
    {
        return $this->name ?: (string) $this->email;
    }

    public function getInisialAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->nama_tampil, 0, 1));
    }
}