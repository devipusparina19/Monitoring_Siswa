@extends('layouts.app')

@section('title', 'Profil Saya')
@section('subtitle', 'Ubah data diri dan kata sandi Anda')

@push('styles')
<style>
    .profile-hero { display: flex; align-items: center; gap: 18px; margin-bottom: 24px; }
    .profile-avatar-lg {
        width: 72px; height: 72px; flex: 0 0 72px; display: grid; place-items: center;
        border-radius: 50%; background: linear-gradient(135deg, var(--navy), var(--blue));
        color: var(--white); font-size: 30px; font-weight: 800; box-shadow: var(--sh-1);
    }
    .profile-hero h2 { margin: 0; font-size: 1.5rem; overflow-wrap: anywhere; }
    .profile-role { display: inline-flex; margin-top: 4px; padding: 3px 12px; border-radius: 999px; background: var(--soft); color: var(--navy); font-size: .9rem; font-weight: 700; }
    .card-title-row { display: flex; align-items: center; gap: 12px; margin-bottom: 4px; }
    .card-title-row i { width: 44px; height: 44px; display: grid; place-items: center; border-radius: 14px; background: var(--soft); color: var(--navy); font-size: 22px; }
    .card-title-row h3 { margin: 0; font-size: 1.25rem; }
    .card-lead { margin: 0 0 22px; color: var(--slate); }
</style>
@endpush

@section('content')

@php
    $roleLabel = match ($user->role) {
        'admin' => 'Administrator',
        'guru' => 'Guru',
        'kepala_sekolah' => 'Kepala Sekolah',
        default => 'Orang Tua',
    };

    $profileName = $profile->nama ?? null;
    $displayName = $profileName ?: $roleLabel;
@endphp

<div class="profile-hero">
    <div class="profile-avatar-lg" aria-hidden="true">
        {{ strtoupper(mb_substr($displayName, 0, 1)) }}
    </div>
    <div>
        <h2>{{ $displayName }}</h2>
        <span class="profile-role">{{ $roleLabel }}</span>
    </div>
</div>

<div class="row g-4">

    {{-- IDENTITAS --}}
    <div class="col-lg-6">
        <section class="card h-100" aria-labelledby="judul-identitas">
            <div class="card-body">
                <div class="card-title-row">
                    <i class="bi bi-person-vcard-fill" aria-hidden="true"></i>
                    <h3 id="judul-identitas">Identitas Saya</h3>
                </div>

                <p class="card-lead">
                    Pastikan data ini benar agar sekolah mudah menghubungi Anda.
                </p>

                <form action="{{ route('profile.update') }}" method="POST" data-loading novalidate>
                    @csrf
                    @method('PUT')

                    @if($profile)
                        <div class="mb-3">
                            <label for="name" class="form-label required">Nama lengkap</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="{{ old('name', $profile->nama) }}"
                                class="form-control @error('name') is-invalid @enderror"
                                autocomplete="name"
                                required
                            >
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="email" class="form-label required">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            class="form-control @error('email') is-invalid @enderror"
                            autocomplete="email"
                            inputmode="email"
                            required
                        >
                        <div class="form-text">Email ini dipakai untuk masuk ke sistem.</div>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if($profile)
                        <div class="mb-3">
                            <label for="whatsapp" class="form-label">
                                Nomor WhatsApp
                                <span class="optional">(boleh dikosongkan)</span>
                            </label>
                            <input
                                type="tel"
                                id="whatsapp"
                                name="whatsapp"
                                value="{{ old('whatsapp', $profile->nomor_kontak ?? '') }}"
                                class="form-control @error('whatsapp') is-invalid @enderror"
                                placeholder="Contoh: 081234567890"
                                autocomplete="tel"
                                inputmode="tel"
                            >
                            @error('whatsapp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    <div class="mb-4">
                        <label for="role" class="form-label">Peran</label>
                        <input
                            type="text"
                            id="role"
                            class="form-control"
                            value="{{ $roleLabel }}"
                            disabled
                        >
                        <div class="form-text">
                            Peran diatur oleh admin sekolah dan tidak bisa diubah di sini.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        Simpan Identitas
                    </button>
                </form>
            </div>
        </section>
    </div>

    {{-- KATA SANDI --}}
    <div class="col-lg-6">
        <section class="card h-100" aria-labelledby="judul-sandi">
            <div class="card-body">
                <div class="card-title-row">
                    <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                    <h3 id="judul-sandi">Ganti Kata Sandi</h3>
                </div>

                <p class="card-lead">
                    Gunakan minimal 8 karakter, campuran huruf dan angka.
                </p>

                <form id="passwordForm" action="{{ route('profile.password') }}" method="POST" data-loading novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label required">Kata sandi lama</label>
                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            class="form-control pw @error('current_password') is-invalid @enderror"
                            autocomplete="current-password"
                            required
                        >
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label required">Kata sandi baru</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control pw @error('password') is-invalid @enderror"
                            autocomplete="new-password"
                            minlength="8"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label required">
                            Ulangi kata sandi baru
                        </label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control pw"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="showPw">
                        <label class="form-check-label" for="showPw">
                            Tampilkan kata sandi
                        </label>
                    </div>

                    <button type="button" id="askPw" class="btn btn-primary w-100">
                        <i class="bi bi-key-fill" aria-hidden="true"></i>
                        Ganti Kata Sandi
                    </button>
                </form>
            </div>
        </section>
    </div>

</div>

{{-- KONFIRMASI GANTI KATA SANDI --}}
<div class="modal fade" id="confirmPw" tabindex="-1" aria-labelledby="confirmPwTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="confirmPwTitle">Ganti kata sandi sekarang?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                Anda tetap masuk di perangkat ini. Kata sandi baru dipakai saat masuk berikutnya,
                jadi pastikan Anda mengingatnya.
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Batal
                </button>
                <button type="submit" form="passwordForm" class="btn btn-primary">
                    Ya, Ganti
                </button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    (function () {
        var pws = document.querySelectorAll('.pw');
        var form = document.getElementById('passwordForm');

        document.getElementById('showPw').addEventListener('change', function (e) {
            pws.forEach(function (input) {
                input.type = e.target.checked ? 'text' : 'password';
            });
        });

        document.getElementById('askPw').addEventListener('click', function () {
            if (form.reportValidity()) {
                bootstrap.Modal
                    .getOrCreateInstance(document.getElementById('confirmPw'))
                    .show();
            }
        });
    })();
</script>
@endpush