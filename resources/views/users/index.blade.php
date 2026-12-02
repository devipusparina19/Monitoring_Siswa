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
    .users-card-bottom .pagination { margin: 0; }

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

    .role-tab:hover {
        background: #DCE7F1;
        color: var(--navy);
    }

    .role-tab .count {
        padding: 1px 9px;
        border-radius: 999px;
        background: #fff;
        font-size: .82rem;
    }

    .role-tab.active {
        background: var(--navy);
        color: #fff;
    }

    .role-tab.active .count {
        background: rgba(255,255,255,.2);
        color: #fff;
    }

    .filter-bar {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: flex-end;
        padding: 16px 24px 18px;
        border-bottom: 1px solid var(--line);
    }

    .filter-field {
        flex: 1 1 240px;
        min-width: 0;
    }

    .filter-field .form-label {
        font-size: .9rem;
        margin-bottom: 6px;
    }

    .filter-actions {
        display: flex;
        gap: 8px;
    }

    .account {
        display: flex;
        align-items: center;
        gap: 14px;
        min-width: 0;
    }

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

    .role.admin {
        --tone: #17365D;
        --tint: #E1E9F2;
    }

    .role.guru {
        --tone: #2D5A87;
        --tint: #E6EFF8;
    }

    .role.orang_tua {
        --tone: #526173;
        --tint: #EEF1F4;
    }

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

    .status.aktif {
        background: #E4F4EA;
        color: #247344;
    }

    .status.nonaktif {
        background: #FCEAEA;
        color: #B43C3C;
    }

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
        .table-stack td.cell-actions::before {
            display: none;
        }

        .table-stack td.cell-email {
            padding-bottom: 6px !important;
        }

        .table-stack .actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .table-stack .actions .btn {
            width: 100%;
        }

        .role-tabs,
        .filter-bar,
        .users-card-bottom {
            padding-left: 18px;
            padding-right: 18px;
        }

        .filter-actions { width: 100%; }
        .filter-actions .btn { flex: 1; }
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
        Data identitas masing-masing dikelola melalui menu tersendiri.
    </p>

    <div class="page-actions">
        <a href="{{ route('users.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Tambah User
        </a>
    </div>
</div>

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
    <form
        method="GET"
        action="{{ route('users.index') }}"
        class="filter-bar"
        role="search"
    >
        @if($role)
            <input type="hidden" name="role" value="{{ $role }}">
        @endif

        <div class="filter-field">
            <label for="q" class="form-label">Cari email akun</label>
            <input
                type="search"
                id="q"
                name="q"
                value="{{ $q }}"
                class="form-control"
                placeholder="Contoh: guru@sekolah.com"
            >
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-search" aria-hidden="true"></i>
                Cari
            </button>

            @if($hasFilter)
                <a href="{{ route('users.index') }}" class="btn btn-secondary">
                    Reset
                </a>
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

                <a href="{{ route('users.index') }}" class="btn btn-primary">
                    Reset pencarian
                </a>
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
                        @endphp

                        <tr>
                            <td class="cell-email" data-label="Email Akun">
                                <div class="account">
                                    <div class="account-avatar" aria-hidden="true">
                                        {{ strtoupper(mb_substr($user->email, 0, 1)) }}
                                    </div>

                                    <div class="account-email">
                                        {{ $user->email }}
                                    </div>
                                </div>
                            </td>

                            <td data-label="Peran">
                                <span class="role {{ $user->role }}">
                                    {{ $roleLabel }}
                                </span>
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

                                    <a
                                        href="{{ route('users.edit', $user) }}"
                                        class="btn btn-secondary btn-sm"
                                        aria-label="Edit akun {{ $user->email }}"
                                    >
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route('users.destroy', $user) }}"
                                        method="POST"
                                        data-confirm-delete
                                        data-name="{{ $user->email }}"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-outline-danger btn-sm"
                                            aria-label="Hapus akun {{ $user->email }}"
                                        >
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    </form>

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
<div
    class="modal fade"
    id="deleteModal"
    tabindex="-1"
    aria-labelledby="deleteModalTitle"
    aria-hidden="true"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalTitle">
                    Hapus akun ini?
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Tutup"
                ></button>
            </div>

            <div class="modal-body">
                Akun <strong id="deleteName"></strong> akan dihapus dari sistem.
            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Batal
                </button>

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

    if (!modalEl) {
        return;
    }

    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const nameEl = document.getElementById('deleteName');
    const confirm = document.getElementById('deleteConfirm');

    let pending = null;

    document.querySelectorAll('form[data-confirm-delete]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed === '1') {
                return;
            }

            e.preventDefault();

            pending = form;
            nameEl.textContent = form.dataset.name || 'ini';

            modal.show();
        });
    });

    confirm.addEventListener('click', function () {
        if (!pending) {
            return;
        }

        pending.dataset.confirmed = '1';
        confirm.classList.add('is-loading');
        pending.submit();
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        pending = null;
        confirm.classList.remove('is-loading');
    });
})();
</script>
@endpush