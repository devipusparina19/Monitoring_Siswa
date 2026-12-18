@extends('layouts.app')

@section('title', 'Data Siswa')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Data Siswa
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .s-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .s-stat {
            position: relative;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px;
            background: #fff;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 18px;
            overflow: hidden;
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .s-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(23, 51, 92, .08);
        }

        .s-stat::after {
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

        .s-stat--blue   { color: #17335c; }
        .s-stat--sky    { color: #0f6fa8; }
        .s-stat--pink   { color: #b0356f; }
        .s-stat--amber  { color: #8a6100; }

        .s-stat-icon {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: color-mix(in srgb, currentColor 12%, #fff);
            font-size: 1.35rem;
        }

        .s-stat-value {
            font-size: 1.7rem;
            font-weight: 800;
            line-height: 1.1;
            color: var(--navy, #17335c);
        }

        .s-stat-label {
            font-size: .82rem;
            color: var(--muted, #718096);
        }

        .s-name-link {
            color: var(--navy, #17335c);
            font-weight: 700;
            text-decoration: none;
        }

        .s-name-link:hover { text-decoration: underline; }

        .s-more {
            font-size: .78rem;
            font-weight: 700;
            color: var(--muted, #718096);
        }

        .s-filter-note {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 20px 14px;
            padding: 10px 14px;
            border-radius: 12px;
            background: #fff3d6;
            color: #8a6100;
            font-size: .86rem;
            font-weight: 600;
        }

        @media (max-width: 1199.98px) {
            .s-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 575.98px) {
            .s-stats { gap: 10px; }
            .s-stat { padding: 14px; gap: 10px; }
            .s-stat-icon { width: 40px; height: 40px; flex-basis: 40px; font-size: 1.1rem; }
            .s-stat-value { font-size: 1.35rem; }
            .s-stat-label { font-size: .74rem; }
            .s-filter-note { margin: 0 14px 12px; }
        }
    </style>
@endpush

@section('content')

@php
    $adaFilter = request()->filled('q') || request()->filled('classroom_id') || request()->filled('parent');
@endphp

<div class="page-head">

    <p>Kelola data siswa, kelasnya, dan orang tua atau wali yang terhubung.</p>

    <div class="page-actions">
        <a href="{{ route('students.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Tambah Siswa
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
<div class="s-stats">
    <div class="s-stat s-stat--blue">
        <div class="s-stat-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></div>
        <div>
            <div class="s-stat-value">{{ $stats['total'] }}</div>
            <div class="s-stat-label">Total siswa</div>
        </div>
    </div>

    <div class="s-stat s-stat--sky">
        <div class="s-stat-icon" aria-hidden="true"><i class="bi bi-gender-male"></i></div>
        <div>
            <div class="s-stat-value">{{ $stats['laki'] }}</div>
            <div class="s-stat-label">Laki-laki</div>
        </div>
    </div>

    <div class="s-stat s-stat--pink">
        <div class="s-stat-icon" aria-hidden="true"><i class="bi bi-gender-female"></i></div>
        <div>
            <div class="s-stat-value">{{ $stats['perempuan'] }}</div>
            <div class="s-stat-label">Perempuan</div>
        </div>
    </div>

    <a href="{{ route('students.index', ['parent' => 'none']) }}" class="s-stat s-stat--amber text-decoration-none">
        <div class="s-stat-icon" aria-hidden="true"><i class="bi bi-person-exclamation"></i></div>
        <div>
            <div class="s-stat-value">{{ $stats['tanpa_ortu'] }}</div>
            <div class="s-stat-label">Belum ada orang tua</div>
        </div>
    </a>
</div>

<div class="card data-card">

    <div class="data-card-top">
        <strong>Daftar Siswa</strong>
        <span class="badge text-bg-primary">{{ $students->total() }} siswa</span>
    </div>

    <form method="GET" action="{{ route('students.index') }}" class="filter-bar">

        <div class="field grow">
            <label class="form-label" for="q">Cari siswa</label>
            <input id="q" type="search" name="q" class="form-control" placeholder="Nama atau NIS" value="{{ request('q') }}">
        </div>

        <div class="field">
            <label class="form-label" for="classroom_id">Kelas</label>
            <select id="classroom_id" name="classroom_id" class="form-select">
                <option value="">Semua kelas</option>
                @foreach($classrooms as $classroom)
                    <option value="{{ $classroom->id }}" @selected(request('classroom_id') == $classroom->id)>Kelas {{ $classroom->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label class="form-label" for="parent">Orang tua</label>
            <select id="parent" name="parent" class="form-select">
                <option value="">Semua</option>
                <option value="none" @selected(request('parent') === 'none')>Belum terhubung</option>
            </select>
        </div>

        <div class="btn-row">
            <button class="btn btn-primary" type="submit">
                <i class="bi bi-search" aria-hidden="true"></i>
                Cari
            </button>
            @if($adaFilter)
                <a href="{{ route('students.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>

    </form>

    @if(request('parent') === 'none')
        <div class="s-filter-note" role="status">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            Menampilkan siswa yang belum terhubung dengan orang tua. Notifikasi WhatsApp belum bisa terkirim untuk siswa ini.
        </div>
    @endif

    @if($students->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></div>
            @if($adaFilter)
                <h3>Siswa tidak ditemukan</h3>
                <p>Coba kata kunci, kelas, atau filter yang lain.</p>
                <a href="{{ route('students.index') }}" class="btn btn-secondary">Reset pencarian</a>
            @else
                <h3>Belum ada data siswa</h3>
                <p>Tambahkan siswa pertama, lalu hubungkan dengan kelas dan orang tuanya.</p>
                <a href="{{ route('students.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    Tambah Siswa
                </a>
            @endif
        </div>

    @else

        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">

                <thead>
                    <tr>
                        <th scope="col">Siswa</th>
                        <th scope="col">Kelas</th>
                        <th scope="col">JK</th>
                        <th scope="col">Orang Tua / Wali</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($students as $student)
                        <tr>

                            <td class="cell-name" data-label="Siswa">
                                <div class="person">
                                    <div class="person-avatar" aria-hidden="true">{{ strtoupper(mb_substr($student->name, 0, 1)) }}</div>
                                    <div class="min-w-0">
                                        <a href="{{ route('students.show', $student) }}" class="s-name-link person-name">{{ $student->name }}</a>
                                        <div class="cell-muted small">NIS {{ $student->nis }}</div>
                                    </div>
                                </div>
                            </td>

                            <td data-label="Kelas">
                                @if($student->classroom)
                                    <span class="badge text-bg-primary">Kelas {{ $student->classroom->name }}</span>
                                @else
                                    <span class="chip is-gold">Belum ada kelas</span>
                                @endif
                            </td>

                            <td data-label="JK">{{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>

                            <td data-label="Orang Tua / Wali">
                                @if($student->parents->isNotEmpty())
                                    <div class="chip-list">
                                        @foreach($student->parents->take(2) as $parent)
                                            <span class="chip">{{ $parent->nama }}</span>
                                        @endforeach

                                        @if($student->parents->count() > 2)
                                            <span class="s-more">+{{ $student->parents->count() - 2 }} lagi</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="chip is-gold">Belum terhubung</span>
                                @endif
                            </td>

                            <td class="cell-actions" data-label="Aksi">
                                <div class="actions">

                                    <a href="{{ route('students.show', $student) }}" class="btn btn-primary btn-sm" aria-label="Lihat detail {{ $student->name }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        Lihat
                                    </a>

                                    <a href="{{ route('students.edit', $student) }}" class="btn btn-secondary btn-sm" aria-label="Edit {{ $student->name }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    <form action="{{ route('students.destroy', $student) }}" method="POST" data-confirm-delete data-name="{{ $student->name }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Arsipkan {{ $student->name }}">
                                            <i class="bi bi-archive" aria-hidden="true"></i>
                                            Arsipkan
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>
                    @endforeach
                </tbody>

            </table>
        </div>

        <div class="data-card-bottom">{{ $students->links() }}</div>

    @endif

</div>

@include('partials.confirm-delete', [
    'noun' => 'siswa',
    'title' => 'Arsipkan siswa ini?',
    'verb' => 'diarsipkan',
    'confirmLabel' => 'Ya, arsipkan',
    'note' => 'Riwayat monitoring dan video siswa tetap tersimpan.',
])

@endsection