@extends('layouts.app')

@section('title', $guru->exists ? 'Edit Data Guru' : 'Tambah Data Guru')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('gurus.index') }}">Data Guru</a> /
    {{ $guru->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
<style>
    /* Token warna mengikuti layouts.app. Tidak ada animasi pada halaman ini. */
    .gf-layout { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 18px; align-items: start; max-width: 1040px; margin: 0 auto; }
    .gf-card { padding: 28px; }

    .gf-step { display: flex; align-items: center; gap: 12px; margin: 0 0 16px; }
    .gf-step-no { width: 32px; height: 32px; flex: 0 0 32px; display: grid; place-items: center; border-radius: 50%; background: var(--navy); color: #fff; font-size: .88rem; font-weight: 700; }
    .gf-step h2 { margin: 0; font-size: 1.02rem; font-weight: 700; color: var(--navy); }
    .gf-step small { display: block; margin-top: 2px; font-weight: 500; font-size: .84rem; color: var(--slate); }

    .gf-divider { margin: 24px 0; border: 0; border-top: 1px solid var(--line); }
    .gf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

    .gf-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--line); }

    /* Pratinjau */
    .gf-side { position: sticky; top: calc(var(--header-h) + 16px); display: grid; gap: 14px; }
    .gf-preview { padding: 0; overflow: hidden; }
    .gf-preview-head { padding: 14px 20px; border-bottom: 1px solid var(--line); font-size: .78rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--slate); }
    .gf-preview-body { padding: 22px 20px 20px; text-align: center; }
    .gf-preview-avatar { width: 68px; height: 68px; margin: 0 auto 10px; display: grid; place-items: center; border-radius: 50%; background: var(--navy); color: #fff; font-size: 1.6rem; font-weight: 700; }
    .gf-preview-name { font-size: 1.05rem; font-weight: 700; color: var(--navy); overflow-wrap: anywhere; }
    .gf-preview-email { margin-bottom: 14px; font-size: .85rem; color: var(--slate); overflow-wrap: anywhere; }
    .gf-preview-list { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; text-align: left; }
    .gf-preview-list li { display: flex; justify-content: space-between; gap: 10px; padding: 9px 12px; border-radius: var(--r-sm); background: var(--soft); font-size: .85rem; }
    .gf-preview-list span:first-child { color: var(--slate); }
    .gf-preview-list span:last-child { font-weight: 600; color: var(--navy); overflow-wrap: anywhere; text-align: right; }

    .gf-tip { padding: 16px 18px; font-size: .86rem; line-height: 1.6; color: var(--slate); }
    .gf-tip strong { color: var(--navy); }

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
        Buat akun pada menu <a href="{{ route('users.create') }}">Data User</a>
        dengan peran <strong>Guru</strong>. Jika akun sudah ada, berarti seluruhnya telah terhubung dengan data guru.
    </div>
@endif

<div class="gf-layout">

    {{-- ===== FORMULIR ===== --}}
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
                <div class="gf-step-no" aria-hidden="true">1</div>
                <h2>
                    Akun Login
                    <small>Pilih akun yang digunakan guru untuk masuk ke sistem.</small>
                </h2>
            </div>

            <div class="mb-3">
                <label for="user_id" class="form-label required">Akun Login</label>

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
                    Hanya akun berperan Guru yang belum terhubung dengan data guru lain yang ditampilkan.
                </div>
            </div>

            <hr class="gf-divider">

            {{-- LANGKAH 2: IDENTITAS --}}
            <div class="gf-step">
                <div class="gf-step-no" aria-hidden="true">2</div>
                <h2>
                    Identitas Guru
                    <small>Data diri yang ditampilkan pada laporan dan halaman monitoring.</small>
                </h2>
            </div>

            <div class="mb-3">
                <label for="nama" class="form-label required">Nama Guru</label>

                <input
                    type="text"
                    name="nama"
                    id="nama"
                    value="{{ old('nama', $guru->nama) }}"
                    class="form-control @error('nama') is-invalid @enderror"
                    placeholder="Masukkan nama lengkap beserta gelar"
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
                    <label for="nip" class="form-label">NIP <span class="optional">(opsional)</span></label>

                    <input
                        type="text"
                        name="nip"
                        id="nip"
                        value="{{ old('nip', $guru->nip) }}"
                        class="form-control @error('nip') is-invalid @enderror"
                        placeholder="Masukkan NIP"
                        maxlength="50"
                        inputmode="numeric"
                        autocomplete="off"
                    >

                    @error('nip')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text">Kosongkan apabila belum memiliki NIP.</div>
                </div>

                <div class="mb-3">
                    <label for="nomor_kontak" class="form-label required">Nomor Kontak</label>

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
                        required
                    >

                    @error('nomor_kontak')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text">Nomor telepon atau WhatsApp yang dapat dihubungi.</div>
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
                <div class="gf-preview-email" id="pvEmail">Akun belum dipilih</div>

                <ul class="gf-preview-list">
                    <li><span>NIP</span><span id="pvNip">-</span></li>
                    <li><span>Kontak</span><span id="pvKontak">-</span></li>
                </ul>
            </div>
        </div>

        <div class="card gf-tip">
            <strong>Catatan:</strong> NIP bersifat opsional, sedangkan nomor kontak wajib diisi
            agar guru dapat dihubungi dan tersedia pada halaman Penugasan Guru.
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
        pv.email.textContent = (opt && opt.dataset.email) ? opt.dataset.email : 'Akun belum dipilih';
    }

    // Mencegah pengiriman ganda saat menyimpan
    form.addEventListener('submit', function () {
        setTimeout(function () { btn.disabled = true; }, 0);
    });

    // NIP: hanya angka dan spasi
    nip.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9\s]/g, '');
    });

    // Nomor kontak: hanya angka, spasi, +, -, dan tanda kurung
    kontak.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9+\-\s()]/g, '');
    });

    [nama, nip, kontak].forEach(function (el) { el.addEventListener('input', refresh); });
    akun.addEventListener('change', refresh);

    refresh();
})();
</script>
@endpush