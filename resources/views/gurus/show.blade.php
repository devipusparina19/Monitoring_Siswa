@extends('layouts.app')

@section('title', 'Detail Guru')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('gurus.index') }}">Data Guru</a> /
    Detail
@endsection

@php
    use Carbon\Carbon;

    $user    = $guru->user;
    $status  = $user?->status_akun;
    $dipakai = ($guru->assignments_count + $guru->developments_count + $guru->videos_count) > 0;

    // Normalisasi nomor untuk tautan WhatsApp (08xx -> 628xx)
    $digits = preg_replace('/\D+/', '', (string) $guru->nomor_kontak);
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }

    $fmt = fn ($d) => $d
        ? Carbon::parse($d)->timezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H:i') . ' WITA'
        : '-';

    $fmtTanggal = fn ($d) => $d
        ? Carbon::parse($d)->locale('id')->translatedFormat('d M Y')
        : '-';

    // Checklist kelengkapan data
    $cek = [
        ['label' => 'Terhubung dengan akun login', 'ok' => (bool) $user],
        ['label' => 'NIP terisi',                   'ok' => filled($guru->nip)],
        ['label' => 'Nomor kontak terisi',          'ok' => filled($guru->nomor_kontak)],
        ['label' => 'Memiliki penugasan kelas',     'ok' => $guru->assignments_count > 0],
    ];
    $persen    = (int) round(collect($cek)->where('ok', true)->count() / count($cek) * 100);
    $kelasBar  = $persen >= 100 ? 'gs-bar--full' : ($persen >= 50 ? 'gs-bar--mid' : 'gs-bar--low');
@endphp

@push('styles')
<style>
    .gs-layout {
        display: grid;
        grid-template-columns: 340px minmax(0, 1fr);
        gap: 18px;
        align-items: start;
    }

    .gs-side { position: sticky; top: 16px; }

    /* ===== Profil ===== */
    .gs-profile { padding: 0; overflow: hidden; }

    .gs-cover {
        height: 92px;
        background: linear-gradient(135deg, #17335c, #2f5fa8);
    }

    .gs-profile-body {
        padding: 0 22px 24px;
        text-align: center;
    }

    .gs-avatar {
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

    .gs-name {
        margin: 0 0 4px;
        font-size: 1.25rem;
        font-weight: 800;
        color: var(--navy, #17335c);
        overflow-wrap: anywhere;
    }

    .gs-email {
        margin-bottom: 12px;
        font-size: .9rem;
        color: var(--muted, #718096);
        overflow-wrap: anywhere;
    }

    .gs-badges {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }

    .gs-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: .8rem;
        font-weight: 700;
    }

    .gs-badge--ok   { background: #e3f6ec; color: #1b7a4b; }
    .gs-badge--off  { background: #eceff3; color: #5b6676; }
    .gs-badge--warn { background: #fff3d6; color: #8a6100; }
    .gs-badge--info { background: var(--soft, #eaf0f8); color: var(--navy, #17335c); }

    .gs-contact { display: grid; gap: 8px; margin-bottom: 16px; }
    .gs-contact .btn { width: 100%; }

    .gs-side-actions {
        display: grid;
        gap: 8px;
        padding-top: 16px;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    .gs-side-actions .btn { width: 100%; }

    .gs-note {
        margin: 6px 0 0;
        font-size: .8rem;
        color: var(--muted, #718096);
        text-align: left;
    }

    /* ===== Kelengkapan ===== */
    .gs-complete { padding: 20px 22px; margin-top: 18px; }

    .gs-complete-top {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        margin-bottom: 8px;
        font-weight: 800;
        color: var(--navy, #17335c);
    }

    .gs-complete-top span:last-child { font-size: 1.3rem; }

    .gs-bar {
        height: 9px;
        border-radius: 999px;
        background: #e8edf4;
        overflow: hidden;
        margin-bottom: 14px;
    }

    .gs-bar > span { display: block; height: 100%; border-radius: 999px; }
    .gs-bar--full > span { background: #1b9a5f; }
    .gs-bar--mid  > span { background: #e0a100; }
    .gs-bar--low  > span { background: #d9534f; }

    .gs-check { margin: 0; padding: 0; list-style: none; display: grid; gap: 8px; }

    .gs-check li {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: .88rem;
        color: var(--navy, #17335c);
        text-align: left;
    }

    .gs-check i { font-size: 1.05rem; }
    .gs-check .ok  i { color: #1b9a5f; }
    .gs-check .bad i { color: #c4c9d2; }
    .gs-check .bad    { color: var(--muted, #718096); }

    /* ===== Konten kanan ===== */
    .gs-main { display: grid; gap: 18px; min-width: 0; }

    .gs-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }

    .gs-stat {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 18px;
        background: #fff;
        border: 1px solid var(--line, #e3e8ef);
        border-radius: 18px;
    }

    .gs-stat-icon {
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

    .gs-stat-value {
        font-size: 1.6rem;
        font-weight: 800;
        line-height: 1.1;
        color: var(--navy, #17335c);
    }

    .gs-stat-label {
        margin-top: 2px;
        font-size: .82rem;
        color: var(--muted, #718096);
    }

    .gs-card { padding: 22px; }

    .gs-card-title {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 16px;
        font-size: 1.02rem;
        font-weight: 800;
        color: var(--navy, #17335c);
    }

    .gs-card-title i {
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: var(--soft, #eaf0f8);
    }

    .gs-card-title .count {
        margin-left: auto;
        font-size: .8rem;
        font-weight: 700;
        color: var(--muted, #718096);
    }

    .gs-info {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px 24px;
        margin: 0;
    }

    .gs-info dt {
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: var(--muted, #718096);
    }

    .gs-info dd {
        margin: 3px 0 0;
        font-weight: 600;
        color: var(--navy, #17335c);
        overflow-wrap: anywhere;
    }

    .gs-list { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }

    .gs-row {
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

    .gs-row-main { min-width: 0; }

    .gs-row-title {
        font-weight: 700;
        color: var(--navy, #17335c);
        overflow-wrap: anywhere;
    }

    .gs-row-sub {
        font-size: .84rem;
        color: var(--muted, #718096);
        overflow-wrap: anywhere;
    }

    .gs-empty {
        padding: 20px;
        border: 1px dashed var(--line, #cfd7e3);
        border-radius: 12px;
        text-align: center;
        font-size: .9rem;
        color: var(--muted, #718096);
    }

    @media (max-width: 991.98px) {
        .gs-layout { grid-template-columns: 1fr; }
        .gs-side { position: static; }
    }

    @media (max-width: 767.98px) {
        .gs-stats { grid-template-columns: 1fr; gap: 10px; }
    }

    @media (max-width: 575.98px) {
        .gs-profile-body { padding: 0 16px 20px; }
        .gs-card { padding: 16px; }
        .gs-info { grid-template-columns: 1fr; gap: 14px; }
        .gs-row { flex-direction: column; align-items: flex-start; }
    }
</style>
@endpush

@section('content')

<div class="page-head">
    <p>Informasi lengkap guru, akun login, penugasan, dan aktivitasnya.</p>

    <div class="page-actions">
        <a href="{{ route('gurus.index') }}" class="btn btn-secondary">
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

<div class="gs-layout">

    {{-- ===== KOLOM KIRI: PROFIL ===== --}}
    <aside class="gs-side">
        <div class="card gs-profile">
            <div class="gs-cover" aria-hidden="true"></div>

            <div class="gs-profile-body">
                <div class="gs-avatar" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($guru->nama, 0, 1)) }}
                </div>

                <h1 class="gs-name">{{ $guru->nama }}</h1>
                <div class="gs-email">{{ $user?->email ?? 'Belum terhubung akun' }}</div>

                <div class="gs-badges">
                    <span class="gs-badge gs-badge--info">
                        <i class="bi bi-mortarboard" aria-hidden="true"></i> Guru
                    </span>

                    @if(! $user)
                        <span class="gs-badge gs-badge--warn">Belum terhubung</span>
                    @elseif($status === 'aktif')
                        <span class="gs-badge gs-badge--ok">
                            <i class="bi bi-check-circle" aria-hidden="true"></i> Akun aktif
                        </span>
                    @else
                        <span class="gs-badge gs-badge--off">
                            <i class="bi bi-slash-circle" aria-hidden="true"></i> Akun nonaktif
                        </span>
                    @endif
                </div>

                @if($guru->nomor_kontak)
                    <div class="gs-contact">
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $guru->nomor_kontak) }}"
                           class="btn btn-secondary">
                            <i class="bi bi-telephone" aria-hidden="true"></i>
                            {{ $guru->nomor_kontak }}
                        </a>

                        @if(strlen($digits) >= 10)
                            <a href="https://wa.me/{{ $digits }}"
                               target="_blank" rel="noopener"
                               class="btn btn-outline-success">
                                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                Chat WhatsApp
                            </a>
                        @endif
                    </div>
                @endif

                <div class="gs-side-actions">
                    <a href="{{ route('gurus.edit', $guru) }}" class="btn btn-primary">
                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                        Edit Data
                    </a>

                    @if($dipakai)
                        <button type="button" class="btn btn-outline-danger" disabled>
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                            Hapus Data
                        </button>
                        <p class="gs-note">
                            Tidak dapat dihapus karena masih memiliki penugasan, monitoring, atau video.
                        </p>
                    @else
                        <button type="button" class="btn btn-outline-danger"
                                data-bs-toggle="modal" data-bs-target="#deleteModal">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                            Hapus Data
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Kelengkapan data --}}
        <div class="card gs-complete">
            <div class="gs-complete-top">
                <span>Kelengkapan Data</span>
                <span>{{ $persen }}%</span>
            </div>

            <div class="gs-bar {{ $kelasBar }}" role="progressbar"
                 aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
                <span style="width: {{ $persen }}%"></span>
            </div>

            <ul class="gs-check">
                @foreach($cek as $c)
                    <li class="{{ $c['ok'] ? 'ok' : 'bad' }}">
                        <i class="bi {{ $c['ok'] ? 'bi-check-circle-fill' : 'bi-circle' }}" aria-hidden="true"></i>
                        {{ $c['label'] }}
                    </li>
                @endforeach
            </ul>
        </div>
    </aside>

    {{-- ===== KOLOM KANAN: DETAIL ===== --}}
    <div class="gs-main">

        {{-- Statistik --}}
        <div class="gs-stats">
            <div class="gs-stat">
                <div class="gs-stat-icon" aria-hidden="true"><i class="bi bi-diagram-3"></i></div>
                <div>
                    <div class="gs-stat-value">{{ $guru->assignments_count }}</div>
                    <div class="gs-stat-label">Penugasan</div>
                </div>
            </div>
            <div class="gs-stat">
                <div class="gs-stat-icon" aria-hidden="true"><i class="bi bi-clipboard-data"></i></div>
                <div>
                    <div class="gs-stat-value">{{ $guru->developments_count }}</div>
                    <div class="gs-stat-label">Monitoring dibuat</div>
                </div>
            </div>
            <div class="gs-stat">
                <div class="gs-stat-icon" aria-hidden="true"><i class="bi bi-play-btn"></i></div>
                <div>
                    <div class="gs-stat-value">{{ $guru->videos_count }}</div>
                    <div class="gs-stat-label">Video direkomendasikan</div>
                </div>
            </div>
        </div>

        {{-- Identitas --}}
        <section class="card gs-card" aria-labelledby="t-identitas">
            <h2 class="gs-card-title" id="t-identitas">
                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                Identitas Guru
            </h2>

            <dl class="gs-info">
                <div>
                    <dt>Nama Lengkap</dt>
                    <dd>{{ $guru->nama }}</dd>
                </div>
                <div>
                    <dt>NIP</dt>
                    <dd>{{ $guru->nip ?: '-' }}</dd>
                </div>
                <div>
                    <dt>Nomor Kontak</dt>
                    <dd>{{ $guru->nomor_kontak ?: '-' }}</dd>
                </div>
                <div>
                    <dt>Data Dibuat</dt>
                    <dd>{{ $fmt($guru->created_at) }}</dd>
                </div>
                <div>
                    <dt>Terakhir Diperbarui</dt>
                    <dd>{{ $fmt($guru->updated_at) }}</dd>
                </div>
            </dl>
        </section>

        {{-- Akun login --}}
        <section class="card gs-card" aria-labelledby="t-akun">
            <h2 class="gs-card-title" id="t-akun">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                Akun Login
            </h2>

            @if($user)
                <dl class="gs-info">
                    <div>
                        <dt>Email</dt>
                        <dd>{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt>Peran</dt>
                        <dd>{{ ucfirst(str_replace('_', ' ', $user->role)) }}</dd>
                    </div>
                    <div>
                        <dt>Status Akun</dt>
                        <dd>{{ $status === 'aktif' ? 'Aktif' : 'Nonaktif' }}</dd>
                    </div>
                    <div>
                        <dt>Akun Dibuat</dt>
                        <dd>{{ $fmt($user->created_at) }}</dd>
                    </div>
                </dl>
            @else
                <div class="gs-empty">
                    Guru ini belum terhubung dengan akun login.
                    <a href="{{ route('gurus.edit', $guru) }}">Hubungkan sekarang</a>.
                </div>
            @endif
        </section>

        {{-- Penugasan --}}
        <section class="card gs-card" aria-labelledby="t-tugas">
            <h2 class="gs-card-title" id="t-tugas">
                <i class="bi bi-diagram-3" aria-hidden="true"></i>
                Penugasan Kelas &amp; Mata Pelajaran
                <span class="count">{{ $guru->assignments_count }} penugasan</span>
            </h2>

            @if($guru->assignments->isEmpty())
                <div class="gs-empty">
                    Belum ada penugasan. Atur di menu <strong>Penugasan</strong>.
                </div>
            @else
                <ul class="gs-list">
                    @foreach($guru->assignments as $a)
                        @php
                            $kelas = $a->classroom?->name ?? $a->classroom?->nama ?? '-';
                            $mapel = $a->subject?->name ?? $a->subject?->nama;
                            $wali  = filled($a->homeroom_classroom_id ?? null);
                        @endphp

                        <li class="gs-row">
                            <div class="gs-row-main">
                                <div class="gs-row-title">Kelas {{ $kelas }}</div>
                                <div class="gs-row-sub">
                                    {{ $mapel ? 'Mapel: ' . $mapel : 'Semua mata pelajaran' }}
                                </div>
                            </div>

                            <span class="gs-badge {{ $wali ? 'gs-badge--ok' : 'gs-badge--info' }}">
                                {{ $wali ? 'Wali Kelas' : 'Guru Mapel' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Monitoring terbaru --}}
        <section class="card gs-card" aria-labelledby="t-monitor">
            <h2 class="gs-card-title" id="t-monitor">
                <i class="bi bi-clipboard-data" aria-hidden="true"></i>
                Monitoring Terbaru
                <span class="count">{{ $guru->developments_count }} total</span>
            </h2>

            @if($latestDevelopments->isEmpty())
                <div class="gs-empty">Belum ada monitoring yang dibuat guru ini.</div>
            @else
                <ul class="gs-list">
                    @foreach($latestDevelopments as $d)
                        <li class="gs-row">
                            <div class="gs-row-main">
                                <div class="gs-row-title">
                                    {{ $d->student?->name ?? $d->student?->nama ?? 'Siswa' }}
                                </div>
                                <div class="gs-row-sub">
                                    {{ $d->subject ?: 'Mata pelajaran tidak dicatat' }}
                                </div>
                            </div>

                            <span class="gs-badge gs-badge--info">
                                <i class="bi bi-calendar3" aria-hidden="true"></i>
                                {{ $fmtTanggal($d->monitoring_date) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Video terbaru --}}
        <section class="card gs-card" aria-labelledby="t-video">
            <h2 class="gs-card-title" id="t-video">
                <i class="bi bi-play-btn" aria-hidden="true"></i>
                Video Terbaru
                <span class="count">{{ $guru->videos_count }} total</span>
            </h2>

            @if($latestVideos->isEmpty())
                <div class="gs-empty">Belum ada video yang direkomendasikan guru ini.</div>
            @else
                <ul class="gs-list">
                    @foreach($latestVideos as $v)
                        <li class="gs-row">
                            <div class="gs-row-main">
                                <div class="gs-row-title">
                                    {{ $v->title ?? $v->judul ?? 'Video pembelajaran' }}
                                </div>
                                <div class="gs-row-sub">
                                    Ditambahkan {{ $fmt($v->created_at) }}
                                </div>
                            </div>

                            @if(! empty($v->url))
                                <a href="{{ $v->url }}" target="_blank" rel="noopener"
                                   class="btn btn-secondary btn-sm">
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

{{-- MODAL HAPUS --}}
@unless($dipakai)
<div class="modal fade" id="deleteModal" tabindex="-1"
     aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalTitle">Hapus data guru ini?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                Data guru <strong>{{ $guru->nama }}</strong> akan dihapus.
                Akun login tetap tersimpan dan bisa dihubungkan kembali.
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>

                <form action="{{ route('gurus.destroy', $guru) }}" method="POST" class="m-0">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                        Ya, hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endunless

@endsection