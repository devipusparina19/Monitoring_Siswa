@extends('layouts.app')

@section('title', $student->exists ? 'Edit Siswa' : 'Tambah Siswa')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('students.index') }}">Data Siswa</a> /
    {{ $student->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
    @include('partials.ui-extras')
@endpush

@section('content')

<div class="page-head">
    <p>Kelola identitas siswa, kelas, dan hubungan orang tua atau wali siswa.</p>
</div>

<div class="card form-card">
    <div class="card-body">

        <form
            action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}"
            method="POST"
            data-lock
        >
            @csrf

            @if($student->exists)
                @method('PUT')
            @endif

            {{-- DATA SISWA --}}
            <div class="form-section">

                <h3 class="form-section-title">
                    <i class="bi bi-person-vcard" aria-hidden="true"></i>
                    Data Siswa
                </h3>

                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="nis">NIS</label>
                        <input
                            id="nis"
                            name="nis"
                            class="form-control @error('nis') is-invalid @enderror"
                            value="{{ old('nis', $student->nis) }}"
                            maxlength="30"
                            required
                        >
                        @error('nis')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="name">Nama Siswa</label>
                        <input
                            id="name"
                            name="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name', $student->name) }}"
                            required
                        >
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="classroom_id">Kelas</label>
                        <select
                            id="classroom_id"
                            name="classroom_id"
                            class="form-select @error('classroom_id') is-invalid @enderror"
                            required
                        >
                            <option value="">-- Pilih Kelas --</option>

                            @foreach($classrooms as $classroom)
                                <option
                                    value="{{ $classroom->id }}"
                                    @selected(old('classroom_id', $student->classroom_id) == $classroom->id)
                                >
                                    {{ $classroom->name }}
                                </option>
                            @endforeach
                        </select>

                        @error('classroom_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        @if($classrooms->isEmpty())
                            <small class="text-danger">
                                Belum ada kelas. Tambahkan terlebih dahulu di menu Data Kelas.
                            </small>
                        @endif
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="gender">Jenis Kelamin</label>
                        <select
                            id="gender"
                            name="gender"
                            class="form-select @error('gender') is-invalid @enderror"
                            required
                        >
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="L" @selected(old('gender', $student->gender) === 'L')>
                                Laki-laki
                            </option>
                            <option value="P" @selected(old('gender', $student->gender) === 'P')>
                                Perempuan
                            </option>
                        </select>

                        @error('gender')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label" for="birth_date">Tanggal Lahir</label>
                        <input
                            id="birth_date"
                            type="date"
                            name="birth_date"
                            class="form-control @error('birth_date') is-invalid @enderror"
                            value="{{ old('birth_date', optional($student->birth_date)->format('Y-m-d')) }}"
                        >
                        @error('birth_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                </div>

            </div>

            {{-- HUBUNGAN ORANG TUA --}}
            <div class="form-section">

                <h3 class="form-section-title">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    Orang Tua / Wali
                </h3>

                <p class="form-section-hint">
                    Pilih orang tua atau wali yang terhubung dengan siswa ini.
                </p>

                @php
                    $selectedParents = collect(
                        old(
                            'parent_ids',
                            $student->exists
                                ? $student->parents->pluck('id')->all()
                                : []
                        )
                    )->map(fn ($id) => (int) $id);
                @endphp

                <label class="form-label" for="parent_ids">
                    Pilih Orang Tua / Wali
                </label>

                <select
                    id="parent_ids"
                    name="parent_ids[]"
                    class="form-select @error('parent_ids') is-invalid @enderror"
                    multiple
                    size="6"
                >
                    @foreach($parents as $parent)
                        <option
                            value="{{ $parent->id }}"
                            @selected($selectedParents->contains($parent->id))
                        >
                            {{ $parent->nama }}
                            — {{ $parent->nomor_kontak ?: 'Tanpa nomor WhatsApp' }}
                        </option>
                    @endforeach
                </select>

                @error('parent_ids')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                @error('parent_ids.*')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror

                @if($parents->isEmpty())
                    <small class="text-danger d-block mt-2">
                        Belum ada data orang tua. Tambahkan terlebih dahulu melalui menu Data Orang Tua.
                    </small>
                @else
                    <small class="form-text">
                        Tahan Ctrl (atau Cmd) untuk memilih lebih dari satu orang tua.
                    </small>
                @endif

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    Simpan
                </button>

                <a href="{{ route('students.index') }}" class="btn btn-secondary">
                    Batal
                </a>
            </div>

        </form>

    </div>
</div>

@include('partials.form-lock')

@endsection