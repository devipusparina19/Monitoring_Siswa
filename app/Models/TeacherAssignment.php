<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TeacherAssignment extends Model
{
    protected $fillable = [
        'teacher_id',
        'classroom_id',
        'subject_id',
        'type',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $assignment) {
            if ($assignment->type === 'homeroom') {
                $assignment->subject_id = null;
                $assignment->homeroom_classroom_id = $assignment->classroom_id;
            } else {
                $assignment->homeroom_classroom_id = null;
            }
        });
    }

    /* ---------- Relasi Guru ---------- */

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'teacher_id');
    }

    /* ---------- Relasi Kelas ---------- */

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /* ---------- Relasi Mata Pelajaran ---------- */

    // Kolom lama (satu mapel). Tetap dipertahankan agar kode lama tidak rusak.
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    // Daftar mapel yang diajar pada penugasan ini (lewat tabel teacher_assignment_subject).
    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'teacher_assignment_subject')
            ->orderBy('name');
    }

    /* ---------- Bantuan ---------- */

    public function isHomeroom(): bool
    {
        return $this->type === 'homeroom';
    }

    /**
     * Mata pelajaran yang boleh dinilai seorang guru di satu kelas.
     * Dipakai di form penilaian untuk mengisi pilihan mata pelajaran.
     */
    public static function subjectsFor(int $guruId, int $classroomId): Collection
    {
        $idMapel = DB::table('teacher_assignment_subject as tas')
            ->join('teacher_assignments as ta', 'ta.id', '=', 'tas.teacher_assignment_id')
            ->where('ta.teacher_id', $guruId)
            ->where('ta.classroom_id', $classroomId)
            ->select('tas.subject_id');

        return Subject::whereIn('id', $idMapel)->orderBy('name')->get();
    }
}