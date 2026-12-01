@extends('layouts.app')

@section('title', 'Kelola User')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Kelola User
@endsection

@push('styles')
<style>

    /* Halaman ini memakai komponen dari layouts.app. Di sini hanya gaya khusus halaman user. */

    .users-card { overflow: hidden; }
    .users-card-bottom { padding: 16px 24px; border-top: 1px solid var(--line); }
    .users-card-bottom:empty { display: none; }
    .users-card-bottom .pagination { margin: 0; }

    /* ---------- Tab peran ---------- */
    .role-tabs { display: flex; gap: 8px; flex-wrap: wrap; padding: 16px 24px 0; }
    .role-tab {
        display: inline-flex; align-items: center; gap: 8px; min-height: 46px; padding: 8px 16px;
        border-radius: 999px; background: var(--soft); color: var(--navy);
        font-weight: 700; font-size: .95rem; text-decoration: none;
        transition: background-color var(--t-fast) ease, color var(--t-fast) ease;
    }
    .role-tab:hover { background: #DCE7F1; color: var(--navy); }
    .role-tab .count { padding: 1px 9px; border-radius: 999px; background: #fff; font-size: .82rem; }
    .role-tab.active { background: var(--navy); color: #fff; }
    .role-tab.active .count { background: rgba(255, 255, 255, .2); color: #fff; }

    /* ---------- Pencarian & filter kelas ---------- */
    .filter-bar { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; padding: 16px 24px 18px; border-bottom: 1px solid var(--line); }
    .filter-field { flex: 1 1 240px; min-width: 0; }
    .filter-field.small { flex: 0 1 220px; }
    .filter-field .form-label { font-size: .9rem; margin-bottom: 6px; }
    .filter-actions { display: flex; gap: 8px; }

    /* ---------- Nama + avatar ---------- */
    .person { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .person-avatar { width: 46px; height: 46px; flex: 0 0 46px; display: grid; place-items: center; border-radius: 50%; background: var(--soft); color: var(--navy); font-size: 17px; font-weight: 800; }
    .person-name  { font-weight: 700; color: var(--navy); line-height: 1.35; overflow-wrap: anywhere; }
    .person-email { font-size: .9rem; color: var(--slate); overflow-wrap: anywhere; }

    /* ---------- Peran ---------- */
    .role { display: inline-flex; align-items: center; padding: 6px 14px; border-radius: 999px; background: var(--tint); color: var(--tone); font-size: 14px; font-weight: 700; white-space: nowrap; }
    .role.admin     { --tone: #17365D; --tint: #E1E9F2; }
    .role.guru      { --tone: #2D5A87; --tint: #E6EFF8; }
    .role.orang_tua { --tone: #526173; --tint: #EEF1F4; }

    /* ---------- Kelas / Anak ---------- */
    .class-cell { display: flex; flex-direction: column; gap: 8px; align-items: flex-start; }
    .chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .chip {
        display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px;
        background: var(--info-soft); color: var(--info); font-size: 14px; font-weight: 700;
        text-decoration: none; white-space: nowrap; transition: background-color var(--t-fast) ease;
    }
    a.chip:hover { background: #D3E3F4; color: var(--navy); }
    .chip-warn { background: var(--warn-soft); color: var(--warn); }
    .kid { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .kid-name { font-weight: 600; color: var(--text); }
    .more { font-size: .88rem; color: var(--slate); }
    .dash { color: #8696A6; }

    /* ---------- WhatsApp ---------- */
    .wa { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; }
    .wa i { color: var(--ok); font-size: 17px; }
    .wa.empty, .wa.empty i { color: #8696A6; }

    .actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .actions form { margin: 0; }

    @media (max-width: 767.98px) {
        .table-stack td.cell-name, .table-stack td.cell-actions { display: block; text-align: left; }
        .table-stack td.cell-name::before, .table-stack td.cell-actions::before { display: none; }
        .table-stack td.cell-name { padding-bottom: 6px !important; }
        .table-stack .class-cell { align-items: flex-end; }
        .table-stack .chips { justify-content: flex-end; }
        .table-stack .actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .table-stack .actions .btn { width: 100%; }
        .role-tabs, .filter-bar, .users-card-bottom { padding-left: 18px; padding-right: 18px; }
        .filter-actions { width: 100%; }
        .filter-actions .btn { flex: 1; }
    }

</style>
@endpush


@section('content')

@php
    // Parameter filter yang sedang aktif (tanpa nomor halaman), dipakai untuk semua tautan
    $params = request()->except('page');

    $tabs = [
        ''          => ['Semua',      'bi-people-fill'],
        'guru'      => ['Guru',       'bi-person-workspace'],
        'orang_tua' => ['Orang Tua',  'bi-house-heart-fill'],
        'admin'     => ['Admin',      'bi-shield-check'],
    ];

    $totalAll  = $counts->sum();
    $hasFilter = $role || $kelas || $q !== '';
@endphp

<div class="page-head">

    <p>Kelola akun admin, guru, dan orang tua. Pilih tab atau kelas untuk mempersempit daftar.</p>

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
                if ($key !== '') { $p['role'] = $key; }
                $isActive = ($role ?? '') === $key;
            @endphp
            <a href="{{ route('users.index', $p) }}" class="role-tab {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif>
                <i class="bi {{ $icon }}" aria-hidden="true"></i>
                {{ $label }}
                <span class="count">{{ $key === '' ? $totalAll : ($counts[$key] ?? 0) }}</span>
            </a>
        @endforeach
    </nav>


    {{-- PENCARIAN + FILTER KELAS --}}
    <form method="GET" action="{{ route('users.index') }}" class="filter-bar" role="search" id="filterForm">

        @if($role)
            <input type="hidden" name="role" value="{{ $role }}">
        @endif

        <div class="filter-field">
            <label for="q" class="form-label">Cari nama atau email</label>
            <input type="search" id="q" name="q" value="{{ $q }}" class="form-control" placeholder="Contoh: Irma">
        </div>

        <div class="filter-field small">
            <label for="kelas" class="form-label">Kelas</label>
            <select id="kelas" name="kelas" class="form-select">
                <option value="">Semua kelas</option>
                @foreach($classrooms as $classroom)
                    <option value="{{ $classroom->id }}" @selected($kelas === $classroom->id)>{{ $classroom->name }}</option>
                @endforeach
            </select>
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
                <h3>Tidak ada user yang cocok</h3>
                <p>Coba ganti kata kunci, pilih kelas lain, atau tekan Reset untuk melihat semua user.</p>
                <a href="{{ route('users.index') }}" class="btn btn-primary">Reset pencarian</a>
            @else
                <h3>Belum ada user</h3>
                <p>Tambahkan akun pertama agar guru atau orang tua bisa masuk ke sistem.</p>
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
                        <th scope="col">Nama</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Kelas / Anak</th>
                        <th scope="col">WhatsApp</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($users as $user)

                        @php
                            $roleLabel = match ($user->role) {
                                'admin' => 'Administrator',
                                'guru'  => 'Guru',
                                default => 'Orang Tua',
                            };
                        @endphp

                        <tr>

                            <td class="cell-name" data-label="Nama">
                                <div class="person">
                                    <div class="person-avatar" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                                    <div>
                                        <div class="person-name">{{ $user->name }}</div>
                                        <div class="person-email">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>

                            <td data-label="Peran">
                                <span class="role {{ $user->role }}">{{ $roleLabel }}</span>
                            </td>

                            <td data-label="Kelas / Anak">
                                <div class="class-cell">

                                    @if($user->role === 'guru')

                                        @php $teaching = $teacherClasses[$user->id] ?? collect(); @endphp

                                        @if($teaching->isEmpty())
                                            <span class="chip chip-warn"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Belum ditugaskan</span>
                                        @else
                                            <div class="chips">
                                                @foreach($teaching as $room)
                                                    <a href="{{ route('users.index', array_merge($params, ['kelas' => $room->id])) }}" class="chip" title="Lihat semua user di {{ $room->name }}">{{ $room->name }}</a>
                                                @endforeach
                                            </div>
                                        @endif

                                    @elseif($user->role === 'orang_tua')

                                        @forelse($user->children->take(3) as $child)
                                            <div class="kid">
                                                <span class="kid-name">{{ $child->name }}</span>
                                                @if($child->classroom)
                                                    <a href="{{ route('users.index', array_merge($params, ['kelas' => $child->classroom->id])) }}" class="chip" title="Lihat semua user di {{ $child->classroom->name }}">{{ $child->classroom->name }}</a>
                                                @else
                                                    <span class="chip chip-warn">Belum ada kelas</span>
                                                @endif
                                            </div>
                                        @empty
                                            <span class="chip chip-warn"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Belum ada anak</span>
                                        @endforelse

                                        @if($user->children->count() > 3)
                                            <span class="more">+{{ $user->children->count() - 3 }} anak lainnya</span>
                                        @endif

                                    @else
                                        <span class="dash">&mdash;</span>
                                    @endif

                                </div>
                            </td>

                            <td data-label="WhatsApp">
                                @if($user->whatsapp)
                                    <span class="wa"><i class="bi bi-whatsapp" aria-hidden="true"></i> {{ $user->whatsapp }}</span>
                                @else
                                    <span class="wa empty"><i class="bi bi-dash-circle" aria-hidden="true"></i> Belum diisi</span>
                                @endif
                            </td>

                            <td class="cell-actions" data-label="Aksi">
                                <div class="actions">

                                    <a href="{{ route('users.edit', $user) }}" class="btn btn-secondary btn-sm" aria-label="Edit {{ $user->name }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    <form action="{{ route('users.destroy', $user) }}" method="POST" data-confirm-delete data-name="{{ $user->name }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Hapus {{ $user->name }}">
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
                Menampilkan {{ $users->firstItem() }}&ndash;{{ $users->lastItem() }} dari {{ $users->total() }} user
            </p>
            {{ $users->links() }}
        </div>

    @endif

</div>


{{-- KONFIRMASI HAPUS (satu modal untuk semua baris) --}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalTitle">Hapus user ini?</h5>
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

        /* Pilih kelas langsung menyaring daftar (tombol Cari tetap ada untuk kata kunci) */
        var kelas = document.getElementById('kelas');
        if (kelas) {
            kelas.addEventListener('change', function () {
                document.getElementById('filterForm').submit();
            });
        }

        /* Konfirmasi hapus lewat modal */
        var modalEl = document.getElementById('deleteModal');
        if (!modalEl) { return; }

        var modal   = bootstrap.Modal.getOrCreateInstance(modalEl);
        var nameEl  = document.getElementById('deleteName');
        var confirm = document.getElementById('deleteConfirm');
        var pending = null;

        document.querySelectorAll('form[data-confirm-delete]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (form.dataset.confirmed === '1') { return; }
                e.preventDefault();
                pending = form;
                nameEl.textContent = form.dataset.name || 'ini';
                modal.show();
            });
        });

        confirm.addEventListener('click', function () {
            if (!pending) { return; }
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