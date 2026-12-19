<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuruController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $gurus = Guru::query()
            ->with(['user', 'assignments.classroom'])
            ->withCount(['assignments', 'developments', 'videos'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                      ->orWhere('nip', 'like', "%{$q}%")
                      ->orWhere('nomor_kontak', 'like', "%{$q}%")
                      ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$q}%"));
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total'           => Guru::count(),
            'aktif'           => Guru::whereHas('user', fn ($u) => $u->where('status_akun', 'aktif'))->count(),
            // NIP tidak wajib, jadi tidak ikut menentukan "belum lengkap"
            'belum_lengkap'   => Guru::belumLengkap()->count(),
            'tanpa_penugasan' => Guru::doesntHave('assignments')->count(),
        ];

        return view('gurus.index', compact('gurus', 'stats', 'q'));
    }

    public function create(): View
    {
        return view('gurus.form', [
            'guru'  => new Guru(),
            'users' => $this->akunTersedia(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        Guru::create($data);

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil ditambahkan dan otomatis tersedia di halaman Penugasan Guru.');
    }

    public function show(Guru $guru): View
    {
        $guru->load(['user', 'assignments.classroom'])
             ->loadCount(['assignments', 'developments', 'videos']);

        $latestDevelopments = $guru->developments()
            ->with('student')
            ->latest('monitoring_date')
            ->latest('id')
            ->limit(5)
            ->get();

        $latestVideos = $guru->videos()
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('gurus.show', compact('guru', 'latestDevelopments', 'latestVideos'));
    }

    public function edit(Guru $guru): View
    {
        return view('gurus.form', [
            'guru'  => $guru,
            'users' => $this->akunTersedia($guru),
        ]);
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $data = $this->validated($request, $guru);

        $guru->update($data);

        return redirect()
            ->route('gurus.show', $guru)
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        $guru->loadCount(['assignments', 'developments', 'videos']);

        $dipakai = ($guru->assignments_count + $guru->developments_count + $guru->videos_count) > 0;

        if ($dipakai) {
            return redirect()
                ->route('gurus.index')
                ->with('error', 'Guru tidak dapat dihapus karena masih memiliki penugasan, monitoring, atau video.');
        }

        $guru->delete();

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil dihapus.');
    }

    /**
     * Akun berperan guru yang belum terhubung ke data guru mana pun.
     * Saat edit, akun milik guru itu sendiri tetap ikut ditampilkan.
     */
    private function akunTersedia(?Guru $guru = null)
    {
        return User::query()
            ->where('role', 'guru')
            ->where(function ($q) use ($guru) {
                $q->whereDoesntHave('guru');

                if ($guru?->user_id) {
                    $q->orWhere('id', $guru->user_id);
                }
            })
            ->orderBy('email')
            ->get();
    }

    private function validated(Request $request, ?Guru $guru = null): array
    {
        return $request->validate([
            'user_id' => [
                'required',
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
            // Wajib diisi supaya guru langsung bisa dipakai di Penugasan (NIP tetap opsional)
            'nomor_kontak' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
        ], [
            'user_id.required' => 'Akun login wajib dipilih.',
            'user_id.exists'   => 'Akun yang dipilih tidak valid.',
            'user_id.unique'   => 'Akun ini sudah terhubung dengan guru lain.',
            'nama.required'    => 'Nama guru wajib diisi.',
            'nip.unique'       => 'NIP ini sudah terdaftar.',
            'nomor_kontak.required' => 'Nomor kontak wajib diisi.',
            'nomor_kontak.regex' => 'Nomor kontak hanya boleh berisi angka, spasi, +, -, dan tanda kurung.',
        ]);
    }
}