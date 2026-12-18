@extends('layouts.app')

@section('title', $user->exists ? 'Edit User' : 'Tambah User')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('users.index') }}">Kelola User</a> /
    {{ $user->exists ? 'Edit' : 'Tambah' }}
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

    .usr-card { background: #fff; border: 1px solid var(--u-line); border-radius: 12px; overflow: hidden; }
    .usr-card-head { padding: 16px 20px; border-bottom: 1px solid var(--u-line); }
    .usr-card-head h2 { margin: 0; font-size: 1.05rem; font-weight: 700; color: var(--u-navy); }
    .usr-card-head p { margin: 4px 0 0; font-size: .9rem; color: var(--u-muted); }
    .usr-card-body { padding: 20px; }

    /* Pilihan peran */
    .usr-roles { display: grid; gap: 10px; }
    .usr-role-opt {
        display: flex; gap: 12px; align-items: flex-start;
        padding: 14px 16px; margin: 0;
        border: 1px solid var(--u-line); border-radius: 10px;
        background: #fff; cursor: pointer;
    }
    .usr-role-opt:hover { border-color: #B8C7D9; }
    .usr-role-opt:has(input:checked) { border-color: var(--u-navy); background: #F5F8FC; box-shadow: 0 0 0 1px var(--u-navy); }
    .usr-role-opt:has(input:focus-visible) { outline: 2px solid var(--u-navy); outline-offset: 2px; }
    .usr-role-opt:has(input:disabled) { cursor: not-allowed; opacity: .7; }
    .usr-role-opt input { margin-top: 4px; flex: 0 0 auto; }
    .usr-role-opt strong { display: block; color: var(--u-navy); }
    .usr-role-opt small { display: block; margin-top: 2px; color: var(--u-muted); line-height: 1.45; }

    .usr-note {
        display: flex; gap: 10px; margin-top: 14px; padding: 12px 14px;
        border-radius: 10px; font-size: .9rem; line-height: 1.5;
        background: #FFF7E3; border: 1px solid #F3D9A0; color: #7A5600;
    }

    /* Kekuatan kata sandi */
    .usr-meter { display: none; margin-top: 8px; }
    .usr-meter.on { display: block; }
    .usr-meter-bars { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; }
    .usr-meter-bars span { height: 4px; border-radius: 2px; background: var(--u-line); }
    .usr-meter[data-level="1"] .usr-meter-bars span:nth-child(-n+1) { background: #D64545; }
    .usr-meter[data-level="2"] .usr-meter-bars span:nth-child(-n+2) { background: #E0A100; }
    .usr-meter[data-level="3"] .usr-meter-bars span:nth-child(-n+3) { background: #2F80C0; }
    .usr-meter[data-level="4"] .usr-meter-bars span:nth-child(-n+4) { background: #2E9C46; }
    .usr-meter-text { margin-top: 4px; font-size: .82rem; color: var(--u-muted); }

    .usr-match { margin-top: 6px; font-size: .82rem; min-height: 1.2em; }
    .usr-match.ok  { color: #247344; }
    .usr-match.bad { color: #B43C3C; }

    .usr-form-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }

    @media (max-width: 767.98px) {
        .usr-card-body { padding: 16px; }
        .usr-form-actions { flex-direction: column-reverse; }
        .usr-form-actions .btn { width: 100%; }
    }
</style>
@endpush

@section('content')

@php
    $isSelf       = $user->exists && $user->id === auth()->id();
    $profilTerkait = $user->exists ? ($user->guru ?: $user->orangTua) : null;
    $roleTerkunci = $isSelf || $profilTerkait;
    $roleSekarang = old('role', $user->role ?: 'guru');
@endphp

<div class="usr">

    <div class="page-head">
        <p>
            @if($user->exists)
                Perbarui data akun <strong>{{ $user->nama_tampil }}</strong>.
            @else
                Isi data akun yang akan digunakan untuk masuk ke sistem.
            @endif
        </p>
    </div>

    @if(session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <form
        action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}"
        method="POST"
        id="userForm"
    >
        @csrf
        @if($user->exists)
            @method('PUT')
        @endif

        <div class="row g-4">

            {{-- DATA AKUN --}}
            <div class="col-12 col-lg-7">
                <div class="usr-card h-100">
                    <div class="usr-card-head">
                        <h2>Data akun</h2>
                        <p>Nama, email, dan kata sandi untuk login.</p>
                    </div>

                    <div class="usr-card-body">
                        <div class="row g-3">

                            <div class="col-12">
                                <label class="form-label" for="name">Nama lengkap</label>
                                <input id="name" type="text" name="name" required maxlength="100"
                                       autocomplete="off"
                                       class="form-control @error('name') is-invalid @enderror"
                                       value="{{ old('name', $user->name) }}"
                                       placeholder="Contoh: Budi Santoso">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label" for="email">Email</label>
                                <input id="email" type="email" name="email" required
                                       autocomplete="off"
                                       class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email', $user->email) }}"
                                       placeholder="nama@email.com">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label" for="password">Kata sandi</label>
                                <div class="input-group has-validation">
                                    <input id="password" type="password" name="password" minlength="8"
                                           autocomplete="new-password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           {{ $user->exists ? '' : 'required' }}
                                           placeholder="Minimal 8 karakter">
                                    <button type="button" class="btn btn-outline-secondary"
                                            data-toggle-password aria-label="Tampilkan kata sandi">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="usr-meter" id="meter" data-level="0" aria-live="polite">
                                    <div class="usr-meter-bars"><span></span><span></span><span></span><span></span></div>
                                    <div class="usr-meter-text" id="meterText"></div>
                                </div>

                                @if($user->exists)
                                    <div class="form-text">Kosongkan jika tidak ingin mengganti.</div>
                                @endif
                            </div>

                            <div class="col-12 col-md-6">
                                <label class="form-label" for="password_confirmation">Ulangi kata sandi</label>
                                <input id="password_confirmation" type="password" name="password_confirmation"
                                       minlength="8" autocomplete="new-password"
                                       class="form-control" placeholder="Ketik ulang kata sandi">
                                <div class="usr-match" id="match" aria-live="polite"></div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>

            {{-- PERAN --}}
            <div class="col-12 col-lg-5">
                <div class="usr-card h-100">
                    <div class="usr-card-head">
                        <h2>Peran</h2>
                        <p>Menentukan menu yang dapat diakses.</p>
                    </div>

                    <div class="usr-card-body">

                        <div class="usr-roles" role="radiogroup" aria-label="Peran akun">
                            @foreach(\App\Models\User::ROLES as $key => $label)
                                <label class="usr-role-opt">
                                    <input type="radio" name="role" value="{{ $key }}"
                                           @checked($roleSekarang === $key)
                                           @disabled($roleTerkunci)
                                           required>
                                    <span>
                                        <strong>{{ $label }}</strong>
                                        <small>{{ \App\Models\User::ROLE_DESC[$key] }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        @if($roleTerkunci)
                            {{-- Radio yang disabled tidak ikut terkirim, jadi dikirim lewat hidden input --}}
                            <input type="hidden" name="role" value="{{ $user->role }}">

                            <div class="usr-note" role="note">
                                <i class="bi bi-lock" aria-hidden="true"></i>
                                <div>
                                    @if($isSelf)
                                        Peran akun yang sedang Anda pakai tidak dapat diubah.
                                    @else
                                        Peran dikunci karena akun ini sudah terhubung ke data
                                        {{ $user->role === 'guru' ? 'guru' : 'orang tua' }}.
                                    @endif
                                </div>
                            </div>
                        @endif

                        @error('role')
                            <div class="text-danger mt-2" style="font-size:.875rem">{{ $message }}</div>
                        @enderror

                    </div>
                </div>
            </div>

        </div>

        <div class="usr-form-actions">
            <a href="{{ $user->exists ? route('users.show', $user) : route('users.index') }}"
               class="btn btn-secondary">Batal</a>

            <button type="submit" class="btn btn-primary" id="submitBtn">
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                {{ $user->exists ? 'Simpan perubahan' : 'Simpan user' }}
            </button>
        </div>

    </form>

</div>

@endsection

@push('scripts')
<script>
(function () {
    const pass    = document.getElementById('password');
    const confirm = document.getElementById('password_confirmation');
    const meter   = document.getElementById('meter');
    const meterTx = document.getElementById('meterText');
    const match   = document.getElementById('match');
    const labels  = ['', 'Lemah', 'Cukup', 'Baik', 'Kuat'];

    // Tampilkan / sembunyikan kata sandi
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = btn.parentElement.querySelector('input');
            const icon  = btn.querySelector('i');
            const show  = input.type === 'password';

            input.type = show ? 'text' : 'password';
            icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });

    // Kekuatan kata sandi
    function score(v) {
        let s = 0;
        if (v.length >= 8)  s++;
        if (v.length >= 12) s++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
        if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) s++;
        return Math.max(1, Math.min(4, s));
    }

    function checkMatch() {
        if (!confirm.value) { match.textContent = ''; match.className = 'usr-match'; return; }

        const ok = pass.value === confirm.value;
        match.textContent = ok ? 'Kata sandi cocok.' : 'Kata sandi belum sama.';
        match.className = 'usr-match ' + (ok ? 'ok' : 'bad');
    }

    pass.addEventListener('input', function () {
        const has = pass.value.length > 0;
        meter.classList.toggle('on', has);

        if (has) {
            const lv = score(pass.value);
            meter.dataset.level = lv;
            meterTx.textContent = 'Kekuatan: ' + labels[lv];
        }
        checkMatch();
    });

    confirm.addEventListener('input', checkMatch);

    // Cegah klik ganda saat menyimpan
    const form = document.getElementById('userForm');
    const btn  = document.getElementById('submitBtn');
    form.addEventListener('submit', function () { btn.disabled = true; });
})();
</script>
@endpush