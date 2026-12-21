<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClassroomController extends Controller
{
    public function index()
    {
        $classrooms = Classroom::withCount([
                'students',
                'students as tanpa_ortu_count' => fn ($q) => $q->doesntHave('parents'),
            ])
            ->with('homeroomAssignment.teacher')
            ->orderBy('name')
            ->paginate(15);

        $stats = [
            'kelas'      => Classroom::count(),
            'siswa'      => Student::count(),
            'tanpa_wali' => Classroom::doesntHave('homeroomAssignment')->count(),
            'tanpa_ortu' => Student::doesntHave('parents')->count(),
        ];

        return view('classrooms.index', compact('classrooms', 'stats'));
    }

    public function show(Request $request, Classroom $classroom)
    {
        $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'parent' => ['nullable', 'in:none'],
        ]);

        $classroom->load([
            'homeroomAssignment.teacher',
            'assignments.teacher',
            'assignments.subject',
        ]);

        $stats = [
            'total'      => $classroom->students()->count(),
            'laki'       => $classroom->students()->where('gender', 'L')->count(),
            'perempuan'  => $classroom->students()->where('gender', 'P')->count(),
            'tanpa_ortu' => $classroom->students()->doesntHave('parents')->count(),
        ];

        $students = $classroom->students()
            ->with('parents.user')
            ->when($request->q, function ($query, $term) {
                $query->where(function ($w) use ($term) {
                    $w->where('name', 'like', "%{$term}%")
                        ->orWhere('nis', 'like', "%{$term}%")
                        ->orWhereHas('parents', function ($p) use ($term) {
                            $p->where('nama', 'like', "%{$term}%")
                              ->orWhere('nomor_kontak', 'like', "%{$term}%");
                        });
                });
            })
            ->when(
                $request->parent === 'none',
                fn ($query) => $query->doesntHave('parents')
            )
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('classrooms.show', compact('classroom', 'students', 'stats'));
    }

    public function create()
    {
        return view('classrooms.form', ['classroom' => new Classroom()]);
    }

    public function store(Request $request)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:classrooms,name'],
        ]);

        Classroom::create($data);

        return redirect()
            ->route('classrooms.index')
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function edit(Classroom $classroom)
    {
        return view('classrooms.form', compact('classroom'));
    }

    public function update(Request $request, Classroom $classroom)
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:50',
                Rule::unique('classrooms', 'name')->ignore($classroom->id),
            ],
        ]);

        $classroom->update($data);

        return redirect()
            ->route('classrooms.show', $classroom)
            ->with('success', 'Kelas berhasil diperbarui.');
    }

    public function destroy(Classroom $classroom)
    {
        // Hanya siswa aktif yang menghalangi penghapusan kelas
        if ($classroom->students()->exists()) {
            return back()->with(
                'error',
                'Kelas masih memiliki siswa. Hapus atau pindahkan siswanya terlebih dahulu.'
            );
        }

        if ($classroom->assignments()->exists()) {
            return back()->with(
                'error',
                'Kelas masih memiliki penugasan guru. Hapus penugasannya terlebih dahulu.'
            );
        }

        DB::transaction(function () use ($classroom) {
            // Bersihkan sisa siswa arsip lama di kelas ini
            Student::onlyTrashed()
                ->where('classroom_id', $classroom->id)
                ->get()
                ->each(fn (Student $student) => StudentController::hapusPermanen($student));

            $classroom->delete();
        });

        return redirect()
            ->route('classrooms.index')
            ->with('success', 'Kelas berhasil dihapus.');
    }
}