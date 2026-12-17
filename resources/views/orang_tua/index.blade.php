@extends('layouts.app')

@section('title', 'Data Orang Tua')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Data Orang Tua
@endsection

@push('styles')
<style>
    .p-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }

    .p-stat {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 18px;
        background: #fff;
        border: 1px solid var(--line, #e3e8ef);
        border-radius: 16px;
    }

    .p-stat-icon {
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

    .p-stat-value {
        font-size: 1.55rem;
        font-weight: 800;
        line-height: 1.1;
        color: var(--navy, #17335c);
    }

    .p-stat-label { font-size: .84rem; color: var(--muted, #718096); }

    .p-toolbar {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
        padding: 16px 20px;
        border-bottom: 1px solid var(--line, #e3e8ef);
    }

    .p-search { display: flex; flex: 1 1 320px; gap: 8px; min-width: 0; }
    .p-search .form-control { min-width: 0; }
    .p-total { margin-left: auto; font-size: .88rem; color: var(--muted, #718096); }

    .p-account { display: flex; align-items: center; gap: 12px; min-width: 0; }

    .p-avatar {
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

    .p-name { color: var(--navy, #17335c); font-weight: 700; line-height: 1.35; }
    .p-email { color: var(--muted, #718096); font-size: .85rem; overflow-wrap: anywhere; }

    .p-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .p-badge--ok   { background: #e3f6ec; color: #1b7a4b; }
    .p-badge--off  { background: #eceff3; color: #5b6676; }
    .p-badge--warn { background: #fff3d6; color: #8a6100; }

    .p-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 999px;
        background: var(--soft, #eaf0f8);
        color: var(--navy, #17335c);
        font-size: .82rem;
        font-weight: 700;
    }

    .p-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .p-actions form { margin: 0; }

    .p-list { display: grid; gap: 12px; padding: 14px; }

    .p-item {
        padding: 16px;
        border: 1px solid var(--line, #e3e8ef);
        border-radius: 16px;
        background: #fff;
    }

    .p-item-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }

    .p-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 10px 14px;
        margin: 14px 0 0;
    }

    .p-meta dt {
        font-size: .74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: var(--muted, #718096);
    }

    .p-meta dd {
        margin: 2px 0 0;
        color: var(--navy, #17335c);
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .p-item-actions {
        display: grid;
        grid-template-columns: 1.3fr 1fr 1fr;
        gap: 8px;
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    .p-item-actions form { margin: 0; }
    .p-item-actions .btn,
    .p-item-actions form .btn { width: 100%; }

    .p-bottom { padding: 16px 20px; border-top: 1px solid var(--line, #e3e8ef); }
    .p-bottom .pagination { margin: 0; flex-wrap: wrap; }

    @media (max-width: 767.98px) {
        .p-stats { grid-template-columns: 1fr; gap: 10px; }
        .p-stat { padding: 14px 16px; }
        .p-toolbar { padding: 14px; }
        .p-total { margin-left: 0; width: 100%; }
        .p-bottom { padding: 14px; }
    }

    @media (max-width: 380px) {
        .p-item-actions { grid-template-columns: 1fr 1fr; }
        .p-item-actions .btn-lihat { grid-column: 1 / -1; }
    }
</style>
@endpush

@section('content')

<div class="page-head">
    <p>Kelola identitas orang tua, hubungkan dengan akun login, dan lihat anak yang terhubung.</p>

    <div class="page-actions">
        <a href="{{ route('orang-tua.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Tambah Orang Tua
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
<div class="p-stats">
    <div class="p-stat">
        <div class="p-stat-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
        <div>
            <div class="p-stat-value">{{ $stats['total'] }}</div>
            <div class="p-stat-label">Total orang tua</div>
        </div>
    </div>

    <div class="p-stat">
        <div class="p-stat-icon" aria-hidden="true"><i class="bi bi-person-check"></i></div>
        <div>
            <div class="p-stat-value">{{ $stats['aktif'] }}</div>
            <div class="p-stat-label">Akun aktif</div>
        </div>
    </div>

    <div class="p-stat">
        <div class="p-stat-icon" aria-hidden="true"><i class="bi bi-person-dash"></i></div>
        <div>
            <div class="p-stat-value">{{ $stats['tanpa_anak'] }}</div>
            <div class="p-stat-label">Belum terhubung ke siswa</div>
        </div>
    </div>
</div>

<div class="card overflow-hidden">

    {{-- PENCARIAN --}}
    <div class="p-toolbar">
        <form method="GET" action="{{ route('orang-tua.index') }}" class="p-search" role="search">
            <input
                type="search"
                name="q"
                value="{{ $q }}"
                class="form-control"
                placeholder="Cari nama, kontak, atau email"
                aria-label="Cari orang tua"
            >

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-search" aria-hidden="true"></i>
                <span class="d-none d-sm-inline">Cari</span>
            </button>

            @if($q !== '')
                <a href="{{ route('orang-tua.index') }}" class="btn btn-secondary" aria-label="Reset pencarian">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </a>
            @endif
        </form>

        <div class="p-total" role="status">
            {{ $orangTuas->total() }} orang tua{{ $q !== '' ? ' ditemukan' : '' }}
        </div>
    </div>

    @if($orangTuas->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-house-heart"></i></div>

            @if($q !== '')
                <h3>Orang tua tidak ditemukan</h3>
                <p>Tidak ada hasil untuk &ldquo;{{ $q }}&rdquo;. Coba kata kunci lain.</p>
                <a href="{{ route('orang-tua.index') }}" class="btn btn-secondary">Reset pencarian</a>
            @else
                <h3>Belum ada data orang tua</h3>
                <p>Tambahkan akun orang tua di Data User, lalu lengkapi identitasnya di sini.</p>
                <a href="{{ route('orang-tua.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    Tambah Orang Tua
                </a>
            @endif
        </div>

    @else

        {{-- ===== WEB: TABEL ===== --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Orang Tua</th>
                        <th scope="col">Nomor Kontak</th>
                        <th scope="col">Status Akun</th>
                        <th scope="col" class="text-center">Jumlah Anak</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($orangTuas as $orangTua)
                        @php $status = $orangTua->user?->status_akun; @endphp

                        <tr>
                            <td>
                                <div class="p-account">
                                    <div class="p-avatar" aria-hidden="true">
                                        {{ mb_strtoupper(mb_substr($orangTua->nama, 0, 1)) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('orang-tua.show', $orangTua) }}"
                                           class="p-name text-decoration-none">
                                            {{ $orangTua->nama }}
                                        </a>
                                        <div class="p-email">
                                            {{ $orangTua->user?->email ?? 'Belum terhubung akun' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>{{ $orangTua->nomor_kontak ?: '-' }}</td>

                            <td>
                                @if(! $orangTua->user)
                                    <span class="p-badge p-badge--warn">Belum terhubung</span>
                                @elseif($status === 'aktif')
                                    <span class="p-badge p-badge--ok">Aktif</span>
                                @else
                                    <span class="p-badge p-badge--off">Nonaktif</span>
                                @endif
                            </td>

                            <td class="text-center">
                                <span class="p-chip">{{ $orangTua->children_count }}</span>
                            </td>

                            <td>
                                <div class="p-actions">
                                    <a href="{{ route('orang-tua.show', $orangTua) }}"
                                       class="btn btn-primary btn-sm"
                                       aria-label="Lihat detail {{ $orangTua->nama }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        Lihat
                                    </a>

                                    <a href="{{ route('orang-tua.edit', $orangTua) }}"
                                       class="btn btn-secondary btn-sm"
                                       aria-label="Edit data {{ $orangTua->nama }}">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    @if($orangTua->children_count > 0)
                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm"
                                                disabled
                                                title="Tidak dapat dihapus: masih terhubung dengan siswa">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                            Hapus
                                        </button>
                                    @else
                                        <form action="{{ route('orang-tua.destroy', $orangTua) }}"
                                              method="POST"
                                              data-confirm-delete
                                              data-name="{{ $orangTua->nama }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-outline-danger btn-sm"
                                                    aria-label="Hapus data {{ $orangTua->nama }}">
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

        {{-- ===== HP: KARTU ===== --}}
        <div class="p-list d-md-none">
            @foreach($orangTuas as $orangTua)
                @php $status = $orangTua->user?->status_akun; @endphp

                <article class="p-item">
                    <div class="p-item-top">
                        <div class="p-account">
                            <div class="p-avatar" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr($orangTua->nama, 0, 1)) }}
                            </div>
                            <div>
                                <div class="p-name">{{ $orangTua->nama }}</div>
                                <div class="p-email">{{ $orangTua->user?->email ?? 'Belum terhubung akun' }}</div>
                            </div>
                        </div>

                        @if(! $orangTua->user)
                            <span class="p-badge p-badge--warn">Belum terhubung</span>
                        @elseif($status === 'aktif')
                            <span class="p-badge p-badge--ok">Aktif</span>
                        @else
                            <span class="p-badge p-badge--off">Nonaktif</span>
                        @endif
                    </div>

                    <dl class="p-meta">
                        <div>
                            <dt>Kontak</dt>
                            <dd>{{ $orangTua->nomor_kontak ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt>Jumlah Anak</dt>
                            <dd>{{ $orangTua->children_count }} anak</dd>
                        </div>
                    </dl>

                    <div class="p-item-actions">
                        <a href="{{ route('orang-tua.show', $orangTua) }}"
                           class="btn btn-primary btn-sm btn-lihat">
                            <i class="bi bi-eye" aria-hidden="true"></i> Lihat
                        </a>

                        <a href="{{ route('orang-tua.edit', $orangTua) }}" class="btn btn-secondary btn-sm">
                            <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit
                        </a>

                        @if($orangTua->children_count > 0)
                            <button type="button" class="btn btn-outline-danger btn-sm" disabled
                                    title="Masih terhubung dengan siswa">
                                <i class="bi bi-trash3" aria-hidden="true"></i> Hapus
                            </button>
                        @else
                            <form action="{{ route('orang-tua.destroy', $orangTua) }}"
                                  method="POST"
                                  data-confirm-delete
                                  data-name="{{ $orangTua->nama }}">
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

        <div class="p-bottom">
            <p class="text-muted mb-2" role="status">
                Menampilkan {{ $orangTuas->firstItem() }}&ndash;{{ $orangTuas->lastItem() }}
                dari {{ $orangTuas->total() }} orang tua
            </p>

            {{ $orangTuas->links() }}
        </div>

    @endif
</div>

{{-- MODAL KONFIRMASI HAPUS --}}
<div class="modal fade" id="deleteModal" tabindex="-1"
     aria-labelledby="deleteModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalTitle">Hapus data orang tua ini?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                Data orang tua <strong id="deleteName"></strong> akan dihapus.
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