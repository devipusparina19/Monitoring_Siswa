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
    .gf-card { width: 100%; padding: 0; }

    .gf-section {
        display: grid;
        grid-template-columns: minmax(220px, 1fr) minmax(0, 3fr);
        gap: 32px;
        padding: 28px 32px;
        border-bottom: 1px solid var(--line);
    }

    .gf-section h2 { margin: 0 0 6px; font-size: 1.05rem; font-weight: 700; color: var(--navy); }
    .gf-section-hint { margin: 0; font-size: .87rem; line-height: 1.6; color: var(--slate); }

    .gf-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px 18px; align-content: start; min-width: 0; }
    .gf-wide { grid-column: 1 / -1; }

    .gf-fields .form-control,
    .gf-fields .form-select { min-height: 48px; }

    .gf-req { color: #d32f2f; font-weight: 800; margin-left: 2px; }
    .gf-optional { margin-left: 4px; font-size: .8rem; font-weight: 500; color: var(--slate); }

    .gf-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 32px; }
    .gf-legend { margin: 0; font-size: .85rem; color: var(--slate); }
    .gf-buttons { display: flex; gap: 10px; margin-left: auto; }

    @media (max-width: 991.98px) {
        .gf-section { grid-template-columns: 1fr; gap: 18px; padding: 22px; }
        .gf-actions { padding: 16px 22px; }
    }

    @media (max-width: 767.98px) {
        .gf-fields { grid-template-columns: 1fr; }
    }

    @media (max-width: 575.98px) {
        .gf-section { padding: 18px 16px; }
        .gf-actions { padding: 16px; }
        .gf-buttons { width: 100%; flex-direction: column-reverse; }
        .gf-buttons .btn { width: 100%; min-height: 46px; }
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
    <div class="alert alert-warning" role="alert">
        <strong>Belum ada akun guru yang tersedia.</strong>
        Buat akun pada menu <a href="{{ route('users.create') }}">Data User</a>
        dengan peran <strong>Guru</strong>. Jika akun sudah ada, berarti seluruhnya telah terhubung dengan data guru.
    </div>
@endif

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

        {{-- AKUN LOGIN --}}
        <section class="gf-section" aria-labelledby="t-akun">
            <div>
                <h2 id="t-akun">Akun login</h2>
                <p class="gf-section-hint">Akun yang dipakai guru untuk masuk ke sistem.</p>
            </div>

            <div class="gf-fields">
                <div class="gf-wide">
                    <label for="user_id" class="form-label">
                        Akun Login<span class="gf-req" aria-hidden="true">*</span>
                    </label>

                    <select name="user_id" id="user_id"
                            class="form-select @error('user_id') is-invalid @enderror"
                            aria-describedby="bantuanAkun" required>
                        <option value="">Pilih akun login guru</option>

                        @foreach($users as $user)
                            <option value="{{ $user->id }}"
                                @selected((string) old('user_id', $guru->user_id) === (string) $user->id)>
                                {{ $user->email }}
                            </option>
                        @endforeach
                    </select>

                    @error('user_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text" id="bantuanAkun">
                        Hanya akun berperan Guru yang belum terhubung dengan guru lain yang ditampilkan.
                    </div>
                </div>
            </div>
        </section>

        {{-- IDENTITAS --}}
        <section class="gf-section" aria-labelledby="t-identitas">
            <div>
                <h2 id="t-identitas">Identitas guru</h2>
                <p class="gf-section-hint">Data diri yang tampil pada laporan dan halaman monitoring.</p>
            </div>

            <div class="gf-fields">
                <div class="gf-wide">
                    <label for="nama" class="form-label">
                        Nama Guru<span class="gf-req" aria-hidden="true">*</span>
                    </label>

                    <input type="text" name="nama" id="nama"
                           value="{{ old('nama', $guru->nama) }}"
                           class="form-control @error('nama') is-invalid @enderror"
                           placeholder="Nama lengkap beserta gelar"
                           maxlength="255" autocomplete="off" required>

                    @error('nama')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label for="nomor_kontak" class="form-label">
                        Nomor Kontak<span class="gf-req" aria-hidden="true">*</span>
                    </label>

                    <input type="tel" name="nomor_kontak" id="nomor_kontak"
                           value="{{ old('nomor_kontak', $guru->nomor_kontak) }}"
                           class="form-control @error('nomor_kontak') is-invalid @enderror"
                           placeholder="Contoh: 081234567890"
                           maxlength="20" inputmode="tel" autocomplete="off" required>

                    @error('nomor_kontak')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text">Nomor telepon atau WhatsApp yang dapat dihubungi.</div>
                </div>

                <div>
                    <label for="nip" class="form-label">
                        NIP<span class="gf-optional">(opsional)</span>
                    </label>

                    <input type="text" name="nip" id="nip"
                           value="{{ old('nip', $guru->nip) }}"
                           class="form-control @error('nip') is-invalid @enderror"
                           placeholder="Masukkan NIP"
                           maxlength="50" inputmode="numeric" autocomplete="off">

                    @error('nip')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text">Kosongkan apabila belum memiliki NIP.</div>
                </div>
            </div>
        </section>

        <div class="gf-actions">
            <p class="gf-legend">
                <span class="gf-req" aria-hidden="true">*</span> Wajib diisi
            </p>

            <div class="gf-buttons">
                <a href="{{ $guru->exists ? route('gurus.show', $guru) : route('gurus.index') }}"
                   class="btn btn-secondary">
                    Batal
                </a>

                <button type="submit" class="btn btn-primary" id="guruSubmit">
                    <i class="bi bi-save" aria-hidden="true"></i>
                    {{ $guru->exists ? 'Simpan Perubahan' : 'Simpan Data Guru' }}
                </button>
            </div>
        </div>

    </form>
</div>

@endsection

@push('scripts')
<script>
(function () {
    const form   = document.getElementById('guruForm');
    const btn    = document.getElementById('guruSubmit');
    const nip    = document.getElementById('nip');
    const kontak = document.getElementById('nomor_kontak');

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
})();
</script>
@endpush