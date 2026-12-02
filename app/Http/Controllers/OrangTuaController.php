<?php

namespace App\Http\Controllers;

use App\Models\OrangTua;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrangTuaController extends Controller
{
    /**
     * Menampilkan seluruh data orang tua.
     */
    public function index()
    {
        $orangTuas = OrangTua::with('user')
            ->withCount('children')
            ->orderBy('nama')
            ->paginate(10);

        return view('orang_tua.index', compact('orangTuas'));
    }

    /**
     * Menampilkan form tambah orang tua.
     */
    public function create()
    {
        $orangTua = new OrangTua();

        $users = User::where('role', 'orang_tua')
            ->whereDoesntHave('orangTua')
            ->orderBy('email')
            ->get();

        return view('orang_tua.form', compact('orangTua', 'users'));
    }

    /**
     * Menyimpan data orang tua.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'orang_tua'),
                Rule::unique('orang_tuas', 'user_id'),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nomor_kontak' => ['nullable', 'string', 'max:20'],
        ], [
            'user_id.required' => 'Akun login orang tua wajib dipilih.',
            'user_id.unique' => 'Akun tersebut sudah terhubung dengan orang tua lain.',
            'nama.required' => 'Nama orang tua wajib diisi.',
        ]);

        OrangTua::create($validated);

        return redirect()
            ->route('orang-tua.index')
            ->with('success', 'Data orang tua berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit orang tua.
     */
    public function edit(OrangTua $orangTua)
    {
        $orangTua->load('user');

        $users = User::where('role', 'orang_tua')
            ->where(function ($query) use ($orangTua) {
                $query->whereDoesntHave('orangTua')
                    ->orWhere('id', $orangTua->user_id);
            })
            ->orderBy('email')
            ->get();

        return view('orang_tua.form', compact('orangTua', 'users'));
    }

    /**
     * Memperbarui data orang tua.
     */
    public function update(Request $request, OrangTua $orangTua)
    {
        $validated = $request->validate([
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'orang_tua'),
                Rule::unique('orang_tuas', 'user_id')->ignore($orangTua->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nomor_kontak' => ['nullable', 'string', 'max:20'],
        ], [
            'user_id.required' => 'Akun login orang tua wajib dipilih.',
            'user_id.unique' => 'Akun tersebut sudah terhubung dengan orang tua lain.',
            'nama.required' => 'Nama orang tua wajib diisi.',
        ]);

        $orangTua->update($validated);

        return redirect()
            ->route('orang-tua.index')
            ->with('success', 'Data orang tua berhasil diperbarui.');
    }

    /**
     * Menghapus data orang tua.
     */
    public function destroy(OrangTua $orangTua)
    {
        if ($orangTua->children()->exists()) {
            return redirect()
                ->route('orang-tua.index')
                ->with('error', 'Data orang tua tidak dapat dihapus karena masih terhubung dengan siswa.');
        }

        $orangTua->delete();

        return redirect()
            ->route('orang-tua.index')
            ->with('success', 'Data orang tua berhasil dihapus. Akun login tetap tersimpan.');
    }
}