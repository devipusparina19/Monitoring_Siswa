@extends('layouts.app')

@section('title', 'Kelola User')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Kelola User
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

    .usr-card {
        background: #fff;
        border: 1px solid var(--u-line);
        border-radius: 12px;
        overflow: hidden;
    }

    /* Toolbar */
    .usr-toolbar {
        display: flex; flex-wrap: wrap; gap: 12px 16px;
        align-items: center; justify-content: space-between;
        padding: 14px 20px;
        border-bottom: 1px solid var(--u-line);
    }

    .usr-tabs {
        display: inline-flex; gap: 2px; padding: 4px;
        background: var(--u-soft); border-radius: 10px;
        max-width: 100%;
    }
    .usr-tab {
        padding: 7px 14px; border-radius: 7px;
        color: var(--u-muted); font-weight: 600; font-size: .9rem;
        text-decoration: none; white-space: nowrap;
    }
    .usr-tab:hover { color: var(--u-navy); }
    .usr-tab.active { background: #fff; color: var(--u-navy); box-shadow: 0 1px 2px rgba(15, 30, 60, .12); }
    .usr-tab .n { margin-left: 6px; font-weight: 500; opacity: .7; }
    .usr-tab:focus-visible { outline: 2px solid var(--u-navy); outline-offset: 1px; }

    .usr-search { position: relative; flex: 1 1 260px; max-width: 340px; }
    .usr-search i {
        position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
        color: var(--u-muted); pointer-events: none;
    }
    .usr-search .form-control { padding-left: 36px; }

    /* Tabel */
    .usr-table { width: 100%; margin: 0; border-collapse: collapse; }
    .usr-table th {
        padding: 11px 20px; text-align: left;
        background: #F8FAFC; color: var(--u-muted);
        font-size: .85rem; font-weight: 600;
        border-bottom: 1px solid var(--u-line);
    }
    .usr-table td { padding: 14px 20px; vertical-align: middle; border-bottom: 1px solid var(--u-line); }
    .usr-table tbody tr:last-child td { border-bottom: 0; }
    .usr-table tbody tr:hover { background: #FAFBFD; }

    .usr-person { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .usr-avatar {
        width: 40px; height: 40px; flex: 0 0 40px;
        display: grid; place-items: center; border-radius: 50%;
        background: var(--u-soft); color: var(--u-navy);
        font-weight: 700;
    }
    .usr-name { display: block; font-weight: 700; color: var(--u-navy); text-decoration: none; line-height: 1.3; }
    .usr-name:hover { text-decoration: underline; }
    .usr-sub { display: block; font-size: .87rem; color: var(--u-muted); overflow-wrap: anywhere; }
    .usr-you {
        margin-left: 6px; padding: 1px 8px; border-radius: 6px;
        background: var(--u-soft); color: var(--u-navy);
        font-size: .75rem; font-weight: 600; vertical-align: 1px;
    }

    .usr-role {
        --dot: #64748B;
        display: inline-flex; align-items: center; gap: 8px;
        font-size: .9rem; font-weight: 600; white-space: nowrap;
    }
    .usr-role::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--dot); }
    .usr-role.admin     { --dot: #17365D; }
    .usr-role.guru      { --dot: #2F80C0; }
    .usr-role.orang_tua { --dot: #2E9C8A; }

    .usr-actions { display: flex; gap: 6px; justify-content: flex-end; flex-wrap: wrap; }
    .usr-actions form { margin: 0; }

    .usr-foot { padding: 14px 20px; border-top: 1px solid var(--u-line); }
    .usr-foot .pagination { margin: 0; flex-wrap: wrap; }

    .usr-empty { padding: 56px 24px; text-align: center; }
    .usr-empty i { font-size: 2.2rem; color: var(--u-muted); }
    .usr-empty h3 { margin: 12px 0 6px; font-size: 1.1rem; font-weight: 700; color: var(--u-navy); }
    .usr-empty p { margin: 0 auto 16px; max-width: 380px; color: var(--u-muted); }

    /* Mobile: tabel menjadi kartu */
    @media (max-width: 767.98px) {
        .usr-toolbar { padding: 14px 16px; }
        .usr-tabs { overflow-x: auto; width: 100%; }
        .usr-search { max-width: none; flex-basis: 100%; }

        .usr-table thead { display: none; }
        .usr-table, .usr-table tbody, .usr-table tr, .usr-table td { display: block; width: 100%; }
        .usr-table tr { padding: 14px 16px; border-bottom: 1px solid var(--u-line); }
        .usr-table tbody tr:last-child { border-bottom: 0; }
        .usr-table td { padding: 4px 0; border: 0; }

        .usr-table td.cell-meta { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .usr-table td.cell-meta::before { content: attr(data-label); color: var(--u-muted); font-size: .87rem; }

        .usr-table td.cell-person  { padding-bottom: 8px; }
        .usr-table td.cell-actions { padding-top: 12px; }
        .usr-actions { display: grid; grid-template-columns: repeat(3, 1fr); }
        .usr-actions .btn { width: 100%; }

        .usr-foot { padding: 14px 16px; }
    }
</style>
@endpush

@section('content')

@php
    $tabs      = ['' => 'Semua'] + \App\Models\User::ROLES;
    $totalAll  = $counts->sum();
    $hasFilter = ($role ?? '') !== '' || ($q ?? '') !== '';
@endphp

<div class="usr">

    <div class="page-head">
        <p>Kelola akun yang dapat masuk ke sistem beserta perannya.</p>

        <div class="page-actions">
            <a href="{{ route('users.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                Tambah User
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success" role="alert">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <div class="usr-card">

        <div class="usr-toolbar">

            <nav class="usr-tabs" aria-label="Filter berdasarkan peran">
                @foreach($tabs as $key => $label)
                    @php
                        $params   = array_filter(['role' => $key, 'q' => $q]);
                        $isActive = ($role ?? '') === $key;
                    @endphp

                    <a href="{{ route('users.index', $params) }}"
                       class="usr-tab {{ $isActive ? 'active' : '' }}"
                       @if($isActive) aria-current="page" @endif>
                        {{ $label }}<span class="n">{{ $key === '' ? $totalAll : ($counts[$key] ?? 0) }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('users.index') }}" class="usr-search" role="search">
                @if($role)
                    <input type="hidden" name="role" value="{{ $role }}">
                @endif

                <i class="bi bi-search" aria-hidden="true"></i>
                <label for="q" class="visually-hidden">Cari nama atau email</label>
                <input type="search" id="q" name="q" value="{{ $q }}"
                       class="form-control" placeholder="Cari nama atau email">
            </form>

        </div>

        @if($users->isEmpty())

            <div class="usr-empty">
                <i class="bi {{ $hasFilter ? 'bi-search' : 'bi-people' }}" aria-hidden="true"></i>

                @if($hasFilter)
                    <h3>Tidak ada user yang cocok</h3>
                    <p>Periksa kata kunci pencarian atau pilih peran lain.</p>
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">Tampilkan semua</a>
                @else
                    <h3>Belum ada user</h3>
                    <p>Tambahkan akun pertama agar pengguna bisa masuk ke sistem.</p>
                    <a href="{{ route('users.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        Tambah User
                    </a>
                @endif
            </div>

        @else

            <table class="usr-table">
                <thead>
                    <tr>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Dibuat</th>
                        <th scope="col"><span class="visually-hidden">Aksi</span></th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($users as $user)
                        @php $isSelf = $user->id === auth()->id(); @endphp

                        <tr>
                            <td class="cell-person">
                                <div class="usr-person">
                                    <div class="usr-avatar" aria-hidden="true">{{ $user->inisial }}</div>

                                    <div>
                                        <a href="{{ route('users.show', $user) }}" class="usr-name">
                                            {{ $user->nama_tampil }}
                                            @if($isSelf)<span class="usr-you">Anda</span>@endif
                                        </a>
                                        <span class="usr-sub">{{ $user->email }}</span>
                                    </div>
                                </div>
                            </td>

                            <td class="cell-meta" data-label="Peran">
                                <span class="usr-role {{ $user->role }}">{{ $user->role_label }}</span>
                            </td>

                            <td class="cell-meta" data-label="Dibuat">
                                {{ $user->created_at?->translatedFormat('j M Y') ?? '-' }}
                            </td>

                            <td class="cell-actions">
                                <div class="usr-actions">
                                    <a href="{{ route('users.show', $user) }}"
                                       class="btn btn-outline-secondary btn-sm"
                                       aria-label="Lihat detail {{ $user->nama_tampil }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        Detail
                                    </a>

                                    <a href="{{ route('users.edit', $user) }}"
                                       class="btn btn-outline-primary btn-sm"
                                       aria-label="Edit {{ $user->nama_tampil }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    @if($isSelf)
                                        <button type="button" class="btn btn-outline-danger btn-sm" disabled
                                                title="Akun yang sedang dipakai tidak dapat dihapus">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    @else
                                        <form action="{{ route('users.destroy', $user) }}" method="POST"
                                              onsubmit="return confirm(@js('Hapus akun ' . $user->nama_tampil . '? Tindakan ini tidak dapat dibatalkan.'))">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-outline-danger btn-sm"
                                                    aria-label="Hapus {{ $user->nama_tampil }}">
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

            <div class="usr-foot">
                <p class="text-muted mb-2" role="status">
                    Menampilkan {{ $users->firstItem() }}&ndash;{{ $users->lastItem() }}
                    dari {{ $users->total() }} user
                </p>

                {{ $users->links() }}
            </div>

        @endif
    </div>

</div>

@endsection