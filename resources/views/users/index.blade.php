@extends('layouts.app')

@section('title', 'Kelola User')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Kelola User
@endsection

@push('styles')
<style>
    .users-card { overflow: hidden; }
    .users-card-bottom {
        padding: 16px 24px;
        border-top: 1px solid var(--line);
    }
    .users-card-bottom:empty { display: none; }
    .users-card-bottom .pagination { margin: 0; flex-wrap: wrap; }

    /* Banner akun guru belum lengkap */
    .guru-alert {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        margin-bottom: 16px;
        padding: 14px 18px;
        border: 1px solid #f3d9a0;
        border-radius: 14px;
        background: #fff7e3;
        color: #7a5600;
    }

    .guru-alert strong { color: #5c4000; }

    .role-tabs {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        padding: 16px 24px 0;
    }

    .role-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 46px;
        padding: 8px 16px;
        border-radius: 999px;
        background: var(--soft);
        color: var(--navy);
        font-weight: 700;
        font-size: .95rem;
        text-decoration: none;
        transition: background-color var(--t-fast) ease, color var(--t-fast) ease;
    }

    .role-tab:hover { background: #DCE7F1; color: var(--navy); }

    .role-tab .count {
        padding: 1px 9px;
        border-radius: 999px;
        background: #fff;
        font-size: .82rem;
    }

    .role-tab.active { background: var(--navy); color: #fff; }
    .role-tab.active .count { background: rgba(255,255,255,.2); color: #fff; }

    .filter-bar {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: flex-end;
        padding: 16px 24px 18px;
        border-bottom: 1px solid var(--line);
    }

    .filter-field { flex: 1 1 240px; min-width: 0; }
    .filter-field .form-label { font-size: .9rem; margin-bottom: 6px; }
    .filter-actions { display: flex; gap: 8px; }

    .account { display: flex; align-items: center; gap: 14px; min-width: 0; }

    .account-avatar {
        width: 46px;
        height: 46px;
        flex: 0 0 46px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: var(--soft);
        color: var(--navy);
        font-size: 17px;
        font-weight: 800;
    }

    .account-email {
        font-weight: 700;
        color: var(--navy);
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .account-sub {
        margin-top: 2px;
        font-size: .85rem;
        color: var(--muted, #718096);
        overflow-wrap: anywhere;
    }

    .role {
        display: inline-flex;
        align-items: center;
        padding: 6px 14px;
        border-radius: 999px;
        background: var(--tint);
        color: var(--tone);
        font-size: 14px;
        font-weight: 700;
        white-space: nowrap;
    }

    .role.admin     { --tone: #17365D; --tint: #E1E9F2; }
    .role.guru      { --tone: #2D5A87; --tint: #E6EFF8; }
    .role.orang_tua { --tone: #526173; --tint: #EEF1F4; }

    .status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
    }

    .status.aktif    { background: #E4F4EA; color: #247344; }
    .status.nonaktif { background: #FCEAEA; color: #B43C3C; }

    /* Status keterhubungan data guru */
    .link-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .link-badge.ok   { background: #E4F4EA; color: #247344; }
    .link-badge.warn { background: #FFF1D6; color: #8A6100; }

    .actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .actions form { margin: 0; }

    @media (max-width: 767.98px) {
        .table-stack td.cell-email,
        .table-stack td.cell-actions {
            display: block;
            text-align: left;
        }

        .table-stack td.cell-email::before,
        .table-stack td.cell-actions::before { display: none; }

        .table-stack td.cell-email { padding-bottom: 6px !important; }

        .table-stack .actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .table-stack .actions .btn { width: 100%; }
        .table-stack .actions .btn-full { grid-column: 1 / -1; }

        .role-tabs,
        .filter-bar,
        .users-card-bottom {
            padding-left: 18px;
            padding-right: 18px;
        }

        .role-tabs { flex-wrap: nowrap; overflow-x: auto; padding-bottom: 4px; }
        .role-tab { flex: 0 0 auto; }

        .filter-actions { width: 100%; }
        .filter-actions .btn { flex: 1; }

        .guru-alert { flex-direction: column; align-items: stretch; }
        .guru-alert .btn { width: 100%; }
    }
</style>
@endpush

@section('content')

@php
    $params = request()->except('page');

    $tabs = [
        ''          => ['Semua', 'bi-people-fill'],
        'guru'      => ['Guru', 'bi-person-workspace'],
        'orang_tua' => ['Orang Tua', 'bi-house-heart-fill'],
        'admin'     => ['Admin', 'bi-shield-check'],
    ];

    $totalAll = $counts->sum();
    $hasFilter = ($role ?? '') !== '' || ($q ?? '') !== '';
@endphp

<div class="page-head">
    <p>
        Kelola akun login admin, guru, dan orang tua.
        Akun guru otomatis dihubungkan ke menu <strong>Data Guru</strong>
        untuk melengkapi identitasnya.
    </p>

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

@if(($guruTanpaData ?? 0) > 0)
    <div class="guru-alert" role="status">
        <div>
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <strong>{{ $guruTanpaData }} akun guru</strong>
            belum dilengkapi identitasnya di Data Guru.
        </div>

        <a href="{{ route('gurus.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus" aria-hidden="true"></i>
            Lengkapi sekarang
        </a>
    </div>
@endif

<div class="card users-card">

    {{-- TAB PERAN --}}
    <nav class="role-tabs" aria-label="Filter berdasarkan peran">
        @foreach($tabs as $key => [$label, $icon])
            @php
                $p = $params;
                unset($p['role']);

                if ($key !== '') {
                    $p['role'] = $key;
                }

                $isActive = ($role ?? '') === $key;
            @endphp

            <a
                href="{{ route('users.index', $p) }}"
                class="role-tab {{ $isActive ? 'active' : '' }}"
                @if($isActive) aria-current="page" @endif
            >
                <i class="bi {{ $icon }}" aria-hidden="true"></i>
                {{ $label }}
                <span class="count">
                    {{ $key === '' ? $totalAll : ($counts[$key] ?? 0) }}
                </span>
            </a>
        @endforeach
    </nav>

    {{-- PENCARIAN --}}
    <form method="GET" action="{{ route('users.index') }}" class="filter-bar" role="search">
        @if($role)
            <input type="hidden" name="role" value="{{ $role }}">
        @endif

        <div class="filter-field">
            <label for="q" class="form-label">Cari email atau nama guru</label>
            <input
                type="search"
                id="q"
                name="q"
                value="{{ $q }}"
                class="form-control"
                placeholder="Contoh: guru@sekolah.com atau Budi"
            >
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-search" aria-hidden="true"></i>
                Cari
            </button>

            @if($hasFilter)
                <a href="{{ route('users.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </form>

    @if($users->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <i class="bi {{ $hasFilter ? 'bi-search' : 'bi-people' }}"></i>
            </div>

            @if($hasFilter)
                <h3>Tidak ada akun yang cocok</h3>
                <p>Coba ganti kata kunci atau tekan Reset untuk melihat semua akun.</p>
                <a href="{{ route('users.index') }}" class="btn btn-primary">Reset pencarian</a>
            @else
                <h3>Belum ada akun</h3>
                <p>Tambahkan akun agar guru atau orang tua bisa masuk ke sistem.</p>
                <a href="{{ route('users.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    Tambah User
                </a>
            @endif
        </div>

    @else

        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">
                <thead>
                    <tr>
                        <th scope="col">Email Akun</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Status Akun</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($users as $user)

                        @php
                            $roleLabel = match ($user->role) {
                                'admin' => 'Administrator',
                                'guru' => 'Guru',
                                'orang_tua' => 'Orang Tua',
                                default => 'Tidak diketahui',
                            };

                            $isGuru = $user->role === 'guru';
                            $guru = $isGuru ? $user->guru : null;
                        @endphp

                        <tr>
                            <td class="cell-email" data-label="Email Akun">
                                <div class="account">
                                    <div class="account-avatar" aria-hidden="true">
                                        {{ mb_strtoupper(mb_substr($guru->nama ?? $user->email, 0, 1)) }}
                                    </div>

                                    <div>
                                        <div class="account-email">{{ $user->email }}</div>

                                        @if($isGuru)
                                            @if($guru)
                                                <div class="account-sub">{{ $guru->nama }}</div>
                                                <span class="link-badge ok">
                                                    <i class="bi bi-link-45deg" aria-hidden="true"></i>
                                                    Data guru lengkap
                                                </span>
                                            @else
                                                <span class="link-badge warn">
                                                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                                    Data guru belum dilengkapi
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td data-label="Peran">
                                <span class="role {{ $user->role }}">{{ $roleLabel }}</span>
                            </td>

                            <td data-label="Status Akun">
                                @if($user->status_akun === 'aktif')
                                    <span class="status aktif">
                                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                        Aktif
                                    </span>
                                @else
                                    <span class="status nonaktif">
                                        <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            <td class="cell-actions" data-label="Aksi">
                                <div class="actions">

                                    @if($isGuru)
                                        @if($guru)
                                            <a href="{{ route('gurus.show', $guru) }}"
                                               class="btn btn-primary btn-sm btn-full"
                                               aria-label="Lihat data guru {{ $guru->nama }}">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                                Lihat Data Guru
                                            </a>
                                        @else
                                            <a href="{{ route('gurus.create', ['user_id' => $user->id]) }}"
                                               class="btn btn-warning btn-sm btn-full"
                                               aria-label="Lengkapi data guru untuk {{ $user->email }}">
                                                <i class="bi bi-person-plus" aria-hidden="true"></i>
                                                Lengkapi Data Guru
                                            </a>
                                        @endif
                                    @endif

                                    <a href="{{ route('users.edit', $user) }}"
                                       class="btn btn-secondary btn-sm"
                                       aria-label="Edit akun {{ $user->email }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    @if($guru)
                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm"
                                                disabled
                                                title="Hapus data guru terlebih dahulu di menu Data Guru">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    @else
                                        <form action="{{ route('users.destroy', $user) }}"
                                              method="POST"
                                              data-confirm-delete
                                              data-name="{{ $user->email }}">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="btn btn-outline-danger btn-sm"
                                                    aria-label="Hapus akun {{ $user->email }}">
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

        <div class="users-card-bottom">
            <p class="text-muted mb-2" role="status">
                Menampilkan {{ $users->firstItem() }}&ndash;{{ $users->lastItem() }}
                dari {{ $users->total() }} akun
            </p>

            {{ $users->links() }}
        </div>

    @endif
</div>

{{-- MODAL KONFIRMASI HAPUS --}}
<div class="modal fade" id="deleteModal" tabindex="-1"
     aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalTitle">Hapus akun ini?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                Akun <strong id="deleteName"></strong> akan dihapus dari sistem.
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="deleteConfirm">
                    <i class="bi bi-trash3" aria-hidden="true"></i>
                    Ya, hapus
                </button>
            </div>

        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
    const modalEl = document.getElementById('deleteModal');
    if (!modalEl) return;

    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const nameEl = document.getElementById('deleteName');
    const confirmBtn = document.getElementById('deleteConfirm');
    let pending = null;

    document.querySelectorAll('form[data-confirm-delete]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed === '1') return;

            e.preventDefault();
            pending = form;
            nameEl.textContent = form.dataset.name || 'ini';
            modal.show();
        });
    });

    confirmBtn.addEventListener('click', function () {
        if (!pending) return;

        pending.dataset.confirmed = '1';
        confirmBtn.disabled = true;
        pending.submit();
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        pending = null;
        confirmBtn.disabled = false;
    });
})();
</script>
@endpush