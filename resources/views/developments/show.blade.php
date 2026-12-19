@extends('layouts.app')

@section('title', 'Detail Monitoring')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('developments.index') }}">Monitoring</a> /
    Detail
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .det-label { display: block; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; opacity: .65; margin-bottom: .2rem; }
        .det-text { white-space: pre-line; margin: 0 0 1.1rem; overflow-wrap: anywhere; }
        .det-box { border-radius: 10px; padding: .8rem 1rem; margin-bottom: 1.1rem; }
        .det-box.note { background: rgba(255, 193, 7, .12); }
        .det-box.tip { background: rgba(25, 135, 84, .1); }
        .det-box .det-text { margin: 0; }
        .det-info { display: flex; justify-content: space-between; gap: 1rem; padding: .55rem 0; border-bottom: 1px dashed var(--bs-border-color, #dee2e6); font-size: .9rem; }
        .det-info:last-child { border-bottom: 0; }
        .det-info span:first-child { opacity: .65; }
        .det-info span:last-child { text-align: right; font-weight: 600; overflow-wrap: anywhere; }
    </style>
@endpush

@section('content')

@php
    $tgl = $development->monitoring_date->copy()->locale('id');
@endphp

<div class="row g-4">

    {{-- KOLOM UTAMA --}}
    <div class="col-12 col-lg-8">

        <div class="card">
            <div class="card-body">

                <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
                    <div>
                        <h3 class="panel-title mb-1">{{ $development->subject }}</h3>
                        <div class="cell-muted">
                            <i class="bi bi-calendar-event" aria-hidden="true"></i>
                            {{ $tgl->translatedFormat('l, d F Y') }}
                        </div>
                    </div>

                    @if($development->video_url)
                        <span class="badge text-bg-danger">
                            <i class="bi bi-youtube" aria-hidden="true"></i> Ada video rekomendasi
                        </span>
                    @endif
                </div>

                <span class="det-label">Kemampuan yang diamati</span>
                <p class="det-text">{{ $development->ability }}</p>

                <span class="det-label">Perkembangan</span>
                <p class="det-text">{{ $development->development }}</p>

                @if($development->note)
                    <div class="det-box note">
                        <span class="det-label">Catatan</span>
                        <p class="det-text">{{ $development->note }}</p>
                    </div>
                @endif

                @if($development->suggestion)
                    <div class="det-box tip">
                        <span class="det-label">Saran belajar</span>
                        <p class="det-text">{{ $development->suggestion }}</p>
                    </div>
                @endif

                @if($development->video_url)
                    <span class="det-label">Video rekomendasi belajar</span>
                    <div style="max-width: 720px">
                        @include('developments._video', ['url' => $development->video_url, 'autoload' => true])
                    </div>
                @endif

            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <a href="{{ route('developments.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
            </a>

            @can('update', $development)
                <a href="{{ route('developments.edit', $development) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit
                </a>
            @endcan

            @can('delete', $development)
                <form action="{{ route('developments.destroy', $development) }}" method="POST"
                      data-confirm-delete data-name="{{ $development->subject }} — {{ $development->student?->name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-trash3" aria-hidden="true"></i> Hapus
                    </button>
                </form>
            @endcan
        </div>

    </div>

    {{-- KOLOM SAMPING --}}
    <div class="col-12 col-lg-4">

        <div class="card mb-4">
            <div class="card-body">
                <h3 class="panel-title">Siswa</h3>

                <div class="person mb-3">
                    <div class="person-avatar" aria-hidden="true">{{ strtoupper(mb_substr($development->student?->name ?? '?', 0, 1)) }}</div>
                    <div class="min-w-0">
                        <div class="person-name">{{ $development->student?->name ?? '-' }}</div>
                        <div class="cell-muted small">NIS {{ $development->student?->nis ?? '-' }}</div>
                    </div>
                </div>

                <div class="det-info"><span>Kelas</span><span>{{ $development->student?->classroom?->name ?? '-' }}</span></div>

                @if($development->student)
                    @can('view', $development->student)
                        <a href="{{ route('teacher.students.show', $development->student) }}" class="btn btn-secondary btn-sm mt-3">
                            <i class="bi bi-person-lines-fill" aria-hidden="true"></i> Lihat profil siswa
                        </a>
                    @endcan
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="panel-title">Informasi Monitoring</h3>

                <div class="det-info"><span>Tanggal</span><span>{{ $tgl->translatedFormat('d F Y') }}</span></div>
                <div class="det-info"><span>Hari</span><span>{{ $tgl->translatedFormat('l') }}</span></div>
                <div class="det-info"><span>Mata pelajaran</span><span>{{ $development->subject }}</span></div>
                <div class="det-info"><span>Guru</span><span>{{ $development->teacher?->nama ?? '-' }}</span></div>
                <div class="det-info">
                    <span>Video</span>
                    <span>{{ $development->video_url ? 'Ada' : 'Tidak ada' }}</span>
                </div>
                <div class="det-info">
                    <span>Dicatat pada</span>
                    <span>{{ $development->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '-' }}</span>
                </div>
            </div>
        </div>

    </div>

</div>

@include('partials.confirm-delete', ['noun' => 'monitoring'])

@endsection