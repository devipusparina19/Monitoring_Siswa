<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Daftar akun + pencarian + filter peran.
     */
    public function index(Request $request)
    {
        $role = in_array($request->query('role'), array_keys(User::ROLES), true)
            ? $request->query('role')
            : null;

        $q = trim((string) $request->query('q'));

        $users = User::query()
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            }))
            ->orderBy('name')
            ->orderBy('email')
            ->paginate(10)
            ->withQueryString();

        $counts = User::selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('users.index', compact('users', 'counts', 'role', 'q'));
    }

    /**
     * Form tambah user.
     */
    public function create()
    {
        return view('users.form', ['user' => new User()]);
    }

    /**
     * Simpan user baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate(
            $this->rules(),
            $this->messages(),
            $this->attributes()
        );

        $user = new User();
        $user->name        = $data['name'];
        $user->email       = $data['email'];
        $user->password    = Hash::make($data['password']);
        $user->role        = $data['role'];
        $user->status_akun = 'aktif';
        $user->save();

        return redirect()
            ->route('users.show', $user)
            ->with('success', 'User berhasil ditambahkan.');
    }

    /**
     * Detail user.
     */
    public function show(User $user)
    {
        $user->load(['guru', 'orangTua']);

        return view('users.show', compact('user'));
    }

    /**
     * Form edit user.
     */
    public function edit(User $user)
    {
        $user->load(['guru', 'orangTua']);

        return view('users.form', compact('user'));
    }

    /**
     * Perbarui user.
     */
    public function update(Request $request, User $user)
    {
        $user->load(['guru', 'orangTua']);

        $data = $request->validate(
            $this->rules($user),
            $this->messages(),
            $this->attributes()
        );

        if ($data['role'] !== $user->role) {
            if ($user->id === auth()->id()) {
                return back()->withInput()
                    ->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
            }

            if ($user->role === 'admin' && $this->isLastAdmin($user)) {
                return back()->withInput()
                    ->with('error', 'Admin terakhir tidak boleh diubah perannya.');
            }

            if ($user->guru || $user->orangTua) {
                return back()->withInput()
                    ->with('error', 'Peran tidak dapat diubah karena akun ini sudah terhubung ke data guru / orang tua. Hapus data tersebut terlebih dahulu.');
            }
        }

        $user->name  = $data['name'];
        $user->email = $data['email'];
        $user->role  = $data['role'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()
            ->route('users.show', $user)
            ->with('success', 'Data user berhasil diperbarui.');
    }

    /**
     * Hapus user.
     *
     * Aturan:
     * - Tidak boleh menghapus diri sendiri / admin terakhir.
     * - Jika akun terhubung ke data guru / orang tua yang MASIH DIPAKAI
     *   (penugasan, monitoring, video, atau siswa), penghapusan ditolak
     *   supaya data riwayat tidak hilang.
     * - Jika profil guru / orang tua itu masih kosong (tidak dipakai),
     *   profil ikut terhapus otomatis bersama akun (dalam satu transaksi).
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        }

        if ($user->role === 'admin' && $this->isLastAdmin($user)) {
            return back()->with('error', 'Admin terakhir tidak boleh dihapus.');
        }

        $user->load(['guru', 'orangTua']);

        $guru     = $user->guru;
        $orangTua = $user->orangTua;

        // Cek apakah profil guru masih dipakai
        if ($guru) {
            $guru->loadCount(['assignments', 'developments', 'videos']);

            if (($guru->assignments_count + $guru->developments_count + $guru->videos_count) > 0) {
                return back()->with('error', 'Akun tidak dapat dihapus karena data gurunya masih memiliki penugasan, monitoring, atau video. Selesaikan/hapus data tersebut terlebih dahulu di menu Data Guru.');
            }
        }

        // Cek apakah profil orang tua masih dipakai
        if ($orangTua && $orangTua->children()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena data orang tuanya masih terhubung dengan siswa. Lepaskan hubungan siswa terlebih dahulu di menu Data Orang Tua.');
        }

        try {
            DB::transaction(function () use ($user, $guru, $orangTua) {
                // Profil yang tidak dipakai ikut dibersihkan otomatis
                $guru?->delete();
                $orangTua?->delete();

                $user->delete();
            });
        } catch (QueryException $e) {
            return back()->with('error', 'User tidak dapat dihapus karena masih terhubung dengan data lain.');
        }

        return redirect()
            ->route('users.index')
            ->with('success', 'User berhasil dihapus.');
    }

    /* ------------------------------------------------------------------ */

    private function rules(?User $user = null): array
    {
        return [
            'name'  => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => $user
                ? ['nullable', 'string', 'min:8', 'confirmed']
                : ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ];
    }

    private function messages(): array
    {
        return [
            'required'  => ':attribute wajib diisi.',
            'email'     => 'Format :attribute tidak valid.',
            'unique'    => ':attribute sudah dipakai akun lain.',
            'min'       => ':attribute minimal :min karakter.',
            'max'       => ':attribute maksimal :max karakter.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'in'        => ':attribute yang dipilih tidak valid.',
        ];
    }

    private function attributes(): array
    {
        return [
            'name'     => 'Nama',
            'email'    => 'Email',
            'password' => 'Kata sandi',
            'role'     => 'Peran',
        ];
    }

    private function isLastAdmin(User $user): bool
    {
        return ! User::where('role', 'admin')
            ->where('id', '!=', $user->id)
            ->exists();
    }
}