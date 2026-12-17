@extends('layouts.app')

@section('title', $orangTua->exists ? 'Edit Data Orang Tua' : 'Tambah Data Orang Tua')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('orang-tua.index') }}">Data Orang Tua</a> /
    {{ $orangTua->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
<style>
    .pf-card {
        max-width: 780px;
        margin: 0 auto;
        padding: 28px;
    }

    .pf-section-title {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 14px;
        font-size: 1rem;
        font-weight: 800;
        color: var(--navy, #17335c);
    }

    .pf-section-title i {
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: var(--soft, #eaf0f8);
    }

    .pf-card .form-label { font-weight: 700; color: var(--navy, #17335c); }

    .pf-divider {
        margin: 24px 0;
        border: 0;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    .pf-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 26px;
        padding-top: 20px;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    @media (max-width: 767.98px) {
        .pf-card { padding: 18px; }
    }

    @media (max-width: 575.98px) {
        .pf-actions { flex-direction: column-reverse; }
        .pf-actions .btn { width: 100%; }
    }
</style>
@endpush

@section('content')

<div class="page-head">
    <p>
        {{ $orangTua->exists
            ? 'Perbarui informasi identitas orang tua.'
            : 'Tambahkan identitas orang tua dan hubungkan dengan akun login.' }}
    </p>
</div>

@if($users->isEmpty() && ! $orangTua->exists)
    <div class="alert alert-warning mx-auto" role="alert" style="max-width:780px">
        <strong>Belum ada akun orang tua yang tersedia.</strong>
        Tambahkan akun di
        <a href="{{ route('users.create') }}">Data User</a>
        dengan peran <strong>Orang Tua</strong>, atau semua akun sudah terhubung.
    </div>
@endif

<div class="card pf-card">

    <form
        id="ortuForm"
        action="{{ $orangTua->exists
            ? route('orang-tua.update', $orangTua)
            : route('orang-tua.store') }}"
        method="POST"
        novalidate
    >
        @csrf

        @if($orangTua->exists)
            @method('PUT')
        @endif

        {{-- AKUN LOGIN --}}
        <h2 class="pf-section-title">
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
                <option value="">Pilih akun login orang tua</option>

                @foreach($users as $user)
                    <option
                        value="{{ $user->id }}"
                        @selected((string) old('user_id', $orangTua->user_id) === (string) $user->id)
                    >
                        {{ $user->email }}
                    </option>
                @endforeach
            </select>

            @error('user_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <div class="form-text">
                Hanya akun berperan Orang Tua yang belum terhubung yang ditampilkan.
            </div>
        </div>

        <hr class="pf-divider">

        {{-- IDENTITAS --}}
        <h2 class="pf-section-title">
            <i class="bi bi-person-vcard" aria-hidden="true"></i>
            Identitas Orang Tua
        </h2>

        <div class="mb-3">
            <label for="nama" class="form-label">
                Nama Orang Tua <span class="text-danger">*</span>
            </label>

            <input
                type="text"
                name="nama"
                id="nama"
                value="{{ old('nama', $orangTua->nama) }}"
                class="form-control @error('nama') is-invalid @enderror"
                placeholder="Masukkan nama lengkap orang tua"
                maxlength="255"
                autocomplete="off"
                required
            >

            @error('nama')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="nomor_kontak" class="form-label">Nomor Kontak (WhatsApp)</label>

            <input
                type="tel"
                name="nomor_kontak"
                id="nomor_kontak"
                value="{{ old('nomor_kontak', $orangTua->nomor_kontak) }}"
                class="form-control @error('nomor_kontak') is-invalid @enderror"
                placeholder="Contoh: 081234567890"
                maxlength="20"
                inputmode="tel"
                autocomplete="off"
            >

            @error('nomor_kontak')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <div class="form-text">
                Gunakan nomor WhatsApp aktif agar pemberitahuan perkembangan anak dapat diterima.
            </div>
        </div>

        <div class="pf-actions">
            <a href="{{ $orangTua->exists ? route('orang-tua.show', $orangTua) : route('orang-tua.index') }}"
               class="btn btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn btn-primary" id="ortuSubmit">
                <i class="bi bi-save" aria-hidden="true"></i>
                {{ $orangTua->exists ? 'Simpan Perubahan' : 'Simpan Data Orang Tua' }}
            </button>
        </div>

    </form>
</div>

@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('ortuForm');
    const btn = document.getElementById('ortuSubmit');

    form.addEventListener('submit', function () {
        btn.disabled = true;
    });

    const kontak = document.getElementById('nomor_kontak');
    kontak.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9+\-\s()]/g, '');
    });
})();
</script>
@endpush