@extends('layouts.app')

@section('title', 'Penugasan Guru')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Penugasan Guru
@endsection

@push('styles')
    @include('partials.ui-extras')
    @include('assignments._styles')
@endpush

@section('content')

<div class="page-head">
    <p>Tentukan wali kelas dan guru mata pelajaran. Hak akses guru mengikuti penugasan di halaman ini.</p>
</div>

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
                <span>Bertanggung jawab atas satu kelas. Centang mata pelajaran yang diajar di kelas itu. Saat menilai, guru memilih murid lalu memilih salah satu mapel tersebut.</span>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <div class="type-card">
            <div class="stat-icon" aria-hidden="true"><i class="bi bi-journal-bookmark-fill"></i></div>
            <div>
                <strong>Guru Mata Pelajaran</strong>
                <span>Memegang 1 atau 2 mata pelajaran saja di satu kelas. Untuk kelas lain, tambahkan penugasan baru.</span>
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
                            <option value="{{ $teacher->id }}" @selected(old('teacher_id') == $teacher->id)>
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
                        <label class="form-label mb-0">Mata Pelajaran</label>
                        <div class="d-flex align-items-center gap-2">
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

{{-- DAFTAR PENUGASAN --}}
<div class="card data-card">

    <div class="data-card-top">
        <strong>Daftar Penugasan</strong>
        <span class="badge text-bg-primary">{{ $assignments->total() }} penugasan</span>
    </div>

    <form method="GET" action="{{ route('assignments.index') }}" class="filter-bar">
        <div class="field grow">
            <label class="form-label" for="filter_teacher">Filter guru</label>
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
                <i class="bi bi-funnel" aria-hidden="true"></i>
                Terapkan
            </button>
            @if(request()->filled('teacher_id'))
                <a href="{{ route('assignments.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    @if($assignments->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-diagram-3"></i></div>
            <h3>Belum ada penugasan</h3>
            <p>Guru baru dapat melihat siswa setelah mendapat penugasan kelas.</p>
        </div>

    @else

        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">

                <thead>
                    <tr>
                        <th scope="col">Guru</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Kelas</th>
                        <th scope="col">Mata Pelajaran</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($assignments as $item)

                        @php
                            $teacherName = $item->teacher?->nama ?? 'Guru dihapus';

                            // Daftar mapel dari tabel penghubung; data lama jatuh ke subject_id.
                            $namaMapel = $item->subjects->pluck('name');

                            if ($namaMapel->isEmpty() && $item->subject) {
                                $namaMapel = collect([$item->subject->name]);
                            }

                            $label = $teacherName . ' — '
                                . ($item->isHomeroom() ? 'Wali Kelas ' : '')
                                . ($item->classroom?->name ?? '')
                                . ($namaMapel->isNotEmpty() ? ' (' . $namaMapel->join(', ') . ')' : '');
                        @endphp

                        <tr>

                            <td class="cell-name" data-label="Guru">
                                <a href="{{ route('assignments.show', $item) }}" class="person text-decoration-none">
                                    <div class="person-avatar" aria-hidden="true">{{ strtoupper(mb_substr($teacherName, 0, 1)) }}</div>
                                    <div class="person-name">{{ $teacherName }}</div>
                                </a>
                            </td>

                            <td data-label="Jenis">
                                @if($item->isHomeroom())
                                    <span class="badge text-bg-primary">Wali Kelas</span>
                                @else
                                    <span class="chip">Guru Mapel</span>
                                @endif
                            </td>

                            <td data-label="Kelas">Kelas {{ $item->classroom?->name ?? '-' }}</td>

                            <td data-label="Mata Pelajaran">
                                @if($namaMapel->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($namaMapel as $nama)
                                            <span class="chip">{{ $nama }}</span>
                                        @endforeach
                                    </div>
                                @elseif($item->isHomeroom())
                                    <span class="cell-muted">Semua mata pelajaran</span>
                                @else
                                    <span class="cell-muted">-</span>
                                @endif
                            </td>

                            <td class="cell-actions" data-label="Aksi">
                                <div class="actions">
                                    <a href="{{ route('assignments.show', $item) }}" class="btn btn-secondary btn-sm"
                                       aria-label="Lihat penugasan {{ $label }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        Lihat
                                    </a>

                                    <a href="{{ route('assignments.edit', $item) }}" class="btn btn-outline-primary btn-sm"
                                       aria-label="Ubah penugasan {{ $label }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Ubah
                                    </a>

                                    <form action="{{ route('assignments.destroy', $item) }}" method="POST" data-confirm-delete data-name="{{ $label }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Hapus penugasan {{ $label }}">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>

                        </tr>

                    @endforeach
                </tbody>

            </table>
        </div>

        <div class="data-card-bottom">{{ $assignments->links() }}</div>

    @endif

</div>

@include('partials.confirm-delete', [
    'noun' => 'penugasan',
    'note' => 'Catatan monitoring yang sudah dibuat guru tetap tersimpan.',
])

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

            var dipilih = terpilih();

            // Kalau pindah dari wali kelas dengan banyak centangan, sisakan 2 pertama.
            dipilih.slice(MAKS_GURU_MAPEL).forEach(function (c) { c.checked = false; });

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