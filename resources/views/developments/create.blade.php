@extends('layouts.app')

@section('title', 'Input Monitoring')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('developments.index') }}">Monitoring</a> /
    Input Monitoring
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .mon-wrap { max-width: 1100px; margin-inline: auto; }

        /* ---------- Stepper ---------- */
        .steps { display: flex; align-items: center; gap: .75rem; margin-bottom: 1.25rem; flex-wrap: wrap; }
        .step { display: flex; align-items: center; gap: .6rem; font-weight: 600; opacity: .55; transition: opacity .2s; }
        .step.is-on { opacity: 1; }
        .step-num {
            width: 32px; height: 32px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            background: var(--bs-secondary-bg, #e9ecef); font-size: .9rem;
        }
        .step.is-on .step-num { background: var(--bs-primary, #0d6efd); color: #fff; }
        .step.is-done .step-num { background: #198754; color: #fff; }
        .step-line { flex: 1 1 24px; height: 2px; min-width: 24px; background: var(--bs-border-color, #dee2e6); }

        /* ---------- Kartu panel ---------- */
        .panel {
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: 16px; background: var(--bs-body-bg, #fff);
            padding: 1.25rem; margin-bottom: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .04);
        }
        .panel-h { display: flex; align-items: center; gap: .6rem; margin-bottom: 1rem; }
        .panel-h h3 { margin: 0; font-size: 1.05rem; font-weight: 700; }
        .panel-h .ico {
            width: 34px; height: 34px; border-radius: 10px; flex: 0 0 auto;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(13, 110, 253, .12); color: var(--bs-primary, #0d6efd);
        }
        .panel.is-locked .lock-cover { display: flex; }
        .lock-cover {
            display: none; align-items: center; gap: .75rem; padding: 1rem;
            border: 1px dashed var(--bs-border-color, #dee2e6); border-radius: 12px; opacity: .8;
        }

        /* ---------- Pemilih siswa ---------- */
        .pick-list {
            max-height: 340px; overflow-y: auto; border-radius: 12px;
            border: 1px solid var(--bs-border-color, #dee2e6);
        }
        .pick-item {
            display: flex; align-items: center; gap: .8rem; width: 100%; min-height: 60px;
            padding: .65rem .9rem; border: 0; border-bottom: 1px solid var(--bs-border-color, #dee2e6);
            background: transparent; text-align: left; color: inherit;
            transition: background .12s;
        }
        .pick-item:last-child { border-bottom: 0; }
        .pick-item:hover, .pick-item:focus-visible { background: rgba(13, 110, 253, .08); outline: none; }
        .pick-item.is-picked { background: rgba(13, 110, 253, .14); }
        .pick-item .info { min-width: 0; flex: 1 1 auto; }
        .pick-item .nm { font-weight: 600; overflow-wrap: anywhere; }
        .pick-item .sub { font-size: .8rem; opacity: .7; }
        .pick-item .go { opacity: .4; flex: 0 0 auto; }
        .pick-item.is-picked .go { opacity: 1; color: var(--bs-primary, #0d6efd); }
        .role-dot { font-size: .7rem; padding: .1rem .45rem; border-radius: 999px; white-space: nowrap; }
        .role-dot.wali { background: rgba(13, 110, 253, .15); color: var(--bs-primary, #0d6efd); }
        .role-dot.mapel { background: rgba(25, 135, 84, .15); color: #198754; }
        .pick-empty { padding: 1.5rem 1rem; text-align: center; opacity: .7; }

        .picked-card {
            display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;
            padding: .9rem 1rem; border-radius: 14px;
            background: linear-gradient(135deg, rgba(13, 110, 253, .12), rgba(13, 110, 253, .04));
            border: 1px solid rgba(13, 110, 253, .3);
        }
        .picked-card .nm { font-weight: 700; font-size: 1.05rem; overflow-wrap: anywhere; }
        .picked-card .btn { margin-left: auto; }

        /* ---------- Panel samping ---------- */
        .side-sticky { position: sticky; top: 1rem; }
        .sum-row { display: flex; justify-content: space-between; gap: 1rem; padding: .5rem 0; border-bottom: 1px dashed var(--bs-border-color, #dee2e6); font-size: .9rem; }
        .sum-row:last-child { border-bottom: 0; }
        .sum-row span:first-child { opacity: .65; }
        .sum-row span:last-child { font-weight: 600; text-align: right; overflow-wrap: anywhere; }
        .tip-list { margin: 0; padding-left: 1.1rem; font-size: .88rem; }
        .tip-list li { margin-bottom: .4rem; }

        /* ---------- Bar tombol ---------- */
        .action-bar { display: flex; flex-wrap: wrap; gap: .6rem; margin-top: 1.25rem; }
        .action-bar .btn { min-height: 46px; padding-inline: 1.25rem; }

        /* ---------- HP ---------- */
        @media (max-width: 991.98px) {
            .panel { padding: 1rem; border-radius: 14px; }
            .action-bar {
                position: sticky; bottom: 0; z-index: 20;
                margin: 1.25rem -1rem -1rem; padding: .8rem 1rem calc(.8rem + env(safe-area-inset-bottom, 0px));
                background: var(--bs-body-bg, #fff);
                border-top: 1px solid var(--bs-border-color, #dee2e6);
                box-shadow: 0 -4px 12px rgba(0, 0, 0, .08);
                flex-wrap: nowrap;
            }
            .action-bar .btn-primary { flex: 1 1 auto; }
        }
        @media (max-width: 575.98px) {
            .steps { gap: .5rem; }
            .step span.t { font-size: .85rem; }
            .step-line { min-width: 12px; }
            .pick-list { max-height: 300px; }
            .picked-card .btn { margin-left: 0; width: 100%; }
            .form-control, .form-select { min-height: 46px; font-size: 1rem; }
        }
    </style>
@endpush

@section('content')

@php
    $dipilihId = (int) old('student_id', $student?->id);

    // Peran guru per kelas, dikirim ke JS untuk badge Wali / Mapel
    $peranKelas = $kelasInfo->map(fn ($i) => $i['wali'] ? 'wali' : 'mapel')->all();
@endphp

<div class="mon-wrap">

    {{-- STEPPER --}}
    <div class="steps" aria-label="Langkah pengisian">
        <div class="step is-on" id="step1">
            <span class="step-num">1</span><span class="t">Pilih siswa</span>
        </div>
        <span class="step-line" aria-hidden="true"></span>
        <div class="step" id="step2">
            <span class="step-num">2</span><span class="t">Isi monitoring</span>
        </div>
    </div>

    <form action="{{ route('developments.store') }}" method="POST" data-lock id="monForm">
        @csrf
        <input type="hidden" name="student_id" id="student_id" value="{{ $dipilihId ?: '' }}">

        <div class="row g-4">

            {{-- KOLOM UTAMA --}}
            <div class="col-12 col-lg-8">

                {{-- 1. PILIH SISWA --}}
                <section class="panel" aria-labelledby="h1">
                    <div class="panel-h">
                        <span class="ico"><i class="bi bi-person-check-fill" aria-hidden="true"></i></span>
                        <h3 id="h1">Pilih siswa</h3>
                    </div>

                    @error('student_id')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror

                    <div id="pickedBar" class="picked-card" hidden>
                        <div class="person-avatar lg" id="pickedAvatar" aria-hidden="true"></div>
                        <div class="min-w-0">
                            <div class="nm" id="pickedName"></div>
                            <div class="cell-muted small" id="pickedMeta"></div>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" id="changeStudent">
                            <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Ganti siswa
                        </button>
                    </div>

                    <div id="pickerBox">
                        <div class="row g-2 mb-3">
                            <div class="col-12 col-sm-5">
                                <label class="form-label" for="pickClass">Kelas</label>
                                <select id="pickClass" class="form-select">
                                    <option value="">Semua kelas</option>
                                    @foreach($classrooms as $kelas)
                                        @php $info = $kelasInfo[$kelas->id] ?? ['wali' => false]; @endphp
                                        <option value="{{ $kelas->id }}" @selected((int) request('classroom_id') === (int) $kelas->id)>
                                            Kelas {{ $kelas->name }}{{ $info['wali'] ? ' (Wali)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-7">
                                <label class="form-label" for="pickSearch">Cari siswa</label>
                                <input id="pickSearch" type="search" class="form-control" placeholder="Ketik nama atau NIS" autocomplete="off">
                            </div>
                        </div>

                        <div class="pick-list" id="pickList" role="listbox" aria-label="Daftar siswa"></div>
                        <div class="form-text" id="pickCount" aria-live="polite"></div>
                    </div>
                </section>

                {{-- 2. ISI MONITORING --}}
                <section class="panel is-locked" id="formCard" aria-labelledby="h2">
                    <div class="panel-h">
                        <span class="ico"><i class="bi bi-journal-text" aria-hidden="true"></i></span>
                        <h3 id="h2">Isi monitoring</h3>
                    </div>

                    <div id="formLocked" class="lock-cover">
                        <i class="bi bi-lock-fill fs-4" aria-hidden="true"></i>
                        <span>Pilih siswa terlebih dahulu. Mata pelajaran menyesuaikan kelas siswa.</span>
                    </div>

                    <div id="formFields" hidden>
                        @include('developments._form')

                        @if(config('services.fonnte.enabled'))
                            <div class="info-box mt-3">
                                <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                <span id="waInfo"></span>
                            </div>
                        @endif
                    </div>

                    <div class="action-bar">
                        <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                            <i class="bi bi-check-lg" aria-hidden="true"></i> Simpan Monitoring
                        </button>
                        <a href="{{ route('developments.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                </section>

            </div>

            {{-- KOLOM SAMPING (desktop) --}}
            <div class="col-lg-4 d-none d-lg-block">
                <div class="side-sticky">

                    <section class="panel" aria-label="Ringkasan siswa">
                        <div class="panel-h">
                            <span class="ico"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                            <h3>Ringkasan</h3>
                        </div>

                        <div id="sumEmpty" class="cell-muted small">Belum ada siswa dipilih.</div>

                        <div id="sumBox" hidden>
                            <div class="sum-row"><span>Siswa</span><span id="sumName"></span></div>
                            <div class="sum-row"><span>NIS</span><span id="sumNis"></span></div>
                            <div class="sum-row"><span>Kelas</span><span id="sumClass"></span></div>
                            <div class="sum-row"><span>Peran Anda</span><span id="sumRole"></span></div>
                            <div class="sum-row"><span>Orang tua</span><span id="sumParents"></span></div>
                        </div>
                    </section>

                    <section class="panel" aria-label="Tips">
                        <div class="panel-h">
                            <span class="ico"><i class="bi bi-lightbulb-fill" aria-hidden="true"></i></span>
                            <h3>Tips</h3>
                        </div>
                        <ul class="tip-list">
                            <li>Penilaian rutin dilakukan seminggu sekali, setiap hari Jumat.</li>
                            <li>Tempel link YouTube agar video langsung tampil dan bisa dilihat orang tua.</li>
                            <li>Orang tua menerima WhatsApp berisi pemberitahuan. Isi penilaian hanya bisa dilihat di website.</li>
                        </ul>
                    </section>

                </div>
            </div>

        </div>
    </form>

</div>

@include('partials.form-lock')

<script>
(function () {
    var students = @json($students);
    var subjectsByClass = @json($subjectsByClass);
    var roleByClass = @json($peranKelas);
    var waEnabled = @json((bool) config('services.fonnte.enabled'));
    var oldSubject = @json((string) old('subject_id', ''));

    var $ = function (id) { return document.getElementById(id); };

    var hidden = $('student_id');
    var list = $('pickList');
    var count = $('pickCount');
    var search = $('pickSearch');
    var klass = $('pickClass');
    var pickerBox = $('pickerBox');
    var pickedBar = $('pickedBar');
    var formCard = $('formCard');
    var formFields = $('formFields');
    var formLocked = $('formLocked');
    var submitBtn = $('submitBtn');
    var subjectSel = $('subject_id');
    var waInfo = $('waInfo');

    var LIMIT = 50;

    function byId(id) {
        for (var i = 0; i < students.length; i++) if (students[i].id === id) return students[i];
        return null;
    }

    function roleLabel(classId) {
        return roleByClass[classId] === 'wali' ? 'Wali Kelas' : 'Guru Mapel';
    }

    function renderList() {
        var term = search.value.trim().toLowerCase();
        var cls = klass.value;
        var picked = parseInt(hidden.value, 10) || 0;

        var found = students.filter(function (s) {
            if (cls && String(s.classroom_id) !== cls) return false;
            if (!term) return true;
            return s.name.toLowerCase().indexOf(term) !== -1 || String(s.nis).toLowerCase().indexOf(term) !== -1;
        });

        list.innerHTML = '';

        if (!found.length) {
            var empty = document.createElement('div');
            empty.className = 'pick-empty';
            empty.textContent = 'Siswa tidak ditemukan.';
            list.appendChild(empty);
            count.textContent = '';
            return;
        }

        found.slice(0, LIMIT).forEach(function (s) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pick-item' + (s.id === picked ? ' is-picked' : '');
            btn.setAttribute('role', 'option');
            btn.setAttribute('aria-selected', s.id === picked ? 'true' : 'false');

            var av = document.createElement('div');
            av.className = 'person-avatar';
            av.textContent = s.name.charAt(0).toUpperCase();

            var info = document.createElement('div');
            info.className = 'info';

            var nm = document.createElement('div');
            nm.className = 'nm';
            nm.textContent = s.name;

            var sub = document.createElement('div');
            sub.className = 'sub';
            sub.textContent = 'NIS ' + s.nis + ' · Kelas ' + s.class + ' ';

            var dot = document.createElement('span');
            var isWali = roleByClass[s.classroom_id] === 'wali';
            dot.className = 'role-dot ' + (isWali ? 'wali' : 'mapel');
            dot.textContent = roleLabel(s.classroom_id);
            sub.appendChild(dot);

            info.appendChild(nm);
            info.appendChild(sub);

            var go = document.createElement('i');
            go.className = 'bi ' + (s.id === picked ? 'bi-check-circle-fill' : 'bi-chevron-right') + ' go';
            go.setAttribute('aria-hidden', 'true');

            btn.appendChild(av);
            btn.appendChild(info);
            btn.appendChild(go);
            btn.addEventListener('click', function () { choose(s.id, true); });
            list.appendChild(btn);
        });

        count.textContent = found.length > LIMIT
            ? 'Menampilkan ' + LIMIT + ' dari ' + found.length + ' siswa. Persempit dengan kelas atau pencarian.'
            : found.length + ' siswa';
    }

    function fillSubjects(s) {
        var opts = subjectsByClass[s.classroom_id] || [];
        var current = subjectSel.value || oldSubject;

        subjectSel.innerHTML = '';

        var ph = document.createElement('option');
        ph.value = '';
        ph.textContent = 'Pilih mata pelajaran';
        subjectSel.appendChild(ph);

        opts.forEach(function (m) {
            var o = document.createElement('option');
            o.value = m.id;
            o.textContent = m.name;
            subjectSel.appendChild(o);
        });

        var has = opts.some(function (m) { return String(m.id) === String(current); });

        if (has) subjectSel.value = String(current);
        else if (opts.length === 1) subjectSel.value = String(opts[0].id);
    }

    function fillWa(s) {
        if (!waEnabled || !waInfo) return;

        var withPhone = s.parents.filter(function (o) { return o.telp; });

        if (!withPhone.length) {
            waInfo.textContent = 'Belum ada nomor kontak orang tua, jadi pemberitahuan WhatsApp tidak dapat dikirim. Hubungi admin sekolah untuk melengkapi data.';
            return;
        }

        waInfo.textContent = 'Setelah disimpan, pemberitahuan WhatsApp otomatis dikirim ke: ' +
            withPhone.map(function (o) { return o.nama + ' (' + o.telp + ')'; }).join(', ') + '.';
    }

    function fillSummary(s) {
        $('sumEmpty').hidden = true;
        $('sumBox').hidden = false;
        $('sumName').textContent = s.name;
        $('sumNis').textContent = s.nis;
        $('sumClass').textContent = 'Kelas ' + s.class;
        $('sumRole').textContent = roleLabel(s.classroom_id);
        $('sumParents').textContent = s.parents.length
            ? s.parents.map(function (o) { return o.nama; }).join(' & ')
            : 'Belum ada data';
    }

    function setSteps(done) {
        $('step1').className = 'step ' + (done ? 'is-done is-on' : 'is-on');
        $('step2').className = 'step ' + (done ? 'is-on' : '');
        $('step1').querySelector('.step-num').innerHTML = done ? '<i class="bi bi-check-lg"></i>' : '1';
    }

    function choose(id, scroll) {
        var s = byId(id);
        if (!s) return;

        hidden.value = s.id;

        $('pickedAvatar').textContent = s.name.charAt(0).toUpperCase();
        $('pickedName').textContent = s.name;
        $('pickedMeta').textContent = 'NIS ' + s.nis + ' · Kelas ' + s.class + ' · ' + roleLabel(s.classroom_id);

        pickedBar.hidden = false;
        pickerBox.hidden = true;
        formLocked.hidden = true;
        formCard.classList.remove('is-locked');
        formFields.hidden = false;
        submitBtn.disabled = false;

        fillSubjects(s);
        fillWa(s);
        fillSummary(s);
        setSteps(true);
        renderList();

        if (scroll) formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    $('changeStudent').addEventListener('click', function () {
        pickerBox.hidden = false;
        search.focus();
    });

    var timer;
    search.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(renderList, 200);
    });
    klass.addEventListener('change', renderList);

    renderList();

    var start = parseInt(hidden.value, 10) || 0;
    if (start && byId(start)) choose(start, false);
})();
</script>

@endsection