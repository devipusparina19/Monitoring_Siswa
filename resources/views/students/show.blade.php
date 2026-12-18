@extends('layouts.app')

@section('title', 'Detail Siswa')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('students.index') }}">Data Siswa</a> /
    Detail
@endsection

@php
    use Carbon\Carbon;

    $fmt = fn ($d) => $d
        ? Carbon::parse($d)->timezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H:i') . ' WITA'
        : '-';

    $fmtTanggal = fn ($d) => $d
        ? Carbon::parse($d)->locale('id')->translatedFormat('d M Y')
        : '-';

    $lahir = $student->birth_date ? Carbon::parse($student->birth_date) : null;
    $umur  = $lahir ? $lahir->age : null;

    $laki = $student->gender === 'L';

    $jmlMonitoring = $student->developments_count ?? 0;
    $jmlVideo      = $student->videos_count ?? 0;

    $waNomor = function ($nomor) {
        $d = preg_replace('/\D+/', '', (string) $nomor);
        if (str_starts_with($d, '0')) {
            $d = '62' . substr($d, 1);
        }
        return strlen($d) >= 10 ? $d : null;
    };

    // Checklist kelengkapan data siswa
    $cek = [
        ['label' => 'Terdaftar di sebuah kelas',      'ok' => (bool) $student->classroom],
        ['label' => 'Tanggal lahir terisi',           'ok' => (bool) $lahir],
        ['label' => 'Terhubung dengan orang tua/wali', 'ok' => $student->parents->isNotEmpty()],
        ['label' => 'Orang tua memiliki nomor WhatsApp', 'ok' => $student->parents->contains(fn ($p) => filled($p->nomor_kontak))],
    ];
    $persen   = (int) round(collect($cek)->where('ok', true)->count() / count($cek) * 100);
    $kelasBar = $persen >= 100 ? 'ss-bar--full' : ($persen >= 50 ? 'ss-bar--mid' : 'ss-bar--low');
@endphp

@push('styles')
    @include('partials.ui-extras')
    <style>
        .ss-layout {
            display: grid;
            grid-template-columns: 340px minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }

        .ss-side { position: sticky; top: 16px; }

        .ss-profile { padding: 0; overflow: hidden; }

        .ss-cover {
            height: 92px;
            background: linear-gradient(135deg, #17335c, #2f5fa8);
        }

        .ss-profile-body { padding: 0 22px 24px; text-align: center; }

        .ss-avatar {
            width: 96px;
            height: 96px;
            margin: -48px auto 14px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #fff;
            border: 5px solid #fff;
            box-shadow: 0 8px 20px rgba(23, 51, 92, .2);
            color: var(--navy, #17335c);
            font-size: 2.4rem;
            font-weight: 800;
        }

        .ss-name {
            margin: 0 0 4px;
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--navy, #17335c);
            overflow-wrap: anywhere;
        }

        .ss-nis { margin-bottom: 12px; font-size: .9rem; color: var(--muted, #718096); }

        .ss-badges {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 18px;
        }

        .ss-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            font-size: .8rem;
            font-weight: 700;
        }

        .ss-badge--ok   { background: #e3f6ec; color: #1b7a4b; }
        .ss-badge--warn { background: #fff3d6; color: #8a6100; }
        .ss-badge--info { background: var(--soft, #eaf0f8); color: var(--navy, #17335c); }
        .ss-badge--sky  { background: #e1f1fb; color: #0f6fa8; }
        .ss-badge--pink { background: #fde7f1; color: #b0356f; }

        .ss-side-actions {
            display: grid;
            gap: 8px;
            padding-top: 16px;
            border-top: 1px solid var(--line, #e3e8ef);
        }

        .ss-side-actions .btn,
        .ss-side-actions form .btn { width: 100%; }
        .ss-side-actions form { margin: 0; }

        .ss-note {
            margin: 4px 0 0;
            font-size: .8rem;
            color: var(--muted, #718096);
            text-align: left;
        }

        .ss-complete { padding: 20px 22px; margin-top: 18px; }

        .ss-complete-top {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 8px;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .ss-complete-top span:last-child { font-size: 1.3rem; }

        .ss-bar {
            height: 9px;
            border-radius: 999px;
            background: #e8edf4;
            overflow: hidden;
            margin-bottom: 14px;
        }

        .ss-bar > span { display: block; height: 100%; border-radius: 999px; }
        .ss-bar--full > span { background: #1b9a5f; }
        .ss-bar--mid  > span { background: #e0a100; }
        .ss-bar--low  > span { background: #d9534f; }

        .ss-check { margin: 0; padding: 0; list-style: none; display: grid; gap: 8px; }

        .ss-check li {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: .88rem;
            color: var(--navy, #17335c);
        }

        .ss-check i { font-size: 1.05rem; }
        .ss-check .ok  i { color: #1b9a5f; }
        .ss-check .bad i { color: #c4c9d2; }
        .ss-check .bad    { color: var(--muted, #718096); }

        .ss-main { display: grid; gap: 18px; min-width: 0; }

        .ss-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }

        .ss-stat {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 18px;
            background: #fff;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 18px;
        }

        .ss-stat-icon {
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            display: grid;
            place-items: center;
            border-radius: 14px;
            background: var(--soft, #eaf0f8);
            color: var(--navy, #17335c);
            font-size: 1.25rem;
        }

        .ss-stat-value {
            font-size: 1.6rem;
            font-weight: 800;
            line-height: 1.1;
            color: var(--navy, #17335c);
        }

        .ss-stat-label { margin-top: 2px; font-size: .82rem; color: var(--muted, #718096); }

        .ss-card { padding: 22px; }

        .ss-card-title {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 16px;
            font-size: 1.02rem;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .ss-card-title i {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: var(--soft, #eaf0f8);
        }

        .ss-card-title .count {
            margin-left: auto;
            font-size: .8rem;
            font-weight: 700;
            color: var(--muted, #718096);
        }

        .ss-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px 24px;
            margin: 0;
        }

        .ss-info dt {
            font-size: .74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .03em;
            color: var(--muted, #718096);
        }

        .ss-info dd {
            margin: 3px 0 0;
            font-weight: 600;
            color: var(--navy, #17335c);
            overflow-wrap: anywhere;
        }

        .ss-list { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }

        .ss-row {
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

        .ss-row-main { min-width: 0; }

        .ss-row-title { font-weight: 700; color: var(--navy, #17335c); overflow-wrap: anywhere; }
        .ss-row-sub { font-size: .84rem; color: var(--muted, #718096); overflow-wrap: anywhere; }

        .ss-row-actions { display: flex; flex-wrap: wrap; gap: 8px; }

        .ss-empty {
            padding: 20px;
            border: 1px dashed var(--line, #cfd7e3);
            border-radius: 12px;
            text-align: center;
            font-size: .9rem;
            color: var(--muted, #718096);
        }

        @media (max-width: 991.98px) {
            .ss-layout { grid-template-columns: 1fr; }
            .ss-side { position: static; }
        }

        @media (max-width: 767.98px) {
            .ss-stats { grid-template-columns: 1fr; gap: 10px; }
        }

        @media (max-width: 575.98px) {
            .ss-profile-body { padding: 0 16px 20px; }
            .ss-card { padding: 16px; }
            .ss-info { grid-template-columns: 1fr; gap: 14px; }
            .ss-row { flex-direction: column; align-items: flex-start; }
            .ss-row-actions { width: 100%; }
            .ss-row-actions .btn { flex: 1; }
        }
    </style>
@endpush

@section('content')

<div class="page-head">
    <p>Informasi lengkap siswa, orang tua atau wali, dan riwayat perkembangannya.</p>

    <div class="page-actions">
        <a href="{{ route('students.index') }}" class="btn btn-secondary">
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

<div class="ss-layout">

    {{-- ===== KOLOM KIRI: PROFIL ===== --}}
    <aside class="ss-side">
        <div class="card ss-profile">
            <div class="ss-cover" aria-hidden="true"></div>

            <div class="ss-profile-body">
                <div class="ss-avatar" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}
                </div>

                <h1 class="ss-name">{{ $student->name }}</h1>
                <div class="ss-nis">NIS {{ $student->nis }}</div>

                <div class="ss-badges">
                    @if($student->classroom)
                        <span class="ss-badge ss-badge--info">
                            <i class="bi bi-door-open" aria-hidden="true"></i> Kelas {{ $student->classroom->name }}
                        </span>
                    @else
                        <span class="ss-badge ss-badge--warn">Belum ada kelas</span>
                    @endif

                    <span class="ss-badge {{ $laki ? 'ss-badge--sky' : 'ss-badge--pink' }}">
                        <i class="bi {{ $laki ? 'bi-gender-male' : 'bi-gender-female' }}" aria-hidden="true"></i>
                        {{ $laki ? 'Laki-laki' : 'Perempuan' }}
                    </span>
                </div>

                <div class="ss-side-actions">
                    <a href="{{ route('students.edit', $student) }}" class="btn btn-primary">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        Edit Data
                    </a>

                    <form action="{{ route('students.destroy', $student) }}" method="POST"
                          data-confirm-delete data-name="{{ $student->name }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-archive" aria-hidden="true"></i>
                            Arsipkan Siswa
                        </button>
                    </form>

                    <p class="ss-note">
                        Diarsipkan bukan dihapus: riwayat monitoring dan video tetap tersimpan.
                    </p>
                </div>
            </div>
        </div>

        {{-- Kelengkapan data --}}
        <div class="card ss-complete">
            <div class="ss-complete-top">
                <span>Kelengkapan Data</span>
                <span>{{ $persen }}%</span>
            </div>

            <div class="ss-bar {{ $kelasBar }}" role="progressbar"
                 aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
                <span style="width: {{ $persen }}%"></span>
            </div>

            <ul class="ss-check">
                @foreach($cek as $c)
                    <li class="{{ $c['ok'] ? 'ok' : 'bad' }}">
                        <i class="bi {{ $c['ok'] ? 'bi-check-circle-fill' : 'bi-circle' }}" aria-hidden="true"></i>
                        {{ $c['label'] }}
                    </li>
                @endforeach
            </ul>
        </div>
    </aside>

    {{-- ===== KOLOM KANAN ===== --}}
    <div class="ss-main">

        {{-- Statistik --}}
        <div class="ss-stats">
            <div class="ss-stat">
                <div class="ss-stat-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                <div>
                    <div class="ss-stat-value">{{ $student->parents->count() }}</div>
                    <div class="ss-stat-label">Orang tua / wali</div>
                </div>
            </div>
            <div class="ss-stat">
                <div class="ss-stat-icon" aria-hidden="true"><i class="bi bi-clipboard-data"></i></div>
                <div>
                    <div class="ss-stat-value">{{ $jmlMonitoring }}</div>
                    <div class="ss-stat-label">Catatan monitoring</div>
                </div>
            </div>
            <div class="ss-stat">
                <div class="ss-stat-icon" aria-hidden="true"><i class="bi bi-play-btn"></i></div>
                <div>
                    <div class="ss-stat-value">{{ $jmlVideo }}</div>
                    <div class="ss-stat-label">Video belajar</div>
                </div>
            </div>
        </div>

        {{-- Identitas --}}
        <section class="card ss-card" aria-labelledby="t-identitas">
            <h2 class="ss-card-title" id="t-identitas">
                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                Identitas Siswa
            </h2>

            <dl class="ss-info">
                <div>
                    <dt>Nama Lengkap</dt>
                    <dd>{{ $student->name }}</dd>
                </div>
                <div>
                    <dt>NIS</dt>
                    <dd>{{ $student->nis }}</dd>
                </div>
                <div>
                    <dt>Kelas</dt>
                    <dd>{{ $student->classroom ? 'Kelas ' . $student->classroom->name : '-' }}</dd>
                </div>
                <div>
                    <dt>Jenis Kelamin</dt>
                    <dd>{{ $laki ? 'Laki-laki' : 'Perempuan' }}</dd>
                </div>
                <div>
                    <dt>Tanggal Lahir</dt>
                    <dd>
                        @if($lahir)
                            {{ $lahir->locale('id')->translatedFormat('d F Y') }}
                            <span class="text-muted fw-normal">({{ $umur }} tahun)</span>
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Terdaftar Sejak</dt>
                    <dd>{{ $fmt($student->created_at) }}</dd>
                </div>
                <div>
                    <dt>Terakhir Diperbarui</dt>
                    <dd>{{ $fmt($student->updated_at) }}</dd>
                </div>
            </dl>
        </section>

        {{-- Orang tua --}}
        <section class="card ss-card" aria-labelledby="t-ortu">
            <h2 class="ss-card-title" id="t-ortu">
                <i class="bi bi-people" aria-hidden="true"></i>
                Orang Tua / Wali
                <span class="count">{{ $student->parents->count() }} terhubung</span>
            </h2>

            @if($student->parents->isEmpty())
                <div class="ss-empty">
                    Siswa ini belum terhubung dengan orang tua atau wali, sehingga notifikasi WhatsApp belum bisa terkirim.
                    <a href="{{ route('students.edit', $student) }}">Hubungkan sekarang</a>.
                </div>
            @else
                <ul class="ss-list">
                    @foreach($student->parents as $parent)
                        @php $wa = $waNomor($parent->nomor_kontak); @endphp

                        <li class="ss-row">
                            <div class="ss-row-main">
                                <div class="ss-row-title">{{ $parent->nama }}</div>
                                <div class="ss-row-sub">
                                    {{ $parent->nomor_kontak ?: 'Tanpa nomor WhatsApp' }}
                                    @if($parent->user?->email)
                                        &middot; {{ $parent->user->email }}
                                    @endif
                                </div>
                            </div>

                            @if($parent->nomor_kontak)
                                <div class="ss-row-actions">
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $parent->nomor_kontak) }}"
                                       class="btn btn-secondary btn-sm">
                                        <i class="bi bi-telephone" aria-hidden="true"></i>
                                        Telepon
                                    </a>

                                    @if($wa)
                                        <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener"
                                           class="btn btn-outline-success btn-sm">
                                            <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                            WhatsApp
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Monitoring terbaru --}}
        <section class="card ss-card" aria-labelledby="t-monitor">
            <h2 class="ss-card-title" id="t-monitor">
                <i class="bi bi-clipboard-data" aria-hidden="true"></i>
                Monitoring Terbaru
                <span class="count">{{ $jmlMonitoring }} total</span>
            </h2>

            @if($latestDevelopments->isEmpty())
                <div class="ss-empty">Belum ada catatan monitoring untuk siswa ini.</div>
            @else
                <ul class="ss-list">
                    @foreach($latestDevelopments as $d)
                        <li class="ss-row">
                            <div class="ss-row-main">
                                <div class="ss-row-title">{{ $d->subject ?: 'Mata pelajaran tidak dicatat' }}</div>
                                <div class="ss-row-sub">Dicatat {{ $fmt($d->created_at) }}</div>
                            </div>

                            <span class="ss-badge ss-badge--info">
                                <i class="bi bi-calendar3" aria-hidden="true"></i>
                                {{ $fmtTanggal($d->monitoring_date) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Video terbaru --}}
        <section class="card ss-card" aria-labelledby="t-video">
            <h2 class="ss-card-title" id="t-video">
                <i class="bi bi-play-btn" aria-hidden="true"></i>
                Video Belajar Terbaru
                <span class="count">{{ $jmlVideo }} total</span>
            </h2>

            @if($latestVideos->isEmpty())
                <div class="ss-empty">Belum ada video yang direkomendasikan untuk siswa ini.</div>
            @else
                <ul class="ss-list">
                    @foreach($latestVideos as $v)
                        <li class="ss-row">
                            <div class="ss-row-main">
                                <div class="ss-row-title">{{ $v->title ?? $v->judul ?? 'Video pembelajaran' }}</div>
                                <div class="ss-row-sub">Ditambahkan {{ $fmt($v->created_at) }}</div>
                            </div>

                            @if(! empty($v->url))
                                <a href="{{ $v->url }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">
                                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                    Buka
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

    </div>
</div>

@include('partials.confirm-delete', [
    'noun' => 'siswa',
    'title' => 'Arsipkan siswa ini?',
    'verb' => 'diarsipkan',
    'confirmLabel' => 'Ya, arsipkan',
    'note' => 'Riwayat monitoring dan video siswa tetap tersimpan.',
])

@endsection