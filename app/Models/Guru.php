<?php

namespace App\Models;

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
}