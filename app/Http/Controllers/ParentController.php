<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class ParentController extends Controller
{
    /**
     * Jumlah minggu yang ditampilkan pada diagram aktivitas.
     */
    private const ACTIVITY_WEEKS = 8;

    public function show(Student $student)
    {
        $orangTua = auth()->user()->orangTua;

        abort_unless($orangTua, 403, 'Profil orang tua tidak ditemukan.');

        // Hanya anak yang terhubung dengan profil orang tua ini
        Gate::authorize('view', $student);

        // Video ikut dimuat di dalam tiap catatan perkembangan
        $student->load([
            'classroom.homeroomAssignment.teacher',
            'developments' => fn ($query) => $query
                ->with(['teacher', 'video'])
                ->latest('monitoring_date')
                ->latest('id'),
        ]);

        // Daftar anak (untuk pemilih anak)
        $siblings = $orangTua->children()
            ->orderBy('name')
            ->get();

        $activity = $this->activityByWeek($student->developments);

        return view('parent.student', compact(
            'student',
            'siblings',
            'activity'
        ));
    }

    /**
     * Jumlah catatan per minggu (Senin-Minggu), sama dengan halaman guru.
     * Label diisi tanggal Jumat pada minggu tersebut karena
     * penilaian dilakukan seminggu sekali setiap hari Jumat.
     */
    private function activityByWeek($developments): array
    {
        $jumlahMinggu  = self::ACTIVITY_WEEKS;
        $awalMingguIni = now()->startOfWeek();
        $mulai         = $awalMingguIni->copy()->subWeeks($jumlahMinggu - 1);

        $perMinggu = $developments
            ->filter(fn ($item) => Carbon::parse($item->monitoring_date)->greaterThanOrEqualTo($mulai))
            ->map(fn ($item) => Carbon::parse($item->monitoring_date)->startOfWeek()->toDateString())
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
}