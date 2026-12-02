<?php

namespace App\Policies;

use App\Models\Development;
use App\Models\User;

class DevelopmentPolicy
{
    // Guru hanya dapat mengubah perkembangan yang dibuatnya
    // selama penugasan mata pelajarannya masih berlaku.
    public function update(User $user, Development $development): bool
    {
        if (!$user->isTeacher()) {
            return false;
        }

        $guru = $user->guru;
        $student = $development->student;

        if (!$guru || !$student) {
            return false;
        }

        return (int) $development->teacher_id === (int) $guru->id
            && $guru->assignments()
                ->where('classroom_id', $student->classroom_id)
                ->where('subject_id', $development->subject_id)
                ->where('type', 'subject')
                ->exists();
    }

    // Guru hanya dapat menghapus perkembangan yang dibuatnya.
    public function delete(User $user, Development $development): bool
    {
        if (!$user->isTeacher()) {
            return false;
        }

        $guru = $user->guru;

        return $guru !== null
            && (int) $development->teacher_id === (int) $guru->id;
    }
}