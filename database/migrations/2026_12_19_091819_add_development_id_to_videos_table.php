<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah kolom hanya jika belum ada (aman dijalankan ulang)
        if (! Schema::hasColumn('videos', 'development_id')) {
            Schema::table('videos', function (Blueprint $table) {
                $table->foreignId('development_id')
                    ->nullable()
                    ->after('student_id')
                    ->constrained('developments')
                    ->cascadeOnDelete();
            });
        }

        // Pindahkan video lama dari developments.video_url ke tabel videos
        $query = DB::table('developments')
            ->whereNotNull('video_url')
            ->where('video_url', '!=', '');

        if (Schema::hasColumn('developments', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        $pattern = '~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~';

        $query->orderBy('id')->each(function ($dev) use ($pattern) {
            if (! preg_match($pattern, $dev->video_url, $match)) {
                return;
            }

            $youtubeId = $match[1];
            $now       = now();

            $existing = DB::table('videos')
                ->where('student_id', $dev->student_id)
                ->where('youtube_video_id', $youtubeId)
                ->first();

            $values = [
                'development_id' => $dev->id,
                'teacher_id'     => $dev->teacher_id,
                'title'          => 'Video ' . $dev->subject,
                'youtube_url'    => $dev->video_url,
                'material'       => $dev->subject,
                'description'    => null,
                'updated_at'     => $now,
            ];

            if ($existing) {
                DB::table('videos')->where('id', $existing->id)->update($values);

                return;
            }

            DB::table('videos')->insert($values + [
                'student_id'       => $dev->student_id,
                'youtube_video_id' => $youtubeId,
                'created_at'       => $now,
            ]);
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('videos', 'development_id')) {
            Schema::table('videos', function (Blueprint $table) {
                $table->dropConstrainedForeignId('development_id');
            });
        }
    }
};