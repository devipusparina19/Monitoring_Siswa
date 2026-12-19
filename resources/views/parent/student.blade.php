@extends('layouts.app')

@section('title', 'Perkembangan Anak')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / {{ $student->name }}
@endsection

@push('styles')
    @include('partials.ui-extras')

    <style>
        /* ---------- Video di dalam kartu catatan ---------- */
        .vid-player {
            position: relative;
            aspect-ratio: 16 / 9;
            max-width: 520px;
            border-radius: .75rem;
            overflow: hidden;
            background: #0f172a;
        }

        .vid-player img,
        .vid-player iframe {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            border: 0;
            object-fit: cover;
        }

        .vid-play {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            border: 0;
            background: linear-gradient(to top, rgba(15, 23, 42, .5), rgba(15, 23, 42, .05));
            color: #fff;
            cursor: pointer;
        }

        .vid-play span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: rgba(220, 38, 38, .95);
            font-size: 1.8rem;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .3);
            transition: transform .15s ease;
        }

        .vid-play:hover span { transform: scale(1.08); }
    </style>
@endpush

@section('content')

@php
    $bySubject = $student->developments->groupBy('subject')->map->count()->sortDesc();
    $latest    = $student->developments->first();

    // Jumlah video = catatan yang punya video yang valid
    $jumlahVideo = $student->developments
        ->filter(fn ($d) => $d->video?->youtube_id
            ?? \App\Models\Video::extractYoutubeId($d->video_url))
        ->count();
@endphp

{{-- PEMILIH ANAK (hanya jika punya lebih dari satu anak) --}}
@if($siblings->count() > 1)
    <nav class="switcher mb-3" aria-label="Pilih anak">
        @foreach($siblings as $sibling)
            <a href="{{ route('parent.child', $sibling) }}"
               class="switch-item {{ $sibling->id === $student->id ? 'is-active' : '' }}"
               @if($sibling->id === $student->id) aria-current="page" @endif>
                <span class="mini-avatar" aria-hidden="true">{{ strtoupper(mb_substr($sibling->name, 0, 1)) }}</span>
                {{ $sibling->name }}
            </a>
        @endforeach
    </nav>
@endif

{{-- HERO ANAK --}}
<section class="student-hero mb-4" aria-label="Identitas anak">

    <div class="hero-main">

        <div class="hero-avatar" aria-hidden="true">{{ strtoupper(mb_substr($student->name, 0, 1)) }}</div>

        <div class="min-w-0">
            <h2 class="hero-name">{{ $student->name }}</h2>

            <div class="chip-list">
                <span class="chip"><i class="bi bi-building" aria-hidden="true"></i> Kelas {{ $student->classroom?->name ?? '-' }}</span>
                <span class="chip"><i class="bi bi-hash" aria-hidden="true"></i> NIS {{ $student->nis }}</span>

                @if($student->classroom?->homeroomAssignment?->teacher)
                    <span class="chip">
                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                        Wali kelas: {{ $student->classroom->homeroomAssignment->teacher->nama }}
                    </span>
                @endif
            </div>
        </div>

    </div>

</section>

{{-- RINGKASAN --}}
<div class="mini-stats mb-4">

    <div class="mini-stat">
        <span class="v">{{ $student->developments->count() }}</span>
        <span class="l">Catatan perkembangan</span>
    </div>

    <div class="mini-stat">
        <span class="v">{{ $jumlahVideo }}</span>
        <span class="l">Video rekomendasi</span>
    </div>

    <div class="mini-stat">
        <span class="v" style="font-size:1.05rem">{{ $latest ? $latest->monitoring_date->locale('id')->translatedFormat('d M Y') : '-' }}</span>
        <span class="l">Catatan terakhir</span>
    </div>

</div>

<div class="row g-4 mb-5">

    {{-- TIMELINE --}}
    <div class="col-12 col-lg-8">

        <h3 class="panel-title">Perjalanan Belajar</h3>

        @if($student->developments->isEmpty())

            <div class="card">
                <div class="empty-state">
                    <div class="empty-icon" aria-hidden="true"><i class="bi bi-clipboard-x"></i></div>
                    <h3>Belum ada catatan perkembangan</h3>
                    <p>Catatan akan muncul di sini setelah guru menuliskan perkembangan belajar {{ \Illuminate\Support\Str::before($student->name, ' ') }}.</p>
                </div>
            </div>

        @else

            <ol class="timeline">
                @foreach($student->developments as $development)

                    @php
                        // Video milik catatan ini (tabel videos), cadangan: kolom video_url
                        $youtubeId = $development->video?->youtube_id
                            ?? \App\Models\Video::extractYoutubeId($development->video_url);
                    @endphp

                    <li class="tl-item">

                        <span class="tl-dot" aria-hidden="true"></span>

                        <article class="tl-card">

                            <div class="tl-head">
                                <div>
                                    <div class="tl-date">{{ $development->monitoring_date->locale('id')->translatedFormat('d F Y') }}</div>
                                    <div class="tl-by">dari {{ $development->teacher?->nama ?? 'Guru' }}</div>
                                </div>

                                <span class="badge text-bg-primary">{{ $development->subject }}</span>
                            </div>

                            <span class="tl-label">Yang sudah dapat dilakukan</span>
                            <p class="tl-text">{{ $development->ability }}</p>

                            <span class="tl-label">Perkembangan</span>
                            <p class="tl-text">{{ $development->development }}</p>

                            @if($development->note)
                                <div class="tl-note">
                                    <span class="tl-label">Catatan guru</span>
                                    <p class="tl-text">{{ $development->note }}</p>
                                </div>
                            @endif

                            @if($development->suggestion)
                                <div class="tl-tip">
                                    <span class="tl-label">Saran untuk belajar di rumah</span>
                                    <p class="tl-text">{{ $development->suggestion }}</p>
                                </div>
                            @endif

                            {{-- VIDEO REKOMENDASI (di dalam kartu tanggalnya) --}}
                            @if($youtubeId)
                                <span class="tl-label mt-3">Video rekomendasi belajar</span>

                                <div class="vid-player" data-video-id="{{ $youtubeId }}" data-title="Video {{ $development->subject }}">
                                    <img src="https://i.ytimg.com/vi/{{ $youtubeId }}/hqdefault.jpg"
                                         alt="Thumbnail video {{ $development->subject }}" loading="lazy">

                                    <button type="button" class="vid-play" aria-label="Putar video {{ $development->subject }}">
                                        <span><i class="bi bi-play-fill" aria-hidden="true"></i></span>
                                    </button>
                                </div>

                                <a href="https://www.youtube.com/watch?v={{ $youtubeId }}"
                                   target="_blank" rel="noopener noreferrer" class="small d-inline-block mt-2">
                                    Buka di YouTube <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                </a>
                            @endif

                        </article>

                    </li>
                @endforeach
            </ol>

        @endif

    </div>

    {{-- SAMPING --}}
    <div class="col-12 col-lg-4">

        {{-- AKTIVITAS PER MINGGU --}}
        <div class="card mb-4">
            <div class="card-body">
                <h3 class="panel-title">Aktivitas 8 Minggu Terakhir</h3>
                <p class="cell-muted small mb-3">Monitoring dilakukan seminggu sekali (tiap Jumat). Tanggal di bawah batang adalah hari Jumat pada minggu tersebut.</p>

                <div class="mini-bars" role="img" aria-label="Jumlah catatan perkembangan per minggu">
                    @foreach($activity as $row)
                        <div class="mini-bar" title="Minggu Jumat, {{ $row['label'] }}: {{ $row['count'] }} catatan">
                            <b>{{ $row['count'] }}</b>
                            <div class="bar-track">
                                <div class="bar-fill {{ $row['count'] === 0 ? 'is-zero' : '' }}" style="height: {{ $row['count'] === 0 ? 4 : $row['percent'] }}%"></div>
                            </div>
                            <small>{{ $row['label'] }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        @if($bySubject->isNotEmpty())
            <div class="card">
                <div class="card-body">
                    <h3 class="panel-title">Catatan per Mata Pelajaran</h3>

                    <div class="chip-list">
                        @foreach($bySubject as $subjectName => $total)
                            <span class="chip">{{ $subjectName }} · {{ $total }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

    </div>

</div>

@endsection

@push('scripts')
<script>
    // Klik thumbnail untuk memutar video di tempat (embed YouTube)
    document.querySelectorAll('.vid-player').forEach(function (box) {
        var button = box.querySelector('.vid-play');
        if (!button) return;

        button.addEventListener('click', function () {
            var iframe = document.createElement('iframe');
            iframe.src = 'https://www.youtube.com/embed/' + box.dataset.videoId + '?autoplay=1&rel=0';
            iframe.title = box.dataset.title;
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            iframe.allowFullscreen = true;

            box.innerHTML = '';
            box.appendChild(iframe);
        });
    });
</script>
@endpush