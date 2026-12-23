@extends('layouts.app')

@section('title', 'Mata Pelajaran')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Mata Pelajaran
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .m-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-bottom: 18px; }

        .m-stat {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px;
            background: #fff;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 18px;
        }

        .m-stat-icon {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: var(--soft, #eaf0f8);
            color: var(--navy, #17335c);
            font-size: 1.35rem;
        }

        .m-stat-value { font-size: 1.7rem; font-weight: 800; line-height: 1.1; color: var(--navy, #17335c); }
        .m-stat-label { font-size: .82rem; color: var(--muted, #718096); }

        .m-link { color: var(--navy, #17335c); font-weight: 700; text-decoration: none; }
        .m-link:hover { text-decoration: underline; }

        .m-pengajar { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; }
        .m-pengajar li { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
        .m-guru { margin-right: 4px; font-weight: 700; color: var(--navy, #17335c); }

        .m-search { display: flex; gap: 8px; padding: 16px 20px; border-bottom: 1px solid var(--line, #e3e8ef); }
        .m-search .form-control { min-width: 0; }

        @media (max-width: 767.98px) {
            .m-stats { grid-template-columns: 1fr; gap: 10px; }
            .m-search { padding: 14px; }
        }
    </style>
@endpush

@section('content')

<div class="page-head">
    <p>Setiap mata pelajaran dicatat satu kali, lengkap dengan guru dan kelas yang diajarnya.</p>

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

<div class="m-stats">
    <div class="m-stat">
        <div class="m-stat-icon" aria-hidden="true"><i class="bi bi-journal-bookmark"></i></div>
        <div>
            <div class="m-stat-value">{{ $stats['mapel'] }}</div>
            <div class="m-stat-label">Mata pelajaran</div>
        </div>
    </div>

    <div class="m-stat">
        <div class="m-stat-icon" aria-hidden="true"><i class="bi bi-person-workspace"></i></div>
        <div>
            <div class="m-stat-value">{{ $stats['guru'] }}</div>
            <div class="m-stat-label">Guru pengajar</div>
        </div>
    </div>

    <div class="m-stat">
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
                <p>Tambahkan mata pelajaran agar guru dapat ditugaskan.</p>
                <a href="{{ route('subjects.create') }}" class="btn btn-primary">Tambah Mata Pelajaran</a>
            @endif
        </div>

    @else

        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">

                <thead>
                    <tr>
                        <th scope="col">Mata Pelajaran</th>
                        <th scope="col">Guru dan Kelas</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($subjects as $subject)
                        @php
                            $guruMapel = $pengajar->get($subject->id, collect());
                            $dipakai = $guruMapel->isNotEmpty() || $subject->developments_count > 0;
                        @endphp

                        <tr>
                            <td class="cell-name" data-label="Mata Pelajaran">
                                <a href="{{ route('subjects.show', $subject) }}" class="m-link">{{ $subject->name }}</a>
                            </td>

                            <td data-label="Guru dan Kelas">
                                @if($guruMapel->isEmpty())
                                    <span class="chip is-gold">Belum ada guru</span>
                                @else
                                    <ul class="m-pengajar">
                                        @foreach($guruMapel as $g)
                                            <li>
                                                <span class="m-guru">{{ $g['nama'] }}</span>
                                                @foreach($g['kelas'] as $k)
                                                    <span class="badge text-bg-primary">Kelas {{ $k['nama'] }}</span>
                                                @endforeach
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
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
                                        <form action="{{ route('subjects.destroy', $subject) }}" method="POST"
                                              data-confirm-delete data-name="{{ $subject->name }}">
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