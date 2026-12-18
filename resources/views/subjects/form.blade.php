@extends('layouts.app')

@section('title', $subject->exists ? 'Edit Mata Pelajaran' : 'Tambah Mata Pelajaran')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('subjects.index') }}">Mata Pelajaran</a> /
    {{ $subject->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .mf-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 280px;
            gap: 18px;
            align-items: start;
            max-width: 960px;
            margin: 0 auto;
        }

        .mf-card .form-control { min-height: 46px; border-radius: 12px; }

        .mf-suggest-title {
            margin: 22px 0 10px;
            font-size: .85rem;
            font-weight: 800;
            color: var(--navy, #17335c);
        }

        .mf-suggest { display: flex; flex-wrap: wrap; gap: 8px; }

        .mf-chip {
            padding: 6px 13px;
            border: 1px solid var(--line, #dbe3ee);
            border-radius: 999px;
            background: var(--soft, #f3f7fc);
            color: var(--navy, #17335c);
            font-size: .83rem;
            font-weight: 600;
            cursor: pointer;
            transition: border-color .12s ease, background .12s ease;
        }

        .mf-chip:hover:not(:disabled) { border-color: #9db4d6; background: #eaf0f8; }

        .mf-chip:disabled {
            opacity: .5;
            cursor: not-allowed;
            text-decoration: line-through;
        }

        .mf-warn {
            display: none;
            margin-top: 8px;
            font-size: .84rem;
            font-weight: 600;
            color: #8a6100;
        }

        .mf-warn.show { display: block; }

        .mf-info {
            margin-top: 18px;
            padding: 12px 14px;
            border-radius: 12px;
            background: #eef3fb;
            color: var(--navy, #17335c);
            font-size: .85rem;
            line-height: 1.5;
        }

        .mf-preview { padding: 0; overflow: hidden; text-align: center; }

        .mf-preview-head {
            padding: 18px 20px 48px;
            background: linear-gradient(135deg, #17335c, #2f5fa8);
            color: #fff;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .mf-preview-body { padding: 0 20px 22px; }

        .mf-preview-icon {
            width: 72px;
            height: 72px;
            margin: -36px auto 10px;
            display: grid;
            place-items: center;
            border-radius: 20px;
            background: #fff;
            border: 4px solid #fff;
            box-shadow: 0 6px 16px rgba(23, 51, 92, .18);
            color: var(--navy, #17335c);
            font-size: 1.9rem;
        }

        .mf-preview-name {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--navy, #17335c);
            overflow-wrap: anywhere;
        }

        .mf-preview-sub { font-size: .85rem; color: var(--muted, #718096); }

        @media (max-width: 767.98px) {
            .mf-layout { grid-template-columns: 1fr; }
            .mf-side { order: -1; }
        }
    </style>
@endpush

@section('content')

@php
    $saran = [
        'Matematika',
        'Bahasa Indonesia',
        'IPAS',
        'Pendidikan Pancasila',
        'Pendidikan Agama dan Budi Pekerti',
        'PJOK',
        'Seni Budaya',
        'Bahasa Inggris',
        'Muatan Lokal',
    ];
@endphp

<div class="page-head">
    <p>Nama mata pelajaran yang diubah akan ikut diperbarui pada catatan monitoring lama.</p>
</div>

<div class="mf-layout">

    <div class="card form-card mf-card">
        <div class="card-body">

            <form
                action="{{ $subject->exists ? route('subjects.update', $subject) : route('subjects.store') }}"
                method="POST"
                data-lock
            >
                @csrf
                @if($subject->exists)
                    @method('PUT')
                @endif

                <div class="form-section">
                    <h3 class="form-section-title"><i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i> Data Mata Pelajaran</h3>
                    <p class="form-section-hint">Gunakan penulisan yang seragam, misalnya Matematika atau Bahasa Inggris.</p>

                    <label class="form-label" for="name">Nama Mata Pelajaran</label>
                    <input
                        id="name" name="name" maxlength="100" required autocomplete="off"
                        class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name', $subject->name) }}"
                        placeholder="Contoh: Matematika"
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="mf-warn" id="dupWarn" role="status">
                        Mata pelajaran dengan nama ini sudah ada.
                    </div>

                    @unless($subject->exists)
                        <div class="mf-suggest-title">Saran cepat (klik untuk mengisi)</div>
                        <div class="mf-suggest" id="suggest">
                            @foreach($saran as $s)
                                <button type="button" class="mf-chip" data-name="{{ $s }}"
                                        @disabled(in_array(mb_strtolower($s), $existing, true))
                                        title="{{ in_array(mb_strtolower($s), $existing, true) ? 'Sudah ada' : 'Isi otomatis' }}">
                                    {{ $s }}
                                </button>
                            @endforeach
                        </div>
                    @endunless

                    @if($subject->exists)
                        <div class="mf-info">
                            Mapel ini dipakai pada
                            <strong>{{ $subject->assignments_count ?? 0 }} penugasan</strong>
                            dan
                            <strong>{{ $subject->developments_count ?? 0 }} catatan monitoring</strong>.
                            Perubahan nama akan ikut memperbarui catatan monitoring tersebut.
                        </div>
                    @endif
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="btnSave">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        {{ $subject->exists ? 'Simpan Perubahan' : 'Simpan Mapel' }}
                    </button>

                    <a href="{{ $subject->exists ? route('subjects.show', $subject) : route('subjects.index') }}"
                       class="btn btn-secondary">Batal</a>
                </div>
            </form>

        </div>
    </div>

    <aside class="mf-side" aria-label="Pratinjau mata pelajaran">
        <div class="card mf-preview">
            <div class="mf-preview-head">Pratinjau</div>
            <div class="mf-preview-body">
                <div class="mf-preview-icon" aria-hidden="true"><i class="bi bi-journal-bookmark-fill"></i></div>
                <div class="mf-preview-name" id="pvName">{{ old('name', $subject->name) ?: 'Nama mapel' }}</div>
                <div class="mf-preview-sub">Seperti inilah mapel tampil di daftar dan penugasan</div>
            </div>
        </div>
    </aside>

</div>

@include('partials.form-lock')

@endsection

@push('scripts')
<script>
(function () {
    const input = document.getElementById('name');
    const pv = document.getElementById('pvName');
    const warn = document.getElementById('dupWarn');
    const existing = @json($existing);

    function refresh() {
        const v = input.value.trim();
        pv.textContent = v || 'Nama mapel';
        warn.classList.toggle('show', v !== '' && existing.includes(v.toLowerCase()));
    }

    input.addEventListener('input', refresh);

    document.querySelectorAll('#suggest .mf-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            input.value = chip.dataset.name;
            refresh();
            input.focus();
        });
    });

    refresh();
})();
</script>
@endpush