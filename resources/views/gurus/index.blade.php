@extends('layouts.app')

@section('title', 'Data Guru')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Data Guru
@endsection

@push('styles')
<style>
    /* ===== Statistik ===== */
    .g-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    .g-stat {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 18px;
        background: #fff;
        border: 1px solid var(--line, #e3e8ef);
        border-radius: 16px;
    }

    .g-stat-icon {
        width: 46px;
        height: 46px;
        flex: 0 0 46px;
        display: grid;
        place-items: center;
        border-radius: 14px;
        background: var(--soft, #eaf0f8);
        color: var(--navy, #17335c);
        font-size: 1.3rem;
    }

    .g-stat-value {
        font-size: 1.55rem;
        font-weight: 800;
        line-height: 1.1;
        color: var(--navy, #17335c);
    }

    .g-stat-label {
        font-size: .84rem;
        color: var(--muted, #718096);
    }

    /* ===== Toolbar pencarian ===== */
    .g-toolbar {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
        padding: 16px 20px;
        border-bottom: 1px solid var(--line, #e3e8ef);
    }

    .g-search {
        display: flex;
        flex: 1 1 320px;
        gap: 8px;
        min-width: 0;
    }

    .g-search .form-control {
        min-width: 0;
    }

    .g-total {
        margin-left: auto;
        font-size: .88rem;
        color: var(--muted, #718096);
    }

    /* ===== Identitas guru ===== */
    .g-account {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .g-avatar {
        width: 46px;
        height: 46px;
        flex: 0 0 46px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: var(--soft, #eaf0f8);
        color: var(--navy, #17335c);
        font-size: 1.05rem;
        font-weight: 800;
    }

    .g-name {
        color: var(--navy, #17335c);
        font-weight: 700;
        line-height: 1.35;
    }

    .g-email {
        color: var(--muted, #718096);
        font-size: .85rem;
        overflow-wrap: anywhere;
    }

    .g-strong {
        font-weight: 600;
        color: var(--navy, #17335c);
    }

    /* ===== Badge & chip ===== */
    .g-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .g-badge--ok   { background: #e3f6ec; color: #1b7a4b; }
    .g-badge--off  { background: #eceff3; color: #5b6676; }
    .g-badge--warn { background: #fff3d6; color: #8a6100; }

    .g-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .g-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 999px;
        background: var(--soft, #eaf0f8);
        color: var(--navy, #17335c);
        font-size: .82rem;
        font-weight: 600;
    }

    /* ===== Aksi ===== */
    .g-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .g-actions form { margin: 0; }

    /* ===== Kartu mobile ===== */
    .g-list {
        display: grid;
        gap: 12px;
        padding: 14px;
    }

    .g-item {
        padding: 16px;
        border: 1px solid var(--line, #e3e8ef);
        border-radius: 16px;
        background: #fff;
    }

    .g-item-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }

    .g-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px 14px;
        margin: 14px 0;
    }

    .g-meta dt {
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: var(--muted, #718096);
    }

    .g-meta dd {
        margin: 2px 0 0;
        color: var(--navy, #17335c);
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .g-item-actions {
        display: grid;
        grid-template-columns: 1.3fr 1fr 1fr;
        gap: 8px;
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    .g-item-actions form { margin: 0; }
    .g-item-actions .btn,
    .g-item-actions form .btn { width: 100%; }

    .g-bottom {
        padding: 16px 20px;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    .g-bottom .pagination { margin: 0; flex-wrap: wrap; }

    @media (max-width: 767.98px) {
        .g-stats { grid-template-columns: 1fr; gap: 10px; }
        .g-stat { padding: 14px 16px; }
        .g-toolbar { padding: 14px; }
        .g-total { margin-left: 0; width: 100%; }
        .g-bottom { padding: 14px; }
    }

    @media (max-width: 380px) {
        .g-item-actions { grid-template-columns: 1fr 1fr; }
        .g-item-actions .btn-lihat { grid-column: 1 / -1; }
    }
</style>
@endpush

@section('content')

<div class="page-head">
    <p>Kelola identitas guru, hubungkan dengan akun login, dan pantau penugasannya.</p>

    <div class="page-actions">
        <a href="{{ route('gurus.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Tambah Guru
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif

{{-- STATISTIK --}}
<div class="g-stats">
    <div class="g-stat">
        <div class="g-stat-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
        <div>
            <div class="g-stat-value">{{ $stats['total'] }}</div>
            <div class="g-stat-label">Total guru</div>
        </div>
    </div>

    <div class="g-stat">
        <div class="g-stat-icon" aria-hidden="true"><i class="bi bi-person-check"></i></div>
        <div>
            <div class="g-stat-value">{{ $stats['aktif'] }}</div>
            <div class="g-stat-label">Akun aktif</div>
        </div>
    </div>

    <div class="g-stat">
        <div class="g-stat-icon" aria-hidden="true"><i class="bi bi-journal-x"></i></div>
        <div>
            <div class="g-stat-value">{{ $stats['tanpa_penugasan'] }}</div>
            <div class="g-stat-label">Belum ada penugasan</div>
        </div>
    </div>
</div>

<div class="card overflow-hidden">

    {{-- PENCARIAN --}}
    <div class="g-toolbar">
        <form method="GET" action="{{ route('gurus.index') }}" class="g-search" role="search">
            <input
                type="search"
                name="q"
                value="{{ $q }}"
                class="form-control"
                placeholder="Cari nama, NIP, kontak, atau email"
                aria-label="Cari guru"
            >

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-search" aria-hidden="true"></i>
                <span class="d-none d-sm-inline">Cari</span>
            </button>

            @if($q !== '')
                <a href="{{ route('gurus.index') }}" class="btn btn-secondary" aria-label="Reset pencarian">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </a>
            @endif
        </form>

        <div class="g-total" role="status">
            {{ $gurus->total() }} guru{{ $q !== '' ? ' ditemukan' : '' }}
        </div>
    </div>

    @if($gurus->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <i class="bi bi-person-workspace"></i>
            </div>

            @if($q !== '')
                <h3>Guru tidak ditemukan</h3>
                <p>Tidak ada hasil untuk &ldquo;{{ $q }}&rdquo;. Coba kata kunci lain.</p>
                <a href="{{ route('gurus.index') }}" class="btn btn-secondary">Reset pencarian</a>
            @else
                <h3>Belum ada data guru</h3>
                <p>Tambahkan akun guru di Data User, lalu lengkapi identitasnya di sini.</p>
                <a href="{{ route('gurus.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    Tambah Guru
                </a>
            @endif
        </div>

    @else

        {{-- ===== TAMPILAN WEB: TABEL ===== --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Guru</th>
                        <th scope="col">NIP</th>
                        <th scope="col">Kontak</th>
                        <th scope="col">Status Akun</th>
                        <th scope="col" class="text-center">Penugasan</th>
                        <th scope="col" class="text-center">Monitoring</th>
                        <th scope="col" class="text-center">Video</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($gurus as $guru)
                        @php
                            $dipakai = ($guru->assignments_count + $guru->developments_count + $guru->videos_count) > 0;
                            $status = $guru->user?->status_akun;
                        @endphp

                        <tr>
                            <td>
                                <div class="g-account">
                                    <div class="g-avatar" aria-hidden="true">
                                        {{ mb_strtoupper(mb_substr($guru->nama, 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('gurus.show', $guru) }}" class="g-name text-decoration-none">
                                            {{ $guru->nama }}
                                        </a>
                                        <div class="g-email">
                                            {{ $guru->user?->email ?? 'Belum terhubung akun' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td><span class="g-strong">{{ $guru->nip ?: '-' }}</span></td>
                            <td>{{ $guru->nomor_kontak ?: '-' }}</td>

                            <td>
                                @if(! $guru->user)
                                    <span class="g-badge g-badge--warn">Belum terhubung</span>
                                @elseif($status === 'aktif')
                                    <span class="g-badge g-badge--ok">Aktif</span>
                                @else
                                    <span class="g-badge g-badge--off">Nonaktif</span>
                                @endif
                            </td>

                            <td class="text-center"><span class="g-chip">{{ $guru->assignments_count }}</span></td>
                            <td class="text-center"><span class="g-chip">{{ $guru->developments_count }}</span></td>
                            <td class="text-center"><span class="g-chip">{{ $guru->videos_count }}</span></td>

                            <td>
                                <div class="g-actions">
                                    <a href="{{ route('gurus.show', $guru) }}"
                                       class="btn btn-primary btn-sm"
                                       aria-label="Lihat detail {{ $guru->nama }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        Lihat
                                    </a>

                                    <a href="{{ route('gurus.edit', $guru) }}"
                                       class="btn btn-secondary btn-sm"
                                       aria-label="Edit data {{ $guru->nama }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    @if($dipakai)
                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm"
                                                disabled
                                                title="Tidak dapat dihapus: masih memiliki penugasan, monitoring, atau video">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    @else
                                        <form action="{{ route('gurus.destroy', $guru) }}"
                                              method="POST"
                                              data-confirm-delete
                                              data-name="{{ $guru->nama }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-outline-danger btn-sm"
                                                    aria-label="Hapus data {{ $guru->nama }}">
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

        {{-- ===== TAMPILAN HP: KARTU ===== --}}
        <div class="g-list d-md-none">
            @foreach($gurus as $guru)
                @php
                    $dipakai = ($guru->assignments_count + $guru->developments_count + $guru->videos_count) > 0;
                    $status = $guru->user?->status_akun;
                @endphp

                <article class="g-item">
                    <div class="g-item-top">
                        <div class="g-account">
                            <div class="g-avatar" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr($guru->nama, 0, 1)) }}
                            </div>
                            <div>
                                <div class="g-name">{{ $guru->nama }}</div>
                                <div class="g-email">{{ $guru->user?->email ?? 'Belum terhubung akun' }}</div>
                            </div>
                        </div>

                        @if(! $guru->user)
                            <span class="g-badge g-badge--warn">Belum terhubung</span>
                        @elseif($status === 'aktif')
                            <span class="g-badge g-badge--ok">Aktif</span>
                        @else
                            <span class="g-badge g-badge--off">Nonaktif</span>
                        @endif
                    </div>

                    <dl class="g-meta">
                        <div>
                            <dt>NIP</dt>
                            <dd>{{ $guru->nip ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt>Kontak</dt>
                            <dd>{{ $guru->nomor_kontak ?: '-' }}</dd>
                        </div>
                    </dl>

                    <div class="g-chips">
                        <span class="g-chip"><i class="bi bi-diagram-3" aria-hidden="true"></i> {{ $guru->assignments_count }} penugasan</span>
                        <span class="g-chip"><i class="bi bi-clipboard-data" aria-hidden="true"></i> {{ $guru->developments_count }} monitoring</span>
                        <span class="g-chip"><i class="bi bi-play-btn" aria-hidden="true"></i> {{ $guru->videos_count }} video</span>
                    </div>

                    <div class="g-item-actions">
                        <a href="{{ route('gurus.show', $guru) }}" class="btn btn-primary btn-sm btn-lihat">
                            <i class="bi bi-eye" aria-hidden="true"></i> Lihat
                        </a>

                        <a href="{{ route('gurus.edit', $guru) }}" class="btn btn-secondary btn-sm">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit
                        </a>

                        @if($dipakai)
                            <button type="button" class="btn btn-outline-danger btn-sm" disabled
                                    title="Masih memiliki penugasan, monitoring, atau video">
                                <i class="bi bi-trash3" aria-hidden="true"></i> Hapus
                            </button>
                        @else
                            <form action="{{ route('gurus.destroy', $guru) }}"
                                  method="POST"
                                  data-confirm-delete
                                  data-name="{{ $guru->nama }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash3" aria-hidden="true"></i> Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="g-bottom">
            <p class="text-muted mb-2" role="status">
                Menampilkan {{ $gurus->firstItem() }}&ndash;{{ $gurus->lastItem() }}
                dari {{ $gurus->total() }} guru
            </p>

            {{ $gurus->links() }}
        </div>

    @endif
</div>

{{-- MODAL KONFIRMASI HAPUS --}}
<div class="modal fade" id="deleteModal" tabindex="-1"
     aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalTitle">Hapus data guru ini?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                Data guru <strong id="deleteName"></strong> akan dihapus.
                Akun login tetap tersimpan dan bisa dihubungkan kembali.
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