<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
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
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        }

        if ($user->role === 'admin' && $this->isLastAdmin($user)) {
            return back()->with('error', 'Admin terakhir tidak boleh dihapus.');
        }

        if ($user->guru()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena sudah terhubung ke data guru. Hapus data guru terlebih dahulu di menu Data Guru.');
        }

        if ($user->orangTua()->exists()) {
            return back()->with('error', 'Akun tidak dapat dihapus karena sudah terhubung ke data orang tua. Hapus data orang tua terlebih dahulu di menu Data Orang Tua.');
        }

        try {
            $user->delete();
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