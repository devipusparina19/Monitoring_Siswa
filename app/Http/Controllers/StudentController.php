<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\OrangTua;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    /**
     * Menampilkan daftar siswa.
     */
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $students = Student::with([
                'classroom',
                'parents.user',
            ])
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
            ->paginate(10)
            ->withQueryString();

        return view('students.index', [
            'students' => $students,
            'classrooms' => Classroom::orderBy('name')->get(),
        ]);
    }

    /**
     * Form tambah siswa.
     */
    public function create()
    {
        return view('students.form', [
            'student' => new Student(),
            'classrooms' => Classroom::orderBy('name')->get(),
            'parents' => $this->parentOptions(),
        ]);
    }

    /**
     * Menyimpan siswa baru.
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            $parentIds = $data['parent_ids'] ?? [];

            unset($data['parent_ids']);

            $student = Student::create($data);

            $student->parents()->sync($parentIds);
        });

        return redirect()
            ->route('students.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    /**
     * Form edit siswa.
     */
    public function edit(Student $student)
    {
        $student->load('parents.user');

        return view('students.form', [
            'student' => $student,
            'classrooms' => Classroom::orderBy('name')->get(),
            'parents' => $this->parentOptions(),
        ]);
    }

    /**
     * Memperbarui data siswa.
     */
    public function update(Request $request, Student $student)
    {
        $data = $this->validated($request, $student);

        DB::transaction(function () use ($data, $student) {
            $parentIds = $data['parent_ids'] ?? [];

            unset($data['parent_ids']);

            $student->update($data);

            $student->parents()->sync($parentIds);
        });

        return redirect()
            ->route('students.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    /**
     * Mengarsipkan siswa.
     */
    public function destroy(Student $student)
    {
        $student->delete();

        return back()->with(
            'success',
            'Siswa diarsipkan. Riwayat monitoring dan videonya tetap tersimpan.'
        );
    }

    /**
     * Validasi data siswa dan relasi orang tua.
     */
    private function validated(
        Request $request,
        ?Student $student = null
    ): array {
        $request->merge([
            'nis' => trim((string) $request->input('nis')),
            'name' => trim((string) $request->input('name')),
        ]);

        return $request->validate([
            'nis' => [
                'required',
                'string',
                'max:30',
                Rule::unique('students', 'nis')->ignore($student?->id),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'classroom_id' => [
                'required',
                'integer',
                'exists:classrooms,id',
            ],

            'gender' => [
                'required',
                'in:L,P',
            ],

            'birth_date' => [
                'nullable',
                'date',
                'before:today',
            ],

            'parent_ids' => [
                'nullable',
                'array',
            ],

            'parent_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('orang_tuas', 'id'),
            ],
        ], [
            'nis.unique' => 'NIS sudah dipakai siswa lain (termasuk siswa yang diarsipkan).',
            'parent_ids.*.exists' => 'Data orang tua yang dipilih tidak ditemukan.',
        ]);
    }

    /**
     * Mengambil daftar orang tua untuk pilihan pada form siswa.
     */
    private function parentOptions()
    {
        return OrangTua::with('user')
            ->orderBy('nama')
            ->get();
    }
}