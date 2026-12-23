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
    public function index(Request $request)
    {
        $kelasSaya = self::kelasWali($request->user());
        abort_if($kelasSaya->isEmpty(), 403, 'Menu ini hanya untuk wali kelas.');

        $kelas = $kelasSaya->firstWhere('id', (int) $request->query('kelas')) ?? $kelasSaya->first();
        $tahun = $this->tahunAjaran();

        $siswa = $kelas->students()->orderBy('name')->get();
        $sudah = DB::table('kenaikan_kelas')->where('tahun_ajaran', $tahun)
            ->whereIn('student_id', $siswa->pluck('id'))->get()->keyBy('student_id');

        [$diproses, $belum] = $siswa->partition(fn ($s) => $sudah->has($s->id));

        // Siswa yang sudah dinaikkan dari kelas ini (semua tahun, dipisah di view)
        $sudahNaik = DB::table('kenaikan_kelas as k')
            ->join('students as s', 's.id', '=', 'k.student_id')
            ->join('classrooms as c', 'c.id', '=', 'k.ke_classroom_id')
            ->where('k.dari_classroom_id', $kelas->id)
            ->where('k.status', 'naik')
            ->orderByDesc('k.tahun_ajaran')
            ->orderBy('c.name')
            ->orderBy('s.name')
            ->get([
                's.name as siswa',
                'c.name as kelas',
                'k.tahun_ajaran',
            ]);

        $tujuan = $this->kelasTujuan($kelas);

        return view('kenaikan.index', [
            'kelasSaya' => $kelasSaya,
            'kelas'     => $kelas,
            'tujuan'    => $tujuan,
            'saran'     => $this->idDisarankan($kelas, $tujuan),
            'belum'     => $belum,
            'diproses'  => $diproses,
            'sudah'     => $sudah,
            'sudahNaik' => $sudahNaik,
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

        $aksi  = $data['aksi'];
        $tahun = $this->tahunAjaran();
        $kembali = redirect()->route('kenaikan.index', ['kelas' => $kelas->id]);

        // Batalkan status tinggal kelas: siswa kembali ke daftar menunggu
        if ($aksi === 'batal') {
            DB::table('kenaikan_kelas')->where('tahun_ajaran', $tahun)
                ->where('dari_classroom_id', $kelas->id)
                ->where('status', 'tinggal')
                ->whereIn('student_id', $data['pilih'])->delete();

            return $kembali->with('success', 'Status tinggal kelas dibatalkan.');
        }

        $tujuan = $kelas;

        if ($aksi === 'naik') {
            $tujuan = $this->kelasTujuan($kelas)->firstWhere('id', (int) $data['tujuan_id']);
            abort_unless($tujuan, 422, 'Kelas tujuan tidak valid.');
        }

        // Hanya siswa yang dicentang yang diproses; sisanya tetap menunggu
        $jumlah = DB::transaction(function () use ($data, $aksi, $kelas, $tujuan, $tahun, $request) {
            $ids = Student::where('classroom_id', $kelas->id)
                ->whereIn('id', $data['pilih'])
                ->lockForUpdate()->pluck('id');

            $terkunci = DB::table('kenaikan_kelas')->where('tahun_ajaran', $tahun)
                ->whereIn('student_id', $ids)->pluck('student_id');

            $ids = $ids->diff($terkunci);

            if ($aksi === 'naik') {
                Student::whereIn('id', $ids)->update(['classroom_id' => $tujuan->id]);
            }

            DB::table('kenaikan_kelas')->insert($ids->map(fn ($id) => [
                'student_id'        => $id,
                'dari_classroom_id' => $kelas->id,
                'ke_classroom_id'   => $tujuan->id,
                'tahun_ajaran'      => $tahun,
                'status'            => $aksi,
                'diproses_oleh'     => $request->user()->id,
                'created_at'        => now(),
                'updated_at'        => now(),
            ])->values()->all());

            return $ids->count();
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

                // relasi teacher bisa menunjuk ke model Guru atau User
                return $t && $t->id === ($t instanceof Guru ? $guru->id : $user->id);
            })->values();
    }

    /** Semua kelas di Data Kelas, kecuali kelas asal. */
    private function kelasTujuan(Classroom $asal): Collection
    {
        return Classroom::with('homeroomAssignment.teacher')
            ->whereKeyNot($asal->id)
            ->get()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /** ID kelas satu tingkat di atasnya, ditampilkan paling atas. */
    private function idDisarankan(Classroom $asal, Collection $tujuan): array
    {
        $tingkat = NamaKelas::tingkat($asal->name);

        if ($tingkat === null) {
            return [];
        }

        return $tujuan->filter(fn ($k) => NamaKelas::tingkat($k->name) === $tingkat + 1)
            ->pluck('id')->all();
    }

    /** Tahun ajaran yang sedang diakhiri / berjalan. */
    private function tahunAjaran(): string
    {
        $y = now()->month >= 9 ? now()->year : now()->year - 1;

        return $y.'/'.($y + 1);
    }
}