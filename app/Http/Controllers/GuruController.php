<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GuruController extends Controller
{
    /**
     * Daftar guru + pencarian + ringkasan statistik.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $gurus = Guru::query()
            ->with('user')
            ->withCount(['assignments', 'developments', 'videos'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                        ->orWhere('nip', 'like', "%{$q}%")
                        ->orWhere('nomor_kontak', 'like', "%{$q}%")
                        ->orWhereHas('user', fn ($u) =>
                            $u->where('email', 'like', "%{$q}%")
                        );
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => Guru::count(),
            'aktif' => Guru::whereHas('user', fn ($u) =>
                $u->where('status_akun', 'aktif')
            )->count(),
            'tanpa_penugasan' => Guru::doesntHave('assignments')->count(),
        ];

        return view('gurus.index', compact('gurus', 'stats', 'q'));
    }

    /**
     * Form tambah guru.
     * Jika datang dari Data User (?user_id=...), akun langsung terpilih.
     */
    public function create(Request $request)
    {
        $guru = new Guru();
        $users = $this->akunTersedia();

        $dipilih = (int) $request->query('user_id');

        if ($dipilih && $users->contains('id', $dipilih)) {
            $guru->user_id = $dipilih;
        }

        return view('gurus.form', compact('guru', 'users'));
    }

    /**
     * Simpan guru baru.
     */
    public function store(Request $request)
    {
        $validated = $this->normalize(
            $request->validate($this->rules(), $this->messages())
        );

        $guru = Guru::create($validated);

        return redirect()
            ->route('gurus.show', $guru)
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    /**
     * Detail lengkap guru.
     */
    public function show(Guru $guru)
    {
        $guru->load(['user', 'assignments.classroom', 'assignments.subject'])
            ->loadCount(['assignments', 'developments', 'videos']);

        $latestDevelopments = $guru->developments()
            ->with('student')
            ->latest('monitoring_date')
            ->limit(5)
            ->get();

        $latestVideos = $guru->videos()
            ->latest()
            ->limit(5)
            ->get();

        return view('gurus.show', compact(
            'guru',
            'latestDevelopments',
            'latestVideos'
        ));
    }

    /**
     * Form edit guru.
     */
    public function edit(Guru $guru)
    {
        $guru->load('user');

        $users = $this->akunTersedia($guru);

        return view('gurus.form', compact('guru', 'users'));
    }

    /**
     * Perbarui guru.
     */
    public function update(Request $request, Guru $guru)
    {
        $validated = $this->normalize(
            $request->validate($this->rules($guru), $this->messages())
        );

        $guru->update($validated);

        return redirect()
            ->route('gurus.show', $guru)
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    /**
     * Hapus guru (ditolak bila masih punya data kerja).
     */
    public function destroy(Guru $guru)
    {
        $guru->loadCount(['assignments', 'developments', 'videos']);

        if (
            $guru->assignments_count > 0 ||
            $guru->developments_count > 0 ||
            $guru->videos_count > 0
        ) {
            return redirect()
                ->route('gurus.show', $guru)
                ->with('error', 'Data guru tidak dapat dihapus karena masih memiliki penugasan, monitoring, atau video.');
        }

        DB::transaction(function () use ($guru) {
            $guru->delete();
        });

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil dihapus. Akun login tetap tersimpan dan bisa dihubungkan kembali.');
    }

    /**
     * Akun ber-role guru yang belum dipakai data guru lain.
     */
    private function akunTersedia(?Guru $guru = null)
    {
        $terpakai = Guru::query()
            ->whereNotNull('user_id')
            ->when($guru, fn ($q) => $q->where('id', '!=', $guru->id))
            ->select('user_id');

        return User::where('role', 'guru')
            ->whereNotIn('id', $terpakai)
            ->orderBy('email')
            ->get();
    }

    private function rules(?Guru $guru = null): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'guru'),
                Rule::unique('gurus', 'user_id')->ignore($guru?->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nip' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('gurus', 'nip')->ignore($guru?->id),
            ],
            'nomor_kontak' => ['nullable', 'string', 'max:20'],
        ];
    }

    private function messages(): array
    {
        return [
            'user_id.required' => 'Akun login guru wajib dipilih.',
            'user_id.unique' => 'Akun login tersebut sudah terhubung dengan guru lain.',
            'nama.required' => 'Nama guru wajib diisi.',
            'nip.unique' => 'NIP sudah digunakan.',
        ];
    }

    private function normalize(array $data): array
    {
        $data['nama'] = trim($data['nama']);
        $data['nip'] = ($data['nip'] ?? null) ?: null;
        $data['nomor_kontak'] = ($data['nomor_kontak'] ?? null) ?: null;

        return $data;
    }
}