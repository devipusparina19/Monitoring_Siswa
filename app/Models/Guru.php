<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    protected $fillable = [
        'user_id',
        'nama',
        'nip',
        'nomor_kontak',
    ];

    /* ---------- Relasi ---------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class, 'teacher_id');
    }

    public function developments(): HasMany
    {
        return $this->hasMany(Development::class, 'teacher_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class, 'teacher_id');
    }

    /* ---------- Nomor WhatsApp ---------- */

    /**
     * Nomor WA ternormalisasi (628xxxxxxxx), atau null kalau tidak valid.
     * 0812-3456-789 / +62 812 3456 789 / 812345678 → 628123456789
     */
    public function getWaNumberAttribute(): ?string
    {
        $n = preg_replace('/\D+/', '', (string) $this->nomor_kontak);

        if ($n === '') {
            return null;
        }

        if (str_starts_with($n, '62')) {
            // sudah benar
        } elseif (str_starts_with($n, '0')) {
            $n = '62' . substr($n, 1);
        } elseif (str_starts_with($n, '8')) {
            $n = '62' . $n;
        } else {
            return null;
        }

        return preg_match('/^628\d{8,12}$/', $n) ? $n : null;
    }

    /* ---------- Kelengkapan profil ---------- */

    // Persentase data wajib yang terisi: akun login, nama, dan nomor kontak.
    // NIP bersifat opsional, jadi tidak ikut dihitung.
    public function getKelengkapanAttribute(): int
    {
        $terisi = collect([$this->user_id, $this->nama, $this->nomor_kontak])
            ->filter(fn ($v) => filled($v))
            ->count();

        return (int) round($terisi / 3 * 100);
    }

    public function isLengkap(): bool
    {
        return $this->kelengkapan === 100;
    }

    // Guru dengan data lengkap (NIP tidak wajib).
    // Dipakai untuk mengisi pilihan guru di halaman Penugasan.
    public function scopeLengkap(Builder $query): Builder
    {
        return $query->whereNotNull('user_id')
            ->whereNotNull('nama')->where('nama', '!=', '')
            ->whereNotNull('nomor_kontak')->where('nomor_kontak', '!=', '');
    }

    // Kebalikan dari scopeLengkap.
    public function scopeBelumLengkap(Builder $query): Builder
    {
        return $query->where(function ($w) {
            $w->whereNull('user_id')
              ->orWhereNull('nama')->orWhere('nama', '')
              ->orWhereNull('nomor_kontak')->orWhere('nomor_kontak', '');
        });
    }

    /* ---------- Pemakaian data ---------- */

    // True bila guru sudah punya penugasan, monitoring, atau video.
    public function isDipakai(): bool
    {
        return $this->assignments()->exists()
            || $this->developments()->exists()
            || $this->videos()->exists();
    }
}