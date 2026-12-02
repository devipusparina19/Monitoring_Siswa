@extends('layouts.app')

@section('title', $orangTua->exists ? 'Edit Data Orang Tua' : 'Tambah Data Orang Tua')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('orang-tua.index') }}">Data Orang Tua</a> /
    {{ $orangTua->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
<style>
    .parent-form-card {
        max-width: 760px;
        margin: 0 auto;
        padding: 26px;
    }

    .parent-form-card .form-label {
        font-weight: 700;
        color: var(--navy);
    }

    .parent-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 24px;
        padding-top: 20px;
        border-top: 1px solid var(--line);
    }

    @media (max-width: 575px) {
        .parent-form-card {
            padding: 18px;
        }

        .parent-form-actions {
            flex-direction: column-reverse;
        }

        .parent-form-actions .btn {
            width: 100%;
        }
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

<div class="card parent-form-card">

    <form
        action="{{ $orangTua->exists
            ? route('orang-tua.update', $orangTua)
            : route('orang-tua.store') }}"
        method="POST"
    >
        @csrf

        @if($orangTua->exists)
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
                <option value="">Pilih akun login orang tua</option>

                @foreach($users as $user)
                    <option
                        value="{{ $user->id }}"
                        @selected(old('user_id', $orangTua->user_id) == $user->id)
                    >
                        {{ $user->email }}
                    </option>
                @endforeach
            </select>

            @error('user_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror

            <small class="text-muted">
                Hanya akun dengan peran Orang Tua yang belum terhubung yang ditampilkan.
            </small>
        </div>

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
                required
            >

            @error('nama')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="nomor_kontak" class="form-label">Nomor Kontak</label>

            <input
                type="text"
                name="nomor_kontak"
                id="nomor_kontak"
                value="{{ old('nomor_kontak', $orangTua->nomor_kontak) }}"
                class="form-control @error('nomor_kontak') is-invalid @enderror"
                placeholder="Contoh: 081234567890"
            >

            @error('nomor_kontak')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>

        <div class="parent-form-actions">
            <a href="{{ route('orang-tua.index') }}" class="btn btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save" aria-hidden="true"></i>
                {{ $orangTua->exists ? 'Simpan Perubahan' : 'Simpan Data Orang Tua' }}
            </button>
        </div>

    </form>
</div>

@endsection