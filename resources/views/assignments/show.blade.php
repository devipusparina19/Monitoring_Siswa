@extends('layouts.app')

@section('title', 'Detail Penugasan')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('assignments.index') }}">Penugasan Guru</a> / Detail
@endsection

@php
    $namaGuru = $guru?->nama ?? 'Guru dihapus';

    // Nomor 08xx diubah ke 628xx untuk tautan WhatsApp
    $wa = preg_replace('/\D+/', '', (string) $guru?->nomor_kontak);
    if (str_starts_with($wa, '0')) {
        $wa = '62' . substr($wa, 1);
    }

    // Bagian yang kosong tidak ikut ditampilkan
    $bagian = collect([
        [
            'judul' => 'Sebagai wali kelas',
            'kelas' => $kelasWali,
        ],
        [
            'judul' => $kelasWali->isNotEmpty()
                ? 'Mengajar mata pelajaran di kelas lain'
                : 'Mengajar mata pelajaran',
            'kelas' => $kelasMapel,
        ],
    ])->filter(fn ($b) => $b['kelas']->isNotEmpty());
@endphp

@push('styles')
    @include('partials.ui-extras')
    <style>
        .pd { width: 100%; display: grid; gap: 24px; color: var(--navy, #17335c); }
        .pd-muted { color: var(--muted, #5f6b7c); }

        .pd-head {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 24px;
            background: var(--navy, #17335c);
            border-radius: 14px;
            color: #fff;
        }

        .pd-name { margin: 0 0 4px; font-size: 1.7rem; font-weight: 800; color: #fff; overflow-wrap: anywhere; }
        .pd-contact { margin: 0; opacity: .85; overflow-wrap: anywhere; }
        .pd-head-actions { display: flex; flex-wrap: wrap; gap: 8px; }

        .pd-section-title { margin: 0 0 12px; font-size: 1.15rem; font-weight: 800; }

        .pd-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 380px), 1fr));
            gap: 16px;
            align-items: start;
        }

        .pd-grid.is-single { grid-template-columns: 1fr; }

        .pd-class {
            background: #fff;
            border: 1px solid var(--line, #e3e8ef);
            border-radius: 14px;
            overflow: hidden;
            min-width: 0;
        }

        .pd-class-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 12px;
            padding: 16px 20px;
            background: var(--soft, #eaf0f8);
        }

        .pd-class-head h4 { margin: 0; font-size: 1.3rem; font-weight: 800; }
        .pd-class-body { padding: 18px 20px; display: grid; gap: 16px; }
        .pd-label { display: block; margin-bottom: 6px; font-size: .85rem; color: var(--muted, #5f6b7c); }

        .pd-mapel { display: flex; flex-wrap: wrap; gap: 8px; }

        .pd-mapel span {
            padding: 8px 14px;
            border: 1px solid var(--line, #d5dde8);
            border-radius: 8px;
            font-weight: 700;
        }

        .pd-class details { border-top: 1px solid var(--line, #e3e8ef); padding-top: 12px; }
        .pd-class summary { cursor: pointer; font-weight: 700; padding: 4px 0; }

        .pd-students { max-height: 300px; overflow-y: auto; margin: 8px 0 0; padding-left: 28px; }
        .pd-students li { padding: 6px 0; overflow-wrap: anywhere; }

        .pd-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            padding-top: 14px;
            border-top: 1px solid var(--line, #e3e8ef);
        }

        .pd-actions form { margin: 0; }

        @media (max-width: 575.98px) {
            .pd-head { padding: 18px; }
            .pd-name { font-size: 1.35rem; }
            .pd-head-actions { width: 100%; display: grid; }
            .pd-class-head, .pd-class-body { padding-left: 16px; padding-right: 16px; }
        }
    </style>
@endpush

@section('content')

<div class="pd">

    <div>
        <a href="{{ route('assignments.index') }}" class="btn btn-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke daftar
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-0" role="alert">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger mb-0" role="alert">{{ session('error') }}</div>
    @endif

    <header class="pd-head">
        <div>
            <h2 class="pd-name">{{ $namaGuru }}</h2>
            <p class="pd-contact">
                {{ $guru?->nomor_kontak ?: 'Nomor kontak belum diisi' }}
                @if($guru?->user?->email)
                    <br>{{ $guru->user->email }}
                @endif
            </p>
        </div>

        @if($guru)
            <div class="pd-head-actions">
                @if(strlen($wa) >= 10)
                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" class="btn btn-light">
                        <i class="bi bi-whatsapp" aria-hidden="true"></i> Chat WhatsApp
                    </a>
                @endif
                <a href="{{ route('gurus.show', $guru) }}" class="btn btn-light">Lihat data guru</a>
                <a href="{{ route('assignments.index', ['tambah' => $guru->id]) }}" class="btn btn-light">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah kelas
                </a>
            </div>
        @endif
    </header>

    @foreach($bagian as $b)
        <section>
            <h3 class="pd-section-title">{{ $b['judul'] }}</h3>

            <div class="pd-grid {{ $b['kelas']->count() === 1 ? 'is-single' : '' }}">
                @foreach($b['kelas'] as $k)
                    @php
                        $anak  = $siswa->get($k['id'], collect());
                        $teman = $rekan->get($k['id'], collect());
                    @endphp

                    <article class="pd-class">
                        <div class="pd-class-head">
                            <h4>Kelas {{ $k['nama'] }}</h4>
                            <span class="pd-muted">{{ $anak->count() }} siswa</span>
                        </div>

                        <div class="pd-class-body">
                            <div>
                                <span class="pd-label">Mata pelajaran yang diajar</span>
                                <div class="pd-mapel">
                                    @forelse($k['mapel'] as $nama)
                                        <span>{{ $nama }}</span>
                                    @empty
                                        <span>{{ $k['wali'] ? 'Semua mata pelajaran' : 'Belum ada mata pelajaran' }}</span>
                                    @endforelse
                                </div>
                            </div>

                            @if($teman->isNotEmpty())
                                <div>
                                    <span class="pd-label">Guru lain di kelas ini</span>
                                    @foreach($teman->groupBy('teacher_id') as $barisGuru)
                                        @php
                                            $mapelTeman = $barisGuru->flatMap(function ($r) {
                                                $nama = $r->subjects->pluck('name');
                                                return $nama->isNotEmpty() ? $nama : collect([$r->subject?->name])->filter();
                                            })->unique()->implode(', ');
                                        @endphp
                                        <div>
                                            <a href="{{ route('assignments.show', $barisGuru->first()) }}">{{ $barisGuru->first()->teacher?->nama ?? 'Guru dihapus' }}</a><span class="pd-muted">{{ $mapelTeman ? ': ' . $mapelTeman : '' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if($anak->isNotEmpty())
                                <details>
                                    <summary>Lihat daftar siswa</summary>
                                    <ol class="pd-students">
                                        @foreach($anak as $s)
                                            <li>
                                                <a href="{{ route('students.show', $s) }}">{{ $s->name }}</a>
                                                <span class="pd-muted small">NIS {{ $s->nis }}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                </details>
                            @endif

                            @foreach($k['penugasan'] as $p)
                                @php
                                    $jenis = $k['penugasan']->count() > 1
                                        ? ($p->isHomeroom() ? ' (wali kelas)' : ' (mapel)')
                                        : '';
                                @endphp

                                <div class="pd-actions">
                                    <a href="{{ route('assignments.edit', $p) }}" class="btn btn-primary">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i> Ubah{{ $jenis }}
                                    </a>

                                    <form action="{{ route('assignments.destroy', $p) }}" method="POST"
                                          data-confirm-delete
                                          data-name="{{ $namaGuru }} — Kelas {{ $k['nama'] }}{{ $jenis }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger">
                                            <i class="bi bi-trash3" aria-hidden="true"></i> Hapus{{ $jenis }}
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach

</div>

@include('partials.confirm-delete', [
    'noun' => 'penugasan',
    'note' => 'Catatan monitoring yang sudah dibuat guru tetap tersimpan.',
])

@endsection