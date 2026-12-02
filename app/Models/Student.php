<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nis',
        'name',
        'classroom_id',
        'gender',
        'birth_date',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    /* ---------- Relasi Kelas ---------- */

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /* ---------- Relasi Orang Tua ---------- */

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(
            OrangTua::class,
            'student_parent',
            'student_id',
            'parent_id'
        )->withTimestamps();
    }

    /* ---------- Relasi Perkembangan ---------- */

    public function developments(): HasMany
    {
        return $this->hasMany(Development::class);
    }

    /* ---------- Relasi Video ---------- */

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    /* ---------- Nama Kelas ---------- */

    public function getClassNameAttribute($value): ?string
    {
        return $this->classroom?->name ?? $value;
    }
}