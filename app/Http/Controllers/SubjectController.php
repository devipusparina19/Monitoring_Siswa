<?php

namespace App\Http\Controllers;

use App\Models\TeacherAssignment;
use App\Models\Development;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $subjects = Subject::query()
            ->withCount(['assignments', 'developments'])
            ->with(['assignments.teacher', 'assignments.classroom'])
            ->when(
                $request->q,
                fn ($query, $term) => $query->where(
                    'name',
                    'like',
                    "%{$term}%"
                )
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'mapel' => Subject::count(),

            'tanpa_guru' => Subject::doesntHave('assignments')->count(),

            'guru' => TeacherAssignment::whereNotNull('subject_id')
                ->distinct()
                ->count('teacher_id'),

            'penugasan' => TeacherAssignment::whereNotNull('subject_id')
                ->count(),
        ];

        return view('subjects.index', compact('subjects', 'stats'));
    }

    public function show(Subject $subject)
    {
        $subject->loadCount('developments');

        $assignments = $subject->assignments()
            ->with(['teacher', 'classroom.homeroomAssignment'])
            ->get()
            ->filter(fn ($a) => $a->teacher && $a->classroom);

        $siswaPerKelas = Student::query()
            ->whereIn(
                'classroom_id',
                $assignments->pluck('classroom_id')->unique()
            )
            ->selectRaw('classroom_id, count(*) as total')
            ->groupBy('classroom_id')
            ->pluck('total', 'classroom_id');

        // Guru ini wali kelas dari kelas tersebut?
        $isWali = fn ($a) =>
            (int) optional($a->classroom->homeroomAssignment)->teacher_id
            === (int) $a->teacher_id;

        // Tampilan 1: per guru -> kelas yang diajar
        $perGuru = $assignments
            ->groupBy('teacher_id')
            ->map(function ($items) use ($siswaPerKelas, $isWali) {
                $guru = $items->first()->teacher;

                $kelas = $items->unique('classroom_id')
                    ->map(fn ($a) => [
                        'model' => $a->classroom,
                        'nama' => $a->classroom->name,
                        'siswa' => (int) ($siswaPerKelas[$a->classroom_id] ?? 0),
                        'wali' => $isWali($a),
                    ])
                    ->sortBy('nama', SORT_NATURAL)
                    ->values();

                return [
                    'model' => $guru,
                    'nama' => $guru->nama ?? $guru->name ?? 'Guru',
                    'kelas' => $kelas,
                    'siswa' => $kelas->sum('siswa'),
                ];
            })
            ->sortBy(fn ($g) => mb_strtolower($g['nama']))
            ->values();

        // Tampilan 2: per kelas -> guru yang mengajar mapel ini
        $perKelas = $assignments
            ->groupBy('classroom_id')
            ->map(function ($items) use ($siswaPerKelas, $isWali) {
                $kelas = $items->first()->classroom;

                $gurus = $items->unique('teacher_id')
                    ->map(fn ($a) => [
                        'model' => $a->teacher,
                        'nama' => $a->teacher->nama ?? $a->teacher->name ?? 'Guru',
                        'wali' => $isWali($a),
                    ])
                    ->sortByDesc('wali')
                    ->values();

                return [
                    'model' => $kelas,
                    'nama' => $kelas->name,
                    'siswa' => (int) ($siswaPerKelas[$kelas->id] ?? 0),
                    'gurus' => $gurus,
                ];
            })
            ->sortBy('nama', SORT_NATURAL)
            ->values();

        $stats = [
            'guru' => $perGuru->count(),
            'kelas' => $perKelas->count(),
            'siswa' => $perKelas->sum('siswa'),
            'monitoring' => $subject->developments_count,
        ];

        $latestDevelopments = $subject->developments()
            ->with('student')
            ->latest('monitoring_date')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('subjects.show', compact(
            'subject',
            'perGuru',
            'perKelas',
            'stats',
            'latestDevelopments'
        ));
    }

    public function create()
    {
        return view('subjects.form', [
            'subject' => new Subject(),
            'existing' => $this->existingNames(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                'unique:subjects,name',
            ],
        ]);

        Subject::create($data);

        return redirect()
            ->route('subjects.index')
            ->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function edit(Subject $subject)
    {
        $subject->loadCount(['assignments', 'developments']);

        return view('subjects.form', [
            'subject' => $subject,
            'existing' => $this->existingNames($subject),
        ]);
    }

    public function update(Request $request, Subject $subject)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('subjects', 'name')->ignore($subject->id),
            ],
        ]);

        $subject->update($data);

        // Nama mapel pada catatan lama ikut diperbarui
        // agar tidak berbeda dengan nama mapel terbaru.
        Development::where('subject_id', $subject->id)
            ->update(['subject' => $subject->name]);

        return redirect()
            ->route('subjects.show', $subject)
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Subject $subject)
    {
        if (
            $subject->assignments()->exists()
            || $subject->developments()->exists()
        ) {
            return redirect()
                ->route('subjects.index')
                ->with(
                    'error',
                    'Mata pelajaran sudah dipakai pada penugasan atau data monitoring, sehingga tidak dapat dihapus.'
                );
        }

        $subject->delete();

        return redirect()
            ->route('subjects.index')
            ->with('success', 'Mata pelajaran berhasil dihapus.');
    }

    /**
     * Nama mapel yang sudah ada (huruf kecil),
     * untuk menandai saran cepat pada form.
     */
    private function existingNames(?Subject $except = null): array
    {
        return Subject::query()
            ->when(
                $except,
                fn ($q) => $q->whereKeyNot($except->id)
            )
            ->pluck('name')
            ->map(fn ($n) => mb_strtolower(trim($n)))
            ->all();
    }
}