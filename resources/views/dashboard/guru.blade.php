@extends('layouts.app')

@section('title', 'Dashboard Guru')

{{-- Halaman ini punya pembuka sendiri, jadi banner sambutan layout dimatikan agar tidak tampil dua kali --}}
@section('no_welcome', '1')

@push('styles')
    @include('partials.ui-extras')
    <style>
        .class-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 1rem;
        }
        .class-card {
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: .75rem;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: .6rem;
            background: var(--bs-body-bg, #fff);
        }
        .class-card.is-homeroom {
            border-color: var(--bs-primary, #0d6efd);
            background: rgba(13, 110, 253, .04);
        }
        .class-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
            flex-wrap: wrap;
        }
        .class-card-title { font-size: 1.05rem; font-weight: 700; margin: 0; }
        .class-card-label { font-size: .8rem; color: var(--bs-secondary-color, #6c757d); }
        .class-card-meta { font-size: .85rem; color: var(--bs-secondary-color, #6c757d); margin-top: auto; }

        .summary-line {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem 1.25rem;
            margin-bottom: 1rem;
            font-size: .92rem;
        }
        .summary-line span { display: inline-flex; align-items: center; gap: .4rem; }

        .scroll-box { max-height: 420px; overflow-y: auto; }
        .scroll-box thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: var(--bs-body-bg, #fff);
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
            align-items: center;
            justify-content: space-between;
            padding: .75rem 1rem;
            border-bottom: 1px solid var(--bs-border-color, #dee2e6);
        }
        .filter-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
        .filter-chips .btn { border-radius: 999px; }
        .toolbar .search-box { min-width: 220px; flex: 1 1 220px; max-width: 320px; }
    </style>
@endpush


@section('content')

@php
    // Pastikan relasi yang dibutuhkan sudah dimuat (aman walau controller belum memuatnya).
    $assignments->loadMissing(['classroom', 'subject', 'subjects']);

    // Kelompokkan penugasan per kelas.
    $perKelas = $assignments
        ->groupBy('classroom_id')
        ->map(function ($rows) {
            $mapel = $rows
                ->flatMap(function ($a) {
                    $nama = $a->subjects->pluck('name');

                    if ($nama->isEmpty() && $a->subject) {
                        $nama = collect([$a->subject->name]);
                    }

                    return $nama;
                })
                ->unique()
                ->sort()
                ->values();

            return [
                'id'    => $rows->first()->classroom_id,
                'nama'  => $rows->first()->classroom?->name ?? '-',
                'wali'  => $rows->contains(fn ($a) => $a->isHomeroom()),
                'mapel' => $mapel,
            ];
        })
        ->sortBy(fn ($k) => ($k['wali'] ? '0' : '1') . '-' . str_pad($k['nama'], 6, '0', STR_PAD_LEFT))
        ->values();

    $jumlahKelas   = $perKelas->count();
    $jumlahMapel   = $perKelas->flatMap(fn ($k) => $k['mapel'])->unique()->count();
    $kelasWali     = $perKelas->firstWhere('wali', true);
@endphp

{{-- PEMBUKA --}}
<div class="page-head">

    <div>
        <h2><span id="greeting">Selamat datang,</span> {{ auth()->user()->name }}</h2>
        <p>Pilih siswa, lalu catat perkembangan belajar atau rekomendasikan video pembelajaran.</p>
    </div>

    <div class="page-actions">

        <a href="{{ route('teacher.students.index') }}" class="btn btn-primary">
            <i class="bi bi-people-fill" aria-hidden="true"></i>
            Pilih Siswa
        </a>

        <a href="{{ route('developments.index') }}" class="btn btn-secondary">
            <i class="bi bi-clipboard2-check-fill" aria-hidden="true"></i>
            Riwayat Monitoring
        </a>

    </div>

</div>


{{-- RINGKASAN --}}
<section class="mb-4" aria-label="Ringkasan">

    <div class="row g-4">

        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></div>
                <div>
                    <div class="stat-value" data-count="{{ $studentCount }}">{{ $studentCount }}</div>
                    <div class="stat-label">Siswa Diampu</div>
                    <small class="text-muted d-none d-md-block mt-1">Sesuai kelas dan mapel yang diampu</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid" aria-hidden="true"><i class="bi bi-door-open-fill"></i></div>
                <div>
                    <div class="stat-value" data-count="{{ $jumlahKelas }}">{{ $jumlahKelas }}</div>
                    <div class="stat-label">Kelas</div>
                    <small class="text-muted d-none d-md-block mt-1">Kelas tempat Anda bertugas</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid" aria-hidden="true"><i class="bi bi-journal-bookmark-fill"></i></div>
                <div>
                    <div class="stat-value" data-count="{{ $jumlahMapel }}">{{ $jumlahMapel }}</div>
                    <div class="stat-label">Mata Pelajaran</div>
                    <small class="text-muted d-none d-md-block mt-1">Mapel yang boleh Anda nilai</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid" aria-hidden="true"><i class="bi bi-clipboard2-check-fill"></i></div>
                <div>
                    <div class="stat-value" data-count="{{ $developmentCount }}">{{ $developmentCount }}</div>
                    <div class="stat-label">Monitoring Saya</div>
                    <small class="text-muted d-none d-md-block mt-1">{{ $videoCount }} video direkomendasikan</small>
                </div>
            </div>
        </div>

    </div>

</section>


{{-- PENUGASAN SAYA (PER KELAS) --}}
<section class="card mb-4" aria-labelledby="assignTitle">
    <div class="card-body">

        <h3 class="panel-title" id="assignTitle">Penugasan Saya</h3>

        @if($perKelas->isEmpty())

            <div class="info-box">
                <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                <span>Anda belum mendapat penugasan kelas. Hubungi admin sekolah agar siswa muncul di sini.</span>
            </div>

        @else

            <div class="summary-line">
                @if($kelasWali)
                    <span>
                        <i class="bi bi-person-badge-fill text-primary" aria-hidden="true"></i>
                        Wali Kelas <strong>{{ $kelasWali['nama'] }}</strong>
                    </span>
                @endif
                <span>
                    <i class="bi bi-door-open-fill text-primary" aria-hidden="true"></i>
                    Bertugas di <strong>{{ $jumlahKelas }}</strong> kelas
                </span>
                <span>
                    <i class="bi bi-journal-bookmark-fill text-primary" aria-hidden="true"></i>
                    <strong>{{ $jumlahMapel }}</strong> mata pelajaran
                </span>
            </div>

            <div class="class-grid">
                @foreach($perKelas as $k)
                    <article class="class-card {{ $k['wali'] ? 'is-homeroom' : '' }}">

                        <div class="class-card-head">
                            <h4 class="class-card-title">Kelas {{ $k['nama'] }}</h4>
                            @if($k['wali'])
                                <span class="badge text-bg-primary">
                                    <i class="bi bi-person-badge-fill" aria-hidden="true"></i> Wali Kelas
                                </span>
                            @else
                                <span class="chip">Guru Mapel</span>
                            @endif
                        </div>

                        <div>
                            <div class="class-card-label mb-1">Mata pelajaran yang diajar</div>

                            @if($k['mapel']->isNotEmpty())
                                <div class="chip-list">
                                    @foreach($k['mapel'] as $nama)
                                        <span class="chip">
                                            <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
                                            {{ $nama }}
                                        </span>
                                    @endforeach
                                </div>
                            @elseif($k['wali'])
                                <span class="cell-muted">Semua mata pelajaran</span>
                            @else
                                <span class="cell-muted">-</span>
                            @endif
                        </div>

                        <div class="class-card-meta">
                            {{ $students->where('classroom_id', $k['id'])->count() }} siswa tampil di bawah
                        </div>

                    </article>
                @endforeach
            </div>

        @endif

    </div>
</section>


{{-- SISWA YANG DAPAT DIAKSES --}}
<section class="card data-card mb-4" aria-labelledby="studentsTitle">

    <div class="data-card-top">
        <strong id="studentsTitle">Siswa yang Dapat Diakses</strong>

        @if($students->count())
            <a href="{{ route('teacher.students.index') }}" class="btn btn-secondary btn-sm">
                Lihat semua
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        @endif
    </div>

    @if($students->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
            <h3>Belum ada siswa</h3>
            <p>Siswa akan muncul setelah admin memberikan penugasan kelas kepada Anda.</p>
        </div>

    @else

        {{-- Filter per kelas + pencarian --}}
        <div class="toolbar">
            <div class="filter-chips" role="group" aria-label="Filter kelas">
                <button type="button" class="btn btn-primary btn-sm" data-kelas="">
                    Semua ({{ $students->count() }})
                </button>
                @foreach($perKelas as $k)
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-kelas="{{ $k['id'] }}">
                        Kelas {{ $k['nama'] }}
                        ({{ $students->where('classroom_id', $k['id'])->count() }})
                    </button>
                @endforeach
            </div>

            <div class="search-box">
                <label for="cariSiswa" class="visually-hidden">Cari siswa</label>
                <input type="search" id="cariSiswa" class="form-control form-control-sm"
                       placeholder="Cari nama atau NIS">
            </div>
        </div>

        <div class="table-responsive scroll-box">
            <table class="table table-hover table-stack align-middle mb-0" id="tabelSiswa">

                <thead>
                    <tr>
                        <th scope="col">Siswa</th>
                        <th scope="col">Kelas</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($students as $student)
                        <tr data-kelas="{{ $student->classroom_id }}"
                            data-cari="{{ mb_strtolower($student->name . ' ' . $student->nis) }}">

                            <td class="cell-name" data-label="Siswa">
                                <div class="person">
                                    <div class="person-avatar" aria-hidden="true">{{ strtoupper(mb_substr($student->name, 0, 1)) }}</div>
                                    <div class="min-w-0">
                                        <div class="person-name">{{ $student->name }}</div>
                                        <div class="cell-muted small">NIS {{ $student->nis }}</div>
                                    </div>
                                </div>
                            </td>

                            <td data-label="Kelas">
                                <span class="badge text-bg-primary">Kelas {{ $student->classroom?->name ?? '-' }}</span>
                            </td>

                            <td class="cell-actions" data-label="Aksi">
                                <div class="actions">
                                    <a href="{{ route('teacher.students.show', $student) }}" class="btn btn-primary btn-sm">
                                        <i class="bi bi-eye-fill" aria-hidden="true"></i>
                                        Detail
                                    </a>
                                    <a href="{{ route('developments.create', ['student' => $student->id]) }}" class="btn btn-secondary btn-sm">
                                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                        Monitoring
                                    </a>
                                </div>
                            </td>

                        </tr>
                    @endforeach

                    <tr id="barisKosong" style="display:none">
                        <td colspan="3" class="text-center text-muted py-4">
                            Tidak ada siswa yang cocok dengan filter.
                        </td>
                    </tr>
                </tbody>

            </table>
        </div>

    @endif

</section>


{{-- MONITORING TERBARU --}}
<section class="card data-card" aria-labelledby="monitoringTitle">

    <div class="data-card-top">
        <strong id="monitoringTitle">Monitoring Terbaru</strong>

        @if($developments->count())
            <a href="{{ route('developments.index') }}" class="btn btn-secondary btn-sm">
                Lihat semua
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        @endif
    </div>

    @if($developments->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-clipboard-x"></i></div>
            <h3>Belum ada data monitoring</h3>
            <p>Pilih siswa, lalu catat perkembangan belajar pertamanya.</p>
            <a href="{{ route('teacher.students.index') }}" class="btn btn-primary">
                <i class="bi bi-people-fill" aria-hidden="true"></i>
                Pilih Siswa
            </a>
        </div>

    @else

        <div class="table-responsive scroll-box">
            <table class="table table-hover table-stack align-middle mb-0">

                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Siswa</th>
                        <th scope="col">Mata Pelajaran</th>
                        <th scope="col">Perkembangan</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($developments as $item)
                        <tr>
                            <td data-label="Tanggal">{{ $item->monitoring_date->format('d-m-Y') }}</td>
                            <td data-label="Siswa">
                                <span class="person-name">{{ $item->student?->name ?? '-' }}</span>
                                @if($item->student?->classroom)
                                    <div class="cell-muted small">Kelas {{ $item->student->classroom->name }}</div>
                                @endif
                            </td>
                            <td data-label="Mata Pelajaran"><span class="badge text-bg-primary">{{ $item->subject }}</span></td>
                            <td data-label="Perkembangan"><span class="cell-muted">{{ \Illuminate\Support\Str::limit($item->development, 80) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>

            </table>
        </div>

    @endif

</section>

@endsection

@push('scripts')
<script>
    (function () {
        var tabel = document.getElementById('tabelSiswa');
        if (!tabel) return;

        var baris  = Array.prototype.slice.call(tabel.querySelectorAll('tbody tr[data-kelas]'));
        var kosong = document.getElementById('barisKosong');
        var cari   = document.getElementById('cariSiswa');
        var tombol = Array.prototype.slice.call(document.querySelectorAll('.filter-chips [data-kelas]'));
        var kelasAktif = '';

        function terapkan() {
            var kata = (cari.value || '').trim().toLowerCase();
            var tampil = 0;

            baris.forEach(function (tr) {
                var cocokKelas = kelasAktif === '' || tr.dataset.kelas === kelasAktif;
                var cocokKata  = kata === '' || tr.dataset.cari.indexOf(kata) !== -1;
                var lihat = cocokKelas && cocokKata;

                tr.style.display = lihat ? '' : 'none';
                if (lihat) tampil++;
            });

            kosong.style.display = tampil === 0 ? '' : 'none';
        }

        tombol.forEach(function (b) {
            b.addEventListener('click', function () {
                kelasAktif = b.dataset.kelas;

                tombol.forEach(function (x) {
                    var aktif = x === b;
                    x.classList.toggle('btn-primary', aktif);
                    x.classList.toggle('btn-outline-secondary', !aktif);
                });

                terapkan();
            });
        });

        cari.addEventListener('input', terapkan);
    })();
</script>
@endpush