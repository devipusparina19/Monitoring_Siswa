<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email belum diisi.',
            'email.email' => 'Format email belum benar. Contoh: nama@email.com',
            'password.required' => 'Kata sandi belum diisi.',
        ]);

        $key = Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withErrors([
                    'throttle' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
                ])
                ->onlyInput('email');
        }

        if (Auth::attempt($credentials)) {

            // Email dan kata sandi benar, tetapi akun dinonaktifkan admin.
            // Pesannya baru ditampilkan setelah sandi benar, agar status akun
            // tidak bisa ditebak oleh orang yang tidak tahu kata sandinya.
            if (Auth::user()->status_akun === 'nonaktif') {
                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors([
                        'akun' => 'Akun Anda sedang dinonaktifkan.',
                    ])
                    ->onlyInput('email');
            }

            RateLimiter::clear($key);

            $request->session()->regenerate();

            return redirect()->route('dashboard');
        }

        RateLimiter::hit($key, 60);

        return back()
            ->withErrors([
                'email' => 'Email atau kata sandi salah.',
            ])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}