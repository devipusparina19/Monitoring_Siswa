<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Development;
use App\Models\Guru;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RekapController extends Controller
{
    private const ZONA_WAKTU = 'Asia/Makassar';

    public function index(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:belum,sudah'],
            'guru'   => ['nullable', 'integer'],
            'kelas'  => ['nullable', 'integer'],
            'cari'   => ['nullable', 'string', 'max:100'],
            'belum'  => ['nullable', 'boolean'],
        ]);

        $hariIni = now(self::ZONA_WAKTU);
        $pekan   = $this->mingguKe($hariIni->day);
        $bulan   = $hariIni->copy()->locale('id')->translatedFormat('M');
        $minggu  = ['1–7 ' . $bulan, '8–14 ' . $bulan, '15–21 ' . $bulan, '22–' . $hariIni->daysInMonth . ' ' . $bulan];
        $isian   = $this->penilaianBulanIni($hariIni);

        $kelas = Classroom::get()->keyBy('id');
        $siswa = Student::orderBy('name')->get(['id', 'name', 'classroom_id'])->groupBy('classroom_id');

        $semua = Guru::with(['assignments.subjects', 'assignments.subject'])
            ->orderBy('nama')
            ->get()
            ->filter(fn ($g) => $g->assignments->isNotEmpty())
            ->map(function ($guru) use ($kelas, $siswa, $isian) {
                $daftar = $guru->assignments->groupBy('classroom_id')->map(fn ($tugas, $id) => [
                    'id'    => $id,
                    'nama'  => $kelas->get($id)?->name ?? '-',
                    'wali'  => $tugas->contains(fn ($t) => $t->type === 'homeroom'),
                    'mapel' => $tugas
                        ->flatMap(fn ($t) => $t->subjects->isNotEmpty() ? $t->subjects : collect([$t->subject])->filter())
                        ->pluck('name')->unique()->implode(', '),
                ])->sortBy('nama', SORT_NATURAL)->values();

                $milik = $isian->get($guru->id, collect());

                $murid = $daftar->flatMap(fn ($k) => $siswa->get($k['id'], collect())->map(function ($s) use ($k, $milik) {
                    $catatan = $milik->get($s->id, collect());

                    return [
                        'nama'     => $s->name,
                        'kelas_id' => $k['id'],
                        'kelas'    => $k['nama'],
                        'catatan'  => $catatan,
                        'minggu'   => $catatan
                            ->map(fn ($c) => $this->mingguKe((int) substr($c->monitoring_date, 8, 2)))
                            ->unique()
                            ->all(),
                    ];
                }));

                return [
                    'id'    => $guru->id,
                    'nama'  => $guru->nama,
                    'kelas' => $daftar,
                    'siswa' => $murid,
                    'total' => $murid->count(),
                    'angka' => collect(range(0, 3))
                        ->map(fn ($i) => $murid->filter(fn ($s) => in_array($i, $s['minggu'], true))->count())
                        ->all(),
                ];
            })
            ->values();

        $lengkap = fn ($g) => $g['total'] > 0 && $g['angka'][$pekan] === $g['total'];
        $belum   = fn ($g) => $g['total'] > 0 && $g['angka'][$pekan] < $g['total'];
        $data    = compact('minggu', 'pekan') + ['namaBulan' => $hariIni->copy()->locale('id')->translatedFormat('F Y')];

        if ($request->filled('guru')) {
            $guru = $semua->firstWhere('id', (int) $request->query('guru'));

            abort_unless($guru, 404);

            $cari  = trim((string) $request->query('cari'));
            $murid = $guru['siswa']
                ->when($request->query('kelas'), fn ($c, $id) => $c->where('kelas_id', (int) $id))
                ->when($cari !== '', fn ($c) => $c->filter(fn ($s) => mb_stripos($s['nama'], $cari) !== false))
                ->when($request->boolean('belum'), fn ($c) => $c->reject(fn ($s) => in_array($pekan, $s['minggu'], true)));

            return view('rekap.index', $data + ['guru' => $guru, 'daftar' => $this->halaman($murid, 25, $request)]);
        }

        $cari  = trim((string) $request->query('q'));
        $pilih = $request->query('status');

        $tampil = $semua
            ->when($cari !== '', fn ($c) => $c->filter(fn ($g) => mb_stripos($g['nama'], $cari) !== false))
            ->when($pilih === 'belum', fn ($c) => $c->filter($belum))
            ->when($pilih === 'sudah', fn ($c) => $c->filter($lengkap));

        return view('rekap.index', $data + [
            'guru'      => null,
            'daftar'    => $this->halaman($tampil, 15, $request),
            'ringkasan' => [
                'total'   => $semua->count(),
                'lengkap' => $semua->filter($lengkap)->count(),
                'belum'   => $semua->filter($belum)->count(),
            ],
        ]);
    }

    private function penilaianBulanIni($hariIni): Collection
    {
        return Development::query()
            ->whereDate('monitoring_date', '>=', $hariIni->copy()->startOfMonth()->toDateString())
            ->whereDate('monitoring_date', '<=', $hariIni->copy()->endOfMonth()->toDateString())
            ->whereHas('student', fn ($s) => $s->where(fn ($w) => $w
                ->whereColumn('students.classroom_id', 'developments.classroom_id')
                ->orWhereNull('developments.classroom_id')))
            ->whereNotExists(fn ($e) => $e->select(DB::raw(1))->from('kenaikan_kelas as kk')
                ->whereColumn('kk.student_id', 'developments.student_id')
                ->whereColumn('kk.dari_classroom_id', 'developments.classroom_id')
                ->whereColumn('kk.created_at', '>=', 'developments.created_at'))
            ->orderBy('monitoring_date')
            ->toBase()
            ->get(['teacher_id', 'student_id', 'subject', 'monitoring_date', 'ability', 'development', 'note', 'suggestion'])
            ->groupBy('teacher_id')
            ->map(fn ($milik) => $milik->groupBy('student_id'));
    }

    private function mingguKe(int $tanggal): int
    {
        return min(3, intdiv($tanggal - 1, 7));
    }

    private function halaman(Collection $isi, int $perHalaman, Request $request): LengthAwarePaginator
    {
        $halaman = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $isi->forPage($halaman, $perHalaman)->values(),
            $isi->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );
    }
}