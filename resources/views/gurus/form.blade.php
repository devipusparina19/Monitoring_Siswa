@extends('layouts.app')

@section('title', $guru->exists ? 'Edit Data Guru' : 'Tambah Data Guru')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('gurus.index') }}">Data Guru</a> /
    {{ $guru->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
<style>
    .gf-card {
        max-width: 780px;
        margin: 0 auto;
        padding: 28px;
    }

    .gf-section-title {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 14px;
        font-size: 1rem;
        font-weight: 800;
        color: var(--navy, #17335c);
    }

    .gf-section-title i {
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: var(--soft, #eaf0f8);
    }

    .gf-card .form-label {
        font-weight: 700;
        color: var(--navy, #17335c);
    }

    .gf-divider {
        margin: 24px 0;
        border: 0;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    .gf-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    .gf-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 26px;
        padding-top: 20px;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    @media (max-width: 767.98px) {
        .gf-card { padding: 18px; }
        .gf-grid { grid-template-columns: 1fr; gap: 0; }
    }

    @media (max-width: 575.98px) {
        .gf-actions { flex-direction: column-reverse; }
        .gf-actions .btn { width: 100%; }
    }
</style>
@endpush

@section('content')

<div class="page-head">
    <p>
        {{ $guru->exists
            ? 'Perbarui informasi identitas guru.'
            : 'Tambahkan identitas guru dan hubungkan dengan akun login.' }}
    </p>
</div>

@if($users->isEmpty() && ! $guru->exists)
    <div class="alert alert-warning gf-alert mx-auto" role="alert" style="max-width:780px">
        <strong>Belum ada akun guru yang tersedia.</strong>
        Tambahkan akun di
        <a href="{{ route('users.create') }}">Data User</a>
        dengan peran <strong>Guru</strong>, atau semua akun guru sudah terhubung.
    </div>
@endif

<div class="card gf-card">

    <form
        id="guruForm"
        action="{{ $guru->exists ? route('gurus.update', $guru) : route('gurus.store') }}"
        method="POST"
        novalidate
    >
        @csrf

        @if($guru->exists)
            @method('PUT')
        @endif

        {{-- AKUN LOGIN --}}
        <h2 class="gf-section-title">
            <i class="bi bi-shield-lock" aria-hidden="true"></i>
            Akun Login
        </h2>

        <div class="mb-3">
            <label for="user_id" class="form-label">
                Akun Login <span class="text-danger">*</span>
            </label>

            <select
                name="user_id"
                id="user_id"
                class="form-select @error('user_id') is-invalid @enderror"
                required
            >
                <option value="">Pilih akun login guru</option>

                @foreach($users as $user)
                    <option
                        value="{{ $user->id }}"
                        @selected((string) old('user_id', $guru->user_id) === (string) $user->id)
                    >
                        {{ $user->email }}
                    </option>
                @endforeach
            </select>

            @error('user_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <div class="form-text">
                Hanya akun berperan Guru yang belum terhubung yang ditampilkan.
            </div>
        </div>

        <hr class="gf-divider">

        {{-- IDENTITAS --}}
        <h2 class="gf-section-title">
            <i class="bi bi-person-vcard" aria-hidden="true"></i>
            Identitas Guru
        </h2>

        <div class="mb-3">
            <label for="nama" class="form-label">
                Nama Guru <span class="text-danger">*</span>
            </label>

            <input
                type="text"
                name="nama"
                id="nama"
                value="{{ old('nama', $guru->nama) }}"
                class="form-control @error('nama') is-invalid @enderror"
                placeholder="Masukkan nama lengkap guru"
                maxlength="255"
                autocomplete="off"
                required
            >

            @error('nama')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="gf-grid">
            <div class="mb-3">
                <label for="nip" class="form-label">NIP</label>

                <input
                    type="text"
                    name="nip"
                    id="nip"
                    value="{{ old('nip', $guru->nip) }}"
                    class="form-control @error('nip') is-invalid @enderror"
                    placeholder="Masukkan NIP guru"
                    maxlength="50"
                    inputmode="numeric"
                    autocomplete="off"
                >

                @error('nip')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <div class="form-text">Kosongkan bila belum memiliki NIP.</div>
            </div>

            <div class="mb-3">
                <label for="nomor_kontak" class="form-label">Nomor Kontak</label>

                <input
                    type="tel"
                    name="nomor_kontak"
                    id="nomor_kontak"
                    value="{{ old('nomor_kontak', $guru->nomor_kontak) }}"
                    class="form-control @error('nomor_kontak') is-invalid @enderror"
                    placeholder="Contoh: 081234567890"
                    maxlength="20"
                    inputmode="tel"
                    autocomplete="off"
                >

                @error('nomor_kontak')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <div class="form-text">Nomor telepon atau WhatsApp guru.</div>
            </div>
        </div>

        <div class="gf-actions">
            <a href="{{ $guru->exists ? route('gurus.show', $guru) : route('gurus.index') }}"
               class="btn btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn btn-primary" id="guruSubmit">
                <i class="bi bi-save" aria-hidden="true"></i>
                {{ $guru->exists ? 'Simpan Perubahan' : 'Simpan Data Guru' }}
            </button>
        </div>

    </form>
</div>

@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('guruForm');
    const btn = document.getElementById('guruSubmit');

    // Cegah klik ganda saat menyimpan
    form.addEventListener('submit', function () {
        btn.disabled = true;
    });

    // Nomor kontak: hanya angka, spasi, +, -, ()
    const kontak = document.getElementById('nomor_kontak');
    kontak.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9+\-\s()]/g, '');
    });
})();
</script>
@endpush