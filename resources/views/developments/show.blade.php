@extends('layouts.app')

@section('title', 'Detail Monitoring')

@section('content')

@php
    preg_match('~(?:youtu\.be/|v=|shorts/|embed/)([A-Za-z0-9_-]{11})~', (string) $development->video_url, $yt);
@endphp

<div class="card mb-4">
    <div class="card-header">
        {{ $development->student?->name }} · Kelas {{ $development->student?->classroom?->name ?? '-' }}
    </div>
    <div class="card-body">
        <p class="text-muted">
            {{ $development->subject }} · {{ $development->monitoring_date->format('d-m-Y') }} · {{ $development->teacher?->nama ?? '-' }}
        </p>

        @foreach (['Kemampuan' => $development->ability, 'Perkembangan' => $development->development, 'Catatan' => $development->note, 'Saran Belajar' => $development->suggestion] as $label => $isi)
            <h6 class="mt-3">{{ $label }}</h6>
            <p style="white-space: pre-line">{{ $isi ?: '-' }}</p>
        @endforeach

        @if ($development->video_url)
            <h6 class="mt-3">Video Belajar</h6>
            @isset($yt[1])
                <div class="ratio ratio-16x9 mb-2" style="max-width: 720px">
                    <iframe src="https://www.youtube.com/embed/{{ $yt[1] }}" title="Video belajar" allowfullscreen
                        referrerpolicy="strict-origin-when-cross-origin"></iframe>
                </div>
            @endisset
            <a href="{{ $development->video_url }}" target="_blank" rel="noopener">Buka di YouTube</a>
        @endif
    </div>
</div>

<a href="{{ route('developments.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>

@endsection