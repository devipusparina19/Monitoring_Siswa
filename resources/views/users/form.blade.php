@extends('layouts.app')

@section('title', $user->exists ? 'Edit User' : 'Tambah User')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('users.index') }}">Kelola User</a> /
    {{ $user->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
    @include('partials.ui-extras')

<style>
    .profil-note {
        display: flex;
        gap: 12px;
        margin-top: 14px;
        padding: 14px 16px;
        border-radius: 14px;
        font-size: .92rem;
        line-height: 1.5;
    }

    .profil-note i { font-size: 1.2rem; line-height: 1.3; }

    .profil-note.info { background: #E9F1FA; color: #1F4A78; border: 1px solid #CFE0F2; }
    .profil-note.ok   { background: #E4F4EA; color: #1E6B3E; border: 1px solid #C4E5D0; }
    .profil-note.warn { background: #FFF7E3; color: #7A5600; border: 1px solid #F3D9A0; }

    .profil-note .btn { margin-top: 10px; }

    @media (max-width: 575.98px) {
        .form-actions { flex-direction: column-reverse; }
        .form-actions .btn { width: 100%; }
    }
</style>
@endpush

@section('content')

@php
    $roleAsal = $user->exists ? $user->role : null;

    $guru = ($user->exists && $roleAsal === 'guru') ? $user->guru : null;
    $ortu = ($user->exists && $roleAsal === 'orang_tua') ? $user->orangTua : null;

    // Profil yang sudah terhubung (sesuai peran akun saat ini)
    $profil = $guru ?: $ortu;

    $menuLabel   = $roleAsal === 'guru' ? 'Data Guru' : 'Data Orang Tua';
    $routeShow   = $roleAsal === 'guru' ? 'gurus.show' : 'orang-tua.show';
    $routeCreate = $roleAsal === 'guru' ? 'gurus.create' : 'orang-tua.create';

    $roleTerkunci = $user->exists && $profil;
    $roleSekarang = old('role', $user->role ?: 'orang_tua');
@endphp

<div class="page-head">
    <p>
        Data User digunakan khusus untuk mengatur akun login.
        Untuk akun <strong>Guru</strong> dan <strong>Orang Tua</strong>,
        identitas dilengkapi di menu masing-masing setelah akun disimpan.
    </p>
</div>

<div class="card form-card">
    <div class="card-body">

        <form
            action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}"
            method="POST"
            data-lock
        >
            @csrf
            @if($user->exists)
                @method('PUT')
            @endif

            {{-- AKUN LOGIN --}}
            <div class="form-section">

                <h3 class="form-section-title">
                    <i class="bi bi-person-circle" aria-hidden="true"></i>
                    Akun Login
                </h3>

                <p class="form-section-hint">
                    Email dan kata sandi digunakan untuk masuk ke sistem.
                </p>

                <div class="row g-3">

                    <div class="col-12">
                        <label class="form-label" for="email">Email</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            required
                            autocomplete="off"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email', $user->email) }}"
                            placeholder="nama@email.com"
                        >
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="password">Kata Sandi</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            minlength="8"
                            autocomplete="new-password"
                            class="form-control @error('password') is-invalid @enderror"
                            {{ $user->exists ? '' : 'required' }}
                            placeholder="Minimal 8 karakter"
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        @if($user->exists)
                            <div class="form-text">
                                Kosongkan jika tidak ingin mengganti kata sandi.
                            </div>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="password_confirmation">
                            Konfirmasi Kata Sandi
                        </label>
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            minlength="8"
                            autocomplete="new-password"
                            class="form-control"
                            placeholder="Ulangi kata sandi"
                        >
                    </div>

                </div>

            </div>

            {{-- PERAN --}}
            <div class="form-section">

                <h3 class="form-section-title">
                    <i class="bi bi-shield-check" aria-hidden="true"></i>
                    Peran Akun
                </h3>

                <p class="form-section-hint">
                    Peran menentukan hak akses pengguna di dalam sistem.
                </p>

                <label class="form-label" for="role">Peran</label>

                @if($roleTerkunci)
                    {{-- Peran dikunci: akun sudah terhubung ke identitas --}}
                    <input type="hidden" name="role" value="{{ $roleAsal }}">

                    <select id="role" class="form-select" disabled>
                        <option>{{ $roleAsal === 'guru' ? 'Guru' : 'Orang Tua' }}</option>
                    </select>
                @else
                    <select
                        id="role"
                        name="role"
                        class="form-select @error('role') is-invalid @enderror"
                        required
                    >
                        <option value="admin" @selected($roleSekarang === 'admin')>
                            Administrator
                        </option>

                        <option value="guru" @selected($roleSekarang === 'guru')>
                            Guru
                        </option>

                        <option value="orang_tua" @selected($roleSekarang === 'orang_tua')>
                            Orang Tua
                        </option>
                    </select>
                @endif

                @error('role')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror

                {{-- Info keterhubungan --}}
                @if($roleTerkunci)
                    <div class="profil-note ok" role="note">
                        <i class="bi bi-link-45deg" aria-hidden="true"></i>
                        <div>
                            Akun ini sudah terhubung dengan
                            {{ strtolower($menuLabel) }}
                            <strong>{{ $profil->nama }}</strong>.
                            Peran dikunci selama datanya masih ada.

                            <div>
                                <a href="{{ route($routeShow, $profil) }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                    Lihat {{ $menuLabel }}
                                </a>
                            </div>
                        </div>
                    </div>
                @elseif($user->exists && in_array($roleAsal, ['guru', 'orang_tua'], true))
                    <div class="profil-note warn" role="note">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        <div>
                            Akun ini belum memiliki identitas di menu {{ $menuLabel }}.

                            <div>
                                <a href="{{ route($routeCreate, ['user_id' => $user->id]) }}"
                                   class="btn btn-warning btn-sm">
                                    <i class="bi bi-person-plus" aria-hidden="true"></i>
                                    Lengkapi {{ $menuLabel }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Muncul saat peran Guru / Orang Tua dipilih --}}
                <div class="profil-note info d-none" id="profilInfo" role="note">
                    <i class="bi bi-info-circle" aria-hidden="true"></i>
                    <div id="profilInfoText"></div>
                </div>

            </div>

            {{-- STATUS AKUN --}}
            <div class="form-section">

                <h3 class="form-section-title">
                    <i class="bi bi-toggle-on" aria-hidden="true"></i>
                    Status Akun
                </h3>

                <p class="form-section-hint">
                    Akun nonaktif tidak dapat digunakan untuk masuk ke sistem.
                </p>

                <label class="form-label" for="status_akun">Status</label>

                <select
                    id="status_akun"
                    name="status_akun"
                    class="form-select @error('status_akun') is-invalid @enderror"
                    required
                >
                    <option value="aktif" @selected(old('status_akun', $user->status_akun ?: 'aktif') === 'aktif')>
                        Aktif
                    </option>

                    <option value="nonaktif" @selected(old('status_akun', $user->status_akun) === 'nonaktif')>
                        Nonaktif
                    </option>
                </select>

                @error('status_akun')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    {{ $user->exists ? 'Simpan' : 'Simpan & Lanjut' }}
                </button>

                <a href="{{ route('users.index') }}" class="btn btn-secondary">
                    Batal
                </a>
            </div>

        </form>

    </div>
</div>

@include('partials.form-lock')

@endsection

@push('scripts')
<script>
(function () {
    const role = document.getElementById('role');
    const info = document.getElementById('profilInfo');
    const text = document.getElementById('profilInfoText');

    if (!role || !info || role.disabled) return;

    const sudahTerhubung = {{ $profil ? 'true' : 'false' }};

    const pesan = {
        guru: 'Setelah disimpan, Anda akan diarahkan ke halaman <strong>Tambah Data Guru</strong> ' +
              'dengan akun ini sudah terpilih, untuk melengkapi nama, NIP, dan nomor kontak.',
        orang_tua: 'Setelah disimpan, Anda akan diarahkan ke halaman <strong>Tambah Data Orang Tua</strong> ' +
              'dengan akun ini sudah terpilih, untuk melengkapi nama dan nomor kontak.'
    };

    function toggle() {
        const perluProfil = (role.value === 'guru' || role.value === 'orang_tua') && !sudahTerhubung;

        info.classList.toggle('d-none', !perluProfil);

        if (perluProfil) {
            text.innerHTML = pesan[role.value];
        }
    }

    role.addEventListener('change', toggle);
    toggle();
})();
</script>
@endpush