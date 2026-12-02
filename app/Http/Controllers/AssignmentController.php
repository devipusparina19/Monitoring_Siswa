<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Guru;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssignmentController extends Controller
{
    /**
     * Menampilkan daftar penugasan guru.
     */
    public function index(Request $request)
    {
        $request->validate([
            'teacher_id' => [
                'nullable',
                'integer',
                'exists:gurus,id',
            ],
        ]);

        $assignments = TeacherAssignment::with([
                'teacher',
                'classroom',
                'subject',
            ])
            ->when(
                $request->teacher_id,
                fn ($query, $value) => $query->where('teacher_id', $value)
            )
            ->orderBy('teacher_id')
            ->orderBy('type')
            ->orderBy('classroom_id')
            ->paginate(20)
            ->withQueryString();

        return view('assignments.index', [
            'assignments' => $assignments,
            'teachers' => Guru::orderBy('nama')->get(),
            'classrooms' => Classroom::orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(),
        ]);
    }

    /**
     * Menyimpan penugasan guru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'teacher_id' => [
                'required',
                'integer',
                Rule::exists('gurus', 'id'),
            ],

            'type' => [
                'required',
                Rule::in(['homeroom', 'subject']),
            ],

            'classroom_id' => [
                'required',
                'integer',
                'exists:classrooms,id',
            ],

            'subject_id' => [
                'nullable',
                'required_if:type,subject',
                'integer',
                'exists:subjects,id',
            ],
        ], [
            'teacher_id.exists' => 'Guru yang dipilih tidak ditemukan.',
            'subject_id.required_if' => 'Mata pelajaran wajib dipilih untuk guru mata pelajaran.',
        ]);

        try {
            DB::transaction(function () use ($data) {

                /*
                 * Penugasan wali kelas.
                 */
                if ($data['type'] === 'homeroom') {

                    $classAlreadyAssigned = TeacherAssignment::where(
                        'type',
                        'homeroom'
                    )
                        ->where('classroom_id', $data['classroom_id'])
                        ->lockForUpdate()
                        ->exists();

                    if ($classAlreadyAssigned) {
                        throw ValidationException::withMessages([
                            'classroom_id' => 'Kelas ini sudah memiliki wali kelas.',
                        ]);
                    }

                    $teacherAlreadyAssigned = TeacherAssignment::where(
                        'type',
                        'homeroom'
                    )
                        ->where('teacher_id', $data['teacher_id'])
                        ->lockForUpdate()
                        ->exists();

                    if ($teacherAlreadyAssigned) {
                        throw ValidationException::withMessages([
                            'teacher_id' => 'Guru ini sudah menjadi wali kelas di kelas lain.',
                        ]);
                    }

                    $data['subject_id'] = null;
                }

                /*
                 * Penugasan guru mata pelajaran.
                 */
                if ($data['type'] === 'subject') {

                    $assignmentExists = TeacherAssignment::where(
                        'type',
                        'subject'
                    )
                        ->where('teacher_id', $data['teacher_id'])
                        ->where('classroom_id', $data['classroom_id'])
                        ->where('subject_id', $data['subject_id'])
                        ->lockForUpdate()
                        ->exists();

                    if ($assignmentExists) {
                        throw ValidationException::withMessages([
                            'subject_id' => 'Penugasan guru, kelas, dan mata pelajaran ini sudah ada.',
                        ]);
                    }
                }

                TeacherAssignment::create($data);
            });
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->with('error', 'Penugasan tersebut sudah ada.');
        }

        return redirect()
            ->route('assignments.index')
            ->with('success', 'Penugasan guru berhasil ditambahkan.');
    }

    /**
     * Menghapus penugasan guru.
     */
    public function destroy(TeacherAssignment $assignment)
    {
        $assignment->delete();

        return back()->with(
            'success',
            'Penugasan dihapus. Data monitoring yang sudah ada tetap tersimpan.'
        );
    }
}