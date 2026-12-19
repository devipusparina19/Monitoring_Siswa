@extends('layouts.app')

@section('title', 'Detail Penugasan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('assignments.index') }}">Penugasan Guru</a> / Detail
@endsection

@push('styles')
    @include('partials.ui-extras')
    @include('assignments._styles')
@endpush

@section('content')

@php
    $namaGuru  = $guru?->nama ?? 'Guru dihapus';
    $waliKelas = $assignment->isHomeroom();
    $namaKelas = $assignment->classroom?->name ?? '-';
    $label     = $namaGuru . ' — ' . ($waliKelas ? 'Wali Kelas ' : '') . $namaKelas;
@endphp

{{-- RINGKASAN --}}
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">

            <div class="d-flex align-items-center gap-3">
                <div class="hero-avatar" aria-hidden="true">{{ strtoupper(mb_substr($namaGuru, 0, 1)) }}</div>
                <div>
                    <h2 class="h4 mb-1">{{ $namaGuru }}</h2>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if($waliKelas)
                            <span class="badge text-bg-primary">Wali Kelas</span>
                        @else
                            <span class="chip">Guru Mata Pelajaran</span>
                        @endif
                        <span class="text-muted">Kelas {{ $namaKelas }}</span>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('assignments.index') }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
                </a>
                <a href="{{ route('assignments.edit', $assignment) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i> Ubah Penugasan
                </a>
                <form action="{{ route('assignments.destroy', $assignment) }}" method="POST"
                      data-confirm-delete data-name="{{ $label }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-trash3" aria-hidden="true"></i> Hapus
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>

{{-- STATISTIK --}}
<div class="row g-3 mb-4">
    @foreach ([
        ['Mata pelajaran', $mapel->count(), 'bi-journal-bookmark-fill'],
        ['Siswa di kelas ini', $siswa->count(), 'bi-people-fill'],
        ['Monitoring oleh guru ini', $totalMonitoring, 'bi-clipboard2-check-fill'],
        ['Guru lain di kelas ini', $rekan->count(), 'bi-person-badge-fill'],
    ] as [$judul, $angka, $ikon])
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid"><i class="bi {{ $ikon }}"></i></div>
                <div>
                    <div class="stat-value">{{ $angka }}</div>
                    <div class="stat-label">{{ $judul }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4 mb-4">

    {{-- KIRI: GURU + HAK AKSES --}}
    <div class="col-12 col-lg-5">

        <div class="card mb-4">
            <div class="card-body">
                <h3 class="form-section-title">
                    <i class="bi bi-person-vcard-fill" aria-hidden="true"></i> Informasi Guru
                </h3>

                @if($guru)
                    <dl class="info-list">
                        <div>
                            <dt>Nama</dt>
                            <dd><a href="{{ route('gurus.show', $guru) }}">{{ $guru->nama }}</a></dd>
                        </div>
                        <div>
                            <dt>NIP</dt>
                            <dd>{{ $guru->nip ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt>Nomor kontak</dt>
                            <dd>{{ $guru->nomor_kontak ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt>Email akun</dt>
                            <dd>{{ $guru->user?->email ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt>Status akun</dt>
                            <dd>
                                @if(($guru->user?->status_akun) === 'aktif')
                                    <span class="badge text-bg-success">Aktif</span>
                                @elseif($guru->user)
                                    <span class="badge text-bg-secondary">{{ ucfirst($guru->user->status_akun ?? 'Tidak aktif') }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="text-muted mb-0">Data guru sudah dihapus.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="form-section-title">
                    <i class="bi bi-shield-check" aria-hidden="true"></i> Hak Akses
                </h3>

                @if($waliKelas)
                    <p class="mb-2">
                        Sebagai <strong>wali kelas</strong>, guru ini bertanggung jawab atas seluruh siswa Kelas {{ $namaKelas }}.
                    </p>
                @else
                    <p class="mb-2">
                        Sebagai <strong>guru mata pelajaran</strong>, guru ini hanya bisa menilai siswa Kelas {{ $namaKelas }}
                        untuk mata pelajaran di bawah ini.
                    </p>
                @endif

                <div class="small text-muted mb-1">Mata pelajaran yang boleh dinilai</div>
                @if($mapel->isNotEmpty())
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($mapel as $m)
                            <span class="chip">{{ $m->name }}</span>
                        @endforeach
                    </div>
                @elseif($waliKelas)
                    <span class="cell-muted">Semua mata pelajaran</span>
                @else
                    <span class="cell-muted">Belum ada mata pelajaran</span>
                @endif
            </div>
        </div>

    </div>

    {{-- KANAN: SISWA --}}
    <div class="col-12 col-lg-7">
        <div class="card data-card h-100">
            <div class="data-card-top">
                <strong>Siswa Kelas {{ $namaKelas }}</strong>
                <span class="badge text-bg-primary">{{ $siswa->count() }} siswa</span>
            </div>

            @if($siswa->isEmpty())
                <div class="empty-state">
                    <div class="empty-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                    <h3>Belum ada siswa</h3>
                    <p>Siswa akan tampil di sini setelah dimasukkan ke kelas ini.</p>
                </div>
            @else
                <div class="table-responsive scroll-box">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">No.</th>
                                <th scope="col">NIS</th>
                                <th scope="col">Nama</th>
                                <th scope="col">L/P</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($siswa as $s)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $s->nis }}</td>
                                    <td><a href="{{ route('students.show', $s) }}">{{ $s->name }}</a></td>
                                    <td>{{ $s->gender }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

</div>

{{-- GURU LAIN DI KELAS INI --}}
<div class="card data-card mb-4">
    <div class="data-card-top">
        <strong>Guru Lain di Kelas {{ $namaKelas }}</strong>
        <span class="badge text-bg-primary">{{ $rekan->count() }} penugasan</span>
    </div>

    @if($rekan->isEmpty())
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-diagram-3"></i></div>
            <h3>Belum ada guru lain</h3>
            <p>Hanya guru ini yang ditugaskan di kelas ini.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">
                <thead>
                    <tr>
                        <th scope="col">Guru</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Mata Pelajaran</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekan as $r)
                        @php
                            $m = $r->subjects->pluck('name');
                            if ($m->isEmpty() && $r->subject) {
                                $m = collect([$r->subject->name]);
                            }
                        @endphp
                        <tr>
                            <td data-label="Guru">{{ $r->teacher?->nama ?? 'Guru dihapus' }}</td>
                            <td data-label="Jenis">
                                @if($r->isHomeroom())
                                    <span class="badge text-bg-primary">Wali Kelas</span>
                                @else
                                    <span class="chip">Guru Mapel</span>
                                @endif
                            </td>
                            <td data-label="Mata Pelajaran">
                                @if($m->isNotEmpty())
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($m as $nama)
                                            <span class="chip">{{ $nama }}</span>
                                        @endforeach
                                    </div>
                                @elseif($r->isHomeroom())
                                    <span class="cell-muted">Semua mata pelajaran</span>
                                @else
                                    <span class="cell-muted">-</span>
                                @endif
                            </td>
                            <td data-label="Aksi">
                                <a href="{{ route('assignments.show', $r) }}" class="btn btn-secondary btn-sm">
                                    <i class="bi bi-eye" aria-hidden="true"></i> Lihat
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- MONITORING TERBARU --}}
<div class="card data-card">
    <div class="data-card-top">
        <strong>Monitoring Terbaru oleh Guru Ini di Kelas {{ $namaKelas }}</strong>
        <span class="badge text-bg-primary">{{ $totalMonitoring }} total</span>
    </div>

    @if($monitoringTerbaru->isEmpty())
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-clipboard2"></i></div>
            <h3>Belum ada monitoring</h3>
            <p>Guru ini belum membuat penilaian untuk siswa di kelas ini.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Siswa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monitoringTerbaru as $d)
                        <tr>
                            <td data-label="Tanggal">
                                {{ $d->monitoring_date ? \Illuminate\Support\Carbon::parse($d->monitoring_date)->format('d/m/Y') : '-' }}
                            </td>
                            <td data-label="Siswa">{{ $d->student?->name ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@include('partials.confirm-delete', [
    'noun' => 'penugasan',
    'note' => 'Catatan monitoring yang sudah dibuat guru tetap tersimpan.',
])

@endsection