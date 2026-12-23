<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Development;
use App\Models\Guru;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Models\Video;
use App\Services\ParentNotifier;
use Illuminate\Database\Eloquent\Builder;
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

        // Mode: "sedang diajar" (bawaan) atau "riwayat" (arsip)
        $arsip = $request->boolean('arsip');
        $tahun = $arsip ? (int) $request->query('tahun') : 0;
        $pilihFolder = $arsip && ! ($tahun && $request->filled('classroom_id'));
        $scope = $arsip ? 'all' : ($request->query('scope') ?: 'all');

        // Jumlah catatan per tab (dihitung dari kelas saat catatan dibuat)
        $jumlahAktif = $this->pisahArsip($this->catatanTerlihat($user)->whereHas('student'), false)->count();
        $jumlahArsip = $this->pisahArsip($this->catatanTerlihat($user)->whereHas('student'), true)->count();
        $dasar = $this->pisahArsip($this->catatanTerlihat($user)->whereHas('student'), false);
        $diKelas = fn (array $ids) => (clone $dasar)
            ->whereIn('developments.classroom_id', $ids)
            ->count();

        $stats = [
            'all'   => (clone $dasar)->count(),
            'wali'  => $diKelas($waliIds),
            'mapel' => $diKelas($mapelIds),
        ];

        // Query sesuai filter, dipakai untuk tombol tanggal dan isinya
        $query = $this->catatanTerlihat($user)
            ->whereHas('student', function ($s) use ($request) {
                if ($request->filled('q')) {
                    $term = trim($request->q);

                    $s->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                        ->orWhere('nis', 'like', "%{$term}%"));
                }
            })
            ->when($scope !== 'all', fn ($q) => $q->whereIn('developments.classroom_id', $scope === 'wali' ? $waliIds : $mapelIds))
            ->when($request->classroom_id, fn ($q, $v) => $q->where('developments.classroom_id', $v))
            ->when($request->subject_id, fn ($q, $v) => $q->where('subject_id', $v))
            ->when($request->teacher_id, fn ($q, $v) => $q->where('teacher_id', $v))
            ->when($request->date_from, fn ($q, $v) => $q->whereDate('monitoring_date', '>=', $v));

        $this->pisahArsip($query, $arsip);

        if ($tahun) {
            $query->whereBetween(DB::raw('DATE(monitoring_date)'), ["{$tahun}-07-01", ($tahun + 1) . '-06-30']);
        }

        // Daftar "map" riwayat: satu map per tahun ajaran dan kelas
        $folders = $pilihFolder
            ? (clone $query)
                ->selectRaw('developments.classroom_id as kelas_id,
                    CASE WHEN MONTH(monitoring_date) >= 7 THEN YEAR(monitoring_date) ELSE YEAR(monitoring_date) - 1 END as tahun,
                    COUNT(*) as catatan, COUNT(DISTINCT student_id) as siswa')
                ->groupBy('kelas_id', 'tahun')
                ->orderByDesc('tahun')
                ->toBase()
                ->get()
                ->groupBy('tahun')
            : collect();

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

        $semuaKelas = Classroom::all()->keyBy('id');

        // Catatan pada tanggal terpilih, kelas wali ditaruh paling atas
        $groups = $selectedDate
            ? (clone $query)
                ->with(['student.classroom', 'teacher', 'video'])
                ->whereDate('monitoring_date', $selectedDate)
                ->get()
                ->each(fn ($d) => $this->pakaiKelasCatatan($d, $semuaKelas))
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
            'arsip'        => $arsip,
            'tahun'        => $tahun,
            'pilihFolder'  => $pilihFolder,
            'folders'      => $folders,
            'semuaKelas'   => $semuaKelas,
            'jumlahAktif'  => $jumlahAktif,
            'jumlahArsip'  => $jumlahArsip,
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

        $development = DB::transaction(function () use ($data, $guru, $subject, $student) {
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

            // classroom_id = kelas siswa saat catatan dibuat (tidak berubah walau naik kelas)
            $development->forceFill([
                'video_url'    => $data['video_url'] ?? null,
                'classroom_id' => $student->classroom_id,
            ])->save();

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
        $development = $this->catatanTerlihat($request->user())
            ->with(['student.classroom', 'teacher', 'video'])
            ->findOrFail($development->id);

        $this->pakaiKelasCatatan($development, Classroom::all()->keyBy('id'));

        return view('developments.show', compact('development'));
    }

    public function edit(Request $request, Development $development)
    {
        $this->pastikanTerlihat($request->user(), $development);
        Gate::authorize('update', $development);
        $this->pastikanBelumDiarsipkan($development);

        // parents dimuat agar form edit bisa menampilkan penerima WhatsApp.
        $development->load('student.classroom', 'student.parents');

        $guru = $request->user()->guru;

        abort_unless($guru, 403, 'Profil guru tidak ditemukan.');

        $subjects = $this->allowedSubjects($guru, $this->kelasCatatan($development));

        return view('developments.edit', compact('development', 'subjects'));
    }

    /**
     * Memperbarui monitoring lalu mengirim ulang WhatsApp ke orang tua.
     */
    public function update(Request $request, Development $development, ParentNotifier $notifier)
    {
        $this->pastikanTerlihat($request->user(), $development);
        Gate::authorize('update', $development);
        $this->pastikanBelumDiarsipkan($development);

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
            $this->allowedSubjects($guru, $this->kelasCatatan($development))->contains('id', (int) $data['subject_id']),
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
        $this->pastikanTerlihat($request->user(), $development);
        Gate::authorize('delete', $development);
        $this->pastikanBelumDiarsipkan($development);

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

    /**
     * Catatan yang boleh dilihat.
     * Guru: catatan buatannya sendiri (tetap tersimpan walau siswa sudah naik),
     * atau, bila ia wali kelas, catatan yang dibuat di kelasnya untuk siswa
     * yang masih di kelas itu. Riwayat kelas lama tidak ikut ke guru baru.
     */
    private function catatanTerlihat(User $user): Builder
    {
        $guru = $user->guru;

        if (! $guru) {
            return Development::query()->visibleTo($user);
        }

        $waliIds = $this->classroomRoles($guru)->filter(fn ($i) => $i['wali'])->keys()->all();

        return Development::query()->where(function ($q) use ($guru, $waliIds) {
            $q->where('developments.teacher_id', $guru->id)
                ->orWhere(function ($w) use ($waliIds) {
                    $w->whereIn('developments.classroom_id', $waliIds)
                        ->whereHas('student', fn ($s) => $s->whereColumn('students.classroom_id', 'developments.classroom_id'));
                });
        });
    }

    /**
     * Arsip = siswa sudah diproses kenaikan (naik/tinggal) dari kelas catatan itu
     * sesudah catatan dibuat, atau siswa sudah tidak di kelas tersebut.
     */
    private function pisahArsip(Builder $query, bool $arsip): Builder
    {
        $diarsipkan = function ($q) {
            $q->whereExists(fn ($e) => $e->select(DB::raw(1))->from('kenaikan_kelas as kk')
                ->whereColumn('kk.student_id', 'developments.student_id')
                ->whereColumn('kk.dari_classroom_id', 'developments.classroom_id')
                ->whereColumn('kk.created_at', '>=', 'developments.created_at'))
              ->orWhereHas('student', fn ($s) => $s->whereColumn('students.classroom_id', '!=', 'developments.classroom_id'));
        };

        return $arsip ? $query->where($diarsipkan) : $query->whereNot($diarsipkan);
    }

    private function pastikanBelumDiarsipkan(Development $development): void
    {
        abort_if(
            $this->pisahArsip(Development::query()->whereKey($development->id), true)->exists(),
            403,
            'Catatan ini sudah masuk riwayat dan hanya bisa dilihat.'
        );
    }

    private function pastikanTerlihat(User $user, Development $development): void
    {
        abort_unless($this->catatanTerlihat($user)->whereKey($development->id)->exists(), 404);
    }

    private function kelasCatatan(Development $development): int
    {
        return (int) ($development->classroom_id ?? $development->student->classroom_id);
    }

    /** Tampilkan catatan di bawah kelas saat dicatat, bukan kelas siswa sekarang. */
    private function pakaiKelasCatatan(Development $development, Collection $semuaKelas): void
    {
        $kelas = $semuaKelas->get($development->classroom_id);

        if (! $kelas || ! $development->student) {
            return;
        }

        // Disalin supaya data siswa asli tidak ikut berubah
        $siswa = clone $development->student;
        $siswa->classroom_id = $kelas->id;
        $siswa->setRelation('classroom', $kelas);

        $development->setRelation('student', $siswa);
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