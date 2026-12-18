@extends('layouts.app')

@section('title', 'Mata Pelajaran')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Mata Pelajaran
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .m-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .m-stat {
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

        .m-stat::after {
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

        .m-stat--blue   { color: #17335c; }
        .m-stat--green  { color: #1b7a4b; }
        .m-stat--violet { color: #5a3fb0; }
        .m-stat--amber  { color: #8a6100; }

        .m-stat-icon {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: color-mix(in srgb, currentColor 12%, #fff);
            font-size: 1.35rem;
        }

        .m-stat-value {
            font-size: 1.7rem;
            font-weight: 800;
            line-height: 1.1;
            color: var(--navy, #17335c);
        }

        .m-stat-label { font-size: .82rem; color: var(--muted, #718096); }

        .m-link {
            color: var(--navy, #17335c);
            font-weight: 700;
            text-decoration: none;
        }

        .m-link:hover { text-decoration: underline; }

        .m-chips { display: flex; flex-wrap: wrap; gap: 6px; }

        .m-more { font-size: .78rem; font-weight: 700; color: var(--muted, #718096); align-self: center; }

        .m-search {
            display: flex;
            gap: 8px;
            padding: 16px 20px;
            border-bottom: 1px solid var(--line, #e3e8ef);
        }

        .m-search .form-control { min-width: 0; }

        @media (max-width: 1199.98px) {
            .m-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 575.98px) {
            .m-stats { gap: 10px; }
            .m-stat { padding: 14px; gap: 10px; }
            .m-stat-icon { width: 40px; height: 40px; flex-basis: 40px; font-size: 1.1rem; }
            .m-stat-value { font-size: 1.35rem; }
            .m-stat-label { font-size: .74rem; }
            .m-search { padding: 14px; }
        }
    </style>
@endpush

@section('content')

<div class="page-head">

    <p>Daftar mata pelajaran. Klik mapel untuk melihat guru yang mengajar dan kelas tempat mengajarnya.</p>

    <div class="page-actions">
        <a href="{{ route('subjects.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Tambah Mata Pelajaran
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
<div class="m-stats">
    <div class="m-stat m-stat--blue">
        <div class="m-stat-icon" aria-hidden="true"><i class="bi bi-journal-bookmark"></i></div>
        <div>
            <div class="m-stat-value">{{ $stats['mapel'] }}</div>
            <div class="m-stat-label">Total mata pelajaran</div>
        </div>
    </div>

    <div class="m-stat m-stat--green">
        <div class="m-stat-icon" aria-hidden="true"><i class="bi bi-person-workspace"></i></div>
        <div>
            <div class="m-stat-value">{{ $stats['guru'] }}</div>
            <div class="m-stat-label">Guru yang mengampu</div>
        </div>
    </div>

    <div class="m-stat m-stat--violet">
        <div class="m-stat-icon" aria-hidden="true"><i class="bi bi-diagram-3"></i></div>
        <div>
            <div class="m-stat-value">{{ $stats['penugasan'] }}</div>
            <div class="m-stat-label">Penugasan mapel</div>
        </div>
    </div>

    <div class="m-stat m-stat--amber">
        <div class="m-stat-icon" aria-hidden="true"><i class="bi bi-exclamation-triangle"></i></div>
        <div>
            <div class="m-stat-value">{{ $stats['tanpa_guru'] }}</div>
            <div class="m-stat-label">Mapel belum ada guru</div>
        </div>
    </div>
</div>

<div class="card data-card">

    <div class="data-card-top">
        <strong>Daftar Mata Pelajaran</strong>
        <span class="badge text-bg-primary">{{ $subjects->total() }} mapel</span>
    </div>

    <form method="GET" action="{{ route('subjects.index') }}" class="m-search" role="search">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control"
               placeholder="Cari mata pelajaran" aria-label="Cari mata pelajaran">

        <button type="submit" class="btn btn-primary">
            <i class="bi bi-search" aria-hidden="true"></i>
            <span class="d-none d-sm-inline">Cari</span>
        </button>

        @if(request()->filled('q'))
            <a href="{{ route('subjects.index') }}" class="btn btn-secondary" aria-label="Reset pencarian">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </a>
        @endif
    </form>

    @if($subjects->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-journal-bookmark"></i></div>

            @if(request()->filled('q'))
                <h3>Mata pelajaran tidak ditemukan</h3>
                <p>Coba kata kunci lain.</p>
                <a href="{{ route('subjects.index') }}" class="btn btn-secondary">Reset pencarian</a>
            @else
                <h3>Belum ada mata pelajaran</h3>
                <p>Tambahkan mata pelajaran agar guru dapat ditugaskan dan monitoring dapat dicatat.</p>
                <a href="{{ route('subjects.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    Tambah Mata Pelajaran
                </a>
            @endif
        </div>

    @else

        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">

                <thead>
                    <tr>
                        <th scope="col">Mata Pelajaran</th>
                        <th scope="col">Guru Pengajar</th>
                        <th scope="col">Kelas</th>
                        <th scope="col">Monitoring</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($subjects as $subject)
                        @php
                            $gurus = $subject->assignments->pluck('teacher')->filter()->unique('id')->values();
                            $kelas = $subject->assignments->pluck('classroom')->filter()->unique('id')
                                        ->sortBy('name', SORT_NATURAL)->values();
                            $dipakai = ($subject->assignments_count + $subject->developments_count) > 0;
                        @endphp

                        <tr>

                            <td class="cell-name" data-label="Mata Pelajaran">
                                <div class="person">
                                    <div class="person-avatar" aria-hidden="true"><i class="bi bi-journal-bookmark-fill"></i></div>
                                    <a href="{{ route('subjects.show', $subject) }}" class="m-link person-name">{{ $subject->name }}</a>
                                </div>
                            </td>

                            <td data-label="Guru Pengajar">
                                @if($gurus->isEmpty())
                                    <span class="chip is-gold">Belum ada guru</span>
                                @else
                                    <div class="m-chips">
                                        @foreach($gurus->take(3) as $g)
                                            <span class="chip">{{ $g->nama ?? $g->name }}</span>
                                        @endforeach

                                        @if($gurus->count() > 3)
                                            <span class="m-more">+{{ $gurus->count() - 3 }} lagi</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td data-label="Kelas">
                                @if($kelas->isEmpty())
                                    <span class="cell-muted">-</span>
                                @else
                                    <div class="m-chips">
                                        @foreach($kelas->take(4) as $k)
                                            <span class="badge text-bg-primary">Kelas {{ $k->name }}</span>
                                        @endforeach

                                        @if($kelas->count() > 4)
                                            <span class="m-more">+{{ $kelas->count() - 4 }} lagi</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td data-label="Monitoring">
                                <span class="cell-muted">{{ $subject->developments_count }} catatan</span>
                            </td>

                            <td class="cell-actions" data-label="Aksi">
                                <div class="actions">

                                    <a href="{{ route('subjects.show', $subject) }}" class="btn btn-primary btn-sm" aria-label="Lihat {{ $subject->name }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        Lihat
                                    </a>

                                    <a href="{{ route('subjects.edit', $subject) }}" class="btn btn-secondary btn-sm" aria-label="Edit {{ $subject->name }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    @if($dipakai)
                                        <button type="button" class="btn btn-outline-danger btn-sm" disabled
                                                title="Tidak dapat dihapus: sudah dipakai pada penugasan atau monitoring">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    @else
                                        <form action="{{ route('subjects.destroy', $subject) }}" method="POST" data-confirm-delete data-name="{{ $subject->name }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Hapus {{ $subject->name }}">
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

        <div class="data-card-bottom">{{ $subjects->links() }}</div>

    @endif

</div>

@include('partials.confirm-delete', ['noun' => 'mata pelajaran'])

@endsection