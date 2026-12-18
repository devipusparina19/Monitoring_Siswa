@extends('layouts.app')

@section('title', 'Data Kelas')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Data Kelas
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .c-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .c-stat {
            position: relative;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px;
            background: #fff;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 18px;
            overflow: hidden;
        }

        .c-stat::after {
            content: "";
            position: absolute;
            right: -22px;
            top: -22px;
            width: 84px;
            height: 84px;
            border-radius: 50%;
            background: currentColor;
            opacity: .06;
        }

        .c-stat--blue   { color: #17335c; }
        .c-stat--green  { color: #1b7a4b; }
        .c-stat--amber  { color: #8a6100; }
        .c-stat--violet { color: #5a3fb0; }

        .c-stat-icon {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: color-mix(in srgb, currentColor 12%, #fff);
            font-size: 1.35rem;
        }

        .c-stat-value {
            font-size: 1.7rem;
            font-weight: 800;
            line-height: 1.1;
            color: var(--navy, #17335c);
        }

        .c-stat-label { font-size: .82rem; color: var(--muted, #718096); }

        .c-link {
            color: var(--navy, #17335c);
            font-weight: 700;
            text-decoration: none;
        }

        .c-link:hover { text-decoration: underline; }

        @media (max-width: 1199.98px) {
            .c-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 575.98px) {
            .c-stats { gap: 10px; }
            .c-stat { padding: 14px; gap: 10px; }
            .c-stat-icon { width: 40px; height: 40px; flex-basis: 40px; font-size: 1.1rem; }
            .c-stat-value { font-size: 1.35rem; }
            .c-stat-label { font-size: .74rem; }
        }
    </style>
@endpush

@section('content')

<div class="page-head">

    <p>Kelola daftar kelas. Klik kelas untuk melihat siswa dan orang tuanya. Wali kelas ditetapkan di menu Penugasan Guru.</p>

    <div class="page-actions">
        <a href="{{ route('classrooms.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Tambah Kelas
        </a>
    </div>

</div>

@if(session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

{{-- STATISTIK --}}
<div class="c-stats">
    <div class="c-stat c-stat--blue">
        <div class="c-stat-icon" aria-hidden="true"><i class="bi bi-building"></i></div>
        <div>
            <div class="c-stat-value">{{ $stats['kelas'] }}</div>
            <div class="c-stat-label">Total kelas</div>
        </div>
    </div>

    <div class="c-stat c-stat--green">
        <div class="c-stat-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></div>
        <div>
            <div class="c-stat-value">{{ $stats['siswa'] }}</div>
            <div class="c-stat-label">Total siswa</div>
        </div>
    </div>

    <div class="c-stat c-stat--amber">
        <div class="c-stat-icon" aria-hidden="true"><i class="bi bi-person-exclamation"></i></div>
        <div>
            <div class="c-stat-value">{{ $stats['tanpa_wali'] }}</div>
            <div class="c-stat-label">Belum ada wali kelas</div>
        </div>
    </div>

    <div class="c-stat c-stat--violet">
        <div class="c-stat-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
        <div>
            <div class="c-stat-value">{{ $stats['tanpa_ortu'] }}</div>
            <div class="c-stat-label">Siswa belum ada orang tua</div>
        </div>
    </div>
</div>

<div class="card data-card">

    <div class="data-card-top">
        <strong>Daftar Kelas</strong>
        <span class="badge text-bg-primary">{{ $classrooms->total() }} kelas</span>
    </div>

    @if($classrooms->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-building"></i></div>
            <h3>Belum ada kelas</h3>
            <p>Tambahkan kelas terlebih dahulu sebelum memasukkan siswa dan penugasan guru.</p>
            <a href="{{ route('classrooms.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                Tambah Kelas
            </a>
        </div>

    @else

        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">

                <thead>
                    <tr>
                        <th scope="col">Kelas</th>
                        <th scope="col">Jumlah Siswa</th>
                        <th scope="col">Orang Tua</th>
                        <th scope="col">Wali Kelas</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($classrooms as $classroom)
                        @php
                            $wali = $classroom->homeroomAssignment?->teacher;
                            $waliNama = $wali?->nama ?? $wali?->name;
                        @endphp

                        <tr>

                            <td class="cell-name" data-label="Kelas">
                                <div class="person">
                                    <div class="person-avatar" aria-hidden="true"><i class="bi bi-building"></i></div>
                                    <a href="{{ route('classrooms.show', $classroom) }}" class="c-link person-name">
                                        Kelas {{ $classroom->name }}
                                    </a>
                                </div>
                            </td>

                            <td data-label="Jumlah Siswa">
                                <span class="badge text-bg-primary">{{ $classroom->students_count }} siswa</span>
                            </td>

                            <td data-label="Orang Tua">
                                @if($classroom->students_count === 0)
                                    <span class="cell-muted">-</span>
                                @elseif($classroom->tanpa_ortu_count > 0)
                                    <span class="chip is-gold">{{ $classroom->tanpa_ortu_count }} siswa belum terhubung</span>
                                @else
                                    <span class="chip">Semua terhubung</span>
                                @endif
                            </td>

                            <td data-label="Wali Kelas">
                                @if($waliNama)
                                    <span class="cell-muted">{{ $waliNama }}</span>
                                @else
                                    <span class="chip is-gold">Belum ditentukan</span>
                                @endif
                            </td>

                            <td class="cell-actions" data-label="Aksi">
                                <div class="actions">

                                    <a href="{{ route('classrooms.show', $classroom) }}" class="btn btn-primary btn-sm" aria-label="Lihat siswa kelas {{ $classroom->name }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        Lihat
                                    </a>

                                    <a href="{{ route('classrooms.edit', $classroom) }}" class="btn btn-secondary btn-sm" aria-label="Edit kelas {{ $classroom->name }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    @if($classroom->students_count > 0)
                                        <button type="button" class="btn btn-outline-danger btn-sm" disabled
                                                title="Tidak dapat dihapus: kelas masih memiliki siswa">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    @else
                                        <form action="{{ route('classrooms.destroy', $classroom) }}" method="POST" data-confirm-delete data-name="Kelas {{ $classroom->name }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Hapus kelas {{ $classroom->name }}">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                                Hapus
                                            </button>
                                        </form>
                                    @endif

                                </div>
                            </td>

                        </tr>
                    @endforeach
                </tbody>

            </table>
        </div>

        <div class="data-card-bottom">{{ $classrooms->links() }}</div>

    @endif

</div>

@include('partials.confirm-delete', ['noun' => 'kelas'])

@endsection