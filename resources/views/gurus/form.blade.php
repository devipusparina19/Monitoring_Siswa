@extends('layouts.app')

@section('title', $guru->exists ? 'Edit Data Guru' : 'Tambah Data Guru')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('gurus.index') }}">Data Guru</a> /
    {{ $guru->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
<style>
    .gf-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 320px;
        gap: 18px;
        align-items: start;
        max-width: 1040px;
        margin: 0 auto;
    }

    .gf-card { padding: 28px; }

    .gf-step {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 0 0 16px;
    }

    .gf-step-no {
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: var(--navy, #17335c);
        color: #fff;
        font-size: .9rem;
        font-weight: 800;
    }

    .gf-step h2 {
        margin: 0;
        font-size: 1.02rem;
        font-weight: 800;
        color: var(--navy, #17335c);
    }

    .gf-step small {
        display: block;
        font-weight: 500;
        font-size: .82rem;
        color: var(--muted, #718096);
    }

    .gf-card .form-label {
        font-weight: 700;
        color: var(--navy, #17335c);
    }

    .gf-card .form-control,
    .gf-card .form-select {
        min-height: 46px;
        border-radius: 12px;
    }

    .gf-divider {
        margin: 26px 0;
        border: 0;
        border-top: 1px dashed var(--line, #d5dde8);
    }

    .gf-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    .gf-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        margin-top: 26px;
        padding-top: 20px;
        border-top: 1px solid var(--line, #e3e8ef);
    }

    /* ===== Pratinjau ===== */
    .gf-side { position: sticky; top: 16px; display: grid; gap: 14px; }

    .gf-preview {
        padding: 0;
        overflow: hidden;
    }

    .gf-preview-head {
        padding: 22px 20px 54px;
        background: linear-gradient(135deg, #17335c, #2f5fa8);
        color: #fff;
        font-size: .78rem;
        font-weight: 700;
        letter-spacing: .05em;
        text-transform: uppercase;
    }

    .gf-preview-body {
        padding: 0 20px 20px;
        text-align: center;
    }

    .gf-preview-avatar {
        width: 76px;
        height: 76px;
        margin: -38px auto 10px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: #fff;
        border: 4px solid #fff;
        box-shadow: 0 6px 16px rgba(23, 51, 92, .18);
        color: var(--navy, #17335c);
        font-size: 1.8rem;
        font-weight: 800;
    }

    .gf-preview-name {
        font-size: 1.1rem;
        font-weight: 800;
        color: var(--navy, #17335c);
        overflow-wrap: anywhere;
    }

    .gf-preview-email {
        font-size: .85rem;
        color: var(--muted, #718096);
        margin-bottom: 14px;
        overflow-wrap: anywhere;
    }

    .gf-preview-list {
        display: grid;
        gap: 8px;
        margin: 0;
        padding: 0;
        list-style: none;
        text-align: left;
    }

    .gf-preview-list li {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 9px 12px;
        border-radius: 10px;
        background: var(--soft, #eaf0f8);
        font-size: .85rem;
    }

    .gf-preview-list span:first-child { color: var(--muted, #718096); }
    .gf-preview-list span:last-child  { font-weight: 700; color: var(--navy, #17335c); overflow-wrap: anywhere; text-align: right; }

    .gf-tip {
        padding: 16px 18px;
        font-size: .86rem;
        color: var(--muted, #5b6676);
    }

    .gf-tip strong { color: var(--navy, #17335c); }

    @media (max-width: 991.98px) {
        .gf-layout { grid-template-columns: 1fr; }
        .gf-side { position: static; order: -1; }
        .gf-tip { display: none; }
    }

    @media (max-width: 767.98px) {
        .gf-card { padding: 18px; }
        .gf-grid { grid-template-columns: 1fr; gap: 0; }
    }

    @media (max-width: 575.98px) {
        .gf-actions { flex-direction: column-reverse; }
        .gf-actions .btn { width: 100%; }
    }
</style>
@endpush

@section('content')

<div class="page-head">
    <p>
        {{ $guru->exists
            ? 'Perbarui informasi identitas guru.'
            : 'Tambahkan identitas guru dan hubungkan dengan akun login.' }}
    </p>
</div>

@if($users->isEmpty() && ! $guru->exists)
    <div class="alert alert-warning mx-auto" role="alert" style="max-width:1040px">
        <strong>Belum ada akun guru yang tersedia.</strong>
        Tambahkan akun di
        <a href="{{ route('users.create') }}">Data User</a>
        dengan peran <strong>Guru</strong>, atau semua akun guru sudah terhubung.
    </div>
@endif

<div class="gf-layout">

    {{-- ===== FORM ===== --}}
    <div class="card gf-card">

        <form
            id="guruForm"
            action="{{ $guru->exists ? route('gurus.update', $guru) : route('gurus.store') }}"
            method="POST"
            novalidate
        >
            @csrf

            @if($guru->exists)
                @method('PUT')
            @endif

            {{-- LANGKAH 1: AKUN LOGIN --}}
            <div class="gf-step">
                <div class="gf-step-no">1</div>
                <h2>
                    Akun Login
                    <small>Pilih akun yang dipakai guru untuk masuk ke sistem.</small>
                </h2>
            </div>

            <div class="mb-3">
                <label for="user_id" class="form-label">
                    Akun Login <span class="text-danger">*</span>
                </label>

                <select
                    name="user_id"
                    id="user_id"
                    class="form-select @error('user_id') is-invalid @enderror"
                    required
                >
                    <option value="" data-email="">Pilih akun login guru</option>

                    @foreach($users as $user)
                        <option
                            value="{{ $user->id }}"
                            data-email="{{ $user->email }}"
                            @selected((string) old('user_id', $guru->user_id) === (string) $user->id)
                        >
                            {{ $user->email }}
                        </option>
                    @endforeach
                </select>

                @error('user_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <div class="form-text">
                    Hanya akun berperan Guru yang belum terhubung yang ditampilkan.
                </div>
            </div>

            <hr class="gf-divider">

            {{-- LANGKAH 2: IDENTITAS --}}
            <div class="gf-step">
                <div class="gf-step-no">2</div>
                <h2>
                    Identitas Guru
                    <small>Data diri yang tampil pada laporan dan halaman monitoring.</small>
                </h2>
            </div>

            <div class="mb-3">
                <label for="nama" class="form-label">
                    Nama Guru <span class="text-danger">*</span>
                </label>

                <input
                    type="text"
                    name="nama"
                    id="nama"
                    value="{{ old('nama', $guru->nama) }}"
                    class="form-control @error('nama') is-invalid @enderror"
                    placeholder="Masukkan nama lengkap guru"
                    maxlength="255"
                    autocomplete="off"
                    required
                >

                @error('nama')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="gf-grid">
                <div class="mb-3">
                    <label for="nip" class="form-label">NIP</label>

                    <input
                        type="text"
                        name="nip"
                        id="nip"
                        value="{{ old('nip', $guru->nip) }}"
                        class="form-control @error('nip') is-invalid @enderror"
                        placeholder="Masukkan NIP guru"
                        maxlength="50"
                        inputmode="numeric"
                        autocomplete="off"
                    >

                    @error('nip')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text">Kosongkan bila belum memiliki NIP.</div>
                </div>

                <div class="mb-3">
                    <label for="nomor_kontak" class="form-label">Nomor Kontak</label>

                    <input
                        type="tel"
                        name="nomor_kontak"
                        id="nomor_kontak"
                        value="{{ old('nomor_kontak', $guru->nomor_kontak) }}"
                        class="form-control @error('nomor_kontak') is-invalid @enderror"
                        placeholder="Contoh: 081234567890"
                        maxlength="20"
                        inputmode="tel"
                        autocomplete="off"
                    >

                    @error('nomor_kontak')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text">Nomor telepon atau WhatsApp guru.</div>
                </div>
            </div>

            <div class="gf-actions">
                <a href="{{ $guru->exists ? route('gurus.show', $guru) : route('gurus.index') }}"
                   class="btn btn-secondary">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary" id="guruSubmit">
                    <i class="bi bi-save" aria-hidden="true"></i>
                    {{ $guru->exists ? 'Simpan Perubahan' : 'Simpan Data Guru' }}
                </button>
            </div>

        </form>
    </div>

    {{-- ===== PRATINJAU ===== --}}
    <aside class="gf-side" aria-label="Pratinjau data guru">
        <div class="card gf-preview">
            <div class="gf-preview-head">Pratinjau Data Guru</div>

            <div class="gf-preview-body">
                <div class="gf-preview-avatar" id="pvAvatar" aria-hidden="true">?</div>
                <div class="gf-preview-name" id="pvNama">Nama guru</div>
                <div class="gf-preview-email" id="pvEmail">Belum memilih akun</div>

                <ul class="gf-preview-list">
                    <li><span>NIP</span><span id="pvNip">-</span></li>
                    <li><span>Kontak</span><span id="pvKontak">-</span></li>
                </ul>
            </div>
        </div>

        <div class="card gf-tip">
            <strong>Tips:</strong> lengkapi NIP dan nomor kontak agar data guru tercatat
            100% lengkap dan notifikasi WhatsApp dapat dijangkau.
        </div>
    </aside>

</div>

@endsection

@push('scripts')
<script>
(function () {
    const form   = document.getElementById('guruForm');
    const btn    = document.getElementById('guruSubmit');
    const nama   = document.getElementById('nama');
    const nip    = document.getElementById('nip');
    const kontak = document.getElementById('nomor_kontak');
    const akun   = document.getElementById('user_id');

    const pv = {
        avatar: document.getElementById('pvAvatar'),
        nama:   document.getElementById('pvNama'),
        email:  document.getElementById('pvEmail'),
        nip:    document.getElementById('pvNip'),
        kontak: document.getElementById('pvKontak'),
    };

    function refresh() {
        const n = nama.value.trim();
        pv.nama.textContent   = n || 'Nama guru';
        pv.avatar.textContent = n ? n.charAt(0).toUpperCase() : '?';
        pv.nip.textContent    = nip.value.trim() || '-';
        pv.kontak.textContent = kontak.value.trim() || '-';

        const opt = akun.options[akun.selectedIndex];
        pv.email.textContent = (opt && opt.dataset.email) ? opt.dataset.email : 'Belum memilih akun';
    }

    // Cegah klik ganda saat menyimpan
    form.addEventListener('submit', function () {
        btn.disabled = true;
    });

    // NIP: hanya angka dan spasi
    nip.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9\s]/g, '');
    });

    // Nomor kontak: hanya angka, spasi, +, -, ()
    kontak.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9+\-\s()]/g, '');
    });

    [nama, nip, kontak].forEach(function (el) { el.addEventListener('input', refresh); });
    akun.addEventListener('change', refresh);

    refresh();
})();
</script>
@endpush