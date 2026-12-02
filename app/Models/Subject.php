<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $fillable = [
        'name',
    ];

    /* ---------- Relasi Penugasan Guru ---------- */

    public function assignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class);
    }

    /* ---------- Relasi Monitoring ---------- */

    public function developments(): HasMany
    {
        return $this->hasMany(Development::class);
    }
}