@extends('layouts.app')

@section('title', 'Detail User')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('users.index') }}">Kelola User</a> /
    Detail
@endsection

@push('styles')
<style>
    .usr {
        --u-navy:  var(--navy, #17365D);
        --u-line:  var(--line, #E2E8F0);
        --u-soft:  var(--soft, #EEF3F8);
        --u-muted: #64748B;
        --u-text:  #1E293B;
        color: var(--u-text);
    }

    .usr-card { background: #fff; border: 1px solid var(--u-line); border-radius: 12px; overflow: hidden; }
    .usr-card-head { padding: 16px 20px; border-bottom: 1px solid var(--u-line); }
    .usr-card-head h2 { margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--u-navy); }

    /* Kepala profil */
    .usr-hero {
        display: flex; align-items: center; gap: 20px; flex-wrap: wrap;
        padding: 24px;
    }
    .usr-avatar {
        width: 72px; height: 72px; flex: 0 0 72px;
        display: grid; place-items: center; border-radius: 50%;
        background: var(--u-soft); color: var(--u-navy);
        font-size: 1.75rem; font-weight: 700;
    }
    .usr-hero-info { flex: 1 1 240px; min-width: 0; }
    .usr-hero-info h2 { margin: 0 0 2px; font-size: 1.3rem; font-weight: 700; color: var(--u-navy); overflow-wrap: anywhere; }
    .usr-sub { display: block; margin-bottom: 8px; color: var(--u-muted); overflow-wrap: anywhere; }
    .usr-hero-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .usr-hero-actions form { margin: 0; }

    .usr-role {
        --dot: #64748B;
        display: inline-flex; align-items: center; gap: 8px;
        font-size: .9rem; font-weight: 600; white-space: nowrap;
    }
    .usr-role::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--dot); }
    .usr-role.admin     { --dot: #17365D; }
    .usr-role.guru      { --dot: #2F80C0; }
    .usr-role.orang_tua { --dot: #2E9C8A; }

    /* Rincian */
    .usr-dl { margin: 0; }
    .usr-dl .row-item {
        display: grid; grid-template-columns: 200px 1fr; gap: 16px;
        padding: 14px 20px; border-bottom: 1px solid var(--u-line);
    }
    .usr-dl .row-item:last-child { border-bottom: 0; }
    .usr-dl dt { font-weight: 600; color: var(--u-muted); font-size: .92rem; }
    .usr-dl dd { margin: 0; overflow-wrap: anywhere; }
    .usr-dl dd small { display: block; margin-top: 2px; color: var(--u-muted); }

    .usr-link-ok   { color: #247344; font-weight: 600; }
    .usr-link-warn { color: #8A6100; font-weight: 600; }

    @media (max-width: 767.98px) {
        .usr-hero { padding: 20px 16px; flex-direction: column; align-items: flex-start; }
        .usr-hero-actions { width: 100%; }
        .usr-hero-actions .btn, .usr-hero-actions form { flex: 1 1 100%; }
        .usr-hero-actions form .btn { width: 100%; }

        .usr-dl .row-item { grid-template-columns: 1fr; gap: 2px; padding: 12px 16px; }
    }
</style>
@endpush

@section('content')

@php
    $isSelf = $user->id === auth()->id();

    // Profil yang terhubung sesuai peran
    $profil = match ($user->role) {
        'guru'      => $user->guru,
        'orang_tua' => $user->orangTua,
        default     => null,
    };
    $perluProfil = in_array($user->role, ['guru', 'orang_tua'], true);
    $menuLabel   = $user->role === 'guru' ? 'Data Guru' : 'Data Orang Tua';
    $routeShow   = $user->role === 'guru' ? 'gurus.show' : 'orang-tua.show';
    $routeCreate = $user->role === 'guru' ? 'gurus.create' : 'orang-tua.create';
@endphp

<div class="usr">

    <div class="page-head">
        <p>Informasi lengkap akun pengguna.</p>

        <div class="page-actions">
            <a href="{{ route('users.index') }}" class="btn btn-secondary">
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

    {{-- KEPALA PROFIL --}}
    <div class="usr-card mb-4">
        <div class="usr-hero">
            <div class="usr-avatar" aria-hidden="true">{{ $user->inisial }}</div>

            <div class="usr-hero-info">
                <h2>{{ $user->nama_tampil }}</h2>
                <span class="usr-sub">{{ $user->email }}</span>
                <span class="usr-role {{ $user->role }}">{{ $user->role_label }}</span>
            </div>

            <div class="usr-hero-actions">
                <a href="{{ route('users.edit', $user) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                    Edit
                </a>

                @if($isSelf)
                    <button type="button" class="btn btn-outline-danger" disabled
                            title="Akun yang sedang dipakai tidak dapat dihapus">
                        <i class="bi bi-trash3" aria-hidden="true"></i>
                        Hapus
                    </button>
                @else
                    <form action="{{ route('users.destroy', $user) }}" method="POST"
                          onsubmit="return confirm(@js('Hapus akun ' . $user->nama_tampil . '? Tindakan ini tidak dapat dibatalkan.'))">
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

    {{-- RINCIAN --}}
    <div class="usr-card">

        <div class="usr-card-head">
            <h2>Rincian akun</h2>
        </div>

        <dl class="usr-dl">
            <div class="row-item">
                <dt>Nama lengkap</dt>
                <dd>{{ $user->nama_tampil }}</dd>
            </div>

            <div class="row-item">
                <dt>Email</dt>
                <dd>{{ $user->email }}</dd>
            </div>

            <div class="row-item">
                <dt>Kata sandi</dt>
                <dd>
                    &bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;
                    <small>Disimpan terenkripsi dan tidak dapat ditampilkan. Ganti lewat menu Edit.</small>
                </dd>
            </div>

            <div class="row-item">
                <dt>Peran</dt>
                <dd>
                    <span class="usr-role {{ $user->role }}">{{ $user->role_label }}</span>
                    <small>{{ \App\Models\User::ROLE_DESC[$user->role] ?? '' }}</small>
                </dd>
            </div>

            @if($perluProfil)
                <div class="row-item">
                    <dt>{{ $menuLabel }}</dt>
                    <dd>
                        @if($profil)
                            <span class="usr-link-ok">
                                <i class="bi bi-link-45deg" aria-hidden="true"></i>
                                Terhubung dengan {{ $profil->nama }}
                            </span>
                            <small>
                                <a href="{{ route($routeShow, $profil) }}">Lihat {{ $menuLabel }}</a>
                            </small>
                        @else
                            <span class="usr-link-warn">
                                <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                Belum dilengkapi
                            </span>
                            <small>
                                <a href="{{ route($routeCreate, ['user_id' => $user->id]) }}">
                                    Lengkapi {{ $menuLabel }}
                                </a>
                            </small>
                        @endif
                    </dd>
                </div>
            @endif

            <div class="row-item">
                <dt>Dibuat</dt>
                <dd>
                    {{ $user->created_at?->translatedFormat('j F Y, H.i') ?? '-' }}
                    @if($user->created_at)
                        <small>{{ $user->created_at->diffForHumans() }}</small>
                    @endif
                </dd>
            </div>

            <div class="row-item">
                <dt>Terakhir diperbarui</dt>
                <dd>
                    {{ $user->updated_at?->translatedFormat('j F Y, H.i') ?? '-' }}
                    @if($user->updated_at)
                        <small>{{ $user->updated_at->diffForHumans() }}</small>
                    @endif
                </dd>
            </div>
        </dl>

    </div>

</div>

@endsection