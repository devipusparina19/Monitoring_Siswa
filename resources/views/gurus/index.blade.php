@extends('layouts.app')

@section('title', 'Data Guru')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Data Guru
@endsection

@push('styles')
<style>
    .gurus-card {
        overflow: hidden;
    }

    .gurus-card-bottom {
        padding: 16px 24px;
        border-top: 1px solid var(--line);
    }

    .gurus-card-bottom:empty {
        display: none;
    }

    .gurus-card-bottom .pagination {
        margin: 0;
    }

    .guru-account {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .guru-avatar {
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: var(--soft);
        color: var(--navy);
        font-size: 16px;
        font-weight: 800;
    }

    .guru-name {
        color: var(--navy);
        font-weight: 700;
        line-height: 1.4;
    }

    .guru-email {
        color: var(--muted, #718096);
        font-size: .86rem;
        overflow-wrap: anywhere;
    }

    .guru-nip {
        font-weight: 600;
        color: var(--navy);
    }

    .guru-contact {
        color: var(--text, #526173);
    }

    .guru-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        padding: 5px 10px;
        border-radius: 999px;
        background: var(--soft);
        color: var(--navy);
        font-weight: 700;
    }

    .guru-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }

    .guru-actions form {
        margin: 0;
    }

    @media (max-width: 767.98px) {
        .table-stack td.cell-guru,
        .table-stack td.cell-actions {
            display: block;
            text-align: left;
        }

        .table-stack td.cell-guru::before,
        .table-stack td.cell-actions::before {
            display: none;
        }

        .table-stack td.cell-guru {
            padding-bottom: 6px !important;
        }

        .table-stack .guru-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .table-stack .guru-actions .btn {
            width: 100%;
        }

        .gurus-card-bottom {
            padding-left: 18px;
            padding-right: 18px;
        }
    }
</style>
@endpush

@section('content')

<div class="page-head">
    <p>
        Kelola data identitas guru dan hubungkan dengan akun login masing-masing.
    </p>

    <div class="page-actions">
        <a href="{{ route('gurus.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Tambah Guru
        </a>
    </div>
</div>

<div class="card gurus-card">

    @if(session('success'))
        <div class="alert alert-success m-3" role="alert">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger m-3" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @if($gurus->isEmpty())

        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <i class="bi bi-person-workspace"></i>
            </div>

            <h3>Belum ada data guru</h3>
            <p>
                Tambahkan data identitas guru dan hubungkan dengan akun login yang sudah tersedia.
            </p>

            <a href="{{ route('gurus.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                Tambah Guru
            </a>
        </div>

    @else

        <div class="table-responsive">
            <table class="table table-hover table-stack align-middle">
                <thead>
                    <tr>
                        <th scope="col">Nama Guru</th>
                        <th scope="col">NIP</th>
                        <th scope="col">Nomor Kontak</th>
                        <th scope="col">Penugasan</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($gurus as $guru)
                        <tr>
                            <td class="cell-guru" data-label="Nama Guru">
                                <div class="guru-account">
                                    <div class="guru-avatar" aria-hidden="true">
                                        {{ strtoupper(mb_substr($guru->nama, 0, 1)) }}
                                    </div>

                                    <div>
                                        <div class="guru-name">
                                            {{ $guru->nama }}
                                        </div>

                                        <div class="guru-email">
                                            {{ $guru->user?->email ?? 'Belum terhubung akun' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td data-label="NIP">
                                <span class="guru-nip">
                                    {{ $guru->nip ?: '-' }}
                                </span>
                            </td>

                            <td data-label="Nomor Kontak">
                                <span class="guru-contact">
                                    {{ $guru->nomor_kontak ?: '-' }}
                                </span>
                            </td>

                            <td data-label="Penugasan">
                                <span class="guru-count">
                                    {{ $guru->assignments_count ?? 0 }}
                                </span>
                            </td>

                            <td class="cell-actions" data-label="Aksi">
                                <div class="guru-actions">

                                    <a
                                        href="{{ route('gurus.edit', $guru) }}"
                                        class="btn btn-secondary btn-sm"
                                        aria-label="Edit data {{ $guru->nama }}"
                                    >
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        Edit
                                    </a>

                                    <form
                                        action="{{ route('gurus.destroy', $guru) }}"
                                        method="POST"
                                        data-confirm-delete
                                        data-name="{{ $guru->nama }}"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-outline-danger btn-sm"
                                            aria-label="Hapus data {{ $guru->nama }}"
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

        <div class="gurus-card-bottom">
            <p class="text-muted mb-2" role="status">
                Menampilkan {{ $gurus->firstItem() }}&ndash;{{ $gurus->lastItem() }}
                dari {{ $gurus->total() }} guru
            </p>

            {{ $gurus->links() }}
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
                    Hapus data guru ini?
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal"
                    aria-label="Tutup"
                ></button>
            </div>

            <div class="modal-body">
                Data guru <strong id="deleteName"></strong> akan dihapus.
                Akun login tetap tersimpan.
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