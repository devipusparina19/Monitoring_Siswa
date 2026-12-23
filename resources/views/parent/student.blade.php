@extends('layouts.app')

@section('title', 'Perkembangan Anak')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / {{ $student->name }}
@endsection

@push('styles')
@include('partials.ui-extras')
<style>
    .student-hero { background: linear-gradient(135deg, #17335c, #24508a); }
    .student-hero .hero-name { color: #fff !important; }
    .student-hero .chip { background: rgba(255,255,255,.16); color: #fff !important; }
    .student-hero .hero-avatar { background: #fff; color: #17335c; }

    .nv-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; }
    .nv-head h3 { margin: 0; font-size: 1.05rem; font-weight: 800; color: #17335c; }
    .nv-years { display: flex; gap: 4px; overflow-x: auto; padding: 4px; margin-bottom: 14px; border-radius: 14px; background: #eef2f8; }
    .nv-years a { flex: 1 0 84px; padding: 10px; border-radius: 10px; text-align: center; font-weight: 800; color: #475569; text-decoration: none; }
    .nv-years a.is-active { background: #fff; color: #17335c; box-shadow: 0 2px 8px rgba(23,51,92,.14); }
    .nv-months { display: grid; grid-template-columns: repeat(6, minmax(0,1fr)); gap: 8px; }
    .nv-dates { display: flex; flex-wrap: wrap; gap: 10px; padding-top: 16px; margin-top: 16px; border-top: 1px solid #e8edf4; }
    .nv-btn { display: flex; align-items: center; justify-content: center; min-height: 44px; border-radius: 12px; background: #f4f7fb; color: #17335c; text-decoration: none; font-weight: 700; }
    a.nv-btn:hover { background: #e3ebf7; color: #17335c; }
    .nv-btn.is-active, a.nv-btn.is-active:hover { background: #17335c; color: #fff; }
    .nv-btn.is-off { background: transparent; color: #b6c0ce; font-weight: 500; }
    .nv-date { flex-direction: column; width: 82px; padding: 10px 6px; line-height: 1.2; }
    .nv-date strong { font-size: 1.5rem; }
    .nv-date small { font-size: .72rem; font-weight: 500; }
    .nv-empty { margin: 16px 0 0; color: #64748b; }
    .nv-step { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin: 16px 0 12px; }
    .nv-step h4 { margin: 0; font-size: 1rem; font-weight: 800; color: #17335c; text-align: center; }
    #navigasi { scroll-margin-top: 80px; }

    .dt-item { margin-bottom: 12px; overflow: hidden; }
    .dt-item summary { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 14px 16px; cursor: pointer; }
    .dt-item[open] summary { background: #f5f8fd; }
    .dt-body { padding: 16px; border-top: 1px solid #e3e8ef; overflow-wrap: anywhere; }
    .dt-body p { margin: 2px 0 14px; white-space: pre-line; }
    .dt-label { font-size: .82rem; font-weight: 700; color: #4a5568; }

    .week-row { display: grid; grid-template-columns: 62px minmax(0,1fr) 28px; align-items: center; gap: 10px; padding: 7px 0; font-size: .82rem; }
    .week-track { height: 10px; border-radius: 99px; background: #eef1f6; overflow: hidden; }
    .week-fill { display: block; height: 100%; background: #3b82c4; }

    .vid-box { position: relative; aspect-ratio: 16/9; max-width: 520px; border-radius: 12px; overflow: hidden; }
    .vid-box iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
</style>
@endpush

@section('content')

@php
    $tanggal = fn ($t, $format) => \Illuminate\Support\Carbon::parse($t)->locale('id')->translatedFormat($format);
    $ke = fn ($t) => route('parent.child', ['student' => $student, 'tanggal' => $t]) . '#navigasi';
@endphp

@if($siblings->count() > 1)
    <nav class="switcher mb-3" aria-label="Pilih anak">
        @foreach($siblings as $sibling)
            <a href="{{ route('parent.child', $sibling) }}" class="switch-item {{ $sibling->id === $student->id ? 'is-active' : '' }}">{{ $sibling->name }}</a>
        @endforeach
    </nav>
@endif

<section class="student-hero mb-4" aria-label="Identitas anak">
    <div class="hero-main">
        <div class="hero-avatar" aria-hidden="true">{{ strtoupper(mb_substr($student->name, 0, 1)) }}</div>
        <div class="min-w-0">
            <h2 class="hero-name">{{ $student->name }}</h2>
            <div class="chip-list">
                <span class="chip">Kelas {{ $student->classroom?->name ?? '-' }}</span>
                <span class="chip">NIS {{ $student->nis }}</span>
                @if($student->classroom?->homeroomAssignment?->teacher)
                    <span class="chip">Wali kelas: {{ $student->classroom->homeroomAssignment->teacher->nama }}</span>
                @endif
            </div>
        </div>
    </div>
</section>

<div class="mini-stats mb-4">
    <div class="mini-stat"><span class="v">{{ $total }}</span><span class="l">Catatan perkembangan</span></div>
    <div class="mini-stat"><span class="v">{{ $jumlahVideo }}</span><span class="l">Video rekomendasi</span></div>
    <div class="mini-stat"><span class="v" style="font-size:1.05rem">{{ $latest ? $tanggal($latest, 'd M Y') : '-' }}</span><span class="l">Catatan terakhir</span></div>
</div>

<div class="row g-4 mb-5">
    <div class="col-12 col-lg-8">

        @if($total === 0)
            <div class="card">
                <div class="empty-state">
                    <h3>Belum ada catatan perkembangan</h3>
                    <p>Catatan akan muncul setelah guru menuliskannya.</p>
                </div>
            </div>
        @else
            <div class="card mb-3" id="navigasi">
                <div class="card-body">
                    <div class="nv-head">
                        <h3>Riwayat belajar</h3>
                        @if($selected !== $latest)
                            <a href="{{ $ke($latest) }}" class="btn btn-primary btn-sm">Ke catatan terbaru</a>
                        @endif
                    </div>

                    <nav class="nv-years" aria-label="Pilih tahun">
                        @foreach($years as $tahun)
                            <a href="{{ route('parent.child', ['student' => $student, 'tahun' => $tahun]) }}#navigasi"
                               class="{{ $tahun === $tahunDipilih ? 'is-active' : '' }}">{{ $tahun }}</a>
                        @endforeach
                    </nav>

                    <div class="nv-months">
                        @foreach(range(1, 12) as $bulan)
                            @php $kunci = sprintf('%d-%02d', $tahunDipilih, $bulan); @endphp
                            @if($kunci <= $bulanIni || $months->has($kunci))
                                <a href="{{ route('parent.child', ['student' => $student, 'bulan' => $kunci]) }}#navigasi"
                                   class="nv-btn {{ $kunci === $bulanAktif ? 'is-active' : '' }}">{{ $tanggal($kunci . '-01', 'M') }}</a>
                            @else
                                <span class="nv-btn is-off" title="Bulan belum tiba">{{ $tanggal($kunci . '-01', 'M') }}</span>
                            @endif
                        @endforeach
                    </div>

                    @if($selected)
                        <div class="nv-dates">
                            @foreach($months->get($bulanAktif, collect())->reverse() as $d)
                                <a href="{{ $ke($d->tgl) }}" class="nv-btn nv-date {{ $d->tgl === $selected ? 'is-active' : '' }}"
                                   @if($d->tgl === $selected) aria-current="date" @endif>
                                    <small>{{ $tanggal($d->tgl, 'l') }}</small>
                                    <strong>{{ $tanggal($d->tgl, 'd') }}</strong>
                                    <small>{{ $d->total }} catatan</small>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <p class="nv-empty">Belum ada catatan di {{ $bulanAktif ? $tanggal($bulanAktif . '-01', 'F Y') : 'tahun ' . $tahunDipilih }}.</p>
                    @endif
                </div>
            </div>

        @endif

        @if($selected)
            <div id="catatan">
                <div class="nv-step">
                    @if($older)
                        <a href="{{ $ke($older) }}" class="btn btn-secondary btn-sm" aria-label="Catatan sebelumnya">&lsaquo; Lama</a>
                    @else
                        <span></span>
                    @endif
                    <h4>{{ $tanggal($selected, 'l, d F Y') }}</h4>
                    @if($newer)
                        <a href="{{ $ke($newer) }}" class="btn btn-secondary btn-sm" aria-label="Catatan berikutnya">Baru &rsaquo;</a>
                    @else
                        <span></span>
                    @endif
                </div>

                @foreach($records as $development)
                    @php $youtubeId = $development->video?->youtube_id ?? \App\Models\Video::extractYoutubeId($development->video_url); @endphp

                    <details class="card dt-item" @if($loop->first) open @endif>
                        <summary>
                            <span class="badge text-bg-primary">{{ $development->subject }}</span>
                            <span>dari {{ $development->teacher?->nama ?? 'Guru' }}</span>
                            @if($youtubeId)
                                <span class="small text-danger">Ada video</span>
                            @endif
                        </summary>

                        <div class="dt-body">
                            @foreach([
                                'Yang sudah dapat dilakukan' => $development->ability,
                                'Perkembangan' => $development->development,
                                'Catatan guru' => $development->note,
                                'Saran untuk belajar di rumah' => $development->suggestion,
                            ] as $label => $text)
                                @if($text)
                                    <div class="dt-label">{{ $label }}</div>
                                    <p>{{ $text }}</p>
                                @endif
                            @endforeach

                            @if($youtubeId)
                                <div class="vid-box">
                                    <iframe src="https://www.youtube.com/embed/{{ $youtubeId }}?rel=0" title="Video {{ $development->subject }}"
                                            loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                                </div>
                                <a href="https://www.youtube.com/watch?v={{ $youtubeId }}" target="_blank" rel="noopener noreferrer" class="small">Buka di YouTube</a>
                            @endif
                        </div>
                    </details>
                @endforeach
            </div>
        @endif
    </div>

    <div class="col-12 col-lg-4">
        <div class="card mb-4">
            <div class="card-body">
                <h3 class="panel-title">Aktivitas 8 Minggu Terakhir</h3>
                <p class="cell-muted small">Tanggal menunjukkan hari Jumat, angka menunjukkan jumlah catatan.</p>
                @foreach($activity as $row)
                    <div class="week-row">
                        <span>{{ $row['label'] }}</span>
                        <span class="week-track" aria-hidden="true"><span class="week-fill" style="width: {{ $row['percent'] }}%"></span></span>
                        <strong>{{ $row['count'] }}</strong>
                    </div>
                @endforeach
            </div>
        </div>

        @if($bySubject->isNotEmpty())
            <div class="card">
                <div class="card-body">
                    <h3 class="panel-title">Mata Pelajaran Tahun {{ $tahunDipilih }}</h3>
                    <div class="chip-list">
                        @foreach($bySubject as $nama => $jumlah)
                            <span class="chip">{{ $nama }}: {{ $jumlah }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>

@endsection