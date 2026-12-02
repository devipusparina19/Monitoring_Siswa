@extends('layouts.app')

@section('title', $user->exists ? 'Edit User' : 'Tambah User')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('users.index') }}">Kelola User</a> /
    {{ $user->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
    @include('partials.ui-extras')
@endpush

@section('content')

<div class="page-head">
    <p>Data User digunakan khusus untuk mengatur akun login. Data identitas guru dan orang tua dikelola melalui menu masing-masing.</p>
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

                <select
                    id="role"
                    name="role"
                    class="form-select @error('role') is-invalid @enderror"
                    required
                >
                    <option value="admin" @selected(old('role', $user->role) === 'admin')>
                        Administrator
                    </option>

                    <option value="guru" @selected(old('role', $user->role) === 'guru')>
                        Guru
                    </option>

                    <option value="orang_tua" @selected(old('role', $user->role ?: 'orang_tua') === 'orang_tua')>
                        Orang Tua
                    </option>
                </select>

                @error('role')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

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
                    Simpan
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