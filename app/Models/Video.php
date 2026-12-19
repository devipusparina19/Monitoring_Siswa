<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Video extends Model
{
    protected $fillable = [
        'student_id',
        'development_id',
        'teacher_id',
        'title',
        'youtube_url',
        'youtube_video_id',
        'material',
        'description',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'teacher_id');
    }

    public function development(): BelongsTo
    {
        return $this->belongsTo(Development::class);
    }

    /**
     * Ambil ID video dari tautan YouTube (watch, youtu.be, shorts, embed, live).
     */
    public static function extractYoutubeId(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $pattern = '~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~';

        return preg_match($pattern, $url, $match) ? $match[1] : null;
    }

    public function getYoutubeIdAttribute(): ?string
    {
        return ! empty($this->youtube_video_id)
            ? $this->youtube_video_id
            : self::extractYoutubeId($this->youtube_url);
    }

    public function getWatchUrlAttribute(): ?string
    {
        if ($this->youtube_id) {
            return 'https://www.youtube.com/watch?v=' . $this->youtube_id;
        }

        return $this->youtube_url ?: null;
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        return $this->youtube_id
            ? 'https://i.ytimg.com/vi/' . $this->youtube_id . '/hqdefault.jpg'
            : null;
    }
}