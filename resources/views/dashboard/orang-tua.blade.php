@extends('layouts.app')

@section('title', 'Dashboard Orang Tua')

{{-- Halaman ini punya pembuka sendiri, jadi banner sambutan layout dimatikan --}}
@section('no_welcome', '1')

@push('styles')
    @include('partials.ui-extras')
    <style>

        /* Class tambahan berawalan "px-". Gaya dibuat besar dan jelas karena
           banyak orang tua membuka halaman ini lewat HP. Tidak ada animasi. */

        .px-hero { margin-bottom: 28px; padding: 28px 32px; border-radius: var(--r-lg, 16px); color: #fff; background: var(--navy, #17365D); display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 24px; align-items: center; }
        .px-pill { display: inline-flex; align-items: center; gap: 7px; margin-bottom: 12px; padding: 5px 12px; border-radius: 999px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22); font-size: 13px; font-weight: 600; }
        .px-hero h2 { margin: 0 0 6px; font-size: clamp(22px, 2.4vw, 30px); line-height: 1.25; font-weight: 700; color: #fff; }
        .px-hero p { margin: 0; max-width: 540px; font-size: 16px; line-height: 1.7; color: rgba(255,255,255,.92); }

        .px-hero-stats { display: flex; gap: 10px; }
        .px-hero-stat { min-width: 96px; padding: 14px 16px; border-radius: 12px; text-align: center; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22); }
        .px-hero-stat strong { display: block; font-size: 26px; line-height: 1; font-weight: 700; font-variant-numeric: tabular-nums; }
        .px-hero-stat span { display: block; margin-top: 6px; font-size: 12.5px; font-weight: 600; opacity: .92; }

        .px-head { margin-bottom: 14px; }
        .px-title { margin: 0; font-size: 19px; font-weight: 700; }
        .px-sub { margin: 2px 0 0; font-size: 14px; color: var(--bs-secondary-color, #6c757d); }

        /* Kartu anak: seluruh kartu dapat diklik (tanpa tombol terpisah) */
        .px-child { position: relative; display: flex; flex-direction: column; height: 100%; overflow: hidden; border-radius: .9rem; }
        .px-child::before { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: #426789; }
        .px-child:focus-within { outline: 3px solid rgba(66,103,137,.45); outline-offset: 2px; }
        @media (hover: hover) { .px-child:hover { border-color: #426789; } }

        .px-status { display: flex; gap: 12px; align-items: flex-start; margin: 18px 0 0; padding: 14px 16px; border-radius: .8rem; background: rgba(31,122,85,.08); border: 1px solid rgba(31,122,85,.22); }
        .px-status.is-empty { background: rgba(66,103,137,.06); border-color: rgba(66,103,137,.2); }
        .px-status-ic { flex: 0 0 36px; width: 36px; height: 36px; display: grid; place-items: center; border-radius: 10px; background: #fff; color: #1F7A55; font-size: 17px; }
        .px-status.is-empty .px-status-ic { color: #426789; }
        .px-status small { display: block; font-size: .76rem; font-weight: 700; letter-spacing: .03em; text-transform: uppercase; color: var(--bs-secondary-color, #6c757d); }
        .px-status strong { display: block; margin: 2px 0; font-size: 1rem; }
        .px-status p { margin: 0; font-size: .92rem; line-height: 1.55; color: var(--bs-secondary-color, #6c757d); }

        .px-open { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: auto; padding-top: 16px; font-weight: 700; font-size: .98rem; color: #17365D; text-decoration: none; }
        .px-open::after { content: ""; position: absolute; inset: 0; }   /* membuat seluruh kartu menjadi area klik */
        .px-open:hover { color: #17365D; text-decoration: underline; }

        /* Perkembangan terbaru */
        .px-timeline { list-style: none; margin: 0; padding: 0; }
        .px-tl { position: relative; display: flex; gap: 14px; padding: 0 0 18px; }
        .px-tl:last-child { padding-bottom: 0; }
        .px-tl::before { content: ""; position: absolute; left: 19px; top: 40px; bottom: 0; width: 2px; background: #D5E0EA; }
        .px-tl:last-child::before { display: none; }
        .px-tl-ic { flex: 0 0 40px; width: 40px; height: 40px; display: grid; place-items: center; border-radius: 50%; background: #EAF1F7; color: #426789; font-size: 17px; }
        .px-tl-body { flex: 1; min-width: 0; padding: 12px 16px; border-radius: .8rem; background: rgba(66,103,137,.06); }
        .px-tl-top { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin-bottom: 4px; }
        .px-tl-top strong { font-size: .98rem; }
        .px-tl-when { margin-left: auto; font-size: .8rem; font-weight: 600; color: var(--bs-secondary-color, #6c757d); }
        .px-tl-body p { margin: 6px 0 0; font-size: .95rem; line-height: 1.6; color: var(--bs-secondary-color, #6c757d); }

        /* Panduan */
        .px-guide { height: 100%; padding: 20px; border-radius: .9rem; border: 1px solid var(--bs-border-color, #dee2e6); background: var(--bs-body-bg, #fff); }
        .px-guide-ic { width: 46px; height: 46px; display: grid; place-items: center; margin-bottom: 12px; border-radius: 12px; background: var(--tint); color: var(--tone); font-size: 21px; }
        .px-guide strong { display: block; margin-bottom: 4px; font-size: 1.02rem; }
        .px-guide p { margin: 0; font-size: .93rem; line-height: 1.65; color: var(--bs-secondary-color, #6c757d); }

        @media (max-width: 767px) {
            .px-hero { grid-template-columns: 1fr; padding: 22px 20px; }
            .px-hero-stats { width: 100%; }
            .px-hero-stat { flex: 1; min-width: 0; padding: 12px 8px; }
            .px-tl-when { margin-left: 0; width: 100%; }
        }
    </style>
@endpush


@section('content')

@php
    // Video terbaru dari semua anak (maksimal 4 agar halaman tetap ringan)
    $videoItems = [];

    foreach ($children as $child) {
        foreach ($child->videos as $video) {
            $videoItems[] = ['video' => $video, 'child' => $child];
        }
    }

    usort($videoItems, fn ($a, $b) => $b['video']->created_at <=> $a['video']->created_at);
    $totalVideo = count($videoItems);
    $videoItems = array_slice($videoItems, 0, 4);

    // Perkembangan terbaru dari semua anak, diurutkan dari yang terbaru (maksimal 5)
    $kabar = [];

    foreach ($children as $child) {
        foreach ($child->developments as $dev) {
            $kabar[] = ['dev' => $dev, 'child' => $child];
        }
    }

    usort($kabar, fn ($a, $b) => $b['dev']->monitoring_date <=> $a['dev']->monitoring_date);
    $totalCatatan = count($kabar);
    $kabar = array_slice($kabar, 0, 5);
@endphp


{{-- ===================== PEMBUKA ===================== --}}
<header class="px-hero">

    <div>
        <span class="px-pill"><i class="bi bi-calendar3" aria-hidden="true"></i> <span id="pxDate">Hari ini</span></span>

        <h2><span id="greeting">Selamat datang,</span> {{ auth()->user()->name }}</h2>
        <p>Pantau perkembangan belajar putra-putri Anda, lengkap dengan catatan dari guru dan video pembelajaran.</p>
    </div>

    <div class="px-hero-stats" aria-label="Ringkasan">
        <div class="px-hero-stat"><strong>{{ $children->count() }}</strong><span>Anak</span></div>
        <div class="px-hero-stat"><strong>{{ $totalCatatan }}</strong><span>Catatan</span></div>
        <div class="px-hero-stat"><strong>{{ $totalVideo }}</strong><span>Video</span></div>
    </div>

</header>


{{-- ===================== DATA ANAK ===================== --}}
<section class="mb-5" aria-labelledby="anakTitle">

    <div class="px-head">
        <h3 class="px-title" id="anakTitle">{{ $children->count() > 1 ? 'Pilih Anak' : 'Data Anak' }}</h3>
        <p class="px-sub">Pilih kartu anak untuk melihat catatan perkembangan secara lengkap.</p>
    </div>

    <div class="row g-4">

        @forelse($children as $child)

            @php($latest = $child->developments->first())

            <div class="col-12 col-md-6">

                <div class="card px-child">
                    <div class="card-body d-flex flex-column">

                        <div class="d-flex align-items-center gap-3">

                            <div class="person-avatar lg" aria-hidden="true">{{ strtoupper(mb_substr($child->name, 0, 1)) }}</div>

                            <div class="min-w-0">
                                <h4 class="mb-2">{{ $child->name }}</h4>
                                <div class="chip-list">
                                    <span class="chip is-primary">Kelas {{ $child->classroom?->name ?? '-' }}</span>
                                    <span class="chip">NIS {{ $child->nis }}</span>
                                </div>
                            </div>

                        </div>

                        {{-- Catatan terakhir dari guru --}}
                        @if($latest)
                            <div class="px-status">
                                <span class="px-status-ic" aria-hidden="true"><i class="bi bi-journal-text"></i></span>
                                <div class="min-w-0">
                                    <small>Catatan terakhir · {{ $latest->monitoring_date->locale('id')->diffForHumans() }}</small>
                                    <strong>{{ $latest->subject }}</strong>
                                    <p>{{ \Illuminate\Support\Str::limit($latest->development, 110) }}</p>
                                </div>
                            </div>
                        @else
                            <div class="px-status is-empty">
                                <span class="px-status-ic" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
                                <div>
                                    <small>Catatan terakhir</small>
                                    <strong>Belum ada catatan</strong>
                                    <p>Catatan perkembangan akan tampil di sini setelah guru mengisinya.</p>
                                </div>
                            </div>
                        @endif

                        <dl class="child-facts mb-0">
                            <div>
                                <dt>Catatan perkembangan</dt>
                                <dd>{{ $child->developments->count() }}</dd>
                            </div>
                            <div>
                                <dt>Monitoring terakhir</dt>
                                <dd>
                                    @if($latest)
                                        {{ $latest->monitoring_date->locale('id')->translatedFormat('d M Y') }}
                                    @else
                                        Belum ada
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt>Video rekomendasi</dt>
                                <dd>{{ $child->videos->count() }}</dd>
                            </div>
                        </dl>

                        <a href="{{ route('parent.child', $child) }}" class="px-open">
                            <span>Lihat catatan lengkap {{ \Illuminate\Support\Str::before($child->name, ' ') }}</span>
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>

                    </div>
                </div>

            </div>

        @empty

            <div class="col-12">
                <div class="card">
                    <div class="empty-state">
                        <div class="empty-icon" aria-hidden="true"><i class="bi bi-person-x"></i></div>
                        <h3>Data anak belum tersedia</h3>
                        <p>Silakan hubungi admin sekolah agar data anak Anda dihubungkan dengan akun ini.</p>
                    </div>
                </div>
            </div>

        @endforelse

    </div>

</section>


{{-- ===================== PERKEMBANGAN TERBARU ===================== --}}
@if(count($kabar))
<section class="mb-5" aria-labelledby="kabarTitle">

    <div class="px-head">
        <h3 class="px-title" id="kabarTitle">Perkembangan Terbaru dari Guru</h3>
        <p class="px-sub">Catatan perkembangan belajar yang paling baru.</p>
    </div>

    <div class="card">
        <div class="card-body">

            <ol class="px-timeline">
                @foreach($kabar as $row)
                    @php($dev = $row['dev'])

                    <li class="px-tl">
                        <span class="px-tl-ic" aria-hidden="true"><i class="bi bi-journal-text"></i></span>

                        <div class="px-tl-body">
                            <div class="px-tl-top">
                                <strong>{{ $row['child']->name }}</strong>
                                <span class="badge text-bg-primary">{{ $dev->subject }}</span>
                                <span class="px-tl-when">{{ $dev->monitoring_date->locale('id')->translatedFormat('d M Y') }}</span>
                            </div>
                            <p>{{ \Illuminate\Support\Str::limit($dev->development, 140) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

        </div>
    </div>

</section>
@endif


{{-- ===================== VIDEO TERBARU ===================== --}}
<section class="mb-5" aria-labelledby="videoTitle">

    <div class="px-head">
        <h3 class="px-title" id="videoTitle">Video Pembelajaran Terbaru</h3>
        <p class="px-sub">Video pilihan guru untuk mendukung belajar anak di rumah.</p>
    </div>

    @if(count($videoItems))

        <div class="row g-4">

            @foreach($videoItems as $item)

                @php($video = $item['video'])

                <div class="col-12 col-md-6">

                    <div class="card h-100">
                        <div class="card-body">

                            @if($video->youtube_id)

                                <div class="video-frame">
                                    <iframe
                                        src="https://www.youtube.com/embed/{{ $video->youtube_id }}"
                                        title="{{ $video->title }}"
                                        loading="lazy"
                                        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen>
                                    </iframe>
                                </div>

                            @else

                                <div class="video-frame is-fallback">
                                    <div>
                                        <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                                        Tautan video tidak dapat ditampilkan.
                                    </div>
                                </div>

                            @endif

                            <div class="video-title">{{ $video->title }}</div>

                            <div class="chip-list">
                                <span class="chip is-primary"><i class="bi bi-bookmark-fill" aria-hidden="true"></i> {{ $video->material }}</span>
                                @if($children->count() > 1)
                                    <span class="chip"><i class="bi bi-person" aria-hidden="true"></i> {{ $item['child']->name }}</span>
                                @endif
                            </div>

                            @if($video->description)
                                <p class="text-muted mt-3 mb-0">{{ $video->description }}</p>
                            @endif

                        </div>
                    </div>

                </div>

            @endforeach

        </div>

    @else

        <div class="card">
            <div class="empty-state">
                <div class="empty-icon" aria-hidden="true"><i class="bi bi-play-circle"></i></div>
                <h3>Belum ada video pembelajaran</h3>
                <p>Guru belum merekomendasikan video pembelajaran untuk anak Anda.</p>
            </div>
        </div>

    @endif

</section>


{{-- ===================== PANDUAN ===================== --}}
<section aria-labelledby="panduanTitle">

    <div class="px-head">
        <h3 class="px-title" id="panduanTitle">Fungsi Halaman Ini</h3>
    </div>

    <div class="row g-3 g-xl-4">

        <div class="col-12 col-md-4">
            <div class="px-guide" style="--tone:#426789; --tint:#EAF1F7">
                <div class="px-guide-ic" aria-hidden="true"><i class="bi bi-clipboard2-check-fill"></i></div>
                <strong>Melihat perkembangan anak</strong>
                <p>Membaca catatan perkembangan belajar yang ditulis guru, lengkap dengan saran belajar di rumah.</p>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="px-guide" style="--tone:#17365D; --tint:#E3EBF3">
                <div class="px-guide-ic" aria-hidden="true"><i class="bi bi-play-circle-fill"></i></div>
                <strong>Menonton video pembelajaran</strong>
                <p>Video pilihan guru yang dapat ditonton anak untuk mengulang materi di rumah.</p>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="px-guide" style="--tone:#1F7A55; --tint:#E5F4EC">
                <div class="px-guide-ic" aria-hidden="true"><i class="bi bi-whatsapp"></i></div>
                <strong>Menerima pemberitahuan WhatsApp</strong>
                <p>Informasi perkembangan dapat dikirim ke WhatsApp Anda. Rincian lengkap tetap tersedia di halaman ini.</p>
            </div>
        </div>

    </div>

</section>

@endsection


@push('scripts')
<script>
(function () {

    var greet = document.getElementById('greeting');
    var jam   = new Date().getHours();

    if (greet) {
        greet.textContent = (jam < 11 ? 'Selamat pagi' : jam < 15 ? 'Selamat siang' : jam < 18 ? 'Selamat sore' : 'Selamat malam') + ',';
    }

    var tgl = document.getElementById('pxDate');
    if (tgl) {
        tgl.textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }

})();
</script>
@endpush