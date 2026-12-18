@extends('layouts.app')

@section('title', $subject->name)

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('subjects.index') }}">Mata Pelajaran</a> /
    {{ $subject->name }}
@endsection

@php
    use Carbon\Carbon;

    $fmtTanggal = fn ($d) => $d
        ? Carbon::parse($d)->locale('id')->translatedFormat('d M Y')
        : '-';

    $dipakai = ($perGuru->count() + $stats['monitoring']) > 0;
@endphp

@push('styles')
    @include('partials.ui-extras')
    <style>
        .sb-layout {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }

        .sb-side { position: sticky; top: 16px; display: grid; gap: 18px; }

        .sb-hero { padding: 0; overflow: hidden; }

        .sb-cover {
            padding: 26px 22px 56px;
            background: linear-gradient(135deg, #17335c, #2f5fa8);
            color: #fff;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .sb-hero-body { padding: 0 22px 22px; text-align: center; }

        .sb-icon {
            width: 84px;
            height: 84px;
            margin: -42px auto 12px;
            display: grid;
            place-items: center;
            border-radius: 24px;
            background: #fff;
            border: 5px solid #fff;
            box-shadow: 0 8px 20px rgba(23, 51, 92, .2);
            color: var(--navy, #17335c);
            font-size: 2.2rem;
        }

        .sb-name {
            margin: 0 0 4px;
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--navy, #17335c);
            overflow-wrap: anywhere;
        }

        .sb-sub { margin-bottom: 16px; font-size: .88rem; color: var(--muted, #718096); }

        .sb-mini { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }

        .sb-mini div { padding: 10px; border-radius: 12px; background: var(--soft, #eaf0f8); }

        .sb-mini strong {
            display: block;
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .sb-mini span { font-size: .76rem; color: var(--muted, #718096); }

        .sb-box { padding: 20px 22px; }

        .sb-box-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 12px;
            font-size: .98rem;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .sb-box-title i {
            display: grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: var(--soft, #eaf0f8);
        }

        .sb-tip { margin: 0; font-size: .86rem; line-height: 1.55; color: var(--muted, #5b6676); }

        .sb-actions { display: grid; gap: 8px; }
        .sb-actions .btn,
        .sb-actions form .btn { width: 100%; }
        .sb-actions form { margin: 0; }

        .sb-note { margin: 2px 0 0; font-size: .8rem; color: var(--muted, #718096); }

        /* ===== Kanan ===== */
        .sb-main { display: grid; gap: 18px; min-width: 0; }

        .sb-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .sb-stat {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 18px;
            background: #fff;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 18px;
        }

        .sb-stat-icon {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: var(--soft, #eaf0f8);
            color: var(--navy, #17335c);
            font-size: 1.15rem;
        }

        .sb-stat-value {
            font-size: 1.5rem;
            font-weight: 800;
            line-height: 1.1;
            color: var(--navy, #17335c);
        }

        .sb-stat-label { font-size: .8rem; color: var(--muted, #718096); }

        .sb-card { padding: 22px; }

        .sb-card-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 6px;
            font-size: 1.02rem;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .sb-card-title i {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--soft, #eaf0f8);
        }

        .sb-card-title .count {
            margin-left: auto;
            font-size: .8rem;
            font-weight: 700;
            color: var(--muted, #718096);
        }

        .sb-card-hint { margin: 0 0 16px; font-size: .86rem; color: var(--muted, #718096); }

        .sb-empty {
            padding: 20px;
            border: 1px dashed var(--line, #cfd7e3);
            border-radius: 12px;
            text-align: center;
            font-size: .9rem;
            color: var(--muted, #718096);
        }

        /* guru */
        .sb-teachers {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .sb-teacher {
            padding: 16px;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 16px;
            background: #fff;
        }

        .sb-teacher-head { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; }

        .sb-avatar {
            width: 44px;
            height: 44px;
            flex: 0 0 44px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: linear-gradient(135deg, #17335c, #2f5fa8);
            color: #fff;
            font-weight: 800;
        }

        .sb-tname {
            font-weight: 700;
            color: var(--navy, #17335c);
            text-decoration: none;
            overflow-wrap: anywhere;
        }

        a.sb-tname:hover { text-decoration: underline; }

        .sb-tsub { font-size: .82rem; color: var(--muted, #718096); }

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
            font-size: .83rem;
            font-weight: 700;
            text-decoration: none;
        }

        a.sb-kelas:hover { border-color: #9db4d6; }

        .sb-kelas small { font-weight: 500; color: var(--muted, #718096); }

        .sb-wali {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #e3f6ec;
            color: #1b7a4b;
            font-size: .72rem;
            font-weight: 800;
            white-space: nowrap;
        }

        /* per kelas */
        .sb-rows { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }

        .sb-row {
            display: grid;
            grid-template-columns: 220px minmax(0, 1fr);
            gap: 14px;
            align-items: center;
            padding: 14px 16px;
            border: 1px solid var(--line, #e3e8ef);
            border-left: 4px solid var(--navy, #17335c);
            border-radius: 14px;
            background: #fff;
        }

        .sb-class-name {
            font-weight: 800;
            color: var(--navy, #17335c);
            text-decoration: none;
        }

        a.sb-class-name:hover { text-decoration: underline; }

        .sb-class-sub { font-size: .82rem; color: var(--muted, #718096); }

        .sb-guru-chips { display: flex; flex-wrap: wrap; gap: 8px; }

        .sb-guru-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px 5px 5px;
            border-radius: 999px;
            background: var(--soft, #eaf0f8);
            color: var(--navy, #17335c);
            font-size: .85rem;
            font-weight: 700;
            text-decoration: none;
        }

        .sb-guru-chip .mini {
            width: 26px;
            height: 26px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--navy, #17335c);
            color: #fff;
            font-size: .75rem;
            font-weight: 800;
        }

        .sb-multi {
            padding: 2px 9px;
            border-radius: 999px;
            background: #fff3d6;
            color: #8a6100;
            font-size: .72rem;
            font-weight: 800;
        }

        /* monitoring */
        .sb-list { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }

        .sb-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid var(--line, #e3e8ef);
            border-left: 4px solid var(--navy, #17335c);
            border-radius: 12px;
            background: #fff;
        }

        .sb-item-title { font-weight: 700; color: var(--navy, #17335c); overflow-wrap: anywhere; }
        .sb-item-sub { font-size: .84rem; color: var(--muted, #718096); }

        .sb-date {
            padding: 4px 12px;
            border-radius: 999px;
            background: var(--soft, #eaf0f8);
            color: var(--navy, #17335c);
            font-size: .8rem;
            font-weight: 700;
            white-space: nowrap;
        }

        @media (max-width: 1199.98px) {
            .sb-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 991.98px) {
            .sb-layout { grid-template-columns: 1fr; }
            .sb-side { position: static; }
        }

        @media (max-width: 767.98px) {
            .sb-teachers { grid-template-columns: 1fr; }
            .sb-row { grid-template-columns: 1fr; gap: 10px; }
        }

        @media (max-width: 575.98px) {
            .sb-stats { gap: 10px; }
            .sb-stat { padding: 12px; gap: 10px; }
            .sb-stat-icon { width: 36px; height: 36px; flex-basis: 36px; }
            .sb-stat-value { font-size: 1.3rem; }
            .sb-stat-label { font-size: .74rem; }
            .sb-card { padding: 16px; }
            .sb-item { flex-direction: column; align-items: flex-start; }
        }
    </style>
@endpush

@section('content')

<div class="page-head">
    <p>Guru yang mengampu {{ $subject->name }} dan kelas tempat mereka mengajar.</p>

    <div class="page-actions">
        <a href="{{ route('subjects.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali
        </a>

        <a href="{{ route('assignments.index') }}" class="btn btn-primary">
            <i class="bi bi-diagram-3" aria-hidden="true"></i>
            Atur Penugasan
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

<div class="sb-layout">

    {{-- ===== KIRI ===== --}}
    <aside class="sb-side">

        <div class="card sb-hero">
            <div class="sb-cover">Mata Pelajaran</div>

            <div class="sb-hero-body">
                <div class="sb-icon" aria-hidden="true"><i class="bi bi-journal-bookmark-fill"></i></div>
                <h1 class="sb-name">{{ $subject->name }}</h1>
                <div class="sb-sub">
                    @if($stats['guru'] > 0)
                        Diampu {{ $stats['guru'] }} guru di {{ $stats['kelas'] }} kelas
                    @else
                        Belum ada guru pengampu
                    @endif
                </div>

                <div class="sb-mini">
                    <div><strong>{{ $stats['guru'] }}</strong><span>Guru</span></div>
                    <div><strong>{{ $stats['kelas'] }}</strong><span>Kelas</span></div>
                </div>
            </div>
        </div>

        <div class="card sb-box">
            <h2 class="sb-box-title">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                Cara membaca
            </h2>
            <p class="sb-tip">
                Satu mata pelajaran bisa diampu beberapa guru. Di satu kelas, wali kelas dapat mengajar
                sebagian mapel dan sisanya diampu guru lain. Tanda
                <span class="sb-wali">Wali kelas</span> menunjukkan guru tersebut wali dari kelas itu.
            </p>
        </div>

        <div class="card sb-box">
            <div class="sb-actions">
                <a href="{{ route('subjects.edit', $subject) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    Edit Nama Mapel
                </a>

                @if($dipakai)
                    <button type="button" class="btn btn-outline-danger" disabled>
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                        Hapus Mapel
                    </button>
                    <p class="sb-note">Tidak dapat dihapus karena sudah dipakai pada penugasan atau monitoring.</p>
                @else
                    <form action="{{ route('subjects.destroy', $subject) }}" method="POST"
                          data-confirm-delete data-name="{{ $subject->name }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                            Hapus Mapel
                        </button>
                    </form>
                @endif
            </div>
        </div>

    </aside>

    {{-- ===== KANAN ===== --}}
    <div class="sb-main">

        <div class="sb-stats">
            <div class="sb-stat">
                <div class="sb-stat-icon" aria-hidden="true"><i class="bi bi-person-workspace"></i></div>
                <div>
                    <div class="sb-stat-value">{{ $stats['guru'] }}</div>
                    <div class="sb-stat-label">Guru pengampu</div>
                </div>
            </div>
            <div class="sb-stat">
                <div class="sb-stat-icon" aria-hidden="true"><i class="bi bi-building"></i></div>
                <div>
                    <div class="sb-stat-value">{{ $stats['kelas'] }}</div>
                    <div class="sb-stat-label">Kelas</div>
                </div>
            </div>
            <div class="sb-stat">
                <div class="sb-stat-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></div>
                <div>
                    <div class="sb-stat-value">{{ $stats['siswa'] }}</div>
                    <div class="sb-stat-label">Siswa terjangkau</div>
                </div>
            </div>
            <div class="sb-stat">
                <div class="sb-stat-icon" aria-hidden="true"><i class="bi bi-clipboard-data"></i></div>
                <div>
                    <div class="sb-stat-value">{{ $stats['monitoring'] }}</div>
                    <div class="sb-stat-label">Catatan monitoring</div>
                </div>
            </div>
        </div>

        {{-- GURU PENGAJAR --}}
        <section class="card sb-card" aria-labelledby="t-guru">
            <h2 class="sb-card-title" id="t-guru">
                <i class="bi bi-person-workspace" aria-hidden="true"></i>
                Guru Pengajar
                <span class="count">{{ $perGuru->count() }} guru</span>
            </h2>
            <p class="sb-card-hint">Setiap guru beserta kelas yang diajarnya untuk mapel ini.</p>

            @if($perGuru->isEmpty())
                <div class="sb-empty">
                    Belum ada guru yang ditugaskan untuk mata pelajaran ini.
                    <a href="{{ route('assignments.index') }}">Atur penugasan</a>.
                </div>
            @else
                <div class="sb-teachers">
                    @foreach($perGuru as $g)
                        <article class="sb-teacher">
                            <div class="sb-teacher-head">
                                <div class="sb-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($g['nama'], 0, 1)) }}</div>
                                <div>
                                    <a href="{{ route('gurus.show', $g['model']) }}" class="sb-tname">{{ $g['nama'] }}</a>
                                    <div class="sb-tsub">
                                        Mengajar di {{ $g['kelas']->count() }} kelas &middot; {{ $g['siswa'] }} siswa
                                    </div>
                                </div>
                            </div>

                            <div class="sb-kelas-list">
                                @foreach($g['kelas'] as $k)
                                    <a href="{{ route('classrooms.show', $k['model']) }}" class="sb-kelas">
                                        Kelas {{ $k['nama'] }}
                                        <small>{{ $k['siswa'] }} siswa</small>
                                        @if($k['wali'])
                                            <span class="sb-wali">Wali</span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- SEBARAN PER KELAS --}}
        <section class="card sb-card" aria-labelledby="t-kelas">
            <h2 class="sb-card-title" id="t-kelas">
                <i class="bi bi-building" aria-hidden="true"></i>
                Sebaran per Kelas
                <span class="count">{{ $perKelas->count() }} kelas</span>
            </h2>
            <p class="sb-card-hint">Siapa yang mengajar {{ $subject->name }} di tiap kelas.</p>

            @if($perKelas->isEmpty())
                <div class="sb-empty">Mata pelajaran ini belum dipakai di kelas mana pun.</div>
            @else
                <ul class="sb-rows">
                    @foreach($perKelas as $k)
                        <li class="sb-row">
                            <div>
                                <a href="{{ route('classrooms.show', $k['model']) }}" class="sb-class-name">Kelas {{ $k['nama'] }}</a>
                                <div class="sb-class-sub">
                                    {{ $k['siswa'] }} siswa
                                    @if($k['gurus']->count() > 1)
                                        <span class="sb-multi">{{ $k['gurus']->count() }} guru</span>
                                    @endif
                                </div>
                            </div>

                            <div class="sb-guru-chips">
                                @foreach($k['gurus'] as $g)
                                    <a href="{{ route('gurus.show', $g['model']) }}" class="sb-guru-chip">
                                        <span class="mini" aria-hidden="true">{{ mb_strtoupper(mb_substr($g['nama'], 0, 1)) }}</span>
                                        {{ $g['nama'] }}
                                        @if($g['wali'])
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

        {{-- MONITORING TERBARU --}}
        <section class="card sb-card" aria-labelledby="t-monitor">
            <h2 class="sb-card-title" id="t-monitor">
                <i class="bi bi-clipboard-data" aria-hidden="true"></i>
                Monitoring Terbaru
                <span class="count">{{ $stats['monitoring'] }} total</span>
            </h2>
            <p class="sb-card-hint">Catatan perkembangan siswa untuk mapel ini.</p>

            @if($latestDevelopments->isEmpty())
                <div class="sb-empty">Belum ada catatan monitoring untuk mata pelajaran ini.</div>
            @else
                <ul class="sb-list">
                    @foreach($latestDevelopments as $d)
                        <li class="sb-item">
                            <div>
                                <div class="sb-item-title">{{ $d->student?->name ?? 'Siswa' }}</div>
                                <div class="sb-item-sub">
                                    @if($d->student?->classroom_id)
                                        Catatan perkembangan belajar
                                    @else
                                        Catatan perkembangan belajar
                                    @endif
                                </div>
                            </div>

                            <span class="sb-date">
                                <i class="bi bi-calendar3" aria-hidden="true"></i>
                                {{ $fmtTanggal($d->monitoring_date) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

    </div>
</div>

@include('partials.confirm-delete', ['noun' => 'mata pelajaran'])

@endsection