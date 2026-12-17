@extends('layouts.app')

@section('title', 'Detail Orang Tua')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('orang-tua.index') }}">Data Orang Tua</a> /
    Detail
@endsection

@php
    use Carbon\Carbon;

    $user = $orangTua->user;
    $status = $user?->status_akun;
    $punyaAnak = $orangTua->children_count > 0;

    // Nomor untuk tautan WhatsApp (08xx -> 628xx)
    $digits = preg_replace('/\D+/', '', (string) $orangTua->nomor_kontak);
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }

    $fmt = fn ($d) => $d
        ? Carbon::parse($d)->timezone('Asia/Makassar')->locale('id')->translatedFormat('d F Y, H:i') . ' WITA'
        : '-';
@endphp

@push('styles')
<style>
    .ps-layout {
        display: grid;
        grid-template-columns: 330px minmax(0, 1fr);
        gap: 18px;
        align-items: start;
    }

    .ps-side { position: sticky; top: 16px; }

    .ps-profile { padding: 26px 22px; text-align: center; }

    .ps-avatar {
        width: 92px;
        height: 92px;
        margin: 0 auto 14px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: var(--navy, #17335c);
        color: #fff;
        font-size: 2.3rem;
        font-weight: 800;
    }

    .ps-name {
        margin: 0 0 4px;
        font-size: 1.25rem;
        font-weight: 800;
        color: var(--navy, #17335c);
        overflow-wrap: anywhere;
    }

    .ps-email {
        margin-bottom: 12px;
        font-size: .9rem;
        color: var(--muted, #718096);
        overflow-wrap: anywhere;
    }

    .ps-badges {
        display: flex;
        justify-content: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }

    .ps-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        font-size: .8rem;
        font-weight: 700;
    }

    .ps-badge--ok   { background: #e3f6ec; color: #1b7a4b; }
    .ps-badge--off  { background: #eceff3; color: #5b6676; }
    .ps-badge--warn { background: #fff3d6; color: #8a6100; }
    .ps-badge--info { background: var(--soft, #eaf0f8); color: var(--navy, #17335c); }

    .ps-contact { display: grid; gap: 8px; margin-bottom: 16px; }
    .ps-contact .btn { width: 100%; }

    .ps-side-actions {
        display: grid;
        gap: 8px;
        padding-top: 16px;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    .ps-side-actions .btn { width: 100%; }

    .ps-note {
        margin: 6px 0 0;
        font-size: .8rem;
        color: var(--muted, #718096);
        text-align: left;
    }

    .ps-main { display: grid; gap: 18px; min-width: 0; }

    .ps-stats {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }

    .ps-stat {
        padding: 16px 18px;
        background: #fff;
        border: 1px solid var(--line, #e3e8ef);
        border-radius: 16px;
    }

    .ps-stat-value {
        font-size: 1.7rem;
        font-weight: 800;
        line-height: 1.1;
        color: var(--navy, #17335c);
    }

    .ps-stat-label { margin-top: 2px; font-size: .84rem; color: var(--muted, #718096); }

    .ps-card { padding: 22px; }

    .ps-card-title {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0 0 16px;
        font-size: 1.02rem;
        font-weight: 800;
        color: var(--navy, #17335c);
    }

    .ps-card-title i {
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: var(--soft, #eaf0f8);
    }

    .ps-card-title .count {
        margin-left: auto;
        font-size: .8rem;
        font-weight: 700;
        color: var(--muted, #718096);
    }

    .ps-info {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px 24px;
        margin: 0;
    }

    .ps-info dt {
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: var(--muted, #718096);
    }

    .ps-info dd {
        margin: 3px 0 0;
        font-weight: 600;
        color: var(--navy, #17335c);
        overflow-wrap: anywhere;
    }

    .ps-list { display: grid; gap: 10px; margin: 0; padding: 0; list-style: none; }

    .ps-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px;
        border: 1px solid var(--line, #e3e8ef);
        border-radius: 14px;
        background: #fff;
    }

    .ps-row-main { display: flex; align-items: center; gap: 12px; min-width: 0; }

    .ps-child-avatar {
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: var(--soft, #eaf0f8);
        color: var(--navy, #17335c);
        font-weight: 800;
    }

    .ps-row-title { font-weight: 700; color: var(--navy, #17335c); overflow-wrap: anywhere; }
    .ps-row-sub { font-size: .84rem; color: var(--muted, #718096); }

    .ps-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }

    .ps-chip {
        padding: 3px 10px;
        border-radius: 999px;
        background: var(--soft, #eaf0f8);
        color: var(--navy, #17335c);
        font-size: .76rem;
        font-weight: 700;
    }

    .ps-empty {
        padding: 18px;
        border: 1px dashed var(--line, #cfd7e3);
        border-radius: 12px;
        text-align: center;
        font-size: .9rem;
        color: var(--muted, #718096);
    }

    @media (max-width: 991.98px) {
        .ps-layout { grid-template-columns: 1fr; }
        .ps-side { position: static; }
    }

    @media (max-width: 575.98px) {
        .ps-profile { padding: 22px 16px; }
        .ps-card { padding: 16px; }
        .ps-stats { gap: 10px; }
        .ps-stat { padding: 12px; }
        .ps-stat-value { font-size: 1.35rem; }
        .ps-info { grid-template-columns: 1fr; gap: 14px; }
        .ps-row { flex-direction: column; align-items: flex-start; }
        .ps-row .btn { width: 100%; }
    }
</style>
@endpush

@section('content')

<div class="page-head">
    <p>Informasi lengkap orang tua, akun login, dan anak yang terhubung.</p>

    <div class="page-actions">
        <a href="{{ route('orang-tua.index') }}" class="btn btn-secondary">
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

<div class="ps-layout">

    {{-- ===== KIRI: PROFIL ===== --}}
    <aside class="ps-side">
        <div class="card ps-profile">

            <div class="ps-avatar" aria-hidden="true">
                {{ mb_strtoupper(mb_substr($orangTua->nama, 0, 1)) }}
            </div>

            <h1 class="ps-name">{{ $orangTua->nama }}</h1>
            <div class="ps-email">{{ $user?->email ?? 'Belum terhubung akun' }}</div>

            <div class="ps-badges">
                <span class="ps-badge ps-badge--info">
                    <i class="bi bi-house-heart" aria-hidden="true"></i> Orang Tua
                </span>

                @if(! $user)
                    <span class="ps-badge ps-badge--warn">Belum terhubung</span>
                @elseif($status === 'aktif')
                    <span class="ps-badge ps-badge--ok">
                        <i class="bi bi-check-circle" aria-hidden="true"></i> Akun aktif
                    </span>
                @else
                    <span class="ps-badge ps-badge--off">
                        <i class="bi bi-slash-circle" aria-hidden="true"></i> Akun nonaktif
                    </span>
                @endif
            </div>

            @if($orangTua->nomor_kontak)
                <div class="ps-contact">
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $orangTua->nomor_kontak) }}"
                       class="btn btn-secondary">
                        <i class="bi bi-telephone" aria-hidden="true"></i>
                        {{ $orangTua->nomor_kontak }}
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

            <div class="ps-side-actions">
                <a href="{{ route('orang-tua.edit', $orangTua) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    Edit Data
                </a>

                @if($punyaAnak)
                    <button type="button" class="btn btn-outline-danger" disabled>
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                        Hapus Data
                    </button>
                    <p class="ps-note">
                        Tidak dapat dihapus karena masih terhubung dengan siswa.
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
    </aside>

    {{-- ===== KANAN: DETAIL ===== --}}
    <div class="ps-main">

        <div class="ps-stats">
            <div class="ps-stat">
                <div class="ps-stat-value">{{ $orangTua->children_count }}</div>
                <div class="ps-stat-label">Anak terhubung</div>
            </div>
            <div class="ps-stat">
                <div class="ps-stat-value">{{ $orangTua->children->sum('developments_count') }}</div>
                <div class="ps-stat-label">Catatan perkembangan anak</div>
            </div>
        </div>

        {{-- Identitas --}}
        <section class="card ps-card" aria-labelledby="t-identitas">
            <h2 class="ps-card-title" id="t-identitas">
                <i class="bi bi-person-vcard" aria-hidden="true"></i>
                Identitas Orang Tua
            </h2>

            <dl class="ps-info">
                <div>
                    <dt>Nama Lengkap</dt>
                    <dd>{{ $orangTua->nama }}</dd>
                </div>
                <div>
                    <dt>Nomor Kontak</dt>
                    <dd>{{ $orangTua->nomor_kontak ?: '-' }}</dd>
                </div>
                <div>
                    <dt>Data Dibuat</dt>
                    <dd>{{ $fmt($orangTua->created_at) }}</dd>
                </div>
                <div>
                    <dt>Terakhir Diperbarui</dt>
                    <dd>{{ $fmt($orangTua->updated_at) }}</dd>
                </div>
            </dl>
        </section>

        {{-- Akun login --}}
        <section class="card ps-card" aria-labelledby="t-akun">
            <h2 class="ps-card-title" id="t-akun">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                Akun Login
            </h2>

            @if($user)
                <dl class="ps-info">
                    <div>
                        <dt>Email</dt>
                        <dd>{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt>Peran</dt>
                        <dd>Orang Tua</dd>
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
                <div class="ps-empty">
                    Orang tua ini belum terhubung dengan akun login.
                    <a href="{{ route('orang-tua.edit', $orangTua) }}">Hubungkan sekarang</a>.
                </div>
            @endif
        </section>

        {{-- Anak --}}
        <section class="card ps-card" aria-labelledby="t-anak">
            <h2 class="ps-card-title" id="t-anak">
                <i class="bi bi-people" aria-hidden="true"></i>
                Anak yang Terhubung
                <span class="count">{{ $orangTua->children_count }} anak</span>
            </h2>

            @if($orangTua->children->isEmpty())
                <div class="ps-empty">
                    Belum ada siswa yang terhubung dengan orang tua ini.
                    Hubungkan melalui menu <strong>Data Siswa</strong>.
                </div>
            @else
                <ul class="ps-list">
                    @foreach($orangTua->children as $child)
                        <li class="ps-row">
                            <div class="ps-row-main">
                                <div class="ps-child-avatar" aria-hidden="true">
                                    {{ mb_strtoupper(mb_substr($child->name, 0, 1)) }}
                                </div>

                                <div>
                                    <div class="ps-row-title">{{ $child->name }}</div>
                                    <div class="ps-row-sub">
                                        NIS {{ $child->nis ?: '-' }}
                                        &middot; Kelas {{ $child->classroom?->name ?? '-' }}
                                    </div>

                                    <div class="ps-chips">
                                        <span class="ps-chip">{{ $child->developments_count }} monitoring</span>
                                        <span class="ps-chip">{{ $child->videos_count }} video</span>
                                    </div>
                                </div>
                            </div>

                            <a href="{{ route('students.edit', $child) }}" class="btn btn-secondary btn-sm">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                Kelola Siswa
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

    </div>
</div>

{{-- MODAL HAPUS --}}
@unless($punyaAnak)
<div class="modal fade" id="deleteModal" tabindex="-1"
     aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalTitle">Hapus data orang tua ini?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                Data orang tua <strong>{{ $orangTua->nama }}</strong> akan dihapus.
                Akun login tetap tersimpan dan bisa dihubungkan kembali.
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>

                <form action="{{ route('orang-tua.destroy', $orangTua) }}" method="POST" class="m-0">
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