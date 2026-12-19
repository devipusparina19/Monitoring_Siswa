@extends('layouts.app')

@section('title', 'Detail Siswa')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('teacher.students.index') }}">Siswa Saya</a> /
    {{ $student->name }}
@endsection

@push('styles')
    @include('partials.ui-extras')
    <style>
        .parent-item + .parent-item {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--bs-border-color, #dee2e6);
        }
        .parent-name { font-weight: 600; }
        .parent-phone {
            display: flex;
            align-items: center;
            gap: .4rem;
            margin: .25rem 0 .6rem;
            overflow-wrap: anywhere;
        }
        .parent-actions { display: flex; flex-wrap: wrap; gap: .5rem; }

        /* ---------- Video ---------- */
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

        .tl-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            margin-top: 1rem;
        }

        /* ---------- Daftar video di samping ---------- */
        .side-video {
            display: flex;
            gap: .75rem;
            align-items: flex-start;
        }

        .side-video + .side-video {
            margin-top: .9rem;
            padding-top: .9rem;
            border-top: 1px solid var(--bs-border-color, #dee2e6);
        }

        .side-video-thumb {
            flex: 0 0 96px;
            aspect-ratio: 16 / 9;
            border-radius: .5rem;
            overflow: hidden;
            background: #0f172a;
        }

        .side-video-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .side-video-title { font-weight: 600; line-height: 1.3; }
        .side-video-title a { color: inherit; text-decoration: none; }
        .side-video-title a:hover { text-decoration: underline; }
    </style>
@endpush

@section('content')

@php
    // Orang tua siswa (nama dan nomor kontak).
    $student->loadMissing(['classroom.homeroomAssignment.teacher', 'parents']);

    $namaOrtu = $student->parents->pluck('nama')->filter()->join(' & ');

    // Mapel yang boleh dimonitor guru ini pada kelas siswa ini,
    // dihitung dari penugasan terbaru (tabel teacher_assignment_subject).
    $guruId = auth()->user()->guru?->id;

    $penugasanDiKelas = $guruId
        ? \App\Models\TeacherAssignment::with(['subjects', 'subject'])
            ->where('teacher_id', $guruId)
            ->where('classroom_id', $student->classroom_id)
            ->get()
        : collect();

    $isHomeroom = $penugasanDiKelas->contains(fn ($a) => $a->isHomeroom());

    $mapelBoleh = $penugasanDiKelas
        ->flatMap(function ($a) {
            $daftar = $a->subjects;

            if ($daftar->isEmpty() && $a->subject) {
                $daftar = collect([$a->subject]);
            }

            return $daftar;
        })
        ->unique('id')
        ->sortBy('name')
        ->values();
@endphp

{{-- HERO SISWA --}}
<section class="student-hero mb-4" aria-label="Identitas siswa">

    <div class="hero-main">

        <div class="hero-avatar" aria-hidden="true">{{ strtoupper(mb_substr($student->name, 0, 1)) }}</div>

        <div class="min-w-0">
            <h2 class="hero-name">{{ $student->name }}</h2>

            <div class="chip-list">
                <span class="chip"><i class="bi bi-building" aria-hidden="true"></i> Kelas {{ $student->classroom?->name ?? '-' }}</span>
                <span class="chip"><i class="bi bi-hash" aria-hidden="true"></i> NIS {{ $student->nis }}</span>
                <span class="chip"><i class="bi bi-person" aria-hidden="true"></i> {{ $student->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>

                @if($namaOrtu !== '')
                    <span class="chip">
                        <i class="bi bi-people" aria-hidden="true"></i>
                        Anak dari {{ $namaOrtu }}
                    </span>
                @endif

                @if($student->classroom?->homeroomAssignment?->teacher)
                    <span class="chip">
                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                        Wali: {{ $student->classroom->homeroomAssignment->teacher->nama }}
                    </span>
                @endif
            </div>
        </div>

    </div>

    <div class="hero-actions">
        <a href="{{ route('developments.create', ['student' => $student->id]) }}" class="btn btn-light">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            Input Monitoring
        </a>

        <a href="{{ route('videos.create', ['student' => $student->id]) }}" class="btn btn-outline-light">
            <i class="bi bi-play-circle" aria-hidden="true"></i>
            Rekomendasi Video
        </a>
    </div>

</section>

<div class="row g-4">

    {{-- KOLOM UTAMA --}}
    <div class="col-12 col-lg-8">

        <h3 class="panel-title">Riwayat Monitoring</h3>

        @if($developments->isEmpty())

            <div class="card">
                <div class="empty-state">
                    <div class="empty-icon" aria-hidden="true"><i class="bi bi-clipboard-x"></i></div>
                    <h3>Belum ada catatan monitoring</h3>
                    <p>Catat perkembangan belajar pertama {{ $student->name }}.</p>

                    <a href="{{ route('developments.create', ['student' => $student->id]) }}" class="btn btn-primary">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        Input Monitoring
                    </a>
                </div>
            </div>

        @else

            <ol class="timeline">
                @foreach($developments as $item)

                    @php
                        // Video dari form Monitoring (tabel videos), cadangan: kolom video_url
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

                            {{-- VIDEO REKOMENDASI --}}
                            @if($youtubeId)
                                <span class="tl-label mt-3">Video rekomendasi belajar</span>

                                <div class="vid-player" data-video-id="{{ $youtubeId }}" data-title="Video {{ $item->subject }}">
                                    <img src="https://i.ytimg.com/vi/{{ $youtubeId }}/hqdefault.jpg"
                                         alt="Thumbnail video {{ $item->subject }}" loading="lazy">

                                    <button type="button" class="vid-play" aria-label="Putar video {{ $item->subject }}">
                                        <span><i class="bi bi-play-fill" aria-hidden="true"></i></span>
                                    </button>
                                </div>

                                <a href="https://www.youtube.com/watch?v={{ $youtubeId }}"
                                   target="_blank" rel="noopener noreferrer" class="small d-inline-block mt-2">
                                    Buka di YouTube <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                </a>
                            @endif

                            {{-- AKSI --}}
                            @if($item->teacher_id === $guruId || $isHomeroom)
                                <div class="tl-actions">

                                    @can('update', $item)
                                        <a href="{{ route('developments.edit', $item) }}" class="btn btn-secondary btn-sm">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            Edit
                                        </a>
                                    @endcan

                                    @can('delete', $item)
                                        <form method="POST" action="{{ route('developments.destroy', $item) }}"
                                              onsubmit="return confirm('Hapus catatan monitoring {{ $item->subject }} milik {{ $student->name }}?\n\nVideo rekomendasinya juga akan hilang, termasuk dari halaman orang tua.');">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="from" value="student">

                                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                                Hapus
                                            </button>
                                        </form>
                                    @endcan

                                </div>
                            @endif

                        </article>

                    </li>
                @endforeach
            </ol>

            @if($developmentCount > $developments->count())
                <p class="text-muted small mt-3 mb-0">
                    Menampilkan {{ $developments->count() }} catatan terbaru.
                    <a href="{{ route('developments.index', ['q' => $student->nis]) }}">Lihat semua riwayat</a>
                </p>
            @endif

        @endif

    </div>

    {{-- KOLOM SAMPING --}}
    <div class="col-12 col-lg-4">

        <div class="mini-stats mb-4">
            <div class="mini-stat">
                <span class="v">{{ $developmentCount }}</span>
                <span class="l">Catatan monitoring</span>
            </div>

            <div class="mini-stat">
                <span class="v">{{ $videoCount }}</span>
                <span class="l">Video rekomendasi</span>
            </div>

            <div class="mini-stat">
                <span class="v" style="font-size:1.05rem">{{ $lastDate ? \Illuminate\Support\Carbon::parse($lastDate)->locale('id')->translatedFormat('d M Y') : '-' }}</span>
                <span class="l">Monitoring terakhir</span>
            </div>
        </div>

        {{-- ORANG TUA --}}
        <div class="card mb-4">
            <div class="card-body">
                <h3 class="panel-title">Orang Tua</h3>

                @forelse($student->parents as $ortu)
                    @php
                        $nomorWa = \App\Models\WhatsappLog::normalizePhone($ortu->nomor_kontak);
                    @endphp

                    <div class="parent-item">
                        <div class="cell-muted small">Orang tua dari {{ $student->name }}</div>
                        <div class="parent-name">{{ $ortu->nama }}</div>

                        @if($ortu->nomor_kontak)
                            <div class="parent-phone">
                                <i class="bi bi-telephone-fill text-primary" aria-hidden="true"></i>
                                <span>{{ $ortu->nomor_kontak }}</span>
                            </div>

                            <div class="parent-actions">
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $ortu->nomor_kontak) }}" class="btn btn-secondary btn-sm">
                                    <i class="bi bi-telephone" aria-hidden="true"></i>
                                    Telepon
                                </a>

                                @if($nomorWa !== '')
                                    <a href="https://wa.me/{{ $nomorWa }}" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm">
                                        <i class="bi bi-whatsapp" aria-hidden="true"></i>
                                        WhatsApp
                                    </a>
                                @endif
                            </div>
                        @else
                            <div class="parent-phone text-muted">
                                <i class="bi bi-telephone-x" aria-hidden="true"></i>
                                <span>Nomor kontak belum diisi</span>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="info-box">
                        <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                        <span>Data orang tua belum dihubungkan ke siswa ini. Hubungi admin sekolah.</span>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <h3 class="panel-title">Mata Pelajaran yang Dapat Anda Monitor</h3>

                @if($isHomeroom && $mapelBoleh->isEmpty())
                    <div class="info-box">
                        <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
                        <span>Anda <strong>wali kelas</strong> siswa ini, sehingga dapat memonitor semua mata pelajaran.</span>
                    </div>
                @elseif($mapelBoleh->isEmpty())
                    <span class="text-muted">Belum ada penugasan mata pelajaran di kelas ini.</span>
                @else
                    @if($isHomeroom)
                        <div class="cell-muted small mb-2">Anda wali kelas siswa ini.</div>
                    @endif

                    <div class="chip-list">
                        @foreach($mapelBoleh as $mapel)
                            <span class="chip">{{ $mapel->name }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- AKTIVITAS PER MINGGU --}}
        <div class="card mb-4">
            <div class="card-body">
                <h3 class="panel-title">Aktivitas 8 Minggu Terakhir</h3>
                <p class="cell-muted small mb-3">Monitoring dilakukan seminggu sekali (tiap Jumat). Tanggal di bawah batang adalah hari Jumat pada minggu tersebut.</p>

                <div class="mini-bars" role="img" aria-label="Jumlah catatan monitoring per minggu">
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

        {{-- VIDEO REKOMENDASI --}}
        <div class="card">
            <div class="card-body">
                <h3 class="panel-title">Video Rekomendasi</h3>

                @forelse($videos as $video)
                    <div class="side-video">

                        <a class="side-video-thumb"
                           href="{{ $video->watch_url }}" target="_blank" rel="noopener noreferrer"
                           aria-label="Buka {{ $video->title }} di YouTube">
                            @if($video->thumbnail_url)
                                <img src="{{ $video->thumbnail_url }}" alt="" loading="lazy">
                            @endif
                        </a>

                        <div class="min-w-0 flex-grow-1">
                            <div class="side-video-title">
                                <a href="{{ $video->watch_url }}" target="_blank" rel="noopener noreferrer">{{ $video->title }}</a>
                            </div>

                            <small class="d-block text-muted">
                                {{ $video->material }} · {{ $video->teacher?->nama ?? '-' }}
                            </small>
                            <small class="d-block text-muted">{{ $video->created_at?->format('d-m-Y') }}</small>

                            @if(! $video->development_id && $video->teacher_id === $guruId)
                                {{-- Video dari "Rekomendasi Video" (tanpa catatan monitoring) --}}
                                <form method="POST" action="{{ route('videos.destroy', $video) }}" class="mt-1"
                                      onsubmit="return confirm('Hapus video ini? Video juga hilang dari halaman orang tua.');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="bi bi-trash" aria-hidden="true"></i> Hapus
                                    </button>
                                </form>
                            @elseif($video->development_id)
                                <small class="d-block text-muted fst-italic">Dihapus lewat catatan monitoringnya.</small>
                            @endif
                        </div>

                    </div>
                @empty
                    <span class="text-muted">Belum ada video rekomendasi.</span>
                @endforelse
            </div>
        </div>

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