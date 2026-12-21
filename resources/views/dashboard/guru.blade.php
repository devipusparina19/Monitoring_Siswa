@extends('layouts.app')

@section('title', 'Dashboard Guru')

{{-- Halaman ini punya pembuka sendiri, jadi banner sambutan layout dimatikan --}}
@section('no_welcome', '1')

@push('styles')
    @include('partials.ui-extras')
    <style>

        /* Class tambahan berawalan "gx-". Tidak ada animasi pada halaman ini. */

        .gx-hero { margin-bottom: 24px; padding: 28px 32px; border-radius: var(--r-lg, 16px); color: #fff; background: var(--navy, #17365D); }
        .gx-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
        .gx-pill { display: inline-flex; align-items: center; gap: 7px; padding: 5px 12px; border-radius: 999px; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22); font-size: 13px; font-weight: 600; color: #fff; }
        .gx-hero h2 { margin: 0 0 6px; font-size: clamp(22px, 2.4vw, 30px); line-height: 1.25; font-weight: 700; color: #fff; }
        .gx-hero p { margin: 0; max-width: 620px; font-size: 15.5px; line-height: 1.65; color: rgba(255,255,255,.9); }

        .gx-head { margin-bottom: 14px; }
        .gx-title { margin: 0; font-size: 18px; font-weight: 700; }
        .gx-sub { margin: 2px 0 0; font-size: 13.5px; color: var(--bs-secondary-color, #6c757d); }

        /* Kartu kelas */
        .class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 1rem; }
        .class-card { position: relative; display: flex; flex-direction: column; gap: .7rem; padding: 1.1rem 1.1rem 1.1rem 1.3rem; border-radius: .85rem; overflow: hidden; border: 1px solid var(--bs-border-color, #dee2e6); background: var(--bs-body-bg, #fff); }
        .class-card::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: #B9CAD9; }
        .class-card.is-homeroom { border-color: rgba(66,103,137,.5); }
        .class-card.is-homeroom::before { background: #17365D; }
        .class-card-head { display: flex; align-items: center; justify-content: space-between; gap: .5rem; flex-wrap: wrap; }
        .class-card-title { margin: 0; font-size: 1.05rem; font-weight: 700; }
        .class-card-label { font-size: .8rem; color: var(--bs-secondary-color, #6c757d); }
        .class-card-foot { margin-top: auto; padding-top: .6rem; border-top: 1px solid var(--bs-border-color, #dee2e6); font-size: .86rem; color: var(--bs-secondary-color, #6c757d); }
        .class-card-foot strong { color: var(--bs-body-color, #212529); }

        .summary-line { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; margin-bottom: 1rem; font-size: .92rem; }
        .summary-line span { display: inline-flex; align-items: center; gap: .4rem; }

        /* Tabel siswa: tinggi minimum tetap agar halaman tidak bergeser saat difilter */
        .scroll-box { max-height: 460px; min-height: 280px; overflow-y: auto; }
        .scroll-box thead th { position: sticky; top: 0; z-index: 1; background: var(--bs-body-bg, #fff); }
        .toolbar { display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; justify-content: space-between; padding: .75rem 1rem; border-bottom: 1px solid var(--bs-border-color, #dee2e6); }
        .filter-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
        .filter-chips .btn { border-radius: 999px; }
        .toolbar .search-box { min-width: 220px; flex: 1 1 220px; max-width: 320px; }

        /* Daftar monitoring terbaru */
        .gx-timeline { list-style: none; margin: 0; padding: 4px 20px 8px; }
        .gx-tl-item { position: relative; padding: 14px 0 14px 26px; border-bottom: 1px solid var(--bs-border-color, #dee2e6); }
        .gx-tl-item:last-child { border-bottom: 0; }
        .gx-tl-dot { position: absolute; left: 0; top: 21px; width: 10px; height: 10px; border-radius: 50%; background: #426789; }
        .gx-tl-date { font-size: .78rem; font-weight: 600; color: var(--bs-secondary-color, #6c757d); }
        .gx-tl-name { font-weight: 600; margin: 2px 0 4px; }
        .gx-tl-text { margin: 6px 0 0; font-size: .9rem; line-height: 1.55; color: var(--bs-secondary-color, #6c757d); }

        /* Alur pencatatan */
        .gx-steps { display: grid; gap: .7rem; }
        .gx-step { display: flex; gap: .85rem; align-items: flex-start; padding: .8rem; border-radius: .7rem; background: rgba(66,103,137,.06); }
        .gx-step-no { flex: 0 0 28px; width: 28px; height: 28px; display: grid; place-items: center; border-radius: 50%; background: #17365D; color: #fff; font-size: .82rem; font-weight: 700; }
        .gx-step strong { display: block; font-size: .94rem; }
        .gx-step small { color: var(--bs-secondary-color, #6c757d); line-height: 1.5; }

        @media (max-width: 767px) {
            .gx-hero { padding: 22px 20px; }
        }
    </style>
@endpush


@section('content')

@php
    // Pastikan relasi yang dibutuhkan sudah dimuat (aman walau controller belum memuatnya).
    $assignments->loadMissing(['classroom', 'subject', 'subjects']);

    // Kelompokkan penugasan per kelas.
    $perKelas = $assignments
        ->groupBy('classroom_id')
        ->map(function ($rows) {
            $mapel = $rows
                ->flatMap(function ($a) {
                    $nama = $a->subjects->pluck('name');

                    if ($nama->isEmpty() && $a->subject) {
                        $nama = collect([$a->subject->name]);
                    }

                    return $nama;
                })
                ->unique()
                ->sort()
                ->values();

            return [
                'id'    => $rows->first()->classroom_id,
                'nama'  => $rows->first()->classroom?->name ?? '-',
                'wali'  => $rows->contains(fn ($a) => $a->isHomeroom()),
                'mapel' => $mapel,
            ];
        })
        ->sortBy(fn ($k) => ($k['wali'] ? '0' : '1') . '-' . str_pad($k['nama'], 6, '0', STR_PAD_LEFT))
        ->values();

    $jumlahKelas = $perKelas->count();
    $jumlahMapel = $perKelas->flatMap(fn ($k) => $k['mapel'])->unique()->count();
    $kelasWali   = $perKelas->firstWhere('wali', true);
@endphp


{{-- ===================== PEMBUKA ===================== --}}
<header class="gx-hero">

    <div class="gx-meta">
        <span class="gx-pill"><i class="bi bi-calendar3" aria-hidden="true"></i> <span id="gxDate">Hari ini</span></span>
        @if($kelasWali)
            <span class="gx-pill"><i class="bi bi-person-badge-fill" aria-hidden="true"></i> Wali Kelas {{ $kelasWali['nama'] }}</span>
        @endif
        <span class="gx-pill"><i class="bi bi-door-open-fill" aria-hidden="true"></i> {{ $jumlahKelas }} kelas</span>
    </div>

    <h2><span id="greeting">Selamat datang,</span> {{ auth()->user()->name }}</h2>
    <p>Pilih siswa pada daftar di bawah untuk mencatat perkembangan belajar atau merekomendasikan video pembelajaran.</p>

</header>


{{-- ===================== RINGKASAN ===================== --}}
<section class="mb-4" aria-label="Ringkasan">

    <div class="row g-3 g-xl-4">

        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></div>
                <div>
                    <div class="stat-value">{{ $studentCount }}</div>
                    <div class="stat-label">Siswa Diampu</div>
                    <small class="text-muted d-none d-md-block mt-1">Sesuai kelas dan mata pelajaran Anda</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid" aria-hidden="true"><i class="bi bi-door-open-fill"></i></div>
                <div>
                    <div class="stat-value">{{ $jumlahKelas }}</div>
                    <div class="stat-label">Kelas</div>
                    <small class="text-muted d-none d-md-block mt-1">Kelas tempat Anda bertugas</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid" aria-hidden="true"><i class="bi bi-journal-bookmark-fill"></i></div>
                <div>
                    <div class="stat-value">{{ $jumlahMapel }}</div>
                    <div class="stat-label">Mata Pelajaran</div>
                    <small class="text-muted d-none d-md-block mt-1">Mata pelajaran yang Anda ampu</small>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid" aria-hidden="true"><i class="bi bi-clipboard2-check-fill"></i></div>
                <div>
                    <div class="stat-value">{{ $developmentCount }}</div>
                    <div class="stat-label">Monitoring Saya</div>
                    <small class="text-muted d-none d-md-block mt-1">{{ $videoCount }} video direkomendasikan</small>
                </div>
            </div>
        </div>

    </div>

</section>


{{-- ===================== PENUGASAN SAYA ===================== --}}
<section class="card mb-4" aria-labelledby="assignTitle">
    <div class="card-body">

        <div class="gx-head">
            <h3 class="gx-title" id="assignTitle">Penugasan Saya</h3>
            <p class="gx-sub">Kelas dan mata pelajaran yang Anda ampu.</p>
        </div>

        @if($perKelas->isEmpty())

            <div class="info-box">
                <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                <span>Anda belum memiliki penugasan kelas. Silakan hubungi admin sekolah agar data siswa dapat ditampilkan.</span>
            </div>

        @else

            <div class="summary-line">
                @if($kelasWali)
                    <span><i class="bi bi-person-badge-fill text-primary" aria-hidden="true"></i> Wali Kelas <strong>{{ $kelasWali['nama'] }}</strong></span>
                @endif
                <span><i class="bi bi-door-open-fill text-primary" aria-hidden="true"></i> Bertugas di <strong>{{ $jumlahKelas }}</strong> kelas</span>
                <span><i class="bi bi-journal-bookmark-fill text-primary" aria-hidden="true"></i> <strong>{{ $jumlahMapel }}</strong> mata pelajaran</span>
            </div>

            <div class="class-grid">
                @foreach($perKelas as $k)
                    <article class="class-card {{ $k['wali'] ? 'is-homeroom' : '' }}">

                        <div class="class-card-head">
                            <h4 class="class-card-title">Kelas {{ $k['nama'] }}</h4>
                            @if($k['wali'])
                                <span class="badge text-bg-primary"><i class="bi bi-person-badge-fill" aria-hidden="true"></i> Wali Kelas</span>
                            @else
                                <span class="chip">Guru Mata Pelajaran</span>
                            @endif
                        </div>

                        <div>
                            <div class="class-card-label mb-1">Mata pelajaran yang diajar</div>

                            @if($k['mapel']->isNotEmpty())
                                <div class="chip-list">
                                    @foreach($k['mapel'] as $nama)
                                        <span class="chip"><i class="bi bi-journal-bookmark-fill" aria-hidden="true"></i> {{ $nama }}</span>
                                    @endforeach
                                </div>
                            @elseif($k['wali'])
                                <span class="cell-muted">Seluruh mata pelajaran</span>
                            @else
                                <span class="cell-muted">-</span>
                            @endif
                        </div>

                        <div class="class-card-foot">
                            <strong>{{ $students->where('classroom_id', $k['id'])->count() }}</strong> siswa dapat Anda akses
                        </div>

                    </article>
                @endforeach
            </div>

        @endif

    </div>
</section>


{{-- ===================== SISWA + MONITORING ===================== --}}
<div class="row g-4">

    {{-- DAFTAR SISWA --}}
    <div class="col-12 col-xl-7">

        <section class="card data-card h-100" aria-labelledby="studentsTitle">

            <div class="data-card-top">
                <strong id="studentsTitle">Daftar Siswa</strong>
            </div>

            @if($students->isEmpty())

                <div class="empty-state">
                    <div class="empty-icon" aria-hidden="true"><i class="bi bi-people"></i></div>
                    <h3>Belum ada siswa</h3>
                    <p>Data siswa akan tampil setelah admin memberikan penugasan kelas kepada Anda.</p>
                </div>

            @else

                <div class="toolbar">
                    <div class="filter-chips" role="group" aria-label="Saring berdasarkan kelas">
                        <button type="button" class="btn btn-primary btn-sm" data-kelas="">
                            Semua ({{ $students->count() }})
                        </button>
                        @foreach($perKelas as $k)
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-kelas="{{ $k['id'] }}">
                                Kelas {{ $k['nama'] }} ({{ $students->where('classroom_id', $k['id'])->count() }})
                            </button>
                        @endforeach
                    </div>

                    <div class="search-box">
                        <label for="cariSiswa" class="visually-hidden">Cari siswa</label>
                        <input type="search" id="cariSiswa" class="form-control form-control-sm" placeholder="Cari nama atau NIS">
                    </div>
                </div>

                <div class="table-responsive scroll-box">
                    <table class="table table-hover table-stack align-middle mb-0" id="tabelSiswa">

                        <thead>
                            <tr>
                                <th scope="col">Siswa</th>
                                <th scope="col">Kelas</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($students as $student)
                                <tr data-kelas="{{ $student->classroom_id }}"
                                    data-cari="{{ mb_strtolower($student->name . ' ' . $student->nis) }}">

                                    <td class="cell-name" data-label="Siswa">
                                        <div class="person">
                                            <div class="person-avatar" aria-hidden="true">{{ strtoupper(mb_substr($student->name, 0, 1)) }}</div>
                                            <div class="min-w-0">
                                                <div class="person-name">{{ $student->name }}</div>
                                                <div class="cell-muted small">NIS {{ $student->nis }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    <td data-label="Kelas">
                                        <span class="badge text-bg-primary">Kelas {{ $student->classroom?->name ?? '-' }}</span>
                                    </td>

                                    <td class="cell-actions" data-label="Aksi">
                                        <div class="actions">
                                            <a href="{{ route('teacher.students.show', $student) }}" class="btn btn-primary btn-sm">
                                                <i class="bi bi-eye-fill" aria-hidden="true"></i> Detail
                                            </a>
                                            <a href="{{ route('developments.create', ['student' => $student->id]) }}" class="btn btn-secondary btn-sm">
                                                <i class="bi bi-plus-lg" aria-hidden="true"></i> Monitoring
                                            </a>
                                        </div>
                                    </td>

                                </tr>
                            @endforeach

                            <tr id="barisKosong" style="display:none">
                                <td colspan="3" class="text-center text-muted py-4">Tidak ada siswa yang sesuai dengan penyaringan.</td>
                            </tr>
                        </tbody>

                    </table>
                </div>

            @endif

        </section>

    </div>


    {{-- MONITORING TERBARU + ALUR --}}
    <div class="col-12 col-xl-5">

        <section class="card data-card mb-4" aria-labelledby="monitoringTitle">

            <div class="data-card-top">
                <strong id="monitoringTitle">Monitoring Terbaru</strong>
            </div>

            @if($developments->isEmpty())

                <div class="empty-state">
                    <div class="empty-icon" aria-hidden="true"><i class="bi bi-clipboard-x"></i></div>
                    <h3>Belum ada data monitoring</h3>
                    <p>Pilih siswa pada daftar, lalu catat perkembangan belajarnya.</p>
                </div>

            @else

                <div class="scroll-box" style="max-height: 400px; min-height: 0">
                    <ol class="gx-timeline">
                        @foreach($developments as $item)
                            <li class="gx-tl-item">
                                <span class="gx-tl-dot" aria-hidden="true"></span>

                                <div class="gx-tl-date">{{ $item->monitoring_date->format('d-m-Y') }}</div>

                                <div class="gx-tl-name">
                                    {{ $item->student?->name ?? '-' }}
                                    @if($item->student?->classroom)
                                        <span class="cell-muted small fw-normal">· Kelas {{ $item->student->classroom->name }}</span>
                                    @endif
                                </div>

                                <span class="badge text-bg-primary">{{ $item->subject }}</span>

                                <p class="gx-tl-text">{{ \Illuminate\Support\Str::limit($item->development, 90) }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>

            @endif

        </section>

        <section class="card" aria-labelledby="langkahTitle">
            <div class="card-body">

                <h3 class="gx-title mb-3" id="langkahTitle">Alur Pencatatan</h3>

                <div class="gx-steps">
                    <div class="gx-step">
                        <span class="gx-step-no" aria-hidden="true">1</span>
                        <div><strong>Pilih siswa</strong><small>Cari berdasarkan nama atau NIS pada daftar siswa.</small></div>
                    </div>
                    <div class="gx-step">
                        <span class="gx-step-no" aria-hidden="true">2</span>
                        <div><strong>Catat perkembangan</strong><small>Isi mata pelajaran dan uraian perkembangan belajar.</small></div>
                    </div>
                    <div class="gx-step">
                        <span class="gx-step-no" aria-hidden="true">3</span>
                        <div><strong>Rekomendasikan video</strong><small>Orang tua dapat menontonnya sebagai bahan belajar di rumah.</small></div>
                    </div>
                </div>

            </div>
        </section>

    </div>

</div>

@endsection

@push('scripts')
<script>
(function () {

    /* Sapaan dan tanggal */
    var greet = document.getElementById('greeting');
    var jam   = new Date().getHours();

    if (greet) {
        greet.textContent = (jam < 11 ? 'Selamat pagi' : jam < 15 ? 'Selamat siang' : jam < 18 ? 'Selamat sore' : 'Selamat malam') + ',';
    }

    var tgl = document.getElementById('gxDate');
    if (tgl) {
        tgl.textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }

    /* Penyaringan kelas dan pencarian siswa.
       Semua berjalan di halaman ini saja: tidak memuat ulang dan tidak menggulir halaman. */
    var tabel = document.getElementById('tabelSiswa');
    if (!tabel) return;

    var baris  = Array.prototype.slice.call(tabel.querySelectorAll('tbody tr[data-kelas]'));
    var kosong = document.getElementById('barisKosong');
    var cari   = document.getElementById('cariSiswa');
    var tombol = Array.prototype.slice.call(document.querySelectorAll('.filter-chips [data-kelas]'));
    var kelasAktif = '';

    function terapkan() {
        var kata = (cari.value || '').trim().toLowerCase();
        var tampil = 0;

        baris.forEach(function (tr) {
            var cocokKelas = kelasAktif === '' || tr.dataset.kelas === kelasAktif;
            var cocokKata  = kata === '' || tr.dataset.cari.indexOf(kata) !== -1;
            var lihat = cocokKelas && cocokKata;

            tr.style.display = lihat ? '' : 'none';
            if (lihat) tampil++;
        });

        kosong.style.display = tampil === 0 ? '' : 'none';
    }

    tombol.forEach(function (b) {
        b.addEventListener('click', function (e) {
            e.preventDefault();
            kelasAktif = b.dataset.kelas;

            tombol.forEach(function (x) {
                var aktif = x === b;
                x.classList.toggle('btn-primary', aktif);
                x.classList.toggle('btn-outline-secondary', !aktif);
            });

            terapkan();
        });
    });

    cari.addEventListener('input', terapkan);
    cari.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });

})();
</script>
@endpush