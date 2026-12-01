<?php

namespace App\Http\Controllers;

use App\Services\FonnteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    // Sama persis dengan UserController supaya format nomor konsisten
    private const WA_RULE = '/^628[0-9]{8,12}$/';

    private const WA_MESSAGE = 'Nomor WhatsApp tidak valid. Contoh: 08123456789.';

    /** Halaman profil: form identitas + form ganti kata sandi */
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    /** Simpan identitas (nama, email, nomor WhatsApp) */
    public function updateIdentity(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'whatsapp' => FonnteService::normalizePhone($request->input('whatsapp')),
        ]);

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'whatsapp' => ['nullable', 'regex:' . self::WA_RULE],
        ], [
            'name.required'  => 'Nama belum diisi. Ketik nama lengkap Anda.',
            'email.required' => 'Email belum diisi. Contoh: nama@email.com',
            'email.email'    => 'Penulisan email belum benar. Contoh: nama@email.com',
            'email.unique'   => 'Email ini sudah dipakai pengguna lain. Coba email yang berbeda.',
            'whatsapp.regex' => self::WA_MESSAGE,
        ]);

        // forceFill: tidak perlu mengubah $fillable pada model User
        $user->forceFill($data)->save();

        return redirect()->route('profile.edit')->with('success', 'Identitas berhasil disimpan ✓');
    }

    /** Ganti kata sandi (wajib mengisi kata sandi lama) */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ], [
            'current_password.required'         => 'Kata sandi lama belum diisi.',
            'current_password.current_password' => 'Kata sandi lama tidak cocok. Coba ketik ulang, tekan "Tampilkan kata sandi" untuk memeriksa.',
            'password.required'                 => 'Kata sandi baru belum diisi.',
            'password.confirmed'                => 'Ulangi kata sandi baru harus sama dengan kata sandi baru.',
            'password.different'                => 'Kata sandi baru harus berbeda dari yang lama.',
            'password.min'                      => 'Kata sandi baru minimal 8 karakter.',
            'password.letters'                  => 'Kata sandi baru harus memuat huruf.',
            'password.numbers'                  => 'Kata sandi baru harus memuat angka.',
        ]);

        // Aman walau model User memakai cast 'hashed' (tidak di-hash dua kali)
        $request->user()->forceFill(['password' => Hash::make($request->password)])->save();

        return redirect()->route('profile.edit')->with('success', 'Kata sandi berhasil diganti ✓ Gunakan kata sandi baru saat masuk berikutnya.');
    }
}