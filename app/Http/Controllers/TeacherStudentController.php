<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Development;
use App\Models\Guru;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class TeacherStudentController extends Controller
{
    /**
     * Jumlah minggu yang ditampilkan pada diagram aktivitas.
     */
    private const ACTIVITY_WEEKS = 8;

    /**
     * Menampilkan siswa yang dapat diakses oleh guru.
     */
    public function index(Request $request)
    {
        $request->validate([
            'q'            => ['nullable', 'string', 'max:100'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'scope'        => ['nullable', 'in:all,wali,mapel'],
            'gender'       => ['nullable', 'in:L,P'],
            'sort'         => ['nullable', 'in:nama,nis'],
            'per_page'     => ['nullable', 'integer', 'in:10,25,50,100'],
        ]);

        $guru = $this->getGuru($request);

        // 1. Semua penugasan guru ini
        $penugasan = TeacherAssignment::with(['subjects', 'subject'])
            ->where('teacher_id', $guru->id)
            ->get();

        // [classroom_id => ['wali' => bool, 'mapel' => [nama mapel...]]]
        $kelasInfo = $penugasan->groupBy('classroom_id')->map(function ($items) {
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

        $semuaKelasIds = $kelasInfo->keys()->map(fn ($id) => (int) $id)->all();

        $waliIds = $kelasInfo
            ->filter(fn ($info) => $info['wali'])
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->all();

        $mapelIds = $kelasInfo
            ->reject(fn ($info) => $info['wali'])
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->all();

        // 2. Jumlah siswa per kelas (untuk tab dan chip kelas)
        $jumlahPerKelas = Student::whereIn('classroom_id', $semuaKelasIds)
            ->selectRaw('classroom_id, COUNT(*) as total')
            ->groupBy('classroom_id')
            ->pluck('total', 'classroom_id');

        $stats = [
            'all'   => (int) $jumlahPerKelas->sum(),
            'wali'  => (int) $jumlahPerKelas->only($waliIds)->sum(),
            'mapel' => (int) $jumlahPerKelas->only($mapelIds)->sum(),
        ];

        // 3. Tentukan kelas yang masuk dalam tab yang dipilih
        $scope = in_array($request->query('scope'), ['wali', 'mapel'], true)
            ? $request->query('scope')
            : 'all';

        $idsDiScope = match ($scope) {
            'wali'  => $waliIds,
            'mapel' => $mapelIds,
            default => $semuaKelasIds,
        };

        $classrooms = Classroom::whereIn('id', $semuaKelasIds)
            ->orderBy('name')
            ->get();

        // 4. Query siswa
        $query = Student::query()
            ->with(['classroom', 'parents'])
            ->join('classrooms', 'classrooms.id', '=', 'students.classroom_id')
            ->select('students.*')
            ->whereIn('students.classroom_id', $idsDiScope);

        if (
            $request->filled('classroom_id')
            && in_array((int) $request->classroom_id, $idsDiScope, true)
        ) {
            $query->where('students.classroom_id', $request->classroom_id);
        }

        if ($request->filled('q')) {
            $kata = trim($request->q);

            $query->where(function ($w) use ($kata) {
                $w->where('students.name', 'like', "%{$kata}%")
                    ->orWhere('students.nis', 'like', "%{$kata}%");
            });
        }

        if ($request->filled('gender')) {
            $query->where('students.gender', $request->gender);
        }

        // 5. Urutan
        match ($request->query('sort')) {
            'nama'  => $query->orderBy('students.name'),
            'nis'   => $query->orderBy('students.nis'),
            default => $query->orderBy('classrooms.name')->orderBy('students.name'),
        };

        // 6. Pagination
        $perPage = in_array((int) $request->per_page, [10, 25, 50, 100], true)
            ? (int) $request->per_page
            : 25;

        $students = $query->paginate($perPage)->withQueryString();

        return view('teacher.students.index', compact(
            'students',
            'classrooms',
            'kelasInfo',
            'jumlahPerKelas',
            'stats',
            'scope'
        ));
    }

    /**
     * Menampilkan detail perkembangan siswa.
     */
    public function show(Request $request, Student $student)
    {
        Gate::authorize('view', $student);

        $guru = $this->getGuru($request);

        $student->load(['classroom.homeroomAssignment.teacher', 'parents']);

        $assignments = TeacherAssignment::where('teacher_id', $guru->id)
            ->where('classroom_id', $student->classroom_id)
            ->with(['subjects', 'subject'])
            ->get();

        $isHomeroom = $assignments->contains(
            fn ($assignment) => $assignment->type === 'homeroom'
        );

        // Mapel yang boleh dimonitor (pivot teacher_assignment_subject,
        // dengan cadangan kolom subject lama)
        $subjects = $assignments
            ->flatMap(function ($assignment) {
                $daftar = $assignment->subjects;

                if ($daftar->isEmpty() && $assignment->subject) {
                    $daftar = collect([$assignment->subject]);
                }

                return $daftar;
            })
            ->unique('id')
            ->sortBy('name')
            ->values();

        /*
         * Guru selalu melihat catatannya sendiri.
         * Wali kelas juga melihat catatan guru lain yang dibuat di kelas
         * siswa SEKARANG. Riwayat kelas sebelumnya tidak ikut terbawa.
         */
        $kelasId = $student->classroom_id;

        $devBase = Development::where('student_id', $student->id)
            ->where(function ($q) use ($guru, $isHomeroom, $kelasId) {
                $q->where('teacher_id', $guru->id);

                if ($isHomeroom) {
                    $q->orWhere('classroom_id', $kelasId);
                }
            });

        $videoBase = Video::where('student_id', $student->id)
            ->where(function ($q) use ($guru, $isHomeroom, $kelasId) {
                $q->where('teacher_id', $guru->id);

                if ($isHomeroom) {
                    $q->orWhereHas('development', fn ($d) => $d->where('classroom_id', $kelasId));
                }
            });

        $developmentCount = (clone $devBase)->count();
        $videoCount       = (clone $videoBase)->count();
        $lastDate         = (clone $devBase)->max('monitoring_date');

        // Catatan + video yang diinput dari form Monitoring
        $developments = (clone $devBase)
            ->with(['teacher', 'video'])
            ->latest('monitoring_date')
            ->latest('id')
            ->limit(15)
            ->get();

        $videos = (clone $videoBase)
            ->with(['teacher', 'development'])
            ->latest()
            ->latest('id')
            ->limit(10)
            ->get();

        $activity = $this->activityByWeek(clone $devBase);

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
     * Jumlah catatan monitoring per minggu (Senin-Minggu).
     * Label diisi tanggal Jumat pada minggu tersebut karena
     * penilaian dilakukan seminggu sekali setiap hari Jumat.
     */
    private function activityByWeek($devBase): array
    {
        $jumlahMinggu  = self::ACTIVITY_WEEKS;
        $awalMingguIni = now()->startOfWeek();
        $mulai         = $awalMingguIni->copy()->subWeeks($jumlahMinggu - 1);

        $perMinggu = $devBase
            ->whereDate('monitoring_date', '>=', $mulai->toDateString())
            ->pluck('monitoring_date')
            ->map(fn ($tgl) => Carbon::parse($tgl)->startOfWeek()->toDateString())
            ->countBy();

        $maks = max(1, (int) ($perMinggu->max() ?? 0));

        return collect(range($jumlahMinggu - 1, 0))
            ->map(function ($i) use ($awalMingguIni, $perMinggu, $maks) {
                $senin  = $awalMingguIni->copy()->subWeeks($i);
                $jumat  = $senin->copy()->addDays(4);
                $jumlah = (int) ($perMinggu[$senin->toDateString()] ?? 0);

                return [
                    'label'   => $jumat->locale('id')->translatedFormat('d M'),
                    'count'   => $jumlah,
                    'percent' => (int) round($jumlah / $maks * 100),
                ];
            })
            ->all();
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