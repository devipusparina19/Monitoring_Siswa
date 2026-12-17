<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Daftar akun login.
     */
    public function index(Request $request)
    {
        $role = in_array(
            $request->query('role'),
            ['admin', 'guru', 'orang_tua'],
            true
        ) ? $request->query('role') : null;

        $q = trim((string) $request->query('q'));

        $users = User::query()
            ->with(['guru', 'orangTua'])
            ->when($role, fn ($query) =>
                $query->where('role', $role)
            )
            ->when($q !== '', fn ($query) =>
                $query->where(function ($w) use ($q) {
                    $w->where('email', 'like', "%{$q}%")
                        ->orWhereHas('guru', fn ($g) =>
                            $g->where('nama', 'like', "%{$q}%")
                        )
                        ->orWhereHas('orangTua', fn ($o) =>
                            $o->where('nama', 'like', "%{$q}%")
                        );
                })
            )
            ->orderBy('email')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'counts' => User::selectRaw('role, COUNT(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role'),
            'guruTanpaData' => User::where('role', 'guru')
                ->whereDoesntHave('guru')
                ->count(),
            'ortuTanpaData' => User::where('role', 'orang_tua')
                ->whereDoesntHave('orangTua')
                ->count(),
            'role' => $role,
            'q' => $q,
        ]);
    }

    /**
     * Form tambah akun.
     */
    public function create()
    {
        return view('users.form', [
            'user' => new User(),
        ]);
    }

    /**
     * Simpan akun baru.
     * Role guru / orang_tua -> langsung ke form identitasnya (akun sudah terpilih).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'guru', 'orang_tua'])],
            'status_akun' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        // Dibuat lewat properti langsung agar tidak bergantung pada $fillable.
        $user = new User();

        // Kolom "name" bawaan Laravel bisa wajib diisi di database.
        // Diisi otomatis dari email, hanya bila kolomnya memang ada.
        if (Schema::hasColumn('users', 'name')) {
            $user->name = $this->namaDariEmail($data['email']);
        }

        $user->email = $data['email'];
        $user->password = Hash::make($data['password']);
        $user->role = $data['role'];
        $user->status_akun = $data['status_akun'];
        $user->save();

        if ($user->role === 'guru') {
            return redirect()
                ->route('gurus.create', ['user_id' => $user->id])
                ->with('success', 'Akun guru berhasil dibuat. Lengkapi identitas guru di bawah ini.');
        }

        if ($user->role === 'orang_tua') {
            return redirect()
                ->route('orang-tua.create', ['user_id' => $user->id])
                ->with('success', 'Akun orang tua berhasil dibuat. Lengkapi identitas orang tua di bawah ini.');
        }

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun berhasil ditambahkan.');
    }

    /**
     * Form edit akun.
     */
    public function edit(User $user)
    {
        $user->load(['guru', 'orangTua']);

        return view('users.form', compact('user'));
    }

    /**
     * Perbarui akun.
     */
    public function update(Request $request, User $user)
    {
        $user->load(['guru', 'orangTua']);

        $data = $request->validate([
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'guru', 'orang_tua'])],
            'status_akun' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ]);

        if (
            $user->role === 'admin'
            && $data['role'] !== 'admin'
            && $this->isLastAdmin($user)
        ) {
            return back()->withInput()
                ->with('error', 'Admin terakhir tidak boleh diubah perannya.');
        }

        if (
            $user->role === 'admin'
            && $data['status_akun'] === 'nonaktif'
            && $this->isLastActiveAdmin($user)
        ) {
            return back()->withInput()
                ->with('error', 'Admin aktif terakhir tidak boleh dinonaktifkan.');
        }

        // Peran dikunci selama akun masih terhubung ke data guru / orang tua.
        if ($data['role'] !== $user->role) {
            if ($user->role === 'guru' && $user->guru) {
                return back()->withInput()
                    ->with('error', 'Peran tidak dapat diubah karena akun ini sudah terhubung ke data guru. Hapus data guru terlebih dahulu di menu Data Guru.');
            }

            if ($user->role === 'orang_tua' && $user->orangTua) {
                return back()->withInput()
                    ->with('error', 'Peran tidak dapat diubah karena akun ini sudah terhubung ke data orang tua. Hapus data orang tua terlebih dahulu di menu Data Orang Tua.');
            }
        }

        $user->email = $data['email'];
        $user->role = $data['role'];
        $user->status_akun = $data['status_akun'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();
        $user->load(['guru', 'orangTua']);

        // Peran guru / orang tua tetapi identitas belum ada -> lengkapi sekarang.
        if ($user->role === 'guru' && ! $user->guru) {
            return redirect()
                ->route('gurus.create', ['user_id' => $user->id])
                ->with('success', 'Akun diperbarui. Lengkapi identitas guru agar akun ini terhubung.');
        }

        if ($user->role === 'orang_tua' && ! $user->orangTua) {
            return redirect()
                ->route('orang-tua.create', ['user_id' => $user->id])
                ->with('success', 'Akun diperbarui. Lengkapi identitas orang tua agar akun ini terhubung.');
        }

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    /**
     * Hapus akun.
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->role === 'admin' && $this->isLastAdmin($user)) {
            return back()->with('error', 'Admin terakhir tidak boleh dihapus.');
        }

        if (
            $user->role === 'admin'
            && $user->status_akun === 'aktif'
            && $this->isLastActiveAdmin($user)
        ) {
            return back()->with('error', 'Admin aktif terakhir tidak boleh dihapus.');
        }

        if ($user->guru()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena sudah terhubung ke data guru. Hapus data guru terlebih dahulu di menu Data Guru.');
        }

        if ($user->orangTua()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena sudah terhubung ke data orang tua. Hapus data orang tua terlebih dahulu di menu Data Orang Tua.');
        }

        $user->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }

    /**
     * Nama sementara dari email: budi.santoso@sekolah.id -> "Budi Santoso".
     */
    private function namaDariEmail(string $email): string
    {
        $nama = Str::of(Str::before($email, '@'))
            ->replace(['.', '_', '-', '+'], ' ')
            ->squish()
            ->title()
            ->toString();

        return $nama !== '' ? $nama : 'Pengguna';
    }

    private function isLastAdmin(User $user): bool
    {
        return ! User::where('role', 'admin')
            ->where('id', '!=', $user->id)
            ->exists();
    }

    private function isLastActiveAdmin(User $user): bool
    {
        return ! User::where('role', 'admin')
            ->where('status_akun', 'aktif')
            ->where('id', '!=', $user->id)
            ->exists();
    }
}