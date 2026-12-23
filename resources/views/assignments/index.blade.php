@extends('layouts.app')

@section('title', 'Penugasan Guru')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Penugasan Guru
@endsection

@push('styles')
    @include('partials.ui-extras')
    @include('assignments._styles')
    <style>
        .pg-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr));
            gap: 14px;
            padding: 18px;
        }

        .pg-card {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 18px;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 14px;
            background: #fff;
            min-width: 0;
        }

        .pg-name { margin: 0; font-size: 1.15rem; font-weight: 800; color: var(--navy, #17335c); overflow-wrap: anywhere; }
        .pg-label { display: block; font-size: .82rem; color: var(--muted, #5f6b7c); }
        .pg-value { font-weight: 700; color: var(--navy, #17335c); }
        .pg-card .btn { margin-top: auto; }

        @media (max-width: 575.98px) {
            .pg-grid { grid-template-columns: 1fr; padding: 12px; }
        }
    </style>
@endpush

@section('content')

<div class="page-head">
    <p>Tentukan wali kelas dan guru mata pelajaran. Hak akses guru mengikuti penugasan di halaman ini.</p>
</div>

@if(session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

{{-- PERINGATAN GURU BELUM LENGKAP --}}
@if($gurusBelumLengkap->isNotEmpty())
    <div class="alert alert-warning d-flex gap-2">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <div>
            <strong>{{ $gurusBelumLengkap->count() }} guru belum muncul di pilihan</strong>
            karena datanya belum lengkap (akun login, nama, dan nomor kontak wajib; NIP tidak wajib):
            @foreach($gurusBelumLengkap as $g)
                <a href="{{ route('gurus.edit', $g->id) }}">{{ $g->nama ?: 'Guru #' . $g->id }}</a>{{ ! $loop->last ? ',' : '' }}
            @endforeach
        </div>
    </div>
@endif

{{-- PENJELASAN JENIS PENUGASAN --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <div class="type-card">
            <div class="stat-icon" aria-hidden="true"><i class="bi bi-person-badge-fill"></i></div>
            <div>
                <strong>Wali Kelas</strong>
                <span>Bertanggung jawab atas satu kelas. Centang mata pelajaran yang diajar di kelas itu.</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <div class="type-card">
            <div class="stat-icon" aria-hidden="true"><i class="bi bi-journal-bookmark-fill"></i></div>
            <div>
                <strong>Guru Mata Pelajaran</strong>
                <span>Memegang 1 atau 2 mata pelajaran di satu kelas. Untuk kelas lain, tambahkan penugasan baru.</span>
            </div>
        </div>
    </div>
</div>

{{-- FORM TAMBAH PENUGASAN --}}
<div class="card mb-4">
    <div class="card-body">

        <h3 class="form-section-title"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> Tambah Penugasan</h3>
        <p class="form-section-hint">Pilih guru, jenis penugasan, kelas, lalu centang mata pelajarannya.</p>

        <form action="{{ route('assignments.store') }}" method="POST" data-lock>
            @csrf

            <div class="row g-3">

                <div class="col-12 col-md-4">
                    <label class="form-label" for="teacher_id">Guru</label>
                    <select id="teacher_id" name="teacher_id" class="form-select @error('teacher_id') is-invalid @enderror" required>
                        <option value="">Pilih guru</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected(old('teacher_id', request('tambah')) == $teacher->id)>
                                {{ $teacher->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('teacher_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label" for="type">Jenis Penugasan</label>
                    <select id="type" name="type" class="form-select @error('type') is-invalid @enderror" required>
                        <option value="subject" @selected(old('type', 'subject') === 'subject')>Guru Mata Pelajaran</option>
                        <option value="homeroom" @selected(old('type') === 'homeroom')>Wali Kelas</option>
                    </select>
                    @error('type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label" for="classroom_id">Kelas</label>
                    <select id="classroom_id" name="classroom_id" class="form-select @error('classroom_id') is-invalid @enderror" required>
                        <option value="">Pilih kelas</option>
                        @foreach($classrooms as $classroom)
                            <option value="{{ $classroom->id }}" @selected(old('classroom_id') == $classroom->id)>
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
                        <span class="form-label mb-0">Mata Pelajaran</span>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span class="small text-muted" id="subjectHint"></span>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="pilihSemua">Pilih semua</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="kosongkan">Kosongkan</button>
                        </div>
                    </div>

                    @php $dipilih = collect(old('subject_ids', []))->map(fn ($v) => (int) $v)->all(); @endphp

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
                    Simpan Penugasan
                </button>
            </div>

        </form>

    </div>
</div>

{{-- DAFTAR PENUGASAN: SATU KARTU PER GURU --}}
<div class="card data-card">

    <div class="data-card-top">
        <strong>Daftar Guru yang Bertugas</strong>
        <span class="badge text-bg-primary">{{ $gurus->total() }} guru</span>
    </div>

    <form method="GET" action="{{ route('assignments.index') }}" class="filter-bar">
        <div class="field grow">
            <label class="form-label" for="filter_teacher">Cari berdasarkan guru</label>
            <select id="filter_teacher" name="teacher_id" class="form-select">
                <option value="">Semua guru</option>
                @foreach($filterGurus as $teacher)
                    <option value="{{ $teacher->id }}" @selected(request('teacher_id') == $teacher->id)>
                        {{ $teacher->nama }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="btn-row">
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-funnel" aria-hidden="true"></i> Terapkan
            </button>
            @if(request()->filled('teacher_id'))
                <a href="{{ route('assignments.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    @if($gurus->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-diagram-3"></i></div>
            <h3>Belum ada penugasan</h3>
            <p>Guru baru dapat melihat siswa setelah mendapat penugasan kelas.</p>
        </div>

    @else

        <div class="pg-grid">
            @foreach($gurus as $guru)
                @php
                    $kelas = $kelasGuru[$guru->id];
                    $wali  = $kelas->where('wali', true);
                    $mapel = $kelas->where('wali', false);
                    // Halaman detail menampilkan semua penugasan guru ini
                    $pintu = $guru->assignments->first();
                @endphp

                <article class="pg-card">
                    <h4 class="pg-name">{{ $guru->nama }}</h4>

                    @if($wali->isNotEmpty())
                        <div>
                            <span class="pg-label">Wali kelas</span>
                            <span class="pg-value">
                                {{ $wali->map(fn ($k) => 'Kelas ' . $k['nama'])->implode(', ') }}
                            </span>
                        </div>
                    @endif

                    @if($mapel->isNotEmpty())
                        <div>
                            <span class="pg-label">
                                {{ $wali->isNotEmpty() ? 'Mengajar di kelas lain' : 'Mengajar di' }}
                            </span>
                            @foreach($mapel as $k)
                                <div>
                                    <span class="pg-value">Kelas {{ $k['nama'] }}</span>:
                                    {{ $k['mapel']->implode(', ') ?: 'belum ada mata pelajaran' }}
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <a href="{{ route('assignments.show', $pintu) }}" class="btn btn-secondary">
                        <i class="bi bi-eye" aria-hidden="true"></i> Lihat detail
                    </a>
                </article>
            @endforeach
        </div>

        <div class="data-card-bottom">{{ $gurus->links() }}</div>

    @endif

</div>

@include('partials.form-lock')

@endsection

@push('scripts')
<script>
    (function () {
        var MAKS_GURU_MAPEL = 2;

        var type    = document.getElementById('type');
        var hint    = document.getElementById('subjectHint');
        var semua   = document.getElementById('pilihSemua');
        var kosong  = document.getElementById('kosongkan');
        var checks  = Array.prototype.slice.call(document.querySelectorAll('.subject-check'));

        function homeroom() {
            return type.value === 'homeroom';
        }

        function terpilih() {
            return checks.filter(function (c) { return c.checked; });
        }

        function sync() {
            if (homeroom()) {
                checks.forEach(function (c) { c.disabled = false; });
                semua.style.display = '';
                hint.textContent = 'Centang semua mata pelajaran yang diajar di kelas ini.';
                return;
            }

            // Guru mapel: maksimal 2 mapel
            semua.style.display = 'none';

            // Kalau pindah dari wali kelas dengan banyak centangan, sisakan 2 pertama.
            terpilih().slice(MAKS_GURU_MAPEL).forEach(function (c) { c.checked = false; });

            var jumlah = terpilih().length;

            checks.forEach(function (c) {
                c.disabled = !c.checked && jumlah >= MAKS_GURU_MAPEL;
            });

            hint.textContent = 'Pilih 1 atau 2 mata pelajaran (' + jumlah + '/' + MAKS_GURU_MAPEL + ').';
        }

        type.addEventListener('change', sync);
        checks.forEach(function (c) { c.addEventListener('change', sync); });

        semua.addEventListener('click', function () {
            checks.forEach(function (c) { c.checked = true; });
            sync();
        });

        kosong.addEventListener('click', function () {
            checks.forEach(function (c) { c.checked = false; });
            sync();
        });

        sync();
    })();
</script>
@endpush