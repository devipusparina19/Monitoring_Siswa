<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Development;
use App\Models\Guru;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\Video;
use App\Services\ParentNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DevelopmentController extends Controller
{
    /** Zona waktu sekolah (WITA). */
    private const ZONA_WAKTU = 'Asia/Makassar';

    public function index(Request $request)
    {
        $user = $request->user();
        $guru = $user->guru;

        $request->validate([
            'q'            => ['nullable', 'string', 'max:100'],
            'scope'        => ['nullable', 'in:all,wali,mapel'],
            'classroom_id' => ['nullable', 'integer'],
            'subject_id'   => ['nullable', 'integer'],
            'teacher_id'   => ['nullable', 'integer'],
            'date_from'    => ['nullable', 'date'],
            'tanggal'      => ['nullable', 'date_format:Y-m-d'],
        ]);

        // [classroom_id => ['wali' => bool, 'mapel' => [nama mapel...]]]
        $kelasInfo = $guru ? $this->classroomRoles($guru) : collect();

        $semuaIds = $kelasInfo->keys()->all();
        $waliIds  = $kelasInfo->filter(fn ($info) => $info['wali'])->keys()->all();
        $mapelIds = $kelasInfo->reject(fn ($info) => $info['wali'])->keys()->all();

        $scope = $request->query('scope') ?: 'all';

        // Jumlah catatan per tab
        $dasar = Development::query()->visibleTo($user)->whereHas('student');
        $diKelas = fn (array $ids) => (clone $dasar)
            ->whereHas('student', fn ($s) => $s->whereIn('classroom_id', $ids))
            ->count();

        $stats = [
            'all'   => (clone $dasar)->count(),
            'wali'  => $diKelas($waliIds),
            'mapel' => $diKelas($mapelIds),
        ];

        // Query sesuai filter, dipakai untuk tombol tanggal dan isinya
        $query = Development::query()
            ->visibleTo($user)
            ->whereHas('student', function ($s) use ($request, $scope, $waliIds, $mapelIds) {
                if ($scope !== 'all') {
                    $s->whereIn('classroom_id', $scope === 'wali' ? $waliIds : $mapelIds);
                }

                if ($request->filled('classroom_id')) {
                    $s->where('classroom_id', $request->classroom_id);
                }

                if ($request->filled('q')) {
                    $term = trim($request->q);

                    $s->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                        ->orWhere('nis', 'like', "%{$term}%"));
                }
            })
            ->when($request->subject_id, fn ($q, $v) => $q->where('subject_id', $v))
            ->when($request->teacher_id, fn ($q, $v) => $q->where('teacher_id', $v))
            ->when($request->date_from, fn ($q, $v) => $q->whereDate('monitoring_date', '>=', $v));

        // Tombol tanggal: 7 tanggal per halaman, terbaru di depan
        $dates = (clone $query)
            ->selectRaw('DATE(monitoring_date) as tgl, COUNT(*) as total')
            ->groupByRaw('DATE(monitoring_date)')
            ->orderByDesc('tgl')
            ->toBase()
            ->paginate(7)
            ->appends($request->except(['page', 'tanggal']));

        $selectedDate = $request->query('tanggal');

        if (! $selectedDate || ! (clone $query)->whereDate('monitoring_date', $selectedDate)->exists()) {
            $selectedDate = $dates->first()?->tgl;
        }

        // Catatan pada tanggal terpilih, kelas wali ditaruh paling atas
        $groups = $selectedDate
            ? (clone $query)
                ->with(['student.classroom', 'teacher', 'video'])
                ->whereDate('monitoring_date', $selectedDate)
                ->get()
                ->sortBy(fn ($d) => $d->student->name)
                ->groupBy(fn ($d) => $d->student->classroom_id)
                ->sortBy(fn ($items, $id) => [
                    ($kelasInfo->get($id)['wali'] ?? false) ? 0 : 1,
                    $items->first()->student->classroom?->name,
                ])
            : collect();

        $classrooms = $guru
            ? Classroom::whereIn('id', $semuaIds)->orderBy('name')->get()
            : Classroom::orderBy('name')->get();

        return view('developments.index', [
            'dates'        => $dates,
            'selectedDate' => $selectedDate,
            'groups'       => $groups,
            'classrooms'   => $classrooms,
            'subjects'     => Subject::orderBy('name')->get(),
            'teachers'     => Guru::orderBy('nama')->get(),
            'kelasInfo'    => $kelasInfo,
            'stats'        => $stats,
            'scope'        => $scope,
        ]);
    }

    /**
     * Form input monitoring. Siswa boleh sudah dipilih (?student=ID)
     * atau dipilih langsung di form.
     */
    public function create(Request $request)
    {
        $guru = $request->user()->guru;

        abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

        $student = null;

        if ($request->filled('student')) {
            $student = Student::with(['classroom', 'parents'])->find($request->query('student'));

            if (! $student) {
                return redirect()
                    ->route('developments.create')
                    ->with('error', 'Siswa tidak ditemukan. Silakan pilih ulang.');
            }

            Gate::authorize('view', $student);
        }

        // Kelas yang boleh dimonitor beserta mapelnya
        $kelasInfo = $this->classroomRoles($guru);

        $subjectsByClass = [];

        foreach ($kelasInfo->keys() as $classroomId) {
            $mapel = $this->allowedSubjects($guru, (int) $classroomId);

            if ($mapel->isNotEmpty()) {
                $subjectsByClass[(int) $classroomId] = $mapel
                    ->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])
                    ->values()
                    ->all();
            }
        }

        if ($student && ! isset($subjectsByClass[(int) $student->classroom_id])) {
            return redirect()
                ->route('teacher.students.show', $student)
                ->with('error', 'Anda belum memiliki penugasan mata pelajaran untuk kelas siswa ini.');
        }

        $classrooms = Classroom::whereIn('id', array_keys($subjectsByClass))
            ->orderBy('name')
            ->get();

        $students = Student::with(['classroom', 'parents'])
            ->whereIn('classroom_id', array_keys($subjectsByClass))
            ->orderBy('name')
            ->get()
            ->map(fn ($s) => [
                'id'           => $s->id,
                'name'         => $s->name,
                'nis'          => $s->nis,
                'classroom_id' => (int) $s->classroom_id,
                'class'        => $s->classroom?->name ?? '-',
                'parents'      => $s->parents
                    ->map(fn ($o) => ['nama' => $o->nama, 'telp' => $o->nomor_kontak])
                    ->values()
                    ->all(),
            ])
            ->values();

        // Daftar mapel diisi otomatis (JavaScript) setelah siswa dipilih.
        $subjects = collect();

        return view('developments.create', compact(
            'student',
            'subjects',
            'students',
            'classrooms',
            'kelasInfo',
            'subjectsByClass'
        ));
    }

    /**
     * Menyimpan monitoring lalu mengirim WhatsApp ke orang tua.
     */
    public function store(Request $request, ParentNotifier $notifier)
    {
        $data = $request->validate([
            'student_id'      => ['required', 'integer', 'exists:students,id,deleted_at,NULL'],
            'subject_id'      => ['required', 'integer', 'exists:subjects,id'],
            'monitoring_date' => $this->dateRules(),
            'ability'         => ['required', 'string', 'max:2000'],
            'development'     => ['required', 'string', 'max:2000'],
            'note'            => ['nullable', 'string', 'max:2000'],
            'suggestion'      => ['nullable', 'string', 'max:2000'],
            'video_url'       => $this->videoRules(),
        ], [
            'student_id.required' => 'Pilih siswa terlebih dahulu.',
            'video_url.regex'     => 'Tautan harus dari YouTube (youtube.com atau youtu.be).',
        ]);

        $guru = $request->user()->guru;

        abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

        $student = Student::with('classroom')->findOrFail($data['student_id']);

        abort_unless(
            $this->allowedSubjects($guru, (int) $student->classroom_id)->contains('id', (int) $data['subject_id']),
            403,
            'Anda tidak berwenang memonitor siswa atau mata pelajaran ini.'
        );

        $subject = Subject::findOrFail($data['subject_id']);

        $development = DB::transaction(function () use ($data, $guru, $subject) {
            $development = Development::create([
                'student_id'      => $data['student_id'],
                'teacher_id'      => $guru->id,
                'subject_id'      => $subject->id,
                'subject'         => $subject->name,
                'monitoring_date' => $data['monitoring_date'],
                'ability'         => $data['ability'],
                'development'     => $data['development'],
                'note'            => $data['note'] ?? null,
                'suggestion'      => $data['suggestion'] ?? null,
            ]);

            $development->forceFill(['video_url' => $data['video_url'] ?? null])->save();

            $this->syncVideo($development);

            return $development;
        });

        // Notifikasi dikirim setelah transaksi berhasil.
        $summary = $notifier->notify(
            $student,
            'development',
            $this->buildMessage($student, $development, $guru, false)
        );

        return redirect()
            ->route('developments.show', $development)
            ->with('success', 'Monitoring berhasil disimpan. ' . ParentNotifier::describe($summary));
    }

    public function show(Request $request, Development $development)
    {
        // Hanya catatan yang boleh dilihat oleh pengguna ini.
        $development = Development::visibleTo($request->user())
            ->with(['student.classroom', 'teacher', 'video'])
            ->findOrFail($development->id);

        return view('developments.show', compact('development'));
    }

    public function edit(Request $request, Development $development)
    {
        Gate::authorize('update', $development);

        // parents dimuat agar form edit bisa menampilkan penerima WhatsApp.
        $development->load('student.classroom', 'student.parents');

        $guru = $request->user()->guru;

        abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

        $subjects = $this->allowedSubjects($guru, (int) $development->student->classroom_id);

        return view('developments.edit', compact('development', 'subjects'));
    }

    /**
     * Memperbarui monitoring lalu mengirim ulang WhatsApp ke orang tua.
     */
    public function update(Request $request, Development $development, ParentNotifier $notifier)
    {
        Gate::authorize('update', $development);

        $data = $request->validate([
            'subject_id'      => ['required', 'integer', 'exists:subjects,id'],
            'monitoring_date' => $this->dateRules(),
            'ability'         => ['required', 'string', 'max:2000'],
            'development'     => ['required', 'string', 'max:2000'],
            'note'            => ['nullable', 'string', 'max:2000'],
            'suggestion'      => ['nullable', 'string', 'max:2000'],
            'video_url'       => $this->videoRules(),
        ], [
            'video_url.regex' => 'Tautan harus dari YouTube (youtube.com atau youtu.be).',
        ]);

        $guru = $request->user()->guru;

        abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

        $development->loadMissing('student.classroom');

        abort_unless(
            $this->allowedSubjects($guru, (int) $development->student->classroom_id)->contains('id', (int) $data['subject_id']),
            403,
            'Anda tidak berwenang untuk mata pelajaran ini.'
        );

        $subject = Subject::findOrFail($data['subject_id']);

        DB::transaction(function () use ($development, $data, $subject) {
            $development->update([
                'subject_id'      => $subject->id,
                'subject'         => $subject->name,
                'monitoring_date' => $data['monitoring_date'],
                'ability'         => $data['ability'],
                'development'     => $data['development'],
                'note'            => $data['note'] ?? null,
                'suggestion'      => $data['suggestion'] ?? null,
            ]);

            $development->forceFill(['video_url' => $data['video_url'] ?? null])->save();

            $this->syncVideo($development);
        });

        $development->refresh();

        $summary = $notifier->notify(
            $development->student,
            'development',
            $this->buildMessage($development->student, $development, $guru, true)
        );

        return redirect()
            ->route('developments.show', $development)
            ->with('success', 'Data perkembangan berhasil diperbarui. ' . ParentNotifier::describe($summary));
    }

    /**
     * Menghapus monitoring. Videonya ikut terhapus (event deleting di model).
     */
    public function destroy(Request $request, Development $development)
    {
        Gate::authorize('delete', $development);

        $studentId = $development->student_id;

        $development->delete();

        if ($request->input('from') === 'student') {
            return redirect()
                ->route('teacher.students.show', $studentId)
                ->with('success', 'Catatan monitoring dan video rekomendasinya berhasil dihapus.');
        }

        return redirect()
            ->route('developments.index')
            ->with('success', 'Data perkembangan dan video rekomendasinya berhasil dihapus.');
    }

    /** Tanggal monitoring tidak boleh melewati hari ini menurut WITA. */
    private function dateRules(): array
    {
        return [
            'required',
            'date',
            'before_or_equal:' . now(self::ZONA_WAKTU)->toDateString(),
        ];
    }

    /** Aturan validasi link video YouTube. */
    private function videoRules(): array
    {
        return [
            'nullable',
            'url',
            'max:255',
            'regex:~^https?://(www\.|m\.)?(youtube\.com|youtu\.be)/~i',
            function ($attribute, $value, $fail) {
                if ($value && ! Video::extractYoutubeId($value)) {
                    $fail('Tautan video YouTube tidak valid.');
                }
            },
        ];
    }

    /**
     * Samakan tabel videos dengan developments.video_url.
     * Video dari "Rekomendasi Video" (development_id kosong) tidak disentuh.
     */
    private function syncVideo(Development $development): void
    {
        $existing  = Video::where('development_id', $development->id)->first();
        $url       = $development->video_url;
        $youtubeId = Video::extractYoutubeId($url);

        if (! $url || ! $youtubeId) {
            $existing?->delete();

            return;
        }

        $attributes = [
            'teacher_id'       => $development->teacher_id,
            'title'            => 'Video ' . $development->subject,
            'youtube_url'      => $url,
            'youtube_video_id' => $youtubeId,
            'material'         => $development->subject,
            'description'      => null,
        ];

        if ($existing) {
            // Hindari bentrok unique (student_id + youtube_video_id)
            Video::where('student_id', $development->student_id)
                ->where('youtube_video_id', $youtubeId)
                ->where('id', '!=', $existing->id)
                ->delete();

            $existing->update($attributes);

            return;
        }

        Video::updateOrCreate(
            [
                'student_id'       => $development->student_id,
                'youtube_video_id' => $youtubeId,
            ],
            $attributes + ['development_id' => $development->id]
        );
    }

    /**
     * Peran guru di tiap kelas.
     * Hasil: [classroom_id => ['wali' => bool, 'mapel' => [nama mapel...]]]
     */
    private function classroomRoles(Guru $guru): Collection
    {
        return TeacherAssignment::with(['subjects', 'subject'])
            ->where('teacher_id', $guru->id)
            ->get()
            ->groupBy('classroom_id')
            ->map(function ($items) {
                $mapel = $items
                    ->flatMap(function ($a) {
                        $daftar = $a->subjects;

                        if ($daftar->isEmpty() && $a->subject) {
                            $daftar = collect([$a->subject]);
                        }

                        return $daftar;
                    })
                    ->unique('id')
                    ->pluck('name')
                    ->sort()
                    ->values()
                    ->all();

                return [
                    'wali'  => $items->contains(fn ($a) => $a->type === 'homeroom'),
                    'mapel' => $mapel,
                ];
            });
    }

    /**
     * Mapel yang boleh dimonitor guru pada satu kelas.
     * Wali kelas tanpa mapel khusus boleh memonitor semua mapel.
     */
    private function allowedSubjects(Guru $guru, int $classroomId): Collection
    {
        $assignments = TeacherAssignment::with(['subjects', 'subject'])
            ->where('teacher_id', $guru->id)
            ->where('classroom_id', $classroomId)
            ->get();

        $subjects = $assignments
            ->flatMap(function ($a) {
                $daftar = $a->subjects;

                if ($daftar->isEmpty() && $a->subject) {
                    $daftar = collect([$a->subject]);
                }

                return $daftar;
            })
            ->unique('id')
            ->sortBy('name')
            ->values();

        $isHomeroom = $assignments->contains(fn ($a) => $a->type === 'homeroom');

        if ($subjects->isEmpty() && $isHomeroom) {
            return Subject::orderBy('name')->get();
        }

        return $subjects;
    }

    /**
     * Pesan WhatsApp untuk orang tua. Jam memakai WITA.
     */
    private function buildMessage(Student $student, Development $development, Guru $guru, bool $isUpdate = false): string
    {
        $dikirim  = now(self::ZONA_WAKTU)->locale('id');
        $tglKirim = $dikirim->translatedFormat('l, d F Y');
        $jamKirim = $dikirim->format('H.i') . ' WITA';

        $tglNilai = $development->monitoring_date->copy()->locale('id')->translatedFormat('l, d F Y');
        $namaGuru = $guru->nama ?: ($development->teacher?->nama ?? 'Guru');
        $adaVideo = filled($development->video_url);

        $pesan = "Assalamu'alaikum Wr. Wb. 🙏\n\n";
        $pesan .= "Bapak/Ibu orang tua/wali dari ananda *{$student->name}*,\n\n";

        $pesan .= $isUpdate
            ? "Catatan belajar ananda baru saja *diperbaiki* oleh guru. Yuk, dilihat lagi. ✏️\n\n"
            : "Ada *kabar belajar terbaru* tentang ananda dari sekolah. 📖\n\n";

        $pesan .= "📚 Pelajaran: *{$development->subject}*\n";
        $pesan .= "👩‍🏫 Guru: {$namaGuru}\n";
        $pesan .= "🗓️ Dinilai: {$tglNilai}\n";

        if ($adaVideo) {
            $pesan .= "🎬 Ada video belajar dari guru\n";
        }

        $pesan .= "\n*Cara melihatnya:*\n";
        $pesan .= "1️⃣ Tekan alamat website di bawah ini\n";
        $pesan .= "2️⃣ Isi email dan kata sandi (password), lalu masuk\n";
        $pesan .= "3️⃣ Cari nama ananda, lalu baca catatannya\n";

        if ($adaVideo) {
            $pesan .= "4️⃣ Tekan videonya dan tonton bersama ananda\n";
        }

        $pesan .= "\n👉 " . route('login') . "\n\n";
        $pesan .= "Kalau bingung atau lupa kata sandi, tidak apa-apa. Silakan tanya wali kelas. 😊\n\n";
        $pesan .= "Terima kasih sudah menemani ananda belajar. Semangat! 💪\n\n";
        $pesan .= "Wassalamu'alaikum Wr. Wb.\n";
        $pesan .= "*UPTD SDN Kandangan Baru*\n";
        $pesan .= "_Dikirim {$tglKirim}, pukul {$jamKirim}_";

        return $pesan;
    }
}