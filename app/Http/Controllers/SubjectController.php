<?php

namespace App\Http\Controllers;

use App\Models\Development;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        // [subject_id => daftar guru beserta kelasnya]
        $pengajar = $this->petaPengajar();

        $subjects = Subject::query()
            ->withCount('developments')
            ->when(
                $request->q,
                fn ($query, $term) => $query->where('name', 'like', "%{$term}%")
            )
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'mapel'      => Subject::count(),
            'guru'       => $pengajar->flatten(1)->pluck('model.id')->unique()->count(),
            'tanpa_guru' => Subject::whereNotIn('id', $pengajar->keys())->count(),
        ];

        return view('subjects.index', compact('subjects', 'stats', 'pengajar'));
    }

    public function show(Subject $subject)
    {
        $subject->loadCount('developments');

        $perGuru = $this->petaPengajar()->get($subject->id, collect());

        $jumlahKelas = $perGuru
            ->flatMap(fn ($g) => $g['kelas']->pluck('model.id'))
            ->unique()
            ->count();

        $dipakai = $this->penugasanMapel($subject)->exists()
            || $subject->developments_count > 0;

        return view('subjects.show', compact('subject', 'perGuru', 'jumlahKelas', 'dipakai'));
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
            'name' => ['required', 'string', 'max:100', 'unique:subjects,name'],
        ], [
            'name.required' => 'Nama mata pelajaran wajib diisi.',
            'name.unique'   => 'Mata pelajaran ini sudah ada.',
        ]);

        Subject::create($data);

        return redirect()
            ->route('subjects.index')
            ->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function edit(Subject $subject)
    {
        $subject->loadCount('developments');
        $subject->setAttribute('assignments_count', $this->penugasanMapel($subject)->count());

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
        ], [
            'name.required' => 'Nama mata pelajaran wajib diisi.',
            'name.unique'   => 'Mata pelajaran ini sudah ada.',
        ]);

        $subject->update($data);

        // Nama mapel pada catatan lama ikut diperbarui
        Development::where('subject_id', $subject->id)
            ->update(['subject' => $subject->name]);

        return redirect()
            ->route('subjects.show', $subject)
            ->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Subject $subject)
    {
        if (
            $this->penugasanMapel($subject)->exists()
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
     * Semua penugasan yang memuat mapel ini, baik lewat kolom subject_id
     * maupun lewat relasi subjects (banyak mapel per penugasan).
     */
    private function penugasanMapel(Subject $subject)
    {
        return TeacherAssignment::query()->where(function ($q) use ($subject) {
            $q->where('subject_id', $subject->id)
              ->orWhereHas('subjects', fn ($s) => $s->whereKey($subject->id));
        });
    }

    /**
     * Sumber data tunggal untuk daftar dan detail:
     * [subject_id => [ [model guru, nama, kelas[]], ... ]]
     */
    private function petaPengajar(): Collection
    {
        return TeacherAssignment::with(['teacher', 'classroom.homeroomAssignment', 'subjects'])
            ->get()
            ->filter(fn ($a) => $a->teacher && $a->classroom)
            ->flatMap(fn ($a) => $a->subjects
                ->pluck('id')
                ->push($a->subject_id)
                ->filter()
                ->unique()
                ->map(fn ($id) => ['subject_id' => (int) $id, 'penugasan' => $a]))
            ->groupBy('subject_id')
            ->map(fn ($rows) => $this->kelompokkanPerGuru($rows->pluck('penugasan')));
    }

    /**
     * Satu guru muncul sekali, dengan seluruh kelas yang diajarnya.
     */
    private function kelompokkanPerGuru(Collection $penugasan): Collection
    {
        return $penugasan
            ->groupBy('teacher_id')
            ->map(function ($items) {
                $guru = $items->first()->teacher;

                return [
                    'model' => $guru,
                    'nama'  => $guru->nama ?? 'Guru',
                    'kelas' => $items
                        ->unique('classroom_id')
                        ->map(fn ($a) => [
                            'model' => $a->classroom,
                            'nama'  => $a->classroom->name,
                            'wali'  => (int) optional($a->classroom->homeroomAssignment)->teacher_id
                                === (int) $a->teacher_id,
                        ])
                        ->sortBy('nama', SORT_NATURAL)
                        ->values(),
                ];
            })
            ->sortBy(fn ($g) => mb_strtolower($g['nama']))
            ->values();
    }

    /**
     * Nama mapel yang sudah ada (huruf kecil), untuk saran cepat pada form.
     */
    private function existingNames(?Subject $except = null): array
    {
        return Subject::query()
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))
            ->pluck('name')
            ->map(fn ($n) => mb_strtolower(trim($n)))
            ->all();
    }
}