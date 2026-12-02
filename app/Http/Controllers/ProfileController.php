<?php

namespace App\Http\Controllers;

use App\Services\FonnteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const WA_RULE = '/^628[0-9]{8,12}$/';

    private const WA_MESSAGE = 'Nomor WhatsApp tidak valid. Contoh: 08123456789.';

    /**
     * Halaman profil akun dan identitas.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        $profile = match ($user->role) {
            'guru' => $user->guru,
            'orang_tua' => $user->orangTua,
            default => null,
        };

        return view('profile.edit', compact('user', 'profile'));
    }

    /**
     * Simpan email akun dan identitas profil.
     */
    public function updateIdentity(Request $request): RedirectResponse
    {
        $user = $request->user();

        $hasProfile = in_array($user->role, ['guru', 'orang_tua'], true);

        if ($hasProfile) {
            $request->merge([
                'whatsapp' => FonnteService::normalizePhone(
                    $request->input('whatsapp')
                ),
            ]);
        }

        $rules = [
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];

        $messages = [
            'email.required' => 'Email belum diisi. Contoh: nama@email.com',
            'email.email' => 'Penulisan email belum benar. Contoh: nama@email.com',
            'email.unique' => 'Email ini sudah dipakai pengguna lain. Coba email yang berbeda.',
        ];

        if ($hasProfile) {
            $rules['name'] = ['required', 'string', 'max:100'];
            $rules['whatsapp'] = ['nullable', 'regex:' . self::WA_RULE];

            $messages['name.required'] = 'Nama belum diisi. Ketik nama lengkap Anda.';
            $messages['whatsapp.regex'] = self::WA_MESSAGE;
        }

        $data = $request->validate($rules, $messages);

        DB::transaction(function () use ($user, $data, $hasProfile) {
            // Email hanya disimpan di tabel users.
            $user->update([
                'email' => $data['email'],
            ]);

            if (!$hasProfile) {
                return;
            }

            // Identitas disimpan di tabel profil sesuai peran.
            if ($user->role === 'guru') {
                $profile = $user->guru;

                abort_unless($profile, 403, 'Profil guru tidak ditemukan.');
            } else {
                $profile = $user->orangTua;

                abort_unless($profile, 403, 'Profil orang tua tidak ditemukan.');
            }

            $profile->update([
                'nama' => $data['name'],
                'nomor_kontak' => $data['whatsapp'] ?? null,
            ]);
        });

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Identitas berhasil disimpan.');
    }

    /**
     * Ganti kata sandi dengan verifikasi kata sandi lama.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],

            'password' => [
                'required',
                'confirmed',
                'different:current_password',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'current_password.required' => 'Kata sandi lama belum diisi.',
            'current_password.current_password' => 'Kata sandi lama tidak cocok. Coba ketik ulang.',
            'password.required' => 'Kata sandi baru belum diisi.',
            'password.confirmed' => 'Ulangi kata sandi baru harus sama dengan kata sandi baru.',
            'password.different' => 'Kata sandi baru harus berbeda dari yang lama.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.letters' => 'Kata sandi baru harus memuat huruf.',
            'password.numbers' => 'Kata sandi baru harus memuat angka.',
        ]);

        $request->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()
            ->route('profile.edit')
            ->with(
                'success',
                'Kata sandi berhasil diganti. Gunakan kata sandi baru saat masuk berikutnya.'
            );
    }
}