<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Video;

class VideoPolicy
{
    public function delete(User $user, Video $video): bool
    {
        if (!$user->isTeacher()) {
            return false;
        }

        $guru = $user->guru;

        return $guru !== null
            && (int) $video->teacher_id === (int) $guru->id;
    }
}