<?php

namespace App\Http\Controllers;

use App\Models\OrangTua;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class OrangTuaController extends Controller
{
    /**
     * Daftar orang tua + pencarian + ringkasan.
     */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $orangTuas = OrangTua::query()
            ->with('user')
            ->withCount('children')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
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
            'total' => OrangTua::count(),
            'aktif' => OrangTua::whereHas('user', fn ($u) =>
                $u->where('status_akun', 'aktif')
            )->count(),
            'tanpa_anak' => OrangTua::doesntHave('children')->count(),
        ];

        return view('orang_tua.index', compact('orangTuas', 'stats', 'q'));
    }

    /**
     * Form tambah orang tua.
     * Jika datang dari Data User (?user_id=...), akun langsung terpilih.
     */
    public function create(Request $request)
    {
        $orangTua = new OrangTua();
        $users = $this->akunTersedia();

        $dipilih = (int) $request->query('user_id');

        if ($dipilih && $users->contains('id', $dipilih)) {
            $orangTua->user_id = $dipilih;
        }

        return view('orang_tua.form', compact('orangTua', 'users'));
    }

    /**
     * Simpan orang tua baru.
     */
    public function store(Request $request)
    {
        $validated = $this->normalize(
            $request->validate($this->rules(), $this->messages())
        );

        $orangTua = OrangTua::create($validated);

        $this->sinkronNamaAkun($orangTua);

        return redirect()
            ->route('orang-tua.show', $orangTua)
            ->with('success', 'Data orang tua berhasil ditambahkan.');
    }

    /**
     * Detail lengkap orang tua.
     */
    public function show(OrangTua $orangTua)
    {
        $orangTua->load([
            'user',
            'children' => fn ($q) => $q
                ->with('classroom')
                ->withCount(['developments', 'videos'])
                ->orderBy('name'),
        ])->loadCount('children');

        return view('orang_tua.show', compact('orangTua'));
    }

    /**
     * Form edit orang tua.
     */
    public function edit(OrangTua $orangTua)
    {
        $orangTua->load('user');

        $users = $this->akunTersedia($orangTua);

        return view('orang_tua.form', compact('orangTua', 'users'));
    }

    /**
     * Perbarui orang tua.
     */
    public function update(Request $request, OrangTua $orangTua)
    {
        $validated = $this->normalize(
            $request->validate($this->rules($orangTua), $this->messages())
        );

        $orangTua->update($validated);

        $this->sinkronNamaAkun($orangTua);

        return redirect()
            ->route('orang-tua.show', $orangTua)
            ->with('success', 'Data orang tua berhasil diperbarui.');
    }

    /**
     * Hapus orang tua (ditolak bila masih terhubung dengan siswa).
     * Akun login TIDAK ikut terhapus, sehingga bisa dihubungkan kembali.
     */
    public function destroy(OrangTua $orangTua)
    {
        if ($orangTua->children()->exists()) {
            return redirect()
                ->route('orang-tua.show', $orangTua)
                ->with('error', 'Data orang tua tidak dapat dihapus karena masih terhubung dengan siswa.');
        }

        $orangTua->delete();

        return redirect()
            ->route('orang-tua.index')
            ->with('success', 'Data orang tua berhasil dihapus. Akun login tetap tersimpan dan bisa dihubungkan kembali.');
    }

    /**
     * Akun ber-role orang_tua yang belum dipakai data orang tua lain.
     */
    private function akunTersedia(?OrangTua $orangTua = null)
    {
        $terpakai = OrangTua::query()
            ->whereNotNull('user_id')
            ->when($orangTua, fn ($q) => $q->where('id', '!=', $orangTua->id))
            ->select('user_id');

        return User::where('role', 'orang_tua')
            ->whereNotIn('id', $terpakai)
            ->orderBy('email')
            ->get();
    }

    private function rules(?OrangTua $orangTua = null): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'orang_tua'),
                Rule::unique('orang_tuas', 'user_id')->ignore($orangTua?->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nomor_kontak' => ['required', 'string', 'max:20'],
        ];
    }

    private function messages(): array
    {
        return [
            'user_id.required' => 'Akun login orang tua wajib dipilih.',
            'user_id.unique' => 'Akun tersebut sudah terhubung dengan orang tua lain.',
            'nama.required' => 'Nama orang tua wajib diisi.',
            'nomor_kontak.required' => 'Nomor kontak wajib diisi.',
            'nomor_kontak.max' => 'Nomor kontak maksimal 20 karakter.',
        ];
    }

    private function normalize(array $data): array
    {
        $data['nama'] = trim($data['nama']);
        $data['nomor_kontak'] = trim($data['nomor_kontak']);

        return $data;
    }

    /**
     * Samakan users.name dengan nama orang tua (bila kolomnya ada),
     * supaya sapaan di dashboard memakai nama asli, bukan nama dari email.
     */
    private function sinkronNamaAkun(OrangTua $orangTua): void
    {
        if ($orangTua->user_id && Schema::hasColumn('users', 'name')) {
            User::whereKey($orangTua->user_id)->update(['name' => $orangTua->nama]);
        }
    }
}