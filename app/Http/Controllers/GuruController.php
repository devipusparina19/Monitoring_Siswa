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
     * Menampilkan seluruh data guru.
     */
    public function index()
    {
        $gurus = Guru::with('user')
            ->withCount('assignments')
            ->orderBy('nama')
            ->paginate(10);

        return view('gurus.index', compact('gurus'));
    }

    /**
     * Menampilkan form tambah guru.
     */
    public function create()
    {
        $guru = new Guru();

        $users = User::where('role', 'guru')
            ->whereDoesntHave('guru')
            ->orderBy('email')
            ->get();

        return view('gurus.form', compact('guru', 'users'));
    }

    /**
     * Menyimpan data guru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'guru'),
                Rule::unique('gurus', 'user_id'),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50', 'unique:gurus,nip'],
            'nomor_kontak' => ['nullable', 'string', 'max:20'],
        ], [
            'user_id.required' => 'Akun login guru wajib dipilih.',
            'user_id.unique' => 'Akun login tersebut sudah terhubung dengan guru lain.',
            'nama.required' => 'Nama guru wajib diisi.',
            'nip.unique' => 'NIP sudah digunakan.',
        ]);

        Guru::create($validated);

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit guru.
     */
    public function edit(Guru $guru)
    {
        $guru->load('user');

        $users = User::where('role', 'guru')
            ->where(function ($query) use ($guru) {
                $query->whereDoesntHave('guru')
                    ->orWhere('id', $guru->user_id);
            })
            ->orderBy('email')
            ->get();

        return view('gurus.form', compact('guru', 'users'));
    }

    /**
     * Memperbarui data guru.
     */
    public function update(Request $request, Guru $guru)
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'guru'),
                Rule::unique('gurus', 'user_id')->ignore($guru->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nip' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('gurus', 'nip')->ignore($guru->id),
            ],
            'nomor_kontak' => ['nullable', 'string', 'max:20'],
        ], [
            'user_id.required' => 'Akun login guru wajib dipilih.',
            'user_id.unique' => 'Akun login tersebut sudah terhubung dengan guru lain.',
            'nama.required' => 'Nama guru wajib diisi.',
            'nip.unique' => 'NIP sudah digunakan.',
        ]);

        $guru->update($validated);

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    /**
     * Menghapus data guru.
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
                ->route('gurus.index')
                ->with('error', 'Data guru tidak dapat dihapus karena masih memiliki penugasan, monitoring, atau video.');
        }

        DB::transaction(function () use ($guru) {
            $guru->delete();
        });

        return redirect()
            ->route('gurus.index')
            ->with('success', 'Data guru berhasil dihapus. Akun login tetap tersimpan.');
    }
}