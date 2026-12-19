@extends('layouts.app')

@section('title', 'Monitoring Perkembangan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Monitoring
@endsection

@push('styles')
    @include('partials.ui-extras')

    <style>
        .class-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            padding: .75rem 1rem;
            margin: 1.75rem 0 1rem;
            border-left: 4px solid var(--bs-primary, #0d6efd);
            border-radius: .75rem;
            background: rgba(13, 110, 253, .06);
        }

        .class-head:first-of-type { margin-top: 0; }

        .class-title {
            display: flex;
            align-items: center;
            gap: .5rem;
            margin: 0;
            font-size: 1rem;
            font-weight: 700;
        }

        .stu-name { font-weight: 700; }
        .stu-name a { color: inherit; text-decoration: none; }
        .stu-name a:hover { text-decoration: underline; }

        .vid-player {
            position: relative;
            aspect-ratio: 16 / 9;
            max-width: 480px;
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
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: rgba(220, 38, 38, .95);
            font-size: 1.7rem;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .3);
        }

        .tl-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            margin-top: 1rem;
        }
    </style>
@endpush

@section('content')

@php
    $tabs = [
        'all'   => ['label' => 'Semua',        'icon' => 'bi-grid'],
        'wali'  => ['label' => 'Wali Kelas',   'icon' => 'bi-person-badge'],
        'mapel' => ['label' => 'Guru Mapel',   'icon' => 'bi-journal-bookmark'],
    ];

    // Kelompokkan catatan per kelas (urutan sudah per kelas dari controller)
    $groups = $developments->getCollection()
        ->groupBy(fn ($item) => $item->student?->classroom?->name ?? 'Tanpa kelas');

    $guruId = auth()->user()->guru?->id;
@endphp

{{-- TAB --}}
<nav class="switcher mb-3" aria-label="Cakupan monitoring">
    @foreach($tabs as $key => $tab)
        <a href="{{ route('developments.index', array_merge(request()->except(['scope', 'page']), ['scope' => $key])) }}"
           class="switch-item {{ $scope === $key ? 'is-active' : '' }}"
           @if($scope === $key) aria-current="page" @endif>
            <i class="bi {{ $tab['icon'] }}" aria-hidden="true"></i>
            {{ $tab['label'] }}
            <span class="chip">{{ $stats[$key] ?? 0 }}</span>
        </a>
    @endforeach
</nav>

{{-- FILTER --}}
<form method="GET" action="{{ route('developments.index') }}" class="card mb-4">
    <div class="card-body">
        <input type="hidden" name="scope" value="{{ $scope }}">

        <div class="row g-3 align-items-end">

            <div class="col-12 col-md-4">
                <label for="q" class="form-label">Cari siswa</label>
                <input type="search" id="q" name="q" class="form-control"
                       value="{{ request('q') }}" placeholder="Nama atau NIS">
            </div>

            <div class="col-6 col-md-2">
                <label for="classroom_id" class="form-label">Kelas</label>
                <select id="classroom_id" name="classroom_id" class="form-select">
                    <option value="">Semua</option>
                    @foreach($classrooms as $classroom)
                        <option value="{{ $classroom->id }}" @selected(request('classroom_id') == $classroom->id)>
                            {{ $classroom->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="subject_id" class="form-label">Mapel</label>
                <select id="subject_id" name="subject_id" class="form-select">
                    <option value="">Semua</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" @selected(request('subject_id') == $subject->id)>
                            {{ $subject->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="teacher_id" class="form-label">Guru</label>
                <select id="teacher_id" name="teacher_id" class="form-select">
                    <option value="">Semua</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected(request('teacher_id') == $teacher->id)>
                            {{ $teacher->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="date_from" class="form-label">Sejak</label>
                <input type="date" id="date_from" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>

            <div class="col-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-search" aria-hidden="true"></i> Terapkan
                </button>

                <a href="{{ route('developments.index') }}" class="btn btn-secondary">Reset</a>

                <a href="{{ route('developments.create') }}" class="btn btn-primary ms-md-auto">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Input Monitoring
                </a>
            </div>

        </div>
    </div>
</form>

@if($developments->isEmpty())

    <div class="card">
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-clipboard-x"></i></div>
            <h3>Belum ada catatan monitoring</h3>
            <p>Catatan yang sesuai filter akan muncul di sini.</p>

            <a href="{{ route('developments.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Input Monitoring
            </a>
        </div>
    </div>

@else

    <p class="text-muted small mb-3">
        Menampilkan {{ $developments->firstItem() }}-{{ $developments->lastItem() }}
        dari {{ $developments->total() }} catatan
    </p>

    @foreach($groups as $className => $items)

        @php
            $info = $kelasInfo->first(fn ($v, $k) => (int) $k === (int) ($items->first()->student?->classroom_id));
        @endphp

        {{-- KEPALA KELAS --}}
        <div class="class-head">
            <h3 class="class-title">
                <i class="bi bi-building" aria-hidden="true"></i>
                Kelas {{ $className }}
            </h3>

            <div class="chip-list m-0">
                @if($info && $info['wali'])
                    <span class="chip"><i class="bi bi-person-badge" aria-hidden="true"></i> Wali Kelas</span>
                @endif

                @if($info && ! empty($info['mapel']))
                    <span class="chip">Mapel: {{ implode(', ', $info['mapel']) }}</span>
                @endif

                <span class="chip">{{ $items->count() }} catatan</span>
            </div>
        </div>

        {{-- TIMELINE --}}
        <ol class="timeline">
            @foreach($items as $item)

                @php
                    $youtubeId = $item->video?->youtube_id
                        ?? \App\Models\Video::extractYoutubeId($item->video_url);
                @endphp

                <li class="tl-item">

                    <span class="tl-dot" aria-hidden="true"></span>

                    <article class="tl-card">

                        <div class="tl-head">
                            <div>
                                <div class="tl-date">{{ $item->monitoring_date->locale('id')->translatedFormat('d F Y') }}</div>
                                <div class="tl-by">oleh {{ $item->teacher?->nama ?? 'Guru' }}</div>
                            </div>

                            <span class="badge text-bg-primary">{{ $item->subject }}</span>
                        </div>

                        <div class="chip-list mb-3">
                            <span class="chip stu-name">
                                <i class="bi bi-person" aria-hidden="true"></i>
                                <a href="{{ route('teacher.students.show', $item->student) }}">{{ $item->student?->name }}</a>
                            </span>

                            <span class="chip">
                                <i class="bi bi-hash" aria-hidden="true"></i> NIS {{ $item->student?->nis }}
                            </span>

                            @if($youtubeId)
                                <span class="chip is-primary">
                                    <i class="bi bi-youtube" aria-hidden="true"></i> Ada video
                                </span>
                            @endif
                        </div>

                        <span class="tl-label">Kemampuan yang diamati</span>
                        <p class="tl-text">{{ $item->ability }}</p>

                        <span class="tl-label">Perkembangan</span>
                        <p class="tl-text">{{ $item->development }}</p>

                        @if($item->note)
                            <div class="tl-note">
                                <span class="tl-label">Catatan</span>
                                <p class="tl-text">{{ $item->note }}</p>
                            </div>
                        @endif

                        @if($item->suggestion)
                            <div class="tl-tip">
                                <span class="tl-label">Saran belajar</span>
                                <p class="tl-text">{{ $item->suggestion }}</p>
                            </div>
                        @endif

                        @if($youtubeId)
                            <span class="tl-label mt-3">Video rekomendasi belajar</span>

                            <div class="vid-player" data-video-id="{{ $youtubeId }}" data-title="Video {{ $item->subject }}">
                                <img src="https://i.ytimg.com/vi/{{ $youtubeId }}/hqdefault.jpg"
                                     alt="Thumbnail video {{ $item->subject }}" loading="lazy">

                                <button type="button" class="vid-play" aria-label="Putar video">
                                    <span><i class="bi bi-play-fill" aria-hidden="true"></i></span>
                                </button>
                            </div>

                            <a href="https://www.youtube.com/watch?v={{ $youtubeId }}"
                               target="_blank" rel="noopener noreferrer" class="small d-inline-block mt-2">
                                Buka di YouTube <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                            </a>
                        @endif

                        {{-- AKSI --}}
                        <div class="tl-actions">
                            <a href="{{ route('developments.show', $item) }}" class="btn btn-secondary btn-sm">
                                <i class="bi bi-eye" aria-hidden="true"></i> Detail
                            </a>

                            @can('update', $item)
                                <a href="{{ route('developments.edit', $item) }}" class="btn btn-secondary btn-sm">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i> Edit
                                </a>
                            @endcan

                            @can('delete', $item)
                                <form method="POST" action="{{ route('developments.destroy', $item) }}"
                                      onsubmit="return confirm('Hapus catatan monitoring {{ $item->student?->name }} ({{ $item->subject }})?\n\nVideo rekomendasi dan catatan ini juga akan hilang dari halaman orang tua.');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-trash" aria-hidden="true"></i> Hapus
                                    </button>
                                </form>
                            @endcan
                        </div>

                    </article>

                </li>

            @endforeach
        </ol>

    @endforeach

    <div class="mt-4">
        {{ $developments->links() }}
    </div>

@endif

<script>
    // Klik thumbnail untuk memutar video di tempat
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

@endsection