@extends('layouts.app')

@section('title', 'Monitoring Perkembangan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Monitoring
@endsection

@push('styles')
@include('partials.ui-extras')
<style>
    .mn-scroll { display: flex; gap: 10px; overflow-x: auto; padding: 2px 2px 10px; scroll-snap-type: x proximity; }
    .mn-pick { flex: 0 0 auto; min-width: 132px; padding: 10px 14px; border: 1px solid var(--line, #e3e8ef); border-radius: 12px; background: #fff; color: var(--navy, #17335c); text-decoration: none; scroll-snap-align: start; }
    .mn-pick small { display: block; opacity: .75; }
    .mn-pick strong { display: block; }
    .mn-pick.is-active { background: var(--navy, #17335c); border-color: var(--navy, #17335c); color: #fff; }

    .mn-class { margin-bottom: 18px; overflow: hidden; border-left: 5px solid #0f766e; }
    .mn-class.is-wali { border-left-color: #1d4ed8; }
    .mn-head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 14px 18px; }
    .mn-head h3 { margin: 0 auto 0 0; font-size: 1.05rem; font-weight: 800; color: var(--navy, #17335c); }
    .mn-tag { padding: 3px 10px; border-radius: 999px; font-size: .78rem; font-weight: 700; background: #d9f2ee; color: #0b5d56; }
    .mn-tag.is-wali { background: #dbe7ff; color: #1e3a8a; }

    .mn-item { border-top: 1px solid var(--line, #e3e8ef); }
    .mn-item summary { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1.3fr) minmax(0, 1.3fr) 20px; gap: 12px; align-items: center; padding: 12px 18px; cursor: pointer; list-style: none; }
    .mn-item summary::-webkit-details-marker { display: none; }
    .mn-item summary:hover, .mn-item[open] summary { background: #f5f8fd; }
    .mn-item[open] summary .bi-chevron-down { transform: rotate(180deg); }
    .mn-muted { color: var(--slate, #64748b); font-size: .84rem; }
    .mn-body { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 24px; padding: 16px 18px; overflow-wrap: anywhere; }
    .mn-body p { margin: 2px 0 0; white-space: pre-line; }
    .mn-wide { grid-column: 1 / -1; }
    .mn-actions { display: flex; flex-wrap: wrap; gap: 8px; }

    .vid-player { position: relative; aspect-ratio: 16 / 9; max-width: 440px; border-radius: 12px; overflow: hidden; background: #0f172a; }
    .vid-player img, .vid-player iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; object-fit: cover; }
    .vid-play { position: absolute; inset: 0; width: 100%; border: 0; background: rgba(15, 23, 42, .3); color: #fff; font-size: 3rem; cursor: pointer; }

    @media (max-width: 767.98px) {
        .mn-item summary { grid-template-columns: minmax(0, 1fr) 20px; gap: 4px 10px; }
        .mn-item summary > span { grid-column: 1; }
        .mn-item summary > i { grid-column: 2; grid-row: 1; }
        .mn-body { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')

{{-- TAB PERAN --}}
<nav class="switcher mb-3" aria-label="Cakupan monitoring">
    @foreach(['all' => 'Semua', 'wali' => 'Wali Kelas', 'mapel' => 'Guru Mapel'] as $key => $label)
        <a href="{{ route('developments.index', array_merge(request()->except(['scope', 'page', 'tanggal', 'classroom_id']), ['scope' => $key])) }}"
           class="switch-item {{ $scope === $key ? 'is-active' : '' }}">
            {{ $label }} <span class="chip">{{ $stats[$key] }}</span>
        </a>
    @endforeach
</nav>

{{-- FILTER --}}
<form method="GET" action="{{ route('developments.index') }}" class="card mb-3">
    <div class="card-body">
        <input type="hidden" name="scope" value="{{ $scope }}">
        <div class="row g-2">
            <div class="col-12 col-lg-4">
                <input type="search" name="q" class="form-control" value="{{ request('q') }}" placeholder="Cari nama atau NIS siswa" aria-label="Cari siswa">
            </div>
            @foreach([
                ['classroom_id', 'Semua kelas', $classrooms, 'name'],
                ['subject_id', 'Semua mapel', $subjects, 'name'],
                ['teacher_id', 'Semua guru', $teachers, 'nama'],
            ] as [$field, $all, $options, $column])
                <div class="col-12 col-sm-4 col-lg-2">
                    <select name="{{ $field }}" class="form-select" aria-label="{{ $all }}">
                        <option value="">{{ $all }}</option>
                        @foreach($options as $option)
                            <option value="{{ $option->id }}" @selected(request($field) == $option->id)>{{ $option->{$column} }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
            <div class="col-12 col-lg-2">
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}" aria-label="Sejak tanggal" title="Sejak tanggal">
            </div>
            <div class="col-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Terapkan</button>
                <a href="{{ route('developments.index') }}" class="btn btn-secondary">Reset</a>
                <a href="{{ route('developments.create') }}" class="btn btn-primary ms-sm-auto"><i class="bi bi-plus-lg"></i> Input Monitoring</a>
            </div>
        </div>
    </div>
</form>

@if($dates->isEmpty())

    <div class="card">
        <div class="empty-state">
            <h3>Belum ada catatan monitoring</h3>
            <p>Ubah filter atau tambahkan catatan baru.</p>
        </div>
    </div>

@else

    {{-- TOMBOL TANGGAL --}}
    <nav class="mn-scroll" aria-label="Pilih tanggal monitoring">
        @foreach($dates as $date)
            @php $day = \Illuminate\Support\Carbon::parse($date->tgl)->locale('id'); @endphp
            <a href="{{ request()->fullUrlWithQuery(['tanggal' => $date->tgl]) }}"
               class="mn-pick {{ $date->tgl === $selectedDate ? 'is-active' : '' }}"
               @if($date->tgl === $selectedDate) aria-current="date" @endif>
                <small>{{ $day->translatedFormat('l') }}</small>
                <strong>{{ $day->translatedFormat('d M Y') }}</strong>
                <small>{{ $date->total }} catatan</small>
            </a>
        @endforeach
    </nav>

    <div class="mb-3">{{ $dates->links() }}</div>

    <p class="mn-muted">
        {{ \Illuminate\Support\Carbon::parse($selectedDate)->locale('id')->translatedFormat('l, d F Y') }}.
        Klik nama siswa untuk melihat isinya.
    </p>

    @foreach($groups as $classroomId => $items)
        @php $info = $kelasInfo->get($classroomId); @endphp

        <section class="card mn-class {{ $info && $info['wali'] ? 'is-wali' : '' }}">
            <div class="mn-head">
                <h3>Kelas {{ $items->first()->student->classroom?->name ?? '-' }}</h3>
                @if($info && $info['wali'])
                    <span class="mn-tag is-wali">Anda wali kelas</span>
                @endif
                @if($info && $info['mapel'])
                    <span class="mn-tag">Anda mengajar: {{ implode(', ', $info['mapel']) }}</span>
                @endif
                <span class="mn-muted">{{ $items->count() }} catatan</span>
            </div>

            @foreach($items as $item)
                @php $youtubeId = $item->video?->youtube_id ?? \App\Models\Video::extractYoutubeId($item->video_url); @endphp

                <details class="mn-item">
                    <summary>
                        <span><strong>{{ $item->student->name }}</strong> <span class="mn-muted">NIS {{ $item->student->nis }}</span></span>
                        <span><span class="badge text-bg-primary">{{ $item->subject }}</span>
                            @if($youtubeId) <i class="bi bi-youtube text-danger" title="Ada video"></i> @endif
                        </span>
                        <span class="mn-muted">oleh {{ $item->teacher?->nama ?? 'Guru' }}</span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </summary>

                    <div class="mn-body">
                        @foreach([
                            'Kemampuan yang diamati' => $item->ability,
                            'Perkembangan' => $item->development,
                            'Catatan' => $item->note,
                            'Saran belajar' => $item->suggestion,
                        ] as $label => $text)
                            @if($text)
                                <div><strong class="mn-muted">{{ $label }}</strong><p>{{ $text }}</p></div>
                            @endif
                        @endforeach

                        @if($youtubeId)
                            <div class="mn-wide">
                                <div class="vid-player" data-video-id="{{ $youtubeId }}">
                                    <img src="https://i.ytimg.com/vi/{{ $youtubeId }}/hqdefault.jpg" alt="Video {{ $item->subject }}" loading="lazy">
                                    <button type="button" class="vid-play" aria-label="Putar video"><i class="bi bi-play-circle-fill"></i></button>
                                </div>
                                <a href="https://www.youtube.com/watch?v={{ $youtubeId }}" target="_blank" rel="noopener noreferrer" class="small">Buka di YouTube</a>
                            </div>
                        @endif

                        <div class="mn-wide mn-actions">
                            <a href="{{ route('teacher.students.show', $item->student) }}" class="btn btn-secondary btn-sm">Profil siswa</a>
                            <a href="{{ route('developments.show', $item) }}" class="btn btn-secondary btn-sm">Detail</a>
                            @can('update', $item)
                                <a href="{{ route('developments.edit', $item) }}" class="btn btn-secondary btn-sm">Edit</a>
                            @endcan
                            @can('delete', $item)
                                <form method="POST" action="{{ route('developments.destroy', $item) }}"
                                      onsubmit="return confirm('Hapus catatan ini? Video rekomendasinya juga ikut terhapus.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Hapus</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </details>
            @endforeach
        </section>
    @endforeach

@endif

@endsection

@push('scripts')
<script>
    document.querySelectorAll('.vid-player').forEach(function (box) {
        box.querySelector('.vid-play').addEventListener('click', function () {
            const frame = document.createElement('iframe');
            frame.src = 'https://www.youtube.com/embed/' + box.dataset.videoId + '?autoplay=1&rel=0';
            frame.title = 'Video belajar';
            frame.allow = 'autoplay; encrypted-media; picture-in-picture';
            frame.referrerPolicy = 'strict-origin-when-cross-origin';
            frame.allowFullscreen = true;
            box.replaceChildren(frame);
        });
    });

    // Tombol tanggal yang aktif selalu terlihat di layar HP
    const active = document.querySelector('.mn-pick.is-active');
    if (active) active.parentElement.scrollLeft = active.offsetLeft - active.parentElement.offsetLeft;
</script>
@endpush