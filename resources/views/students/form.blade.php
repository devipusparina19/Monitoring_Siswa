@extends('layouts.app')

@section('title', $student->exists ? 'Edit Siswa' : 'Tambah Siswa')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('students.index') }}">Data Siswa</a> /
    {{ $student->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .sf-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 18px;
            align-items: start;
            max-width: 1100px;
            margin: 0 auto;
        }

        .sf-step {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 0 0 16px;
        }

        .sf-step-no {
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

        .sf-step h3 {
            margin: 0;
            font-size: 1.02rem;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .sf-step small {
            display: block;
            font-weight: 500;
            font-size: .82rem;
            color: var(--muted, #718096);
        }

        .sf-section { margin-bottom: 26px; }

        .sf-section + .sf-section {
            padding-top: 26px;
            border-top: 1px dashed var(--line, #d5dde8);
        }

        /* Penanda wajib */
        .sf-req { color: #d32f2f; font-weight: 800; margin-left: 2px; }
        .sf-legend { margin: 0 0 18px; font-size: .84rem; color: var(--muted, #718096); }

        .sf-card .form-control,
        .sf-card .form-select { min-height: 46px; border-radius: 12px; }

        /* ===== Pemilih orang tua ===== */
        .pp-selected {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            min-height: 46px;
            margin-bottom: 12px;
            padding: 10px;
            border: 1px dashed var(--line, #cfd7e3);
            border-radius: 12px;
            background: #fafcff;
        }

        .pp-selected-empty {
            align-self: center;
            font-size: .86rem;
            color: var(--muted, #718096);
        }

        .pp-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 8px 6px 12px;
            border-radius: 999px;
            background: var(--navy, #17335c);
            color: #fff;
            font-size: .84rem;
            font-weight: 600;
        }

        .pp-pill small { opacity: .75; font-weight: 500; }

        .pp-pill button {
            display: grid;
            place-items: center;
            width: 22px;
            height: 22px;
            padding: 0;
            border: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, .2);
            color: #fff;
            line-height: 1;
            cursor: pointer;
        }

        .pp-pill button:hover { background: rgba(255, 255, 255, .35); }

        .pp-tools {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 10px;
            margin-bottom: 10px;
        }

        .pp-check {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: .85rem;
            font-weight: 600;
            color: var(--navy, #17335c);
            white-space: nowrap;
        }

        .pp-list {
            max-height: 360px;
            overflow-y: auto;
            display: grid;
            gap: 8px;
            padding: 2px;
        }

        .pp-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 14px;
            background: #fff;
            text-align: left;
            cursor: pointer;
            transition: border-color .12s ease, background .12s ease;
        }

        .pp-item:hover { border-color: #9db4d6; background: #f7faff; }

        .pp-item.is-on {
            border-color: var(--navy, #17335c);
            background: #eef3fb;
        }

        .pp-avatar {
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--soft, #eaf0f8);
            color: var(--navy, #17335c);
            font-weight: 800;
        }

        .pp-item.is-on .pp-avatar { background: var(--navy, #17335c); color: #fff; }

        .pp-body { min-width: 0; flex: 1; }

        .pp-name {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            font-weight: 700;
            color: var(--navy, #17335c);
        }

        .pp-dup {
            padding: 2px 8px;
            border-radius: 999px;
            background: #fff3d6;
            color: #8a6100;
            font-size: .72rem;
            font-weight: 800;
        }

        .pp-meta {
            margin-top: 2px;
            font-size: .82rem;
            color: var(--muted, #718096);
            overflow-wrap: anywhere;
        }

        .pp-kids {
            margin-top: 6px;
            font-size: .82rem;
            color: var(--navy, #17335c);
        }

        .pp-kids strong { font-weight: 700; }

        .pp-kids.is-none { color: var(--muted, #8a93a2); font-style: italic; }

        .pp-tick {
            flex: 0 0 auto;
            font-size: 1.25rem;
            color: #c4c9d2;
        }

        .pp-item.is-on .pp-tick { color: var(--navy, #17335c); }

        .pp-note {
            margin-top: 8px;
            font-size: .8rem;
            color: var(--muted, #718096);
        }

        .pp-empty {
            padding: 22px;
            border: 1px dashed var(--line, #cfd7e3);
            border-radius: 12px;
            text-align: center;
            font-size: .9rem;
            color: var(--muted, #718096);
        }

        /* ===== Ringkasan ===== */
        .sf-side { position: sticky; top: 16px; display: grid; gap: 14px; }

        .sf-preview { padding: 0; overflow: hidden; }

        .sf-preview-head {
            padding: 20px 20px 52px;
            background: linear-gradient(135deg, #17335c, #2f5fa8);
            color: #fff;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .sf-preview-body { padding: 0 20px 20px; text-align: center; }

        .sf-preview-avatar {
            width: 74px;
            height: 74px;
            margin: -37px auto 10px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #fff;
            border: 4px solid #fff;
            box-shadow: 0 6px 16px rgba(23, 51, 92, .18);
            color: var(--navy, #17335c);
            font-size: 1.7rem;
            font-weight: 800;
        }

        .sf-preview-name {
            font-size: 1.08rem;
            font-weight: 800;
            color: var(--navy, #17335c);
            overflow-wrap: anywhere;
        }

        .sf-preview-sub { margin-bottom: 14px; font-size: .85rem; color: var(--muted, #718096); }

        .sf-preview-list { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; }

        .sf-preview-list li {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            background: var(--soft, #eaf0f8);
            font-size: .85rem;
        }

        .sf-preview-list span:first-child { color: var(--muted, #718096); }
        .sf-preview-list span:last-child  { font-weight: 700; color: var(--navy, #17335c); text-align: right; }

        @media (max-width: 991.98px) {
            .sf-layout { grid-template-columns: 1fr; }
            .sf-side { position: static; order: -1; }
        }

        @media (max-width: 575.98px) {
            .pp-tools { grid-template-columns: 1fr; }
            .pp-list { max-height: 320px; }
        }
    </style>
@endpush

@section('content')

@php
    // Data orang tua untuk pemilih: identitas + anak yang sudah terdaftar
    $parentData = $parents->map(function ($p) use ($student) {
        $anak = $p->children
            ->reject(fn ($s) => $student->exists && $s->id === $student->id)
            ->map(fn ($s) => $s->name . ' (Kelas ' . ($s->classroom?->name ?? '-') . ')')
            ->values()
            ->all();

        return [
            'id'     => $p->id,
            'nama'   => $p->nama,
            'kontak' => $p->nomor_kontak,
            'email'  => $p->user?->email,
            'anak'   => $anak,
        ];
    })->values();

    $selectedIds = collect(
        old('parent_ids', $student->exists ? $student->parents->pluck('id')->all() : [])
    )->map(fn ($id) => (int) $id)->values();
@endphp

<div class="page-head">
    <p>
        {{ $student->exists
            ? 'Perbarui identitas siswa, kelas, dan orang tua atau wali.'
            : 'Tambahkan siswa baru, tentukan kelasnya, lalu hubungkan dengan orang tua atau wali.' }}
    </p>
</div>

<div class="sf-layout">

    <div class="card form-card sf-card">
        <div class="card-body">

            <form
                action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}"
                method="POST"
                data-lock
            >
                @csrf

                @if($student->exists)
                    @method('PUT')
                @endif

                <p class="sf-legend">
                    Semua isian bertanda <span class="sf-req" aria-hidden="true">*</span><span class="visually-hidden">bintang</span> wajib diisi.
                </p>

                {{-- LANGKAH 1: DATA SISWA --}}
                <div class="sf-section">

                    <div class="sf-step">
                        <div class="sf-step-no">1</div>
                        <h3>
                            Data Siswa
                            <small>Identitas dasar dan kelas siswa.</small>
                        </h3>
                    </div>

                    <div class="row g-3">

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="nis">NIS<span class="sf-req" aria-hidden="true">*</span></label>
                            <input
                                id="nis"
                                name="nis"
                                class="form-control @error('nis') is-invalid @enderror"
                                value="{{ old('nis', $student->nis) }}"
                                maxlength="30"
                                inputmode="numeric"
                                autocomplete="off"
                                required
                            >
                            @error('nis')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="name">Nama Siswa<span class="sf-req" aria-hidden="true">*</span></label>
                            <input
                                id="name"
                                name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $student->name) }}"
                                maxlength="255"
                                autocomplete="off"
                                required
                            >
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="classroom_id">Kelas<span class="sf-req" aria-hidden="true">*</span></label>
                            <select
                                id="classroom_id"
                                name="classroom_id"
                                class="form-select @error('classroom_id') is-invalid @enderror"
                                required
                            >
                                <option value="">-- Pilih Kelas --</option>

                                @foreach($classrooms as $classroom)
                                    <option
                                        value="{{ $classroom->id }}"
                                        @selected(old('classroom_id', $student->classroom_id) == $classroom->id)
                                    >
                                        {{ $classroom->name }}
                                    </option>
                                @endforeach
                            </select>

                            @error('classroom_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            @if($classrooms->isEmpty())
                                <small class="text-danger">
                                    Belum ada kelas. Tambahkan terlebih dahulu di menu Data Kelas.
                                </small>
                            @endif
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="gender">Jenis Kelamin<span class="sf-req" aria-hidden="true">*</span></label>
                            <select
                                id="gender"
                                name="gender"
                                class="form-select @error('gender') is-invalid @enderror"
                                required
                            >
                                <option value="">-- Pilih Jenis Kelamin --</option>
                                <option value="L" @selected(old('gender', $student->gender) === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('gender', $student->gender) === 'P')>Perempuan</option>
                            </select>

                            @error('gender')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="birth_date">Tanggal Lahir<span class="sf-req" aria-hidden="true">*</span></label>
                            <input
                                id="birth_date"
                                type="date"
                                name="birth_date"
                                class="form-control @error('birth_date') is-invalid @enderror"
                                value="{{ old('birth_date', $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->format('Y-m-d') : '') }}"
                                max="{{ now()->subDay()->format('Y-m-d') }}"
                                required
                            >
                            @error('birth_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                    </div>

                </div>

                {{-- LANGKAH 2: ORANG TUA --}}
                <div class="sf-section">

                    <div class="sf-step">
                        <div class="sf-step-no">2</div>
                        <h3>
                            Orang Tua / Wali<span class="sf-req" aria-hidden="true">*</span>
                            <small>Wajib pilih minimal satu. Cari lalu klik untuk memilih.</small>
                        </h3>
                    </div>

                    @if($parents->isEmpty())

                        <div class="pp-empty">
                            Belum ada data orang tua. Tambahkan terlebih dahulu melalui menu Data Orang Tua,
                            karena siswa tidak bisa disimpan tanpa orang tua atau wali.
                        </div>

                    @else

                        <div class="pp-selected" id="ppSelected" aria-live="polite"></div>
                        <div id="ppInputs"></div>

                        <div class="pp-tools">
                            <input
                                type="search"
                                id="ppSearch"
                                class="form-control"
                                placeholder="Cari nama orang tua, nomor HP, email, atau nama anaknya"
                                aria-label="Cari orang tua"
                                autocomplete="off"
                            >

                            <label class="pp-check">
                                <input type="checkbox" id="ppFree" class="form-check-input m-0">
                                Belum punya anak terdaftar
                            </label>
                        </div>

                        <div class="pp-list" id="ppList" role="listbox" aria-label="Daftar orang tua" aria-multiselectable="true"></div>

                        <div class="pp-note" id="ppNote"></div>

                    @endif

                    @error('parent_ids')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror

                    @error('parent_ids.*')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror

                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        {{ $student->exists ? 'Simpan Perubahan' : 'Simpan Siswa' }}
                    </button>

                    <a href="{{ $student->exists ? route('students.show', $student) : route('students.index') }}" class="btn btn-secondary">
                        Batal
                    </a>
                </div>

            </form>

        </div>
    </div>

    {{-- RINGKASAN --}}
    <aside class="sf-side" aria-label="Ringkasan data siswa">
        <div class="card sf-preview">
            <div class="sf-preview-head">Ringkasan Siswa</div>

            <div class="sf-preview-body">
                <div class="sf-preview-avatar" id="pvAvatar" aria-hidden="true">?</div>
                <div class="sf-preview-name" id="pvNama">Nama siswa</div>
                <div class="sf-preview-sub" id="pvNis">NIS belum diisi</div>

                <ul class="sf-preview-list">
                    <li><span>Kelas</span><span id="pvKelas">-</span></li>
                    <li><span>Jenis kelamin</span><span id="pvJk">-</span></li>
                    <li><span>Orang tua</span><span id="pvOrtu">0 dipilih</span></li>
                </ul>
            </div>
        </div>
    </aside>

</div>

@include('partials.form-lock')

@endsection

@push('scripts')
<script>
(function () {
    // ===== Ringkasan langsung =====
    const $ = (id) => document.getElementById(id);
    const nameEl = $('name'), nisEl = $('nis'), kelasEl = $('classroom_id'), jkEl = $('gender');

    function refreshSummary(selectedCount) {
        const n = nameEl.value.trim();
        $('pvNama').textContent = n || 'Nama siswa';
        $('pvAvatar').textContent = n ? n.charAt(0).toUpperCase() : '?';
        $('pvNis').textContent = nisEl.value.trim() ? 'NIS ' + nisEl.value.trim() : 'NIS belum diisi';

        const k = kelasEl.options[kelasEl.selectedIndex];
        $('pvKelas').textContent = k && k.value ? 'Kelas ' + k.text.trim() : '-';

        const j = jkEl.options[jkEl.selectedIndex];
        $('pvJk').textContent = j && j.value ? j.text.trim() : '-';

        if (typeof selectedCount === 'number') {
            $('pvOrtu').textContent = selectedCount + ' dipilih';
        }
    }

    nisEl.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9A-Za-z.\-\/]/g, '');
        refreshSummary();
    });
    [nameEl, kelasEl, jkEl].forEach((el) => el.addEventListener('input', () => refreshSummary()));
    kelasEl.addEventListener('change', () => refreshSummary());
    jkEl.addEventListener('change', () => refreshSummary());

    // ===== Pemilih orang tua =====
    const listEl = $('ppList');

    if (!listEl) {
        refreshSummary(0);
        return;
    }

    const DATA = @json($parentData);
    const selected = new Set(@json($selectedIds));
    const byId = new Map(DATA.map((p) => [p.id, p]));
    const LIMIT = 30;

    // Hitung nama kembar (tidak peduli huruf besar/kecil)
    const nameCount = {};
    DATA.forEach((p) => {
        const k = p.nama.trim().toLowerCase();
        nameCount[k] = (nameCount[k] || 0) + 1;
    });

    const searchEl = $('ppSearch');
    const freeEl = $('ppFree');
    const selectedEl = $('ppSelected');
    const inputsEl = $('ppInputs');
    const noteEl = $('ppNote');

    const digits = (s) => String(s || '').replace(/\D+/g, '');

    function haystack(p) {
        return [p.nama, p.kontak, digits(p.kontak), p.email, p.anak.join(' ')]
            .join(' ')
            .toLowerCase();
    }

    const index = DATA.map((p) => ({ p, text: haystack(p) }));

    function el(tag, cls, text) {
        const e = document.createElement(tag);
        if (cls) e.className = cls;
        if (text !== undefined) e.textContent = text;
        return e;
    }

    function renderSelected() {
        selectedEl.innerHTML = '';
        inputsEl.innerHTML = '';

        if (selected.size === 0) {
            selectedEl.appendChild(el('span', 'pp-selected-empty', 'Belum ada orang tua dipilih.'));
        }

        selected.forEach((id) => {
            const p = byId.get(id);
            if (!p) return;

            const pill = el('span', 'pp-pill');
            pill.appendChild(el('span', '', p.nama));
            if (p.kontak) pill.appendChild(el('small', '', p.kontak));

            const x = el('button', '', '×');
            x.type = 'button';
            x.setAttribute('aria-label', 'Hapus ' + p.nama);
            x.addEventListener('click', () => toggle(id));
            pill.appendChild(x);
            selectedEl.appendChild(pill);

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'parent_ids[]';
            hidden.value = id;
            inputsEl.appendChild(hidden);
        });

        refreshSummary(selected.size);
    }

    function renderList() {
        const q = searchEl.value.trim().toLowerCase();
        const qDigits = digits(q);
        const onlyFree = freeEl.checked;

        let rows = index.filter(({ p, text }) => {
            if (onlyFree && p.anak.length > 0) return false;
            if (!q) return true;
            return text.includes(q) || (qDigits.length >= 3 && text.includes(qDigits));
        });

        const total = rows.length;
        rows = rows.slice(0, LIMIT);

        listEl.innerHTML = '';

        if (rows.length === 0) {
            listEl.appendChild(el('div', 'pp-empty', 'Orang tua tidak ditemukan. Coba kata kunci lain.'));
            noteEl.textContent = '';
            return;
        }

        rows.forEach(({ p }) => {
            const on = selected.has(p.id);

            const item = el('button', 'pp-item' + (on ? ' is-on' : ''));
            item.type = 'button';
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', on ? 'true' : 'false');

            item.appendChild(el('div', 'pp-avatar', p.nama.charAt(0).toUpperCase()));

            const body = el('div', 'pp-body');

            const name = el('div', 'pp-name');
            name.appendChild(el('span', '', p.nama));
            const dup = nameCount[p.nama.trim().toLowerCase()];
            if (dup > 1) name.appendChild(el('span', 'pp-dup', 'Nama sama (' + dup + ')'));
            body.appendChild(name);

            const meta = [p.kontak || 'Tanpa nomor WhatsApp'];
            if (p.email) meta.push(p.email);
            body.appendChild(el('div', 'pp-meta', meta.join(' · ')));

            const kids = el('div', 'pp-kids' + (p.anak.length ? '' : ' is-none'));
            if (p.anak.length) {
                kids.appendChild(el('strong', '', 'Anak lain: '));
                kids.appendChild(document.createTextNode(p.anak.join(', ')));
            } else {
                kids.textContent = 'Belum punya anak terdaftar';
            }
            body.appendChild(kids);

            item.appendChild(body);

            const tick = el('i', 'bi ' + (on ? 'bi-check-circle-fill' : 'bi-plus-circle') + ' pp-tick');
            tick.setAttribute('aria-hidden', 'true');
            item.appendChild(tick);

            item.addEventListener('click', () => toggle(p.id));
            listEl.appendChild(item);
        });

        noteEl.textContent = total > LIMIT
            ? 'Menampilkan ' + LIMIT + ' dari ' + total + ' orang tua. Ketik untuk mempersempit pencarian.'
            : total + ' orang tua ditemukan.';
    }

    function toggle(id) {
        if (selected.has(id)) selected.delete(id); else selected.add(id);
        renderSelected();
        renderList();
    }

    let timer;
    searchEl.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(renderList, 120);
    });
    freeEl.addEventListener('change', renderList);

    // Enter di kolom pencarian jangan mengirim form
    searchEl.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') e.preventDefault();
    });

    renderSelected();
    renderList();
    refreshSummary(selected.size);
})();
</script>
@endpush