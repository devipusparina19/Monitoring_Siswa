@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('no_welcome', '1')

@push('styles')
<style>

    /* Token warna, radius, dan bayangan memakai variabel dari layouts.app.
       Semua class berawalan "dx-". Tidak ada animasi pada halaman ini. */
    .dx { color: var(--text); }

    .dx-section { margin-bottom: 32px; }
    .dx-head { margin-bottom: 14px; }
    .dx-title { margin: 0 0 2px; font-size: 19px; font-weight: 700; color: var(--navy); }
    .dx-hint { margin: 0; font-size: 14px; color: var(--slate); }

    /* ---------- Banner ---------- */
    .dx-hero {
        position: relative; overflow: hidden; isolation: isolate;
        margin-bottom: 28px; padding: 38px 40px; min-height: 220px;
        display: flex; align-items: center;
        border-radius: var(--r-lg); color: #fff; background-color: var(--midnight);
    }
    .dx-hero-photo { position: absolute; inset: 0; z-index: -2; background-image: url("{{ asset('images/sekolah.jpg') }}"); background-size: cover; background-position: center; }
    .dx-hero-shade { position: absolute; inset: 0; z-index: -1; background: linear-gradient(90deg, rgba(10,24,42,.92) 0%, rgba(20,44,70,.78) 55%, rgba(20,44,70,.45) 100%); }
    .dx-badge { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 14px; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); font-size: 13px; font-weight: 600; }
    .dx-hero h1 { margin: 0 0 8px; max-width: 640px; font-size: clamp(24px, 2.8vw, 34px); line-height: 1.2; font-weight: 700; color: #fff; }
    .dx-hero p { margin: 0; max-width: 520px; font-size: 15.5px; line-height: 1.7; color: rgba(255,255,255,.9); }

    /* ---------- Statistik ---------- */
    .dx-stat { position: relative; height: 100%; padding: 22px 22px 20px 26px; border-radius: var(--r-md); background: #fff; border: 1px solid var(--line); box-shadow: var(--sh-1); overflow: hidden; }
    .dx-stat::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--tone); }
    .dx-stat-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
    .dx-stat-label { margin-bottom: 6px; font-size: 14.5px; font-weight: 600; color: var(--slate); }
    .dx-stat-number { font-size: 34px; line-height: 1; font-weight: 700; color: var(--navy); font-variant-numeric: tabular-nums; }
    .dx-stat-icon { width: 46px; height: 46px; flex: 0 0 46px; display: grid; place-items: center; border-radius: 12px; background: var(--tint); color: var(--tone); font-size: 21px; }
    .dx-stat-desc { margin-top: 14px; font-size: 13.5px; line-height: 1.55; color: var(--slate); }
    .dx-stat-empty { margin-top: 8px; font-size: 13px; line-height: 1.5; font-weight: 600; color: var(--blue); }

    /* ---------- Panel ---------- */
    .dx-panel { height: 100%; padding: 24px; border-radius: var(--r-md); background: #fff; border: 1px solid var(--line); box-shadow: var(--sh-1); }
    .dx-panel h3 { margin: 0 0 2px; font-size: 17px; font-weight: 700; color: var(--navy); }
    .dx-panel > p { margin: 0 0 18px; font-size: 13.5px; color: var(--slate); }

    .dx-donut-row { display: flex; align-items: center; gap: 28px; flex-wrap: wrap; }
    .dx-donut { position: relative; width: 156px; height: 156px; flex: 0 0 156px; border-radius: 50%; background: var(--ring); }
    .dx-donut::after { content: ""; position: absolute; inset: 24px; border-radius: 50%; background: #fff; }
    .dx-donut-center { position: absolute; inset: 0; z-index: 1; display: grid; place-content: center; text-align: center; }
    .dx-donut-center strong { font-size: 26px; line-height: 1; font-weight: 700; color: var(--navy); }
    .dx-donut-center span { margin-top: 4px; font-size: 12px; font-weight: 600; color: var(--slate); }
    .dx-legend { flex: 1; min-width: 200px; display: grid; gap: 12px; }
    .dx-legend-item { display: flex; align-items: center; gap: 12px; font-size: 14.5px; color: var(--slate); }
    .dx-legend-item .sw { width: 12px; height: 12px; border-radius: 4px; background: var(--c); flex: 0 0 12px; }
    .dx-legend-item b { margin-left: auto; color: var(--navy); font-variant-numeric: tabular-nums; }

    .dx-insights { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-top: 22px; padding-top: 20px; border-top: 1px solid var(--line); }
    .dx-insight { padding: 14px 10px; border-radius: var(--r-sm); background: var(--soft); text-align: center; }
    .dx-insight strong { display: block; font-size: 20px; font-weight: 700; color: var(--navy); font-variant-numeric: tabular-nums; }
    .dx-insight span { display: block; margin-top: 2px; font-size: 12.5px; line-height: 1.4; color: var(--slate); }

    .dx-ready { display: flex; align-items: center; gap: 18px; margin-bottom: 18px; }
    .dx-ready-ring { position: relative; width: 84px; height: 84px; flex: 0 0 84px; border-radius: 50%; background: conic-gradient(var(--rc) calc(var(--pct) * 1%), #E3EBF3 0); display: grid; place-items: center; }
    .dx-ready-ring::before { content: ""; position: absolute; inset: 9px; border-radius: 50%; background: #fff; }
    .dx-ready-ring b { position: relative; font-size: 18px; font-weight: 700; color: var(--navy); }
    .dx-ready-text strong { display: block; font-size: 15.5px; font-weight: 700; color: var(--navy); }
    .dx-ready-text span { font-size: 13.5px; line-height: 1.5; color: var(--slate); }

    .dx-checks { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
    .dx-check { display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: var(--r-sm); border: 1px solid var(--line); background: #fff; font-size: 14px; color: var(--navy); }
    .dx-check .ic { width: 28px; height: 28px; flex: 0 0 28px; display: grid; place-items: center; border-radius: 50%; font-size: 14px; background: #EDF2F7; color: var(--slate); }
    .dx-check.ok .ic { background: var(--ok-soft); color: var(--ok); }
    .dx-check .st { margin-left: auto; font-size: 12.5px; font-weight: 600; color: var(--slate); text-align: right; }
    .dx-check.ok .st { color: var(--ok); }

    /* ---------- Alur ---------- */
    .dx-flow { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
    .dx-step { display: flex; gap: 16px; align-items: flex-start; padding: 22px; border-radius: var(--r-md); background: #fff; border: 1px solid var(--line); box-shadow: var(--sh-1); }
    .dx-step-no { width: 36px; height: 36px; flex: 0 0 36px; display: grid; place-items: center; border-radius: 50%; background: var(--navy); color: #fff; font-size: 15px; font-weight: 700; }
    .dx-step strong { display: block; margin-bottom: 4px; font-size: 16px; font-weight: 700; color: var(--navy); }
    .dx-step span { display: block; font-size: 14px; line-height: 1.65; color: var(--slate); }

    @media (max-width: 991px) {
        .dx-flow { grid-template-columns: 1fr; }
        .dx-hero { padding: 30px 26px; min-height: 0; }
    }
    @media (max-width: 576px) {
        .dx-hero { padding: 26px 20px; }
        .dx-insights { grid-template-columns: 1fr; }
        .dx-donut { margin-inline: auto; }
        .dx-panel { padding: 20px; }
    }

</style>
@endpush


@section('content')

@php
    // Semua angka berasal dari controller; di sini hanya dihitung turunannya.
    $s = (int) $studentCount;
    $g = (int) $teacherCount;
    $p = (int) $parentCount;
    $d = (int) $developmentCount;

    $total = $s + $g + $p;
    $pS = $total ? (int) round($s / $total * 100) : 0;
    $pG = $total ? (int) round($g / $total * 100) : 0;
    $pP = $total ? max(0, 100 - $pS - $pG) : 0;

    $ring = $total
        ? "conic-gradient(#426789 0 {$pS}%, #17365D {$pS}% " . ($pS + $pG) . "%, #6F8FAA " . ($pS + $pG) . "% 100%)"
        : "conic-gradient(#E3EBF3 0 100%)";

    $siswaPerGuru  = $g ? number_format($s / $g, 1, ',', '.') : '-';
    $monitorPerSis = $s ? number_format($d / $s, 1, ',', '.') : '-';
    $siswaPerOrtu  = $p ? number_format($s / $p, 1, ',', '.') : '-';

    $cek = [
        ['ok' => $g > 0, 'icon' => 'bi-person-workspace',      'label' => 'Data guru tersedia',        'hint' => 'Lengkapi di menu Data Guru'],
        ['ok' => $p > 0, 'icon' => 'bi-people-fill',           'label' => 'Data orang tua tersedia',   'hint' => 'Lengkapi di menu Data Orang Tua'],
        ['ok' => $s > 0, 'icon' => 'bi-mortarboard-fill',      'label' => 'Data siswa tersedia',       'hint' => 'Lengkapi di menu Data Siswa'],
        ['ok' => $d > 0, 'icon' => 'bi-clipboard2-check-fill', 'label' => 'Monitoring sudah dimulai',  'hint' => 'Menunggu input dari guru'],
    ];

    $selesai = collect($cek)->where('ok', true)->count();
    $persen  = (int) round($selesai / count($cek) * 100);
    $warna   = $persen === 100 ? '#1F7A55' : '#426789';
@endphp

<div class="dx">

    {{-- ===================== BANNER ===================== --}}
    <header class="dx-hero">

        <div class="dx-hero-photo" aria-hidden="true"></div>
        <div class="dx-hero-shade" aria-hidden="true"></div>

        <div>
            <div class="dx-badge">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                <span>Administrator</span>
                <span aria-hidden="true">·</span>
                <span id="dxDate">Hari ini</span>
            </div>

            <h1><span id="dxGreeting">Selamat datang</span>, {{ auth()->user()->name }}</h1>

            <p>Kelola data pengguna, siswa, guru, serta monitoring perkembangan belajar di UPTD SDN Kandangan Baru.</p>
        </div>

    </header>


    {{-- ===================== RINGKASAN ===================== --}}
    <section class="dx-section" aria-labelledby="dxRingkasan">

        <div class="dx-head">
            <h2 class="dx-title" id="dxRingkasan">Ringkasan Data</h2>
            <p class="dx-hint">Jumlah data yang saat ini tersimpan di dalam sistem.</p>
        </div>

        <div class="row g-3 g-xl-4">

            <div class="col-12 col-sm-6 col-xl-3">
                <article class="dx-stat" style="--tone:#426789; --tint:#EAF1F7">
                    <div class="dx-stat-top">
                        <div>
                            <div class="dx-stat-label">Total Siswa</div>
                            <div class="dx-stat-number">{{ $s }}</div>
                        </div>
                        <div class="dx-stat-icon" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></div>
                    </div>
                    <div class="dx-stat-desc">Siswa yang terdaftar dalam sistem.</div>
                    @if ($s === 0)
                        <div class="dx-stat-empty">Belum ada data siswa. Tambahkan melalui menu Data Siswa.</div>
                    @endif
                </article>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <article class="dx-stat" style="--tone:#17365D; --tint:#E3EBF3">
                    <div class="dx-stat-top">
                        <div>
                            <div class="dx-stat-label">Total Guru</div>
                            <div class="dx-stat-number">{{ $g }}</div>
                        </div>
                        <div class="dx-stat-icon" aria-hidden="true"><i class="bi bi-person-workspace"></i></div>
                    </div>
                    <div class="dx-stat-desc">Guru yang memiliki akses ke sistem.</div>
                    @if ($g === 0)
                        <div class="dx-stat-empty">Belum ada data guru. Buat akun melalui menu Data User, lalu lengkapi di Data Guru.</div>
                    @endif
                </article>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <article class="dx-stat" style="--tone:#6F8FAA; --tint:#EDF2F7">
                    <div class="dx-stat-top">
                        <div>
                            <div class="dx-stat-label">Total Orang Tua</div>
                            <div class="dx-stat-number">{{ $p }}</div>
                        </div>
                        <div class="dx-stat-icon" aria-hidden="true"><i class="bi bi-people-fill"></i></div>
                    </div>
                    <div class="dx-stat-desc">Orang tua yang terhubung dengan data siswa.</div>
                    @if ($p === 0)
                        <div class="dx-stat-empty">Belum ada data orang tua. Buat akun melalui menu Data User, lalu lengkapi di Data Orang Tua.</div>
                    @endif
                </article>
            </div>

            <div class="col-12 col-sm-6 col-xl-3">
                <article class="dx-stat" style="--tone:#1F7A55; --tint:#E5F4EC">
                    <div class="dx-stat-top">
                        <div>
                            <div class="dx-stat-label">Data Monitoring</div>
                            <div class="dx-stat-number">{{ $d }}</div>
                        </div>
                        <div class="dx-stat-icon" aria-hidden="true"><i class="bi bi-clipboard2-check-fill"></i></div>
                    </div>
                    <div class="dx-stat-desc">Catatan perkembangan yang telah diinput guru.</div>
                    @if ($d === 0)
                        <div class="dx-stat-empty">Belum ada catatan. Guru dapat mulai menginput perkembangan siswa.</div>
                    @endif
                </article>
            </div>

        </div>

    </section>


    {{-- ===================== ANALISIS & KESIAPAN ===================== --}}
    <section class="dx-section" aria-labelledby="dxAnalisis">

        <div class="dx-head">
            <h2 class="dx-title" id="dxAnalisis">Gambaran Data</h2>
            <p class="dx-hint">Komposisi data dan kelengkapan awal sistem.</p>
        </div>

        <div class="row g-3 g-xl-4">

            <div class="col-12 col-xl-7">
                <div class="dx-panel">

                    <h3>Komposisi Data</h3>
                    <p>Perbandingan jumlah siswa, guru, dan orang tua.</p>

                    <div class="dx-donut-row">

                        <div class="dx-donut" style="--ring: {{ $ring }}" role="img"
                             aria-label="Siswa {{ $pS }} persen, guru {{ $pG }} persen, orang tua {{ $pP }} persen">
                            <div class="dx-donut-center">
                                <strong>{{ $total }}</strong>
                                <span>total data</span>
                            </div>
                        </div>

                        <div class="dx-legend">
                            <div class="dx-legend-item" style="--c:#426789"><span class="sw"></span> Siswa <b>{{ $s }} <small class="text-muted fw-normal">({{ $pS }}%)</small></b></div>
                            <div class="dx-legend-item" style="--c:#17365D"><span class="sw"></span> Guru <b>{{ $g }} <small class="text-muted fw-normal">({{ $pG }}%)</small></b></div>
                            <div class="dx-legend-item" style="--c:#6F8FAA"><span class="sw"></span> Orang Tua <b>{{ $p }} <small class="text-muted fw-normal">({{ $pP }}%)</small></b></div>
                        </div>

                    </div>

                    <div class="dx-insights">
                        <div class="dx-insight"><strong>{{ $siswaPerGuru }}</strong><span>Rasio siswa per guru</span></div>
                        <div class="dx-insight"><strong>{{ $monitorPerSis }}</strong><span>Rata-rata monitoring per siswa</span></div>
                        <div class="dx-insight"><strong>{{ $siswaPerOrtu }}</strong><span>Rasio siswa per orang tua</span></div>
                    </div>

                </div>
            </div>

            <div class="col-12 col-xl-5">
                <div class="dx-panel">

                    <h3>Kelengkapan Sistem</h3>
                    <p>Data dasar yang diperlukan agar sistem dapat digunakan.</p>

                    <div class="dx-ready">
                        <div class="dx-ready-ring" style="--pct: {{ $persen }}; --rc: {{ $warna }}" role="img" aria-label="Kelengkapan {{ $persen }} persen">
                            <b>{{ $persen }}%</b>
                        </div>
                        <div class="dx-ready-text">
                            <strong>{{ $persen === 100 ? 'Data dasar sudah lengkap' : $selesai . ' dari ' . count($cek) . ' tahap selesai' }}</strong>
                            <span>{{ $persen === 100 ? 'Sistem siap digunakan oleh guru dan orang tua.' : 'Lengkapi tahap yang belum selesai di bawah ini.' }}</span>
                        </div>
                    </div>

                    <ul class="dx-checks">
                        @foreach ($cek as $c)
                            <li>
                                <div class="dx-check {{ $c['ok'] ? 'ok' : '' }}">
                                    <span class="ic" aria-hidden="true"><i class="bi {{ $c['ok'] ? 'bi-check-lg' : $c['icon'] }}"></i></span>
                                    {{ $c['label'] }}
                                    <span class="st">{{ $c['ok'] ? 'Selesai' : $c['hint'] }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                </div>
            </div>

        </div>

    </section>


    {{-- ===================== ALUR ===================== --}}
    <section class="dx-section" aria-labelledby="dxAlur">

        <div class="dx-head">
            <h2 class="dx-title" id="dxAlur">Alur Penggunaan Sistem</h2>
            <p class="dx-hint">Tahapan data dari pengelolaan akun sampai diterima orang tua.</p>
        </div>

        <div class="dx-flow">

            <div class="dx-step">
                <span class="dx-step-no" aria-hidden="true">1</span>
                <div>
                    <strong>Pengelolaan Pengguna</strong>
                    <span>Admin mengelola akun guru dan orang tua yang menggunakan sistem.</span>
                </div>
            </div>

            <div class="dx-step">
                <span class="dx-step-no" aria-hidden="true">2</span>
                <div>
                    <strong>Monitoring Perkembangan</strong>
                    <span>Guru menginput perkembangan siswa berdasarkan kegiatan pembelajaran.</span>
                </div>
            </div>

            <div class="dx-step">
                <span class="dx-step-no" aria-hidden="true">3</span>
                <div>
                    <strong>Pemberitahuan WhatsApp</strong>
                    <span>Sistem menyampaikan informasi perkembangan kepada orang tua melalui WhatsApp.</span>
                </div>
            </div>

        </div>

    </section>

</div>

@endsection


@push('scripts')
<script>
(function () {

    var h = new Date().getHours();
    var g = document.getElementById('dxGreeting');
    var d = document.getElementById('dxDate');

    if (g) { g.textContent = h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam'; }
    if (d) { d.textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); }

})();
</script>
@endpush    