<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Classroom;
use App\Models\User;
use App\Services\FonnteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const WA_RULE = '/^628[0-9]{8,12}$/';

    private const WA_MESSAGE = 'Nomor WhatsApp tidak valid. Contoh: 08123456789.';

    /*
     * Nama kolom di tabel penugasan guru.
     * SESUAIKAN jika di proyek Anda berbeda.
     */
    private const ASSIGN_TEACHER_COLUMN   = 'teacher_id';
    private const ASSIGN_CLASSROOM_COLUMN = 'classroom_id';

    /**
     * Daftar user: bisa disaring berdasarkan peran (tab), kelas, dan kata kunci.
     */
    public function index(Request $request)
    {
        $role  = in_array($request->query('role'), ['admin', 'guru', 'orang_tua'], true)
            ? $request->query('role')
            : null;
        $kelas = (int) $request->query('kelas') ?: null;
        $q     = trim((string) $request->query('q'));

        $users = User::query()
            ->with(['children.classroom'])
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%");
            }))
            // Filter kelas: guru yang mengajar di kelas itu + orang tua yang anaknya di kelas itu
            ->when($kelas, fn ($query) => $query->where(function ($w) use ($kelas) {
                $w->whereIn(
                    'id',
                    Assignment::where(self::ASSIGN_CLASSROOM_COLUMN, $kelas)->pluck(self::ASSIGN_TEACHER_COLUMN)
                )->orWhereHas('children', fn ($c) => $c->where('classroom_id', $kelas));
            }))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        // Kelas yang diajar tiap guru (hanya guru yang tampil di halaman ini)
        $teacherIds = $users->getCollection()->where('role', 'guru')->pluck('id');

        $teacherClasses = Assignment::with('classroom')
            ->whereIn(self::ASSIGN_TEACHER_COLUMN, $teacherIds)
            ->get()
            ->groupBy(self::ASSIGN_TEACHER_COLUMN)
            ->map(fn ($rows) => $rows->pluck('classroom')->filter()->unique('id')->sortBy('name')->values());

        return view('users.index', [
            'users'          => $users,
            'counts'         => User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role'),
            'classrooms'     => Classroom::orderBy('name')->get(),
            'teacherClasses' => $teacherClasses,
            'role'           => $role,
            'kelas'          => $kelas,
            'q'              => $q,
        ]);
    }

    public function create()
    {
        return view('users.form', [
            'user' => new User(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'whatsapp' => FonnteService::normalizePhone($request->input('whatsapp')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8'],
            'role' => ['required', Rule::in([
                'admin',
                'guru',
                'orang_tua'
            ])],
            'whatsapp' => ['nullable', 'regex:' . self::WA_RULE],
        ], [
            'whatsapp.regex' => self::WA_MESSAGE,
        ]);

        $data['password'] = Hash::make($data['password']);

        User::create($data);

        return redirect()
            ->route('users.index')
            ->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->merge([
            'whatsapp' => FonnteService::normalizePhone($request->input('whatsapp')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'min:8'],
            'role' => ['required', Rule::in([
                'admin',
                'guru',
                'orang_tua'
            ])],
            'whatsapp' => ['nullable', 'regex:' . self::WA_RULE],
        ], [
            'whatsapp.regex' => self::WA_MESSAGE,
        ]);

        if ($user->isAdmin() && $data['role'] !== 'admin' && $this->isLastAdmin($user)) {
            return back()
                ->withInput()
                ->with('error', 'Admin terakhir tidak boleh diubah perannya.');
        }

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->isAdmin() && $this->isLastAdmin($user)) {
            return back()->with('error', 'Admin terakhir tidak boleh dihapus.');
        }

        $user->delete();

        return back()->with('success', 'User berhasil dihapus.');
    }

    private function isLastAdmin(User $user): bool
    {
        return User::where('role', 'admin')
            ->where('id', '!=', $user->id)
            ->doesntExist();
    }
}