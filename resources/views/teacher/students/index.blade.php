@extends('layouts.app')

@section('title', 'Siswa Saya')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Siswa Saya
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        /* ---------- Tab peran ---------- */
        .scope-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            padding: 1rem 1.25rem 0;
        }
        .scope-tab {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
            padding: .5rem .9rem;
            border-radius: 999px;
            border: 1px solid var(--bs-border-color, #dee2e6);
            background: transparent;
            color: inherit;
            text-decoration: none;
            font-weight: 600;
            font-size: .9rem;
            transition: background .15s, border-color .15s;
        }
        .scope-tab:hover { background: rgba(13, 110, 253, .06); border-color: rgba(13, 110, 253, .4); color: inherit; }
        .scope-tab.is-active { background: var(--bs-primary, #0d6efd); border-color: var(--bs-primary, #0d6efd); color: #fff; }
        .scope-tab .count {
            font-size: .75rem;
            padding: .1rem .5rem;
            border-radius: 999px;
            background: rgba(0, 0, 0, .08);
        }
        .scope-tab.is-active .count { background: rgba(255, 255, 255, .25); }

        /* ---------- Chip kelas ---------- */
        .class-strip {
            display: flex;
            gap: .5rem;
            overflow-x: auto;
            padding: .85rem 1.25rem .25rem;
            scrollbar-width: thin;
        }
        .class-pill {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .35rem .75rem;
            border-radius: 8px;
            border: 1px solid var(--bs-border-color, #dee2e6);
            font-size: .85rem;
            color: inherit;
            text-decoration: none;
            white-space: nowrap;
        }
        .class-pill:hover { border-color: var(--bs-primary, #0d6efd); color: inherit; }
        .class-pill.is-active { border-color: var(--bs-primary, #0d6efd); background: rgba(13, 110, 253, .1); font-weight: 600; }
        .class-pill small { opacity: .7; }

        /* ---------- Filter aktif ---------- */
        .active-filters {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .5rem;
            padding: 0 1.25rem .75rem;
            font-size: .85rem;
        }
        .result-info { padding: 0 1.25rem .75rem; font-size: .85rem; }

        /* ---------- Header kelompok kelas ---------- */
        .group-row td {
            background: rgba(13, 110, 253, .06);
            border-top: 2px solid rgba(13, 110, 253, .25);
            padding: .7rem 1rem;
        }
        .group-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .5rem .75rem;
        }
        .group-title { font-weight: 700; font-size: 1rem; }
        .group-meta { margin-left: auto; font-size: .8rem; opacity: .75; }

        @media (max-width: 767.98px) {
            .group-row, .group-row td { display: block; width: 100%; }
            .group-meta { margin-left: 0; }
            .scope-tabs { padding-inline: 1rem; }
            .class-strip, .active-filters, .result-info { padding-inline: 1rem; }
        }
    </style>
@endpush

@section('content')

@php
    $adaFilter = request()->filled('q')
        || request()->filled('classroom_id')
        || request()->filled('gender')
        || $scope !== 'all';

    // Kelompokkan siswa di halaman ini per kelas (urutan tetap sesuai query)
    $grup = $students->getCollection()->groupBy('classroom_id');

    $namaKelasDipilih = $classrooms->firstWhere('id', (int) request('classroom_id'))?->name;
@endphp

<div class="page-head">
    <p>Siswa dari semua kelas yang Anda ampu, baik sebagai wali kelas maupun guru mata pelajaran. Gunakan tab, chip kelas, atau pencarian untuk menemukan siswa dengan cepat.</p>
</div>

<div class="card data-card">

    <div class="data-card-top">
        <strong>Daftar Siswa</strong>
        <span class="badge text-bg-primary">{{ $stats['all'] }} siswa total</span>
    </div>

    {{-- TAB PERAN --}}
    <nav class="scope-tabs" aria-label="Filter peran">
        <a href="{{ request()->fullUrlWithQuery(['scope' => null, 'classroom_id' => null, 'page' => null]) }}"
           class="scope-tab {{ $scope === 'all' ? 'is-active' : '' }}"
           @if($scope === 'all') aria-current="page" @endif>
            <i class="bi bi-grid-fill" aria-hidden="true"></i>
            Semua
            <span class="count">{{ $stats['all'] }}</span>
        </a>

        <a href="{{ request()->fullUrlWithQuery(['scope' => 'wali', 'classroom_id' => null, 'page' => null]) }}"
           class="scope-tab {{ $scope === 'wali' ? 'is-active' : '' }}"
           @if($scope === 'wali') aria-current="page" @endif>
            <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
            Kelas Wali Saya
            <span class="count">{{ $stats['wali'] }}</span>
        </a>

        <a href="{{ request()->fullUrlWithQuery(['scope' => 'mapel', 'classroom_id' => null, 'page' => null]) }}"
           class="scope-tab {{ $scope === 'mapel' ? 'is-active' : '' }}"
           @if($scope === 'mapel') aria-current="page" @endif>
            <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
            Kelas Mapel Saya
            <span class="count">{{ $stats['mapel'] }}</span>
        </a>
    </nav>

    {{-- CHIP KELAS (LONCAT CEPAT) --}}
    @if($classrooms->isNotEmpty())
        <div class="class-strip" role="list" aria-label="Pilih kelas">
            @foreach($classrooms as $classroom)
                @php
                    $info    = $kelasInfo[$classroom->id] ?? ['wali' => false, 'mapel' => []];
                    $tampil  = $scope === 'all' || ($scope === 'wali' && $info['wali']) || ($scope === 'mapel' && ! $info['wali']);
                    $aktif   = (int) request('classroom_id') === (int) $classroom->id;
                @endphp

                @if($tampil)
                    <a role="listitem"
                       href="{{ request()->fullUrlWithQuery(['classroom_id' => $aktif ? null : $classroom->id, 'page' => null]) }}"
                       class="class-pill {{ $aktif ? 'is-active' : '' }}"
                       title="{{ $info['wali'] ? 'Anda wali kelas' : 'Guru mapel' }}">
                        <i class="bi {{ $info['wali'] ? 'bi-person-badge-fill text-primary' : 'bi-journal-text' }}" aria-hidden="true"></i>
                        Kelas {{ $classroom->name }}
                        <small>{{ $jumlahPerKelas[$classroom->id] ?? 0 }}</small>
                    </a>
                @endif
            @endforeach
        </div>
    @endif

    {{-- FORM FILTER --}}
    <form method="GET" action="{{ route('teacher.students.index') }}" class="filter-bar" id="filterForm">

        @if($scope !== 'all')
            <input type="hidden" name="scope" value="{{ $scope }}">
        @endif

        <div class="field grow">
            <label class="form-label" for="q">Cari siswa</label>
            <input id="q" type="search" name="q" class="form-control" placeholder="Ketik nama atau NIS" value="{{ request('q') }}">
        </div>

        <div class="field">
            <label class="form-label" for="classroom_id">Kelas</label>
            <select id="classroom_id" name="classroom_id" class="form-select auto-submit">
                <option value="">Semua kelas</option>
                @foreach($classrooms as $classroom)
                    @php $info = $kelasInfo[$classroom->id] ?? ['wali' => false]; @endphp
                    @if($scope === 'all' || ($scope === 'wali' && $info['wali']) || ($scope === 'mapel' && ! $info['wali']))
                        <option value="{{ $classroom->id }}" @selected(request('classroom_id') == $classroom->id)>
                            Kelas {{ $classroom->name }}{{ $info['wali'] ? ' (Wali)' : '' }}
                        </option>
                    @endif
                @endforeach
            </select>
        </div>

        <div class="field">
            <label class="form-label" for="gender">Jenis kelamin</label>
            <select id="gender" name="gender" class="form-select auto-submit">
                <option value="">Semua</option>
                <option value="L" @selected(request('gender') === 'L')>Laki-laki</option>
                <option value="P" @selected(request('gender') === 'P')>Perempuan</option>
            </select>
        </div>

        <div class="field">
            <label class="form-label" for="sort">Urutkan</label>
            <select id="sort" name="sort" class="form-select auto-submit">
                <option value="" @selected(! request('sort'))>Per kelas, lalu nama</option>
                <option value="nama" @selected(request('sort') === 'nama')>Nama A-Z</option>
                <option value="nis" @selected(request('sort') === 'nis')>NIS</option>
            </select>
        </div>

        <div class="field">
            <label class="form-label" for="per_page">Tampilkan</label>
            <select id="per_page" name="per_page" class="form-select auto-submit">
                @foreach([10, 25, 50, 100] as $n)
                    <option value="{{ $n }}" @selected((int) request('per_page', 25) === $n)>{{ $n }} / halaman</option>
                @endforeach
            </select>
        </div>

        <div class="btn-row">
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-search" aria-hidden="true"></i>
                Cari
            </button>
            @if($adaFilter)
                <a href="{{ route('teacher.students.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>

    </form>

    {{-- RINGKASAN FILTER AKTIF --}}
    @if($adaFilter)
        <div class="active-filters">
            <span class="cell-muted">Filter aktif:</span>

            @if($scope === 'wali')
                <span class="badge text-bg-secondary">Kelas wali saya</span>
            @elseif($scope === 'mapel')
                <span class="badge text-bg-secondary">Kelas mapel saya</span>
            @endif

            @if($namaKelasDipilih)
                <span class="badge text-bg-secondary">Kelas {{ $namaKelasDipilih }}</span>
            @endif

            @if(request()->filled('gender'))
                <span class="badge text-bg-secondary">{{ request('gender') === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
            @endif

            @if(request()->filled('q'))
                <span class="badge text-bg-secondary">"{{ request('q') }}"</span>
            @endif
        </div>
    @endif

    @if($students->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
            @if($adaFilter)
                <h3>Siswa tidak ditemukan</h3>
                <p>Coba ubah kata kunci, kelas, atau tab peran yang dipilih.</p>
                <a href="{{ route('teacher.students.index') }}" class="btn btn-secondary">Reset filter</a>
            @else
                <h3>Belum ada siswa</h3>
                <p>Siswa muncul setelah admin memberikan penugasan kelas kepada Anda.</p>
            @endif
        </div>

    @else

        <div class="result-info cell-muted">
            Menampilkan {{ $students->firstItem() }}-{{ $students->lastItem() }} dari {{ $students->total() }} siswa
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">

                <thead>
                    <tr>
                        <th scope="col">Siswa</th>
                        <th scope="col">Kelas</th>
                        <th scope="col">Orang Tua</th>
                        <th scope="col">JK</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($grup as $classroomId => $daftarSiswa)
                        @php
                            $kelas = $daftarSiswa->first()->classroom;
                            $info  = $kelasInfo[$classroomId] ?? ['wali' => false, 'mapel' => []];
                        @endphp

                        {{-- HEADER KELOMPOK KELAS --}}
                        <tr class="group-row">
                            <td colspan="5">
                                <div class="group-head">
                                    <span class="group-title">
                                        <i class="bi bi-building" aria-hidden="true"></i>
                                        Kelas {{ $kelas?->name ?? '-' }}
                                    </span>

                                    @if($info['wali'])
                                        <span class="badge text-bg-primary">
                                            <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
                                            Wali Kelas
                                        </span>
                                    @endif

                                    @if(! empty($info['mapel']))
                                        <span class="badge text-bg-success">
                                            <i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i>
                                            Guru Mapel: {{ implode(', ', $info['mapel']) }}
                                        </span>
                                    @elseif(! $info['wali'])
                                        <span class="badge text-bg-secondary">Guru Mapel</span>
                                    @endif

                                    <span class="group-meta">{{ $daftarSiswa->count() }} siswa di halaman ini</span>
                                </div>
                            </td>
                        </tr>

                        @foreach($daftarSiswa as $student)
                            <tr>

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
                                    @if($info['wali'])
                                        <div class="cell-muted small mt-1">Kelas wali Anda</div>
                                    @endif
                                </td>

                                <td data-label="Orang Tua">
                                    @forelse($student->parents as $ortu)
                                        <div class="{{ ! $loop->last ? 'mb-1' : '' }}">
                                            <div class="person-name">{{ $ortu->nama }}</div>
                                            <div class="cell-muted small">
                                                @if($ortu->nomor_kontak)
                                                    <i class="bi bi-telephone" aria-hidden="true"></i>
                                                    {{ $ortu->nomor_kontak }}
                                                @else
                                                    Nomor belum diisi
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <span class="cell-muted">Belum ada data orang tua</span>
                                    @endforelse
                                </td>

                                <td data-label="JK">{{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>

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
                    @endforeach
                </tbody>

            </table>
        </div>

        <div class="data-card-bottom">{{ $students->links() }}</div>

    @endif

</div>

@endsection

@push('scripts')
<script>
    // Kirim form otomatis saat dropdown filter diganti
    document.querySelectorAll('#filterForm .auto-submit').forEach(function (el) {
        el.addEventListener('change', function () {
            document.getElementById('filterForm').submit();
        });
    });
</script>
@endpush