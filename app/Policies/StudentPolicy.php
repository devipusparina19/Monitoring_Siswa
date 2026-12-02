<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function view(User $user, Student $student): bool
    {
        // Admin dapat melihat semua data siswa.
        if ($user->isAdmin()) {
            return true;
        }

        // Guru hanya dapat melihat siswa pada kelas yang ditugaskan.
        if ($user->isTeacher()) {
            $guru = $user->guru;

            if (!$guru) {
                return false;
            }

            return $guru->assignments()
                ->where('classroom_id', $student->classroom_id)
                ->exists();
        }

        // Orang tua hanya dapat melihat siswa yang terhubung dengannya.
        if ($user->isParent()) {
            $orangTua = $user->orangTua;

            if (!$orangTua) {
                return false;
            }

            return $orangTua->children()
                ->where('students.id', $student->id)
                ->exists();
        }

        return false;
    }
}