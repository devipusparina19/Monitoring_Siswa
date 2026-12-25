@extends('layouts.app')

@section('title', 'Rekapan Penilaian')
@section('subtitle', 'Pantau penilaian guru bulan berjalan')

@push('styles')
<style>
    .rk-angka { display: flex; flex-wrap: wrap; gap: 12px 40px; margin-bottom: 20px; }
    .rk-angka strong { display: block; font-size: 28px; line-height: 1.2; color: var(--navy); }
</style>
@endpush

@section('content')

    @if($guru)
        <a href="{{ route('rekap.index', request()->only(['q', 'status'])) }}" class="btn btn-outline-secondary mb-3">Kembali ke daftar guru</a>
        <h2 class="h4 mb-1">{{ $guru['nama'] }}</h2>
        @foreach($guru['kelas'] as $k)
            <div class="text-muted">{{ $k['wali'] ? 'Wali kelas' : 'Guru mapel' }} {{ $k['nama'] }}{{ $k['mapel'] ? ': ' . $k['mapel'] : '' }}</div>
        @endforeach

        <form method="GET" action="{{ route('rekap.index') }}" class="row g-2 my-3">
            <input type="hidden" name="guru" value="{{ $guru['id'] }}">
            <div class="col-md">
                <label for="cari" class="form-label">Nama siswa</label>
                <input type="search" id="cari" name="cari" value="{{ request('cari') }}" class="form-control">
            </div>
            <div class="col-md-auto">
                <label for="kelas" class="form-label">Kelas</label>
                <select id="kelas" name="kelas" class="form-select">
                    <option value="">Semua kelas</option>
                    @foreach($guru['kelas'] as $k)
                        <option value="{{ $k['id'] }}" @selected(request('kelas') == $k['id'])>{{ $k['nama'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-auto align-self-end form-check mb-2">
                <input type="checkbox" id="belum" name="belum" value="1" class="form-check-input" @checked(request()->boolean('belum'))>
                <label for="belum" class="form-check-label">Belum dinilai minggu ke-{{ $pekan + 1 }}</label>
            </div>
            <div class="col-md-auto align-self-end">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
            </div>
        </form>
    @else
        <p class="text-muted mb-2">Minggu ke-{{ $pekan + 1 }} ({{ $minggu[$pekan] }})</p>
        <div class="rk-angka">
            <div><strong>{{ $ringkasan['total'] }}</strong>guru mengajar</div>
            <div><strong>{{ $ringkasan['lengkap'] }}</strong>sudah lengkap</div>
            <div><strong>{{ $ringkasan['belum'] }}</strong>belum lengkap</div>
        </div>

        <form method="GET" action="{{ route('rekap.index') }}" class="row g-2 mb-3">
            <div class="col-md">
                <label for="q" class="form-label">Nama guru</label>
                <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control">
            </div>
            <div class="col-md-auto">
                <label for="status" class="form-label">Status minggu ini</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Semua guru</option>
                    <option value="belum" @selected(request('status') === 'belum')>Belum lengkap</option>
                    <option value="sudah" @selected(request('status') === 'sudah')>Sudah lengkap</option>
                </select>
            </div>
            <div class="col-md-auto align-self-end">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
            </div>
        </form>
    @endif

    <div class="card">
        <div class="card-header">{{ $guru ? 'Daftar siswa' : 'Rekapan penilaian' }} {{ $namaBulan }} ({{ $daftar->total() }})</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-stack">
                    <thead>
                        <tr>
                            <th>{{ $guru ? 'Siswa' : 'Guru' }}</th>
                            @foreach($minggu as $i => $label)
                                <th>Minggu {{ $i + 1 }}<br><small>{{ $label }}</small></th>
                            @endforeach
                            <th>{{ $guru ? 'Penilaian' : 'Rincian' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftar as $b)
                            <tr>
                                <td data-label="{{ $guru ? 'Siswa' : 'Guru' }}">
                                    <div>
                                        <strong>{{ $b['nama'] }}</strong>
                                        <div class="small text-muted">
                                            @if($guru)
                                                Kelas {{ $b['kelas'] }}
                                            @else
                                                {{ $b['kelas']->map(fn ($k) => ($k['wali'] ? 'Wali ' : 'Mapel ') . $k['nama'])->implode(', ') }}
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                @if(! $guru && $b['total'] === 0)
                                    <td colspan="4" class="text-muted">Kelasnya belum ada siswa</td>
                                @else
                                    @foreach($minggu as $i => $label)
                                        <td data-label="Minggu {{ $i + 1 }}">
                                            @if($i > $pekan)
                                                <span class="text-muted">-</span>
                                            @elseif($guru)
                                                @if(in_array($i, $b['minggu'], true))
                                                    <span class="badge text-bg-success">Sudah</span>
                                                @else
                                                    <span class="badge {{ $i === $pekan ? 'text-bg-info' : 'text-bg-danger' }}">Belum</span>
                                                @endif
                                            @else
                                                @php
                                                    $n = $b['angka'][$i];
                                                    [$teks, $warna] = match (true) {
                                                        $n === $b['total'] => ['Lengkap', 'text-bg-success'],
                                                        $i === $pekan      => ['Berjalan', 'text-bg-info'],
                                                        $n === 0           => ['Belum', 'text-bg-danger'],
                                                        default            => ['Sebagian', 'text-bg-warning'],
                                                    };
                                                @endphp
                                                <div>
                                                    <strong>{{ $n }}/{{ $b['total'] }}</strong><br>
                                                    <span class="badge {{ $warna }}">{{ $teks }}</span>
                                                </div>
                                            @endif
                                        </td>
                                    @endforeach
                                @endif

                                <td data-label="{{ $guru ? 'Penilaian' : 'Rincian' }}">
                                    @if(! $guru)
                                        <a href="{{ route('rekap.index', request()->only(['q', 'status']) + ['guru' => $b['id']]) }}" class="btn btn-sm btn-primary">Lihat siswa</a>
                                    @elseif($b['catatan']->isEmpty())
                                        <span class="text-muted">Belum ada</span>
                                    @else
                                        <details>
                                            <summary>Lihat {{ $b['catatan']->count() }} penilaian</summary>
                                            @foreach($b['catatan'] as $c)
                                                <div class="small border-top mt-2 pt-2 text-start">
                                                    <strong>{{ \Carbon\Carbon::parse($c->monitoring_date)->locale('id')->translatedFormat('j F') }}, {{ $c->subject }}</strong><br>
                                                    Kemampuan: {{ $c->ability }}<br>
                                                    Perkembangan: {{ $c->development }}<br>
                                                    Catatan: {{ $c->note ?: '-' }}<br>
                                                    Saran: {{ $c->suggestion ?: '-' }}
                                                </div>
                                            @endforeach
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6">Tidak ada data yang cocok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $daftar->links('pagination::bootstrap-5') }}</div>
        </div>
    </div>

@endsection