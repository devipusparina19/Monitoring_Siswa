<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\OrangTua;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
            'parent' => ['nullable', 'in:none'],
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
            ->when(
                $request->parent === 'none',
                fn ($query) => $query->doesntHave('parents')
            )
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total'      => Student::count(),
            'laki'       => Student::where('gender', 'L')->count(),
            'perempuan'  => Student::where('gender', 'P')->count(),
            'tanpa_ortu' => Student::doesntHave('parents')->count(),
        ];

        return view('students.index', [
            'students' => $students,
            'classrooms' => Classroom::orderBy('name')->get(),
            'stats' => $stats,
        ]);
    }

    /**
     * Detail siswa.
     */
    public function show(Student $student)
    {
        $student->load(['classroom', 'parents.user']);

        // Hanya jumlahnya yang dipakai, untuk kotak statistik
        $relasi = collect(['developments', 'videos'])
            ->filter(fn ($r) => method_exists($student, $r))
            ->all();

        if ($relasi) {
            $student->loadCount($relasi);
        }

        return view('students.show', compact('student'));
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
            $parentIds = $data['parent_ids'];

            unset($data['parent_ids']);

            $student = Student::create($this->withClassName($data));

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
            $parentIds = $data['parent_ids'];

            unset($data['parent_ids']);

            $student->update($this->withClassName($data));

            $student->parents()->sync($parentIds);
        });

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    /**
     * Menghapus siswa secara permanen.
     */
    public function destroy(Student $student)
    {
        self::hapusPermanen($student);

        return redirect()
            ->route('students.index')
            ->with('success', 'Data siswa berhasil dihapus permanen.');
    }

    /**
     * Hapus siswa beserta data terkaitnya.
     * Dipakai juga oleh ClassroomController.
     */
    public static function hapusPermanen(Student $student): void
    {
        DB::transaction(function () use ($student) {
            // Putuskan hubungan dengan orang tua (data orang tua tidak dihapus)
            $student->parents()->detach();

            // Hapus video dan riwayat monitoring milik siswa ini
            foreach (['videos', 'developments'] as $relasi) {
                if (method_exists($student, $relasi)) {
                    $student->{$relasi}()->forceDelete();
                }
            }

            $student->forceDelete();
        });
    }

    /**
     * Validasi data siswa dan relasi orang tua. Semua isian wajib.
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
                'required',
                'date',
                'before:today',
            ],

            'parent_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'parent_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('orang_tuas', 'id'),
            ],
        ], [
            'nis.required' => 'NIS wajib diisi.',
            'nis.unique' => 'NIS sudah dipakai siswa lain.',
            'name.required' => 'Nama siswa wajib diisi.',
            'classroom_id.required' => 'Kelas wajib dipilih.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'parent_ids.required' => 'Pilih minimal satu orang tua atau wali.',
            'parent_ids.*.exists' => 'Data orang tua yang dipilih tidak ditemukan.',
        ]);
    }

    /**
     * Kolom lama students.class_name diisi otomatis dari kelas yang dipilih,
     * supaya tetap sinkron dan tidak membuat simpan data gagal.
     * Dilewati kalau kolomnya memang tidak ada.
     */
    private function withClassName(array $data): array
    {
        if (Schema::hasColumn('students', 'class_name')) {
            $data['class_name'] = Classroom::whereKey($data['classroom_id'])->value('name');
        }

        return $data;
    }

    /**
     * Daftar orang tua untuk pemilih pada form siswa,
     * lengkap dengan anak-anaknya agar nama kembar bisa dibedakan.
     */
    private function parentOptions()
    {
        return OrangTua::with(['user', 'children.classroom'])
            ->orderBy('nama')
            ->get();
    }
}