<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Development;
use App\Models\Guru;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeacherStudentController extends Controller
{
    /**
     * Menampilkan siswa yang dapat diakses oleh guru.
     */
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $guru = $this->getGuru($request);

        $classroomIds = TeacherAssignment::where('teacher_id', $guru->id)
            ->pluck('classroom_id')
            ->unique()
            ->values();

        $students = Student::query()
            ->whereIn('classroom_id', $classroomIds)
            ->with('classroom')
            ->when($request->q, function ($query, $term) {
                $query->where(function ($w) use ($term) {
                    $w->where('name', 'like', "%{$term}%")
                        ->orWhere('nis', 'like', "%{$term}%");
                });
            })
            ->when(
                $request->classroom_id,
                fn ($query, $value) => $query->where('classroom_id', $value)
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $classrooms = Classroom::whereIn('id', $classroomIds)
            ->orderBy('name')
            ->get();

        return view('teacher.students.index', compact(
            'students',
            'classrooms'
        ));
    }

    /**
     * Menampilkan detail perkembangan siswa.
     */
    public function show(Request $request, Student $student)
    {
        Gate::authorize('view', $student);

        $guru = $this->getGuru($request);

        $student->load('classroom.homeroomAssignment.teacher');

        $assignments = TeacherAssignment::where('teacher_id', $guru->id)
            ->where('classroom_id', $student->classroom_id)
            ->with('subject')
            ->get();

        $isHomeroom = $assignments->contains(
            fn ($assignment) => $assignment->type === 'homeroom'
        );

        $subjects = $assignments
            ->where('type', 'subject')
            ->pluck('subject')
            ->filter()
            ->unique('id')
            ->values();

        /*
         * Wali kelas dapat melihat seluruh catatan siswa.
         * Guru mata pelajaran hanya melihat catatannya sendiri.
         */
        $devBase = Development::where('student_id', $student->id)
            ->when(
                ! $isHomeroom,
                fn ($query) => $query->where('teacher_id', $guru->id)
            );

        $videoBase = Video::where('student_id', $student->id)
            ->when(
                ! $isHomeroom,
                fn ($query) => $query->where('teacher_id', $guru->id)
            );

        $developmentCount = (clone $devBase)->count();
        $videoCount = (clone $videoBase)->count();
        $lastDate = (clone $devBase)->max('monitoring_date');

        $developments = (clone $devBase)
            ->with('teacher')
            ->latest('monitoring_date')
            ->latest('id')
            ->limit(15)
            ->get();

        $videos = (clone $videoBase)
            ->with('teacher')
            ->latest()
            ->limit(10)
            ->get();

        $activity = Development::activityByMonth(
            (clone $devBase)
                ->where(
                    'monitoring_date',
                    '>=',
                    now()->subMonths(5)->startOfMonth()->toDateString()
                )
                ->get(['monitoring_date'])
        );

        return view('teacher.students.show', compact(
            'student',
            'subjects',
            'isHomeroom',
            'developments',
            'videos',
            'developmentCount',
            'videoCount',
            'lastDate',
            'activity'
        ));
    }

    /**
     * Mengambil profil guru dari akun yang sedang login.
     */
    private function getGuru(Request $request): Guru
    {
        $guru = $request->user()->guru;

        abort_if(
            ! $guru,
            403,
            'Akun ini belum memiliki profil guru.'
        );

        return $guru;
    }
}