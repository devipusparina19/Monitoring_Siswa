<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Development;
use App\Models\Guru;
use App\Models\OrangTua;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Models\Video;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        // Dashboard Admin
        if ($user->role === 'admin') {
            return view('dashboard.admin', [
                'studentCount' => Student::count(),
                'teacherCount' => Guru::count(),
                'parentCount' => OrangTua::count(),
                'developmentCount' => Development::count(),
                'classroomCount' => Classroom::count(),
            ]);
        }

        // Dashboard Guru
        if ($user->role === 'guru') {
            $guru = $user->guru;

            abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

            $classroomIds = TeacherAssignment::where('teacher_id', $guru->id)
                ->distinct()
                ->pluck('classroom_id');

            $students = Student::whereIn('classroom_id', $classroomIds);

            return view('dashboard.guru', [
                'studentCount' => (clone $students)->count(),

                'developmentCount' => Development::where('teacher_id', $guru->id)
                    ->count(),

                'videoCount' => Video::where('teacher_id', $guru->id)
                    ->count(),

                'developments' => Development::with('student')
                    ->where('teacher_id', $guru->id)
                    ->whereHas('student')
                    ->latest('monitoring_date')
                    ->take(10)
                    ->get(),

                'assignments' => $guru->assignments()
                    ->with(['classroom', 'subject'])
                    ->get(),

                'students' => (clone $students)
                    ->with('classroom')
                    ->orderBy('name')
                    ->limit(8)
                    ->get(),
            ]);
        }

        // Dashboard Orang Tua
        $orangTua = $user->orangTua;

        abort_unless($orangTua, 403, 'Profil orang tua tidak ditemukan.');

        $children = $orangTua->children()
            ->with([
                'classroom',
                'developments' => function ($query) {
                    $query->latest('monitoring_date');
                },
                'videos' => function ($query) {
                    $query->latest();
                },
            ])
            ->get();

        return view('dashboard.orang-tua', compact('children'));
    }
}