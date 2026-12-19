<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Development extends Model
{
    protected $fillable = [
        'student_id',
        'teacher_id',
        'subject_id',
        'monitoring_date',
        'subject',
        'ability',
        'development',
        'note',
        'suggestion',
    ];

    protected function casts(): array
    {
        return [
            'monitoring_date' => 'date',
        ];
    }

    /**
     * Saat catatan dihapus, video rekomendasinya ikut dihapus:
     * - lewat development_id, atau
     * - lewat siswa + ID YouTube dari video_url (menangkap baris yatim),
     * sehingga detail siswa dan halaman orang tua ikut bersih.
     */
    protected static function booted(): void
    {
        static::deleting(function (Development $development) {
            $youtubeId = Video::extractYoutubeId($development->video_url);

            Video::where(function (Builder $query) use ($development, $youtubeId) {
                $query->where('development_id', $development->id);

                if ($youtubeId) {
                    $query->orWhere(function (Builder $q) use ($development, $youtubeId) {
                        $q->where('student_id', $development->student_id)
                            ->where('youtube_video_id', $youtubeId);
                    });
                }
            })->delete();
        });
    }

    /* ---------- Relasi Siswa ---------- */

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /* ---------- Relasi Guru ---------- */

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'teacher_id');
    }

    /* ---------- Relasi Mata Pelajaran ---------- */

    public function subjectRef(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    /* ---------- Relasi Video Rekomendasi ---------- */

    public function video(): HasOne
    {
        return $this->hasOne(Video::class, 'development_id');
    }

    /* ---------- Monitoring yang Boleh Dilihat ---------- */

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if (!$user->isTeacher() || !$user->guru) {
            return $query->whereRaw('1 = 0');
        }

        $guru = $user->guru;

        $homeroomClassroomIds = $guru->assignments()
            ->where('type', 'homeroom')
            ->pluck('classroom_id')
            ->all();

        return $query->where(function (Builder $q) use (
            $guru,
            $homeroomClassroomIds
        ) {
            $q->where('developments.teacher_id', $guru->id);

            if (!empty($homeroomClassroomIds)) {
                $q->orWhereIn(
                    'developments.student_id',
                    Student::query()
                        ->whereIn('classroom_id', $homeroomClassroomIds)
                        ->select('id')
                );
            }
        });
    }

    /**
     * Jumlah catatan monitoring per bulan.
     *
     * @return array<int, array{label:string, count:int, percent:int}>
     */
    public static function activityByMonth(iterable $items, int $months = 6): array
    {
        $counts = [];

        foreach ($items as $item) {
            if (!$item->monitoring_date) {
                continue;
            }

            $key = $item->monitoring_date->format('Y-m');
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        $rows = [];
        $max = 0;

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $count = $counts[$month->format('Y-m')] ?? 0;
            $max = max($max, $count);

            $rows[] = [
                'label' => $month->copy()->locale('id')->translatedFormat('M'),
                'count' => $count,
                'percent' => 0,
            ];
        }

        foreach ($rows as $index => $row) {
            $rows[$index]['percent'] = ($max > 0 && $row['count'] > 0)
                ? (int) max(8, round($row['count'] / $max * 100))
                : 0;
        }

        return $rows;
    }
}