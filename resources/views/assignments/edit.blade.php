@extends('layouts.app')

@section('title', 'Ubah Penugasan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('assignments.index') }}">Penugasan Guru</a> /
    <a href="{{ route('assignments.show', $assignment) }}">Detail</a> / Ubah
@endsection

@push('styles')
    @include('partials.ui-extras')
    @include('assignments._styles')
@endpush

@section('content')

@php
    $waliKelas = $assignment->isHomeroom();
    $namaGuru  = $assignment->teacher?->nama ?? 'Guru dihapus';
    $dipilih   = collect(old('subject_ids', $terpilih))->map(fn ($v) => (int) $v)->all();
@endphp

<div class="page-head">
    <p>Ubah kelas dan mata pelajaran untuk penugasan ini. Guru dan jenis penugasan tidak bisa diubah; kalau perlu, hapus lalu buat penugasan baru.</p>
</div>

<div class="alert alert-info d-flex gap-2">
    <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
    <div>
        Hak akses guru mengikuti penugasan ini. Kalau kelas diganti, guru tidak bisa lagi menilai siswa di kelas lama.
        Catatan monitoring yang sudah dibuat tetap tersimpan.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">

        <h3 class="form-section-title">
            <i class="bi bi-pencil-square" aria-hidden="true"></i> Ubah Penugasan
        </h3>
        <p class="form-section-hint">Ganti kelas, lalu centang atau hilangkan centang mata pelajaran.</p>

        <form action="{{ route('assignments.update', $assignment) }}" method="POST" data-lock
              id="formUbah" data-homeroom="{{ $waliKelas ? '1' : '0' }}" data-maks="{{ $maksMapel }}">
            @csrf
            @method('PUT')

            <div class="row g-3">

                <div class="col-12 col-md-4">
                    <label class="form-label">Guru</label>
                    <div class="locked-field">
                        <i class="bi bi-lock-fill text-muted" aria-hidden="true"></i>
                        {{ $namaGuru }}
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label">Jenis Penugasan</label>
                    <div class="locked-field">
                        <i class="bi bi-lock-fill text-muted" aria-hidden="true"></i>
                        {{ $waliKelas ? 'Wali Kelas' : 'Guru Mata Pelajaran' }}
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label" for="classroom_id">Kelas</label>
                    <select id="classroom_id" name="classroom_id"
                            class="form-select @error('classroom_id') is-invalid @enderror" required>
                        @foreach($classrooms as $classroom)
                            <option value="{{ $classroom->id }}"
                                @selected((int) old('classroom_id', $assignment->classroom_id) === (int) $classroom->id)>
                                Kelas {{ $classroom->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('classroom_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <label class="form-label mb-0">Mata Pelajaran</label>
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-muted" id="subjectHint"></span>
                            @if($waliKelas)
                                <button type="button" class="btn btn-outline-secondary btn-sm" id="pilihSemua">Pilih semua</button>
                            @endif
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="kosongkan">Kosongkan</button>
                        </div>
                    </div>

                    <div class="subject-grid">
                        @foreach($subjects as $subject)
                            <label class="subject-option">
                                <input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}"
                                       class="form-check-input subject-check"
                                       @checked(in_array($subject->id, $dipilih, true))>
                                <span>{{ $subject->name }}</span>
                            </label>
                        @endforeach
                    </div>

                    @error('subject_ids')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                    @error('subject_ids.*')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    Simpan Perubahan
                </button>
                <a href="{{ route('assignments.show', $assignment) }}" class="btn btn-secondary">Batal</a>
            </div>

        </form>

    </div>
</div>

@include('partials.form-lock')

@endsection

@push('scripts')
<script>
    (function () {
        var form    = document.getElementById('formUbah');
        var waliKls = form.dataset.homeroom === '1';
        var MAKS    = parseInt(form.dataset.maks, 10) || 2;

        var hint   = document.getElementById('subjectHint');
        var semua  = document.getElementById('pilihSemua');
        var kosong = document.getElementById('kosongkan');
        var checks = Array.prototype.slice.call(document.querySelectorAll('.subject-check'));

        function terpilih() {
            return checks.filter(function (c) { return c.checked; });
        }

        function sync() {
            var jumlah = terpilih().length;

            if (waliKls) {
                hint.textContent = jumlah + ' mata pelajaran dipilih.';
                return;
            }

            // Guru mapel: maksimal MAKS mapel, sisanya dikunci
            checks.forEach(function (c) {
                c.disabled = !c.checked && jumlah >= MAKS;
            });

            hint.textContent = 'Pilih 1 atau ' + MAKS + ' mata pelajaran (' + jumlah + '/' + MAKS + ').';
        }

        checks.forEach(function (c) { c.addEventListener('change', sync); });

        if (semua) {
            semua.addEventListener('click', function () {
                checks.forEach(function (c) { c.checked = true; });
                sync();
            });
        }

        kosong.addEventListener('click', function () {
            checks.forEach(function (c) { c.checked = false; });
            sync();
        });

        sync();
    })();
</script>
@endpush