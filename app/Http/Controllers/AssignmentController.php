<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Guru;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssignmentController extends Controller
{
    /**
     * Batas mata pelajaran untuk guru mata pelajaran per kelas.
     */
    private const MAKS_MAPEL_GURU = 2;

    /**
     * Daftar penugasan: satu guru tampil satu kali.
     */
    public function index(Request $request)
    {
        $request->validate([
            'teacher_id' => ['nullable', 'integer', 'exists:gurus,id'],
        ]);

        $gurus = Guru::whereHas('assignments')
            ->with(['assignments.classroom', 'assignments.subject', 'assignments.subjects'])
            ->when(
                $request->teacher_id,
                fn ($query, $value) => $query->whereKey($value)
            )
            ->orderBy('nama')
            ->paginate(18)
            ->withQueryString();

        // [id guru => daftar kelas yang sudah dikelompokkan]
        $kelasGuru = $gurus->getCollection()
            ->mapWithKeys(fn ($guru) => [$guru->id => $this->kelompokkanPerKelas($guru->assignments)]);

        return view('assignments.index', [
            'gurus' => $gurus,
            'kelasGuru' => $kelasGuru,
            // Pilihan di form: hanya guru yang datanya lengkap (NIP tidak wajib)
            'teachers' => Guru::lengkap()->orderBy('nama')->get(),
            // Pilihan di filter: semua guru yang punya penugasan
            'filterGurus' => Guru::whereHas('assignments')->orderBy('nama')->get(),
            // Untuk peringatan di atas form
            'gurusBelumLengkap' => Guru::belumLengkap()->orderBy('nama')->get(['id', 'nama']),
            'classrooms' => Classroom::orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(),
        ]);
    }

    /**
     * Detail: seluruh penugasan milik guru dari penugasan yang diklik.
     */
    public function show(TeacherAssignment $assignment)
    {
        $assignment->load('teacher.user');

        $semua = TeacherAssignment::with(['classroom', 'subject', 'subjects'])
            ->where('teacher_id', $assignment->teacher_id)
            ->get();

        $kelas = $this->kelompokkanPerKelas($semua);
        $idKelas = $semua->pluck('classroom_id')->unique();

        $siswa = Student::whereIn('classroom_id', $idKelas)
            ->orderBy('name')
            ->get()
            ->groupBy('classroom_id');

        // Guru lain di kelas-kelas tersebut
        $rekan = TeacherAssignment::with(['teacher', 'subject', 'subjects'])
            ->whereIn('classroom_id', $idKelas)
            ->where('teacher_id', '!=', $assignment->teacher_id)
            ->orderBy('type')
            ->get()
            ->groupBy('classroom_id');

        return view('assignments.show', [
            'guru' => $assignment->teacher,
            'kelasWali' => $kelas->where('wali', true)->values(),
            'kelasMapel' => $kelas->where('wali', false)->values(),
            'siswa' => $siswa,
            'rekan' => $rekan,
        ]);
    }

    /**
     * Form ubah penugasan.
     */
    public function edit(TeacherAssignment $assignment)
    {
        $assignment->load(['teacher', 'classroom', 'subject', 'subjects']);

        return view('assignments.edit', [
            'assignment' => $assignment,
            'classrooms' => Classroom::orderBy('name')->get(),
            'subjects' => Subject::orderBy('name')->get(),
            'terpilih' => $this->daftarMapel($assignment)->pluck('id')->map(fn ($id) => (int) $id)->all(),
            'maksMapel' => self::MAKS_MAPEL_GURU,
        ]);
    }

    /**
     * Menyimpan perubahan penugasan (kelas dan mata pelajaran).
     * Guru dan jenis penugasan tidak diubah di sini.
     */
    public function update(Request $request, TeacherAssignment $assignment)
    {
        $waliKelas = $assignment->isHomeroom();

        $data = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'subject_ids' => [
                'required',
                'array',
                'min:1',
                Rule::when(! $waliKelas, ['max:' . self::MAKS_MAPEL_GURU]),
            ],
            'subject_ids.*' => ['integer', 'distinct', 'exists:subjects,id'],
        ], [
            'subject_ids.required' => 'Centang minimal satu mata pelajaran.',
            'subject_ids.min' => 'Centang minimal satu mata pelajaran.',
            'subject_ids.max' => 'Guru mata pelajaran hanya boleh memegang maksimal '
                . self::MAKS_MAPEL_GURU . ' mata pelajaran di satu kelas.',
        ]);

        $subjectIds = array_map('intval', $data['subject_ids']);

        try {
            DB::transaction(function () use ($assignment, $data, $subjectIds, $waliKelas) {
                $baris = TeacherAssignment::whereKey($assignment->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($waliKelas) {
                    $sudahAdaWali = TeacherAssignment::where('type', 'homeroom')
                        ->where('classroom_id', $data['classroom_id'])
                        ->where('id', '!=', $baris->id)
                        ->lockForUpdate()
                        ->exists();

                    if ($sudahAdaWali) {
                        throw ValidationException::withMessages([
                            'classroom_id' => 'Kelas ini sudah memiliki wali kelas.',
                        ]);
                    }
                } else {
                    $bentrok = TeacherAssignment::where('type', 'subject')
                        ->where('teacher_id', $baris->teacher_id)
                        ->where('classroom_id', $data['classroom_id'])
                        ->where('id', '!=', $baris->id)
                        ->lockForUpdate()
                        ->exists();

                    if ($bentrok) {
                        throw ValidationException::withMessages([
                            'classroom_id' => 'Guru ini sudah punya penugasan di kelas tersebut. Ubah penugasan yang itu saja.',
                        ]);
                    }
                }

                $baris->update([
                    'classroom_id' => $data['classroom_id'],
                    // Wali kelas tidak memakai subject_id; guru mapel diisi mapel pertama
                    // agar kode lama yang masih membacanya tetap jalan.
                    'subject_id' => $waliKelas ? null : $subjectIds[0],
                ]);

                $baris->subjects()->sync($subjectIds);
            });
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->with('error', 'Penugasan tersebut sudah ada.');
        }

        return redirect()
            ->route('assignments.show', $assignment)
            ->with('success', 'Penugasan berhasil diperbarui.');
    }

    /**
     * Menyimpan penugasan guru.
     *
     * - Wali kelas: satu baris per kelas, mapel boleh banyak.
     * - Guru mapel: satu baris per guru per kelas, maksimal 2 mapel.
     * - Menugaskan lagi guru + kelas yang sama tidak membuat baris baru,
     *   tetapi menambah mapelnya ke baris yang sudah ada.
     */
    public function store(Request $request)
    {
        $type = $request->input('type');

        $data = $request->validate([
            'teacher_id' => [
                'required',
                'integer',
                // Hanya guru dengan data lengkap (NIP tidak wajib)
                Rule::exists('gurus', 'id')->where(function ($q) {
                    $q->whereNotNull('user_id')
                        ->whereNotNull('nama')->where('nama', '!=', '')
                        ->whereNotNull('nomor_kontak')->where('nomor_kontak', '!=', '');
                }),
            ],
            'type' => ['required', Rule::in(['homeroom', 'subject'])],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'subject_ids' => [
                'required',
                'array',
                'min:1',
                Rule::when($type === 'subject', ['max:' . self::MAKS_MAPEL_GURU]),
            ],
            'subject_ids.*' => ['integer', 'distinct', 'exists:subjects,id'],
        ], [
            'teacher_id.exists' => 'Guru tidak ditemukan atau datanya belum lengkap. Lengkapi dulu nama, akun, dan nomor kontak di Data Guru.',
            'subject_ids.required' => 'Centang minimal satu mata pelajaran.',
            'subject_ids.min' => 'Centang minimal satu mata pelajaran.',
            'subject_ids.max' => 'Guru mata pelajaran hanya boleh memegang maksimal '
                . self::MAKS_MAPEL_GURU . ' mata pelajaran di satu kelas.',
        ]);

        $subjectIds = array_map('intval', $data['subject_ids']);
        unset($data['subject_ids']);

        try {
            DB::transaction(function () use ($data, $subjectIds) {
                if ($data['type'] === 'homeroom') {
                    $this->simpanWaliKelas($data, $subjectIds);
                } else {
                    $this->simpanGuruMapel($data, $subjectIds);
                }
            });
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->with('error', 'Penugasan tersebut sudah ada.');
        }

        return redirect()
            ->route('assignments.index')
            ->with('success', 'Penugasan guru berhasil disimpan.');
    }

    /**
     * Menghapus satu penugasan. Kalau guru masih punya penugasan lain,
     * tetap berada di halaman detail guru tersebut.
     */
    public function destroy(TeacherAssignment $assignment)
    {
        $idGuru = $assignment->teacher_id;

        $assignment->delete();

        $lainnya = TeacherAssignment::where('teacher_id', $idGuru)->first();

        $tujuan = $lainnya
            ? redirect()->route('assignments.show', $lainnya)
            : redirect()->route('assignments.index');

        return $tujuan->with(
            'success',
            'Penugasan dihapus. Data monitoring yang sudah ada tetap tersimpan.'
        );
    }

    /**
     * Satu kelas tampil satu kali, dengan gabungan mapelnya.
     */
    private function kelompokkanPerKelas(Collection $penugasan): Collection
    {
        return $penugasan
            ->groupBy('classroom_id')
            ->map(function ($baris, $idKelas) {
                return [
                    'id' => (int) $idKelas,
                    'nama' => $baris->first()->classroom?->name ?? '-',
                    'wali' => $baris->contains(fn ($b) => $b->isHomeroom()),
                    'mapel' => $baris
                        ->flatMap(fn ($b) => $this->daftarMapel($b))
                        ->unique('id')
                        ->pluck('name')
                        ->values(),
                    'penugasan' => $baris->values(),
                ];
            })
            ->sortBy('nama', SORT_NATURAL)
            ->values();
    }

    /**
     * Daftar mata pelajaran sebuah penugasan.
     * Memakai tabel penghubung; data lama jatuh ke kolom subject_id.
     */
    private function daftarMapel(TeacherAssignment $assignment)
    {
        if ($assignment->subjects->isNotEmpty()) {
            return $assignment->subjects;
        }

        return $assignment->subject
            ? collect([$assignment->subject])
            : collect();
    }

    /**
     * Wali kelas: satu baris per kelas, mapel boleh banyak.
     */
    private function simpanWaliKelas(array $data, array $subjectIds): void
    {
        $waliKelasIni = TeacherAssignment::where('type', 'homeroom')
            ->where('classroom_id', $data['classroom_id'])
            ->lockForUpdate()
            ->first();

        if ($waliKelasIni && (int) $waliKelasIni->teacher_id !== (int) $data['teacher_id']) {
            throw ValidationException::withMessages([
                'classroom_id' => 'Kelas ini sudah memiliki wali kelas.',
            ]);
        }

        $dikelasLain = TeacherAssignment::where('type', 'homeroom')
            ->where('teacher_id', $data['teacher_id'])
            ->where('classroom_id', '!=', $data['classroom_id'])
            ->lockForUpdate()
            ->exists();

        if ($dikelasLain) {
            throw ValidationException::withMessages([
                'teacher_id' => 'Guru ini sudah menjadi wali kelas di kelas lain.',
            ]);
        }

        if ($waliKelasIni) {
            // Pilih lagi guru + kelas yang sama: tambahkan mapelnya saja.
            $waliKelasIni->subjects()->syncWithoutDetaching($subjectIds);

            return;
        }

        $penugasan = TeacherAssignment::create($data + ['subject_id' => null]);

        $penugasan->subjects()->sync($subjectIds);
    }

    /**
     * Guru mapel: satu baris per guru per kelas, maksimal 2 mapel.
     */
    private function simpanGuruMapel(array $data, array $subjectIds): void
    {
        $baris = TeacherAssignment::with('subjects')
            ->where('type', 'subject')
            ->where('teacher_id', $data['teacher_id'])
            ->where('classroom_id', $data['classroom_id'])
            ->lockForUpdate()
            ->get();

        // Mapel yang sudah dipegang guru ini di kelas ini
        // (termasuk data lama yang tersebar di beberapa baris).
        $sudahAda = $baris
            ->flatMap(fn ($b) => $b->subjects->pluck('id')->push($b->subject_id))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $baru = array_values(array_diff($subjectIds, $sudahAda));

        if (! $baru) {
            throw ValidationException::withMessages([
                'subject_ids' => 'Guru ini sudah memegang mata pelajaran tersebut di kelas ini.',
            ]);
        }

        if (count($sudahAda) + count($baru) > self::MAKS_MAPEL_GURU) {
            throw ValidationException::withMessages([
                'subject_ids' => 'Guru ini sudah memegang ' . count($sudahAda)
                    . ' mata pelajaran di kelas ini. Maksimal '
                    . self::MAKS_MAPEL_GURU . '.',
            ]);
        }

        if ($baris->isNotEmpty()) {
            $baris->first()->subjects()->syncWithoutDetaching($baru);

            return;
        }

        // subject_id diisi mapel pertama agar kode lama yang masih membacanya tetap jalan.
        $penugasan = TeacherAssignment::create($data + ['subject_id' => $baru[0]]);

        $penugasan->subjects()->sync($baru);
    }
}