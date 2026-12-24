<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Guru;
use App\Models\Student;
use App\Support\NamaKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KenaikanKelasController extends Controller
{
    /**
     * true  = untuk UJI COBA: siswa yang baru naik bisa langsung dinaikkan lagi.
     * false = dipakai sungguhan: harus menunggu tahun ajaran berikutnya.
     */
    private const MODE_UJI = true;

    public function index(Request $request)
    {
        $kelasSaya = self::kelasWali($request->user());
        abort_if($kelasSaya->isEmpty(), 403, 'Menu ini hanya untuk wali kelas.');

        $kelas = $kelasSaya->firstWhere('id', (int) $request->query('kelas')) ?? $kelasSaya->first();
        $tahun = $this->tahunAjaran();

        $siswa = $kelas->students()->orderBy('name')->get();
        $terakhir = $this->catatanTerakhir($siswa->pluck('id'));

        $siswa->each(function ($s) use ($terakhir, $tahun) {
            $r = $terakhir->get($s->id);

            $s->kunci = $this->terkunci($r, $tahun);
            $s->bisaBatal = $r && $r->status === 'tinggal' && $r->tahun_ajaran >= $tahun;

            $s->ket = match (true) {
                ! $r => 'Menunggu',
                $r->status === 'tinggal' => 'Tinggal kelas',
                $r->tahun_ajaran >= $tahun => 'Baru naik',
                default => 'Menunggu',
            };
        });

        // Riwayat: yang sudah naik, dan tinggal kelas dari tahun-tahun lalu
        $riwayat = DB::table('kenaikan_kelas as k')
            ->join('students as s', 's.id', '=', 'k.student_id')
            ->join('classrooms as c', 'c.id', '=', 'k.ke_classroom_id')
            ->where('k.dari_classroom_id', $kelas->id)
            ->where(fn ($q) => $q->where('k.status', 'naik')
                ->orWhere('k.tahun_ajaran', '<', $tahun))
            ->orderByDesc('k.tahun_ajaran')
            ->orderBy('s.name')
            ->get(['s.name as siswa', 'c.name as kelas', 'k.status', 'k.tahun_ajaran']);

        return view('kenaikan.index', [
            'kelasSaya' => $kelasSaya,
            'kelas'     => $kelas,
            'tujuan'    => $this->kelasTujuan($kelas),
            'siswa'     => $siswa,
            'riwayat'   => $riwayat->groupBy('tahun_ajaran'),
            'tahun'     => $tahun,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'aksi'      => ['required', 'in:naik,tinggal,batal'],
            'kelas_id'  => ['required', 'integer'],
            'tujuan_id' => ['nullable', 'required_if:aksi,naik', 'integer'],
            'pilih'     => ['required', 'array'],
            'pilih.*'   => ['integer', 'distinct'],
        ], [
            'tujuan_id.required_if' => 'Pilih dulu kelas tujuannya.',
            'pilih.required'        => 'Centang dulu siswanya.',
        ]);

        // Keamanan: guru hanya boleh memproses kelas yang ia walikan
        $kelas = self::kelasWali($request->user())->firstWhere('id', (int) $data['kelas_id']);
        abort_unless($kelas, 403);

        $aksi    = $data['aksi'];
        $tahun   = $this->tahunAjaran();
        $kembali = redirect()->route('kenaikan.index', ['kelas' => $kelas->id]);

        if ($aksi === 'batal') {
            DB::table('kenaikan_kelas')
                ->where('tahun_ajaran', '>=', $tahun)
                ->where('dari_classroom_id', $kelas->id)
                ->where('status', 'tinggal')
                ->whereIn('student_id', $data['pilih'])
                ->delete();

            return $kembali->with('success', 'Status tinggal kelas dibatalkan.');
        }

        $tujuan = $kelas;

        if ($aksi === 'naik') {
            $tujuan = $this->kelasTujuan($kelas)->firstWhere('id', (int) $data['tujuan_id']);
            abort_unless($tujuan, 422, 'Kelas tujuan harus satu tingkat di atasnya.');
        }

        $jumlah = DB::transaction(function () use ($data, $aksi, $kelas, $tujuan, $tahun, $request) {
            $ids = Student::where('classroom_id', $kelas->id)
                ->whereIn('id', $data['pilih'])
                ->lockForUpdate()->pluck('id');

            $terakhir = $this->catatanTerakhir($ids);

            $ids = $ids->reject(fn ($id) => $this->terkunci($terakhir->get($id), $tahun));

            $baris = $ids->map(function ($id) use ($terakhir, $tahun, $kelas, $tujuan, $aksi, $request) {
                $r = $terakhir->get($id);

                return [
                    'student_id'        => $id,
                    'dari_classroom_id' => $kelas->id,
                    'ke_classroom_id'   => $tujuan->id,
                    // Satu siswa hanya punya satu keputusan per tahun ajaran
                    'tahun_ajaran'      => $r ? max($tahun, $this->tahunBerikut($r->tahun_ajaran)) : $tahun,
                    'status'            => $aksi,
                    'diproses_oleh'     => $request->user()->id,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ];
            })->values()->all();

            if ($aksi === 'naik') {
                Student::whereIn('id', $ids)->update(['classroom_id' => $tujuan->id]);
            }

            DB::table('kenaikan_kelas')->insert($baris);

            return count($baris);
        });

        return $kembali->with('success', $aksi === 'naik'
            ? "{$jumlah} siswa dinaikkan ke kelas {$tujuan->name}."
            : "{$jumlah} siswa ditetapkan tinggal di kelas {$kelas->name}.");
    }

    /** Kelas yang diwalikan oleh user ini. */
    public static function kelasWali($user): Collection
    {
        $guru = $user?->guru;
        if (! $guru) {
            return collect();
        }

        return Classroom::with('homeroomAssignment.teacher')->orderBy('name')->get()
            ->filter(function ($k) use ($user, $guru) {
                $t = $k->homeroomAssignment?->teacher;

                return $t && $t->id === ($t instanceof Guru ? $guru->id : $user->id);
            })->values();
    }

    /** Keputusan kenaikan terbaru tiap siswa. */
    private function catatanTerakhir(Collection $ids): Collection
    {
        return DB::table('kenaikan_kelas')
            ->whereIn('student_id', $ids)
            ->orderBy('tahun_ajaran')
            ->orderBy('id')
            ->get()
            ->keyBy('student_id'); // yang terakhir menimpa yang lama
    }

    /** Sudah diputuskan untuk tahun ajaran ini? */
    private function terkunci(?object $r, string $tahun): bool
    {
        if (! $r || $r->tahun_ajaran < $tahun) {
            return false;
        }

        return ! (self::MODE_UJI && $r->status === 'naik');
    }

    /** Hanya kelas satu tingkat di atas kelas asal. */
    private function kelasTujuan(Classroom $asal): Collection
    {
        $tingkat = NamaKelas::tingkat($asal->name);

        if ($tingkat === null) {
            return collect();
        }

        return Classroom::with('homeroomAssignment.teacher')
            ->get()
            ->filter(fn ($k) => NamaKelas::tingkat($k->name) === $tingkat + 1)
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    private function tahunBerikut(string $tahun): string
    {
        $y = (int) substr($tahun, 0, 4) + 1;

        return $y.'/'.($y + 1);
    }

    private function tahunAjaran(): string
    {
        $y = now()->month >= 9 ? now()->year : now()->year - 1;

        return $y.'/'.($y + 1);
    }
}