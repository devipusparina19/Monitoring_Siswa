<?php

namespace App\Http\Controllers;

use App\Models\Development;
use App\Models\Student;
use Illuminate\Support\Facades\Gate;

class ParentController extends Controller
{
    public function show(Student $student)
    {
        $user = auth()->user();

        // Pastikan akun memiliki profil orang tua
        $orangTua = $user->orangTua;

        abort_unless($orangTua, 403, 'Profil orang tua tidak ditemukan.');

        // Hanya anak yang terhubung dengan profil orang tua ini
        Gate::authorize('view', $student);

        $student->load([
            'classroom.homeroomAssignment.teacher',
            'developments' => function ($query) {
                $query->with('teacher')
                    ->latest('monitoring_date')
                    ->latest('id');
            },
            'videos' => function ($query) {
                $query->with('teacher')
                    ->latest();
            },
        ]);

        // Daftar anak berdasarkan profil orang tua
        $siblings = $orangTua->children()
            ->orderBy('name')
            ->get();

        $activity = Development::activityByMonth($student->developments);

        return view('parent.student', compact(
            'student',
            'siblings',
            'activity'
        ));
    }
}