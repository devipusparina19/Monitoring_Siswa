<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Menampilkan daftar akun login.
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
            ->when($role, fn ($query) =>
                $query->where('role', $role)
            )
            ->when($q !== '', fn ($query) =>
                $query->where('email', 'like', "%{$q}%")
            )
            ->orderBy('email')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'counts' => User::selectRaw('role, COUNT(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role'),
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
     * Menyimpan akun baru.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
            'role' => [
                'required',
                Rule::in(['admin', 'guru', 'orang_tua']),
            ],
            'status_akun' => [
                'required',
                Rule::in(['aktif', 'nonaktif']),
            ],
        ]);

        User::create([
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'status_akun' => $data['status_akun'],
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun berhasil ditambahkan.');
    }

    /**
     * Form edit akun.
     */
    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    /**
     * Memperbarui akun.
     */
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
            'role' => [
                'required',
                Rule::in(['admin', 'guru', 'orang_tua']),
            ],
            'status_akun' => [
                'required',
                Rule::in(['aktif', 'nonaktif']),
            ],
        ]);

        if (
            $user->role === 'admin'
            && $data['role'] !== 'admin'
            && $this->isLastAdmin($user)
        ) {
            return back()
                ->withInput()
                ->with('error', 'Admin terakhir tidak boleh diubah perannya.');
        }

        if (
            $user->role === 'admin'
            && $data['status_akun'] === 'nonaktif'
            && $this->isLastActiveAdmin($user)
        ) {
            return back()
                ->withInput()
                ->with('error', 'Admin aktif terakhir tidak boleh dinonaktifkan.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    /**
     * Menghapus akun.
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()
                ->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->role === 'admin' && $this->isLastAdmin($user)) {
            return back()
                ->with('error', 'Admin terakhir tidak boleh dihapus.');
        }

        if (
            $user->role === 'admin'
            && $user->status_akun === 'aktif'
            && $this->isLastActiveAdmin($user)
        ) {
            return back()
                ->with('error', 'Admin aktif terakhir tidak boleh dihapus.');
        }

        $user->delete();

        return back()
            ->with('success', 'Akun berhasil dihapus.');
    }

    /**
     * Memeriksa apakah akun merupakan admin terakhir.
     */
    private function isLastAdmin(User $user): bool
    {
        return ! User::where('role', 'admin')
            ->where('id', '!=', $user->id)
            ->exists();
    }

    /**
     * Memeriksa apakah akun merupakan admin aktif terakhir.
     */
    private function isLastActiveAdmin(User $user): bool
    {
        return ! User::where('role', 'admin')
            ->where('status_akun', 'aktif')
            ->where('id', '!=', $user->id)
            ->exists();
    }
}