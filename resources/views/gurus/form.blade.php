@extends('layouts.app')

@section('title', $guru->exists ? 'Edit Data Guru' : 'Tambah Data Guru')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('gurus.index') }}">Data Guru</a> /
    {{ $guru->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
<style>
    .guru-form-card {
        max-width: 760px;
        margin: 0 auto;
        padding: 26px;
    }

    .guru-form-card .form-label {
        font-weight: 700;
        color: var(--navy);
    }

    .guru-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 24px;
        padding-top: 20px;
        border-top: 1px solid var(--line);
    }

    @media (max-width: 575px) {
        .guru-form-card {
            padding: 18px;
        }

        .guru-form-actions {
            flex-direction: column-reverse;
        }

        .guru-form-actions .btn {
            width: 100%;
        }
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

<div class="card guru-form-card">

    <form
        action="{{ $guru->exists ? route('gurus.update', $guru) : route('gurus.store') }}"
        method="POST"
    >
        @csrf

        @if($guru->exists)
            @method('PUT')
        @endif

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
                        @selected(old('user_id', $guru->user_id) == $user->id)
                    >
                        {{ $user->email }}
                    </option>
                @endforeach
            </select>

            @error('user_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <small class="text-muted">
                Hanya akun dengan peran Guru yang belum terhubung yang ditampilkan.
            </small>
        </div>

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
                required
            >

            @error('nama')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="nip" class="form-label">NIP</label>

            <input
                type="text"
                name="nip"
                id="nip"
                value="{{ old('nip', $guru->nip) }}"
                class="form-control @error('nip') is-invalid @enderror"
                placeholder="Masukkan NIP guru"
            >

            @error('nip')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="nomor_kontak" class="form-label">Nomor Kontak</label>

            <input
                type="text"
                name="nomor_kontak"
                id="nomor_kontak"
                value="{{ old('nomor_kontak', $guru->nomor_kontak) }}"
                class="form-control @error('nomor_kontak') is-invalid @enderror"
                placeholder="Contoh: 081234567890"
            >

            @error('nomor_kontak')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="guru-form-actions">
            <a href="{{ route('gurus.index') }}" class="btn btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i>
                {{ $guru->exists ? 'Simpan Perubahan' : 'Simpan Data Guru' }}
            </button>
        </div>

    </form>
</div>

@endsection