@extends('layouts.app')

@section('title', $classroom->exists ? 'Edit Kelas' : 'Tambah Kelas')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('classrooms.index') }}">Data Kelas</a> /
    {{ $classroom->exists ? 'Edit' : 'Tambah' }}
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .cf-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 280px;
            gap: 18px;
            align-items: start;
            max-width: 900px;
            margin: 0 auto;
        }

        .cf-card .form-control { min-height: 46px; border-radius: 12px; }

        .cf-preview { padding: 0; overflow: hidden; text-align: center; }

        .cf-preview-head {
            padding: 18px 20px 48px;
            background: linear-gradient(135deg, #17335c, #2f5fa8);
            color: #fff;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .cf-preview-body { padding: 0 20px 22px; }

        .cf-preview-icon {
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

        .cf-preview-name {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--navy, #17335c);
            overflow-wrap: anywhere;
        }

        .cf-preview-sub { font-size: .85rem; color: var(--muted, #718096); }

        @media (max-width: 767.98px) {
            .cf-layout { grid-template-columns: 1fr; }
            .cf-side { order: -1; }
        }
    </style>
@endpush

@section('content')

<div class="page-head">
    <p>Gunakan nama kelas yang singkat dan unik, misalnya V atau 5A.</p>
</div>

<div class="cf-layout">

    <div class="card form-card cf-card">
        <div class="card-body">

            <form
                action="{{ $classroom->exists ? route('classrooms.update', $classroom) : route('classrooms.store') }}"
                method="POST"
                data-lock
            >
                @csrf
                @if($classroom->exists)
                    @method('PUT')
                @endif

                <div class="form-section">
                    <h3 class="form-section-title"><i class="bi bi-building" aria-hidden="true"></i> Data Kelas</h3>
                    <p class="form-section-hint">Nama kelas tidak boleh sama dengan kelas lain.</p>

                    <label class="form-label" for="name">Nama Kelas</label>
                    <input
                        id="name" name="name" maxlength="50" required autocomplete="off"
                        class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name', $classroom->name) }}"
                        placeholder="Contoh: V atau 5A"
                    >
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        {{ $classroom->exists ? 'Simpan Perubahan' : 'Simpan Kelas' }}
                    </button>

                    <a href="{{ $classroom->exists ? route('classrooms.show', $classroom) : route('classrooms.index') }}"
                       class="btn btn-secondary">Batal</a>
                </div>
            </form>

        </div>
    </div>

    <aside class="cf-side" aria-label="Pratinjau kelas">
        <div class="card cf-preview">
            <div class="cf-preview-head">Pratinjau</div>
            <div class="cf-preview-body">
                <div class="cf-preview-icon" aria-hidden="true"><i class="bi bi-building"></i></div>
                <div class="cf-preview-name" id="pvName">Kelas {{ old('name', $classroom->name) ?: '...' }}</div>
                <div class="cf-preview-sub">Seperti inilah nama kelas tampil di daftar</div>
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

    function refresh() {
        const v = input.value.trim();
        pv.textContent = 'Kelas ' + (v || '...');
    }

    input.addEventListener('input', refresh);
    refresh();
})();
</script>
@endpush