<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class ParentController extends Controller
{
    /** Jumlah minggu pada diagram aktivitas. */
    private const ACTIVITY_WEEKS = 8;

    private const ZONA_WAKTU = 'Asia/Makassar';

    public function show(Request $request, Student $student)
    {
        $orangTua = auth()->user()->orangTua;

        abort_unless($orangTua, 403, 'Profil orang tua tidak ditemukan.');

        // Hanya anak yang terhubung dengan profil orang tua ini
        Gate::authorize('view', $student);

        $student->load('classroom.homeroomAssignment.teacher');

        $siblings = $orangTua->children()->orderBy('name')->get();

        $catatan = fn () => $student->developments()->reorder();

        // Hanya daftar tanggal dan jumlahnya, bukan isi seluruh catatan
        $dates = $catatan()
            ->selectRaw('DATE(monitoring_date) as tgl, COUNT(*) as total')
            ->groupByRaw('DATE(monitoring_date)')
            ->orderByDesc('tgl')
            ->toBase()
            ->get();

        $tahunSekarang = now(self::ZONA_WAKTU)->year;

        // Tahun yang punya catatan, ditambah tahun berjalan (muncul otomatis)
        $years = $dates
            ->map(fn ($d) => (int) substr($d->tgl, 0, 4))
            ->push($tahunSekarang)
            ->unique()
            ->sort()
            ->values();

        // Urutan pilihan: tanggal di URL, tahun di URL, lalu catatan terbaru
        $posisi = $dates->search(fn ($d) => $d->tgl === $request->query('tanggal'));
        $tahunUrl = (int) $request->query('tahun');

        // Bulan dari URL, format 2026-03
        $bulanUrl = (string) $request->query('bulan');
        $bulanValid = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulanUrl) === 1
            && $years->contains((int) substr($bulanUrl, 0, 4));

        if ($posisi === false && $bulanValid) {
            $posisi = $dates->search(fn ($d) => str_starts_with($d->tgl, $bulanUrl));
            $selected = $posisi === false ? null : $dates->get($posisi)->tgl;
            $tahunDipilih = (int) substr($bulanUrl, 0, 4);
        } elseif ($posisi === false && $years->contains($tahunUrl)) {
            $posisi = $dates->search(fn ($d) => (int) substr($d->tgl, 0, 4) === $tahunUrl);
            $selected = $posisi === false ? null : $dates->get($posisi)->tgl;
            $tahunDipilih = $tahunUrl;
        } else {
            $posisi = $posisi === false ? 0 : $posisi;
            $selected = $dates->get($posisi)?->tgl;
            $tahunDipilih = $selected ? (int) substr($selected, 0, 4) : $tahunSekarang;
        }

        $bulanAktif = $selected
            ? substr($selected, 0, 7)
            : ($bulanValid ? $bulanUrl : null);

        // ['2026-12' => daftar tanggal] untuk tahun terpilih
        $months = $dates
            ->filter(fn ($d) => (int) substr($d->tgl, 0, 4) === $tahunDipilih)
            ->groupBy(fn ($d) => substr($d->tgl, 0, 7));

        // Isi lengkap hanya untuk tanggal terpilih
        $records = $selected
            ? $catatan()
                ->with(['teacher', 'video'])
                ->whereDate('monitoring_date', $selected)
                ->orderBy('subject')
                ->get()
            : collect();

        $bySubject = $catatan()
            ->whereYear('monitoring_date', $tahunDipilih)
            ->selectRaw('subject, COUNT(*) as total')
            ->groupBy('subject')
            ->orderByDesc('total')
            ->toBase()
            ->pluck('total', 'subject');

        $jumlahVideo = $catatan()
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->whereNotNull('video_url')->where('video_url', '!=', ''))
                ->orWhereHas('video'))
            ->count();

        $mulai = now(self::ZONA_WAKTU)->startOfWeek()->subWeeks(self::ACTIVITY_WEEKS - 1);

        $activity = $this->activityByWeek(
            $catatan()->whereDate('monitoring_date', '>=', $mulai->toDateString())->get()
        );

        return view('parent.student', [
            'student'      => $student,
            'siblings'     => $siblings,
            'activity'     => $activity,
            'records'      => $records,
            'selected'     => $selected,
            'tahunDipilih' => $tahunDipilih,
            'years'        => $years,
            'months'       => $months,
            'older'        => $selected ? $dates->get($posisi + 1)?->tgl : null,
            'newer'        => $selected && $posisi > 0 ? $dates->get($posisi - 1)?->tgl : null,
            'latest'       => $dates->first()?->tgl,
            'total'        => (int) $dates->sum('total'),
            'jumlahVideo'  => $jumlahVideo,
            'bySubject'    => $bySubject,
            'bulanAktif'   => $bulanAktif,
            'bulanIni'     => now(self::ZONA_WAKTU)->format('Y-m'),
        ]);
    }

    /**
     * Jumlah catatan per minggu (Senin-Minggu).
     * Label memakai tanggal Jumat pada minggu tersebut.
     */
    private function activityByWeek($developments): array
    {
        $awalMingguIni = now(self::ZONA_WAKTU)->startOfWeek();

        $perMinggu = $developments
            ->map(fn ($item) => Carbon::parse($item->monitoring_date)->startOfWeek()->toDateString())
            ->countBy();

        $maks = max(1, (int) ($perMinggu->max() ?? 0));

        return collect(range(self::ACTIVITY_WEEKS - 1, 0))
            ->map(function ($i) use ($awalMingguIni, $perMinggu, $maks) {
                $senin  = $awalMingguIni->copy()->subWeeks($i);
                $jumlah = (int) ($perMinggu[$senin->toDateString()] ?? 0);

                return [
                    'label'   => $senin->copy()->addDays(4)->locale('id')->translatedFormat('d M'),
                    'count'   => $jumlah,
                    'percent' => (int) round($jumlah / $maks * 100),
                ];
            })
            ->all();
    }
}