<?php

namespace App\Http\Controllers;

use App\Models\OrangTua;
use App\Models\WhatsappLog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class WaLogController extends Controller
{
    /**
     * Menampilkan riwayat pengiriman WhatsApp.
     */
    public function index(Request $request)
    {
        $query = WhatsappLog::query();

        // Pencarian nomor, isi pesan, nama anak, dan nama orang tua
        if ($request->filled('search')) {
            $search = trim($request->search);

            // Untuk log lama (tanpa student_id): cari lewat nomor orang tua yang namanya cocok
            $nomorOrtu = OrangTua::query()
                ->where('nama', 'like', "%{$search}%")
                ->whereNotNull('nomor_kontak')
                ->limit(50)
                ->pluck('nomor_kontak')
                ->flatMap(fn ($nomor) => $this->variasiNomor($nomor))
                ->unique()
                ->values()
                ->all();

            $query->where(function ($q) use ($search, $nomorOrtu) {
                $q->where('target', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($s) use ($search) {
                        $s->where('name', 'like', "%{$search}%")
                            ->orWhereHas('parents', fn ($p) =>
                                $p->where('nama', 'like', "%{$search}%")
                            );
                    });

                if ($nomorOrtu) {
                    $q->orWhereIn('target', $nomorOrtu);
                }
            });
        }

        // Filter jenis pesan
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter tanggal
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $logs = $query
            ->with(['student.classroom', 'student.parents'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Data penerima (orang tua, anak, kelas) per log, dipakai di tombol "Lihat"
        $penerima = $this->siapkanPenerima($logs->getCollection());

        // Statistik keseluruhan, tidak terpengaruh filter
        $total = WhatsappLog::count();

        $sent = WhatsappLog::where('status', 'sent')->count();

        $failed = WhatsappLog::where('status', 'failed')->count();

        $pending = WhatsappLog::where('status', 'pending')->count();

        return view('wa-logs.index', compact(
            'logs',
            'penerima',
            'total',
            'sent',
            'failed',
            'pending'
        ));
    }

    /**
     * Menghapus satu riwayat pesan.
     */
    public function destroy(Request $request, int $id)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        WhatsappLog::findOrFail($id)->delete();

        return back()->with('success', 'Riwayat pesan berhasil dihapus.');
    }

    /**
     * Menghapus seluruh riwayat pesan.
     */
    public function destroyAll(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        WhatsappLog::query()->delete();

        return redirect()
            ->route('wa-logs.index')
            ->with('success', 'Semua riwayat pesan berhasil dihapus.');
    }

    /**
     * Menyiapkan data penerima untuk setiap log. Hasilnya:
     * [ id_log => ['ortu' => 'Nama', 'anak' => [ ['nama' => ..., 'kelas' => ...], ... ]] ]
     *
     * - Log baru (ada student_id): anak itu saja, orang tuanya dari relasi parents.
     * - Log lama (tanpa student_id): dicocokkan lewat orang_tuas.nomor_kontak,
     *   lalu semua anak orang tua itu ditampilkan.
     */
    private function siapkanPenerima(Collection $logs): array
    {
        $ortuDariNomor = $this->petaOrtuDariNomor($logs);

        $hasil = [];

        foreach ($logs as $log) {
            $nomor = WhatsappLog::normalizePhone($log->target);

            // Log baru: sudah tersambung ke siswa
            if ($log->student) {
                $siswa = $log->student;

                // Utamakan orang tua yang nomornya cocok dengan nomor tujuan
                $ortu = $siswa->parents->first(
                    fn ($o) => $nomor !== '' && WhatsappLog::normalizePhone($o->nomor_kontak) === $nomor
                );

                $namaOrtu = $ortu
                    ? $ortu->nama
                    : ($siswa->parents->pluck('nama')->filter()->join(', ') ?: null);

                $hasil[$log->id] = [
                    'ortu' => $namaOrtu,
                    'anak' => [[
                        'nama'  => $siswa->name,
                        'kelas' => $siswa->classroom?->name ?? $siswa->class_name,
                    ]],
                ];

                continue;
            }

            // Log lama: cocokkan lewat nomor
            $ortu = $ortuDariNomor[$nomor] ?? null;

            if ($ortu) {
                $hasil[$log->id] = [
                    'ortu' => $ortu->nama,
                    'anak' => $ortu->children->map(fn ($s) => [
                        'nama'  => $s->name,
                        'kelas' => $s->classroom?->name ?? $s->class_name,
                    ])->values()->all(),
                ];
            }
        }

        return $hasil;
    }

    /**
     * Peta nomor HP (sudah dinormalisasi) => OrangTua beserta anak dan kelasnya.
     * Hanya dibuat jika ada log yang belum punya student_id.
     */
    private function petaOrtuDariNomor(Collection $logs): array
    {
        $dicari = $logs
            ->filter(fn ($log) => ! $log->student && $log->target)
            ->map(fn ($log) => WhatsappLog::normalizePhone($log->target))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (! $dicari) {
            return [];
        }

        $peta = [];

        OrangTua::query()
            ->whereNotNull('nomor_kontak')
            ->get(['id', 'nama', 'nomor_kontak'])
            ->each(function ($ortu) use ($dicari, &$peta) {
                $kunci = WhatsappLog::normalizePhone($ortu->nomor_kontak);

                if ($kunci !== '' && in_array($kunci, $dicari, true) && ! isset($peta[$kunci])) {
                    $peta[$kunci] = $ortu->id;
                }
            });

        if (! $peta) {
            return [];
        }

        // Ambil anak dan kelas hanya untuk orang tua yang cocok
        $lengkap = OrangTua::with('children.classroom')
            ->whereIn('id', array_values($peta))
            ->get()
            ->keyBy('id');

        return collect($peta)
            ->map(fn ($id) => $lengkap->get($id))
            ->filter()
            ->all();
    }

    /**
     * Variasi penulisan satu nomor: 62812..., +62812..., 0812...
     */
    private function variasiNomor(?string $nomor): array
    {
        $n = WhatsappLog::normalizePhone($nomor);

        if ($n === '') {
            return [];
        }

        $variasi = [$n, '+' . $n];

        if (str_starts_with($n, '62')) {
            $variasi[] = '0' . substr($n, 2);
        }

        return $variasi;
    }
}