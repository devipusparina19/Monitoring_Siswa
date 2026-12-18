@extends('layouts.app')

@section('title', 'Kelas ' . $classroom->name)

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('classrooms.index') }}">Data Kelas</a> /
    Kelas {{ $classroom->name }}
@endsection

@php
    $wali      = $classroom->homeroomAssignment?->teacher;
    $waliNama  = $wali?->nama ?? $wali?->name;

    // Guru pengajar: satu baris per guru, mapel digabung
    $pengajar = $classroom->assignments
        ->filter(fn ($a) => $a->teacher)
        ->groupBy('teacher_id')
        ->map(function ($items) {
            $t = $items->first()->teacher;
            return [
                'nama'  => $t->nama ?? $t->name,
                'mapel' => $items->map(fn ($a) => $a->subject?->name ?? $a->subject?->nama)
                                 ->filter()->unique()->values()->all(),
                'wali'  => $items->contains(fn ($a) => filled($a->homeroom_classroom_id ?? null)),
            ];
        })
        ->values();

    $waNomor = function ($nomor) {
        $d = preg_replace('/\D+/', '', (string) $nomor);
        if (str_starts_with($d, '0')) {
            $d = '62' . substr($d, 1);
        }
        return strlen($d) >= 10 ? $d : null;
    };

    $adaFilter = request()->filled('q') || request()->filled('parent');
@endphp

@push('styles')
    @include('partials.ui-extras')
    <style>
        .cs-layout {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }

        .cs-side { position: sticky; top: 16px; display: grid; gap: 18px; }

        .cs-hero { padding: 0; overflow: hidden; }

        .cs-cover {
            padding: 26px 22px 56px;
            background: linear-gradient(135deg, #17335c, #2f5fa8);
            color: #fff;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .cs-hero-body { padding: 0 22px 22px; text-align: center; }

        .cs-icon {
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

        .cs-name {
            margin: 0 0 4px;
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .cs-sub { margin-bottom: 16px; font-size: .88rem; color: var(--muted, #718096); }

        .cs-mini {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .cs-mini div {
            padding: 10px;
            border-radius: 12px;
            background: var(--soft, #eaf0f8);
        }

        .cs-mini strong {
            display: block;
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .cs-mini span { font-size: .76rem; color: var(--muted, #718096); }

        .cs-box { padding: 20px 22px; }

        .cs-box-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 14px;
            font-size: .98rem;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .cs-box-title i {
            display: grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: var(--soft, #eaf0f8);
        }

        .cs-teacher {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .cs-teacher-avatar {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: linear-gradient(135deg, #17335c, #2f5fa8);
            color: #fff;
            font-weight: 800;
        }

        .cs-teacher-name { font-weight: 700; color: var(--navy, #17335c); overflow-wrap: anywhere; }
        .cs-teacher-sub  { font-size: .82rem; color: var(--muted, #718096); }

        .cs-teachers { display: grid; gap: 12px; margin: 0; padding: 0; list-style: none; }

        .cs-tag {
            display: inline-block;
            margin-top: 4px;
            padding: 2px 9px;
            border-radius: 999px;
            background: var(--soft, #eaf0f8);
            color: var(--navy, #17335c);
            font-size: .74rem;
            font-weight: 700;
        }

        .cs-empty {
            padding: 16px;
            border: 1px dashed var(--line, #cfd7e3);
            border-radius: 12px;
            text-align: center;
            font-size: .88rem;
            color: var(--muted, #718096);
        }

        .cs-side-actions { display: grid; gap: 8px; }
        .cs-side-actions .btn,
        .cs-side-actions form .btn { width: 100%; }
        .cs-side-actions form { margin: 0; }

        .cs-note { margin: 2px 0 0; font-size: .8rem; color: var(--muted, #718096); }

        /* ===== Kanan ===== */
        .cs-main { display: grid; gap: 18px; min-width: 0; }

        .cs-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }

        .cs-stat {
            padding: 16px 18px;
            background: #fff;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 18px;
        }

        .cs-stat-value {
            font-size: 1.6rem;
            font-weight: 800;
            line-height: 1.1;
            color: var(--navy, #17335c);
        }

        .cs-stat-label { margin-top: 2px; font-size: .82rem; color: var(--muted, #718096); }

        a.cs-stat { text-decoration: none; transition: box-shadow .15s ease; }
        a.cs-stat:hover { box-shadow: 0 10px 24px rgba(23, 51, 92, .08); }
        .cs-stat--warn .cs-stat-value { color: #8a6100; }

        .cs-toolbar {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
            padding: 16px 20px;
            border-bottom: 1px solid var(--line, #e3e8ef);
        }

        .cs-search { display: flex; flex: 1 1 300px; gap: 8px; min-width: 0; }
        .cs-search .form-control { min-width: 0; }

        .cs-total { margin-left: auto; font-size: .88rem; color: var(--muted, #718096); }

        .cs-person { display: flex; align-items: center; gap: 12px; min-width: 0; }

        .cs-avatar {
            width: 44px;
            height: 44px;
            flex: 0 0 44px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            font-weight: 800;
            color: #fff;
        }

        .cs-avatar--l { background: linear-gradient(135deg, #0f6fa8, #3b9ad6); }
        .cs-avatar--p { background: linear-gradient(135deg, #b0356f, #dd6aa0); }

        .cs-sname {
            font-weight: 700;
            color: var(--navy, #17335c);
            text-decoration: none;
            overflow-wrap: anywhere;
        }

        .cs-sname:hover { text-decoration: underline; }

        .cs-smeta { font-size: .83rem; color: var(--muted, #718096); }

        .cs-no {
            width: 34px;
            color: var(--muted, #8a93a2);
            font-weight: 700;
            text-align: center;
        }

        /* orang tua */
        .cs-parents { display: grid; gap: 8px; }

        .cs-parent {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 12px;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 12px;
            background: #fff;
        }

        .cs-parent-name { font-weight: 700; color: var(--navy, #17335c); font-size: .9rem; overflow-wrap: anywhere; }
        .cs-parent-tel  { font-size: .8rem; color: var(--muted, #718096); }

        .cs-wa {
            flex: 0 0 auto;
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #e3f6ec;
            color: #1b7a4b;
            text-decoration: none;
            font-size: 1.05rem;
        }

        .cs-wa:hover { background: #cdeedd; }

        /* kartu mobile */
        .cs-list { display: grid; gap: 12px; padding: 14px; }

        .cs-item {
            padding: 16px;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 18px;
            background: #fff;
        }

        .cs-item-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }

        .cs-item-label {
            margin-bottom: 8px;
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .03em;
            color: var(--muted, #718096);
        }

        .cs-item-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid var(--line, #e3e8ef);
        }

        .cs-bottom { padding: 16px 20px; border-top: 1px solid var(--line, #e3e8ef); }
        .cs-bottom .pagination { margin: 0; flex-wrap: wrap; }

        @media (max-width: 1199.98px) {
            .cs-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (max-width: 991.98px) {
            .cs-layout { grid-template-columns: 1fr; }
            .cs-side { position: static; }
        }

        @media (max-width: 575.98px) {
            .cs-stats { gap: 10px; }
            .cs-stat { padding: 12px 14px; }
            .cs-stat-value { font-size: 1.35rem; }
            .cs-toolbar { padding: 14px; }
            .cs-total { margin-left: 0; width: 100%; }
            .cs-bottom { padding: 14px; }
        }

        /* ===== Cetak ===== */
        @media print {
            .no-print,
            .page-actions,
            .cs-toolbar,
            .cs-side-actions,
            .cs-bottom .pagination { display: none !important; }

            .cs-layout { grid-template-columns: 1fr; }
            .cs-side { position: static; }
            .card, .cs-stat { box-shadow: none !important; break-inside: avoid; }
            .d-md-none { display: none !important; }
            .d-none.d-md-block { display: block !important; }
        }
    </style>
@endpush

@section('content')

<div class="page-head">
    <p>Daftar siswa kelas {{ $classroom->name }} beserta orang tua atau wali yang terhubung.</p>

    <div class="page-actions">
        <a href="{{ route('classrooms.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            Kembali
        </a>

        <button type="button" class="btn btn-secondary" onclick="window.print()">
            <i class="bi bi-printer" aria-hidden="true"></i>
            Cetak
        </button>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

<div class="cs-layout">

    {{-- ===== KIRI: INFO KELAS ===== --}}
    <aside class="cs-side">

        <div class="card cs-hero">
            <div class="cs-cover">Ringkasan Kelas</div>

            <div class="cs-hero-body">
                <div class="cs-icon" aria-hidden="true"><i class="bi bi-building"></i></div>
                <h1 class="cs-name">Kelas {{ $classroom->name }}</h1>
                <div class="cs-sub">{{ $stats['total'] }} siswa terdaftar</div>

                <div class="cs-mini">
                    <div><strong>{{ $stats['laki'] }}</strong><span>Laki-laki</span></div>
                    <div><strong>{{ $stats['perempuan'] }}</strong><span>Perempuan</span></div>
                </div>
            </div>
        </div>

        <div class="card cs-box">
            <h2 class="cs-box-title">
                <i class="bi bi-person-badge" aria-hidden="true"></i>
                Wali Kelas
            </h2>

            @if($waliNama)
                <div class="cs-teacher">
                    <div class="cs-teacher-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($waliNama, 0, 1)) }}</div>
                    <div>
                        <div class="cs-teacher-name">{{ $waliNama }}</div>
                        <div class="cs-teacher-sub">Wali kelas {{ $classroom->name }}</div>
                    </div>
                </div>
            @else
                <div class="cs-empty">
                    Wali kelas belum ditentukan. Atur di menu <strong>Penugasan</strong>.
                </div>
            @endif
        </div>

        <div class="card cs-box">
            <h2 class="cs-box-title">
                <i class="bi bi-diagram-3" aria-hidden="true"></i>
                Guru Pengajar
            </h2>

            @if($pengajar->isEmpty())
                <div class="cs-empty">Belum ada guru yang ditugaskan di kelas ini.</div>
            @else
                <ul class="cs-teachers">
                    @foreach($pengajar as $g)
                        <li class="cs-teacher">
                            <div class="cs-teacher-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($g['nama'], 0, 1)) }}</div>
                            <div>
                                <div class="cs-teacher-name">{{ $g['nama'] }}</div>
                                <div class="cs-teacher-sub">
                                    {{ count($g['mapel']) ? implode(', ', $g['mapel']) : 'Semua mata pelajaran' }}
                                </div>
                                @if($g['wali'])
                                    <span class="cs-tag">Wali kelas</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card cs-box no-print">
            <div class="cs-side-actions">
                <a href="{{ route('classrooms.edit', $classroom) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    Edit Nama Kelas
                </a>

                <a href="{{ route('students.create') }}" class="btn btn-secondary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    Tambah Siswa
                </a>

                @if($stats['total'] > 0)
                    <button type="button" class="btn btn-outline-danger" disabled>
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                        Hapus Kelas
                    </button>
                    <p class="cs-note">Tidak dapat dihapus karena kelas masih memiliki siswa.</p>
                @else
                    <form action="{{ route('classrooms.destroy', $classroom) }}" method="POST"
                          data-confirm-delete data-name="Kelas {{ $classroom->name }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                            Hapus Kelas
                        </button>
                    </form>
                @endif
            </div>
        </div>

    </aside>

    {{-- ===== KANAN: SISWA & ORANG TUA ===== --}}
    <div class="cs-main">

        <div class="cs-stats">
            <div class="cs-stat">
                <div class="cs-stat-value">{{ $stats['total'] }}</div>
                <div class="cs-stat-label">Total siswa</div>
            </div>
            <div class="cs-stat">
                <div class="cs-stat-value">{{ $stats['laki'] }}</div>
                <div class="cs-stat-label">Laki-laki</div>
            </div>
            <div class="cs-stat">
                <div class="cs-stat-value">{{ $stats['perempuan'] }}</div>
                <div class="cs-stat-label">Perempuan</div>
            </div>
            <a href="{{ route('classrooms.show', [$classroom, 'parent' => 'none']) }}"
               class="cs-stat {{ $stats['tanpa_ortu'] > 0 ? 'cs-stat--warn' : '' }}">
                <div class="cs-stat-value">{{ $stats['tanpa_ortu'] }}</div>
                <div class="cs-stat-label">Belum ada orang tua</div>
            </a>
        </div>

        <div class="card overflow-hidden">

            <div class="cs-toolbar">
                <form method="GET" action="{{ route('classrooms.show', $classroom) }}" class="cs-search" role="search">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control"
                           placeholder="Cari nama siswa, NIS, atau nama orang tua"
                           aria-label="Cari siswa atau orang tua">

                    @if(request('parent') === 'none')
                        <input type="hidden" name="parent" value="none">
                    @endif

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline">Cari</span>
                    </button>

                    @if($adaFilter)
                        <a href="{{ route('classrooms.show', $classroom) }}" class="btn btn-secondary" aria-label="Reset">
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </a>
                    @endif
                </form>

                <div class="cs-total" role="status">
                    {{ $students->total() }} siswa{{ $adaFilter ? ' ditemukan' : '' }}
                </div>
            </div>

            @if(request('parent') === 'none')
                <div class="alert alert-warning m-3 mb-0" role="status">
                    Menampilkan siswa yang belum terhubung dengan orang tua. Notifikasi WhatsApp belum bisa terkirim untuk siswa ini.
                </div>
            @endif

            @if($students->isEmpty())

                <div class="empty-state">
                    <div class="empty-icon" aria-hidden="true"><i class="bi bi-mortarboard"></i></div>

                    @if($adaFilter)
                        <h3>Siswa tidak ditemukan</h3>
                        <p>Coba kata kunci lain atau reset pencarian.</p>
                        <a href="{{ route('classrooms.show', $classroom) }}" class="btn btn-secondary">Reset pencarian</a>
                    @else
                        <h3>Belum ada siswa di kelas ini</h3>
                        <p>Tambahkan siswa dan pilih Kelas {{ $classroom->name }} pada formulirnya.</p>
                        <a href="{{ route('students.create') }}" class="btn btn-primary">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                            Tambah Siswa
                        </a>
                    @endif
                </div>

            @else

                {{-- ===== WEB: TABEL ===== --}}
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">No</th>
                                <th scope="col">Siswa</th>
                                <th scope="col">Orang Tua / Wali</th>
                                <th scope="col" class="no-print">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($students as $student)
                                @php $laki = $student->gender === 'L'; @endphp

                                <tr>
                                    <td class="cs-no">{{ $students->firstItem() + $loop->index }}</td>

                                    <td>
                                        <div class="cs-person">
                                            <div class="cs-avatar {{ $laki ? 'cs-avatar--l' : 'cs-avatar--p' }}" aria-hidden="true">
                                                {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <a href="{{ route('students.show', $student) }}" class="cs-sname">{{ $student->name }}</a>
                                                <div class="cs-smeta">NIS {{ $student->nis }} &middot; {{ $laki ? 'Laki-laki' : 'Perempuan' }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        @if($student->parents->isEmpty())
                                            <span class="chip is-gold">Belum terhubung</span>
                                        @else
                                            <div class="cs-parents">
                                                @foreach($student->parents as $parent)
                                                    @php $wa = $waNomor($parent->nomor_kontak); @endphp

                                                    <div class="cs-parent">
                                                        <div>
                                                            <div class="cs-parent-name">{{ $parent->nama }}</div>
                                                            <div class="cs-parent-tel">{{ $parent->nomor_kontak ?: 'Tanpa nomor WhatsApp' }}</div>
                                                        </div>

                                                        @if($wa)
                                                            <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"
                                                               class="cs-wa no-print" aria-label="Chat WhatsApp {{ $parent->nama }}">
                                                                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                                            </a>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>

                                    <td class="no-print">
                                        <div class="d-flex gap-2 flex-wrap">
                                            <a href="{{ route('students.show', $student) }}" class="btn btn-primary btn-sm">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                                Lihat
                                            </a>
                                            <a href="{{ route('students.edit', $student) }}" class="btn btn-secondary btn-sm">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                Edit
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- ===== HP: KARTU ===== --}}
                <div class="cs-list d-md-none">
                    @foreach($students as $student)
                        @php $laki = $student->gender === 'L'; @endphp

                        <article class="cs-item">
                            <div class="cs-item-top">
                                <div class="cs-person">
                                    <div class="cs-avatar {{ $laki ? 'cs-avatar--l' : 'cs-avatar--p' }}" aria-hidden="true">
                                        {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('students.show', $student) }}" class="cs-sname">{{ $student->name }}</a>
                                        <div class="cs-smeta">NIS {{ $student->nis }} &middot; {{ $laki ? 'L' : 'P' }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="cs-item-label">Orang tua / wali</div>

                            @if($student->parents->isEmpty())
                                <span class="chip is-gold">Belum terhubung</span>
                            @else
                                <div class="cs-parents">
                                    @foreach($student->parents as $parent)
                                        @php $wa = $waNomor($parent->nomor_kontak); @endphp

                                        <div class="cs-parent">
                                            <div>
                                                <div class="cs-parent-name">{{ $parent->nama }}</div>
                                                <div class="cs-parent-tel">{{ $parent->nomor_kontak ?: 'Tanpa nomor WhatsApp' }}</div>
                                            </div>

                                            @if($wa)
                                                <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"
                                                   class="cs-wa" aria-label="Chat WhatsApp {{ $parent->nama }}">
                                                    <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                                </a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="cs-item-actions">
                                <a href="{{ route('students.show', $student) }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-eye" aria-hidden="true"></i> Lihat
                                </a>
                                <a href="{{ route('students.edit', $student) }}" class="btn btn-secondary btn-sm">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="cs-bottom">
                    <p class="text-muted mb-2" role="status">
                        Menampilkan {{ $students->firstItem() }}&ndash;{{ $students->lastItem() }}
                        dari {{ $students->total() }} siswa
                    </p>

                    {{ $students->links() }}
                </div>

            @endif
        </div>

    </div>
</div>

@include('partials.confirm-delete', ['noun' => 'kelas'])

@endsection