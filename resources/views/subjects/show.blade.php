@extends('layouts.app')

@section('title', $subject->name)

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('subjects.index') }}">Mata Pelajaran</a> /
    {{ $subject->name }}
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .sb-wrap { max-width: 960px; margin: 0 auto; display: grid; gap: 18px; }
        .sb-card { padding: 22px; }

        .sb-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; }
        .sb-name { margin: 0; font-size: 1.4rem; font-weight: 800; color: var(--navy, #17335c); overflow-wrap: anywhere; }
        .sb-sub { font-size: .88rem; color: var(--muted, #718096); }
        .sb-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .sb-actions form { margin: 0; }
        .sb-note { width: 100%; margin: 0; font-size: .8rem; color: var(--muted, #718096); }

        .sb-list { margin: 0; padding: 0; list-style: none; }

        .sb-row {
            display: grid;
            grid-template-columns: 260px minmax(0, 1fr);
            gap: 14px;
            align-items: center;
            padding: 16px 0;
            border-top: 1px solid var(--line, #e3e8ef);
        }

        .sb-row:first-child { border-top: 0; padding-top: 0; }
        .sb-row:last-child { padding-bottom: 0; }

        .sb-guru { font-weight: 700; color: var(--navy, #17335c); text-decoration: none; overflow-wrap: anywhere; }
        .sb-guru:hover { text-decoration: underline; }

        .sb-kelas-list { display: flex; flex-wrap: wrap; gap: 8px; }

        .sb-kelas {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid var(--line, #dbe3ee);
            background: var(--soft, #f3f7fc);
            color: var(--navy, #17335c);
            font-size: .85rem;
            font-weight: 700;
            text-decoration: none;
        }

        .sb-wali { padding: 1px 8px; border-radius: 999px; background: #e3f6ec; color: #1b7a4b; font-size: .72rem; }

        .sb-empty {
            padding: 22px;
            border: 1px dashed var(--line, #cfd7e3);
            border-radius: 12px;
            text-align: center;
            color: var(--muted, #718096);
        }

        @media (max-width: 767.98px) {
            .sb-card { padding: 16px; }
            .sb-row { grid-template-columns: 1fr; gap: 8px; }
        }
    </style>
@endpush

@section('content')

<div class="page-head">
    <p>Guru pengajar dan kelas yang diajar.</p>

    <div class="page-actions">
        <a href="{{ route('subjects.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

<div class="sb-wrap">

    <div class="card sb-card">
        <div class="sb-head">
            <div>
                <h1 class="sb-name">{{ $subject->name }}</h1>
                <div class="sb-sub">
                    @if($perGuru->isEmpty())
                        Belum ada guru pengajar
                    @else
                        {{ $perGuru->count() }} guru, {{ $jumlahKelas }} kelas
                    @endif
                </div>
            </div>

            <div class="sb-actions">
                <a href="{{ route('assignments.index') }}" class="btn btn-primary">
                    <i class="bi bi-diagram-3" aria-hidden="true"></i>
                    Atur Penugasan
                </a>

                <a href="{{ route('subjects.edit', $subject) }}" class="btn btn-secondary">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    Edit
                </a>

                @if($dipakai)
                    <button type="button" class="btn btn-outline-danger" disabled>
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                        Hapus
                    </button>
                    <p class="sb-note">Tidak dapat dihapus karena sudah dipakai pada penugasan atau monitoring.</p>
                @else
                    <form action="{{ route('subjects.destroy', $subject) }}" method="POST"
                          data-confirm-delete data-name="{{ $subject->name }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                            Hapus
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <section class="card sb-card" aria-label="Guru pengajar dan kelasnya">
        @if($perGuru->isEmpty())
            <div class="sb-empty">
                Belum ada guru yang ditugaskan.
                <a href="{{ route('assignments.index') }}">Atur penugasan</a>.
            </div>
        @else
            <ul class="sb-list">
                @foreach($perGuru as $g)
                    <li class="sb-row">
                        <a href="{{ route('gurus.show', $g['model']) }}" class="sb-guru">{{ $g['nama'] }}</a>

                        <div class="sb-kelas-list">
                            @foreach($g['kelas'] as $k)
                                <a href="{{ route('classrooms.show', $k['model']) }}" class="sb-kelas">
                                    Kelas {{ $k['nama'] }}
                                    @if($k['wali'])
                                        <span class="sb-wali">Wali kelas</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

</div>

@include('partials.confirm-delete', ['noun' => 'mata pelajaran'])

@endsection