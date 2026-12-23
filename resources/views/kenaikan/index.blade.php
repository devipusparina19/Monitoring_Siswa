@extends('layouts.app')

@section('title', 'Kenaikan Kelas')
@section('subtitle', 'Tahun ajaran '.$tahun)

@push('styles')
<style>
    .nk-langkah { display:flex; flex-wrap:wrap; gap:16px; align-items:end; }
    .nk-langkah > div { flex:1 1 220px; }
    .nk-panah { flex:0 0 auto !important; font-size:28px; color:var(--blue); padding-bottom:6px; }
    .nk-baris { display:flex; align-items:center; gap:14px; padding:14px 20px; border-bottom:1px solid var(--line); cursor:pointer; margin:0; }
    .nk-baris input { width:26px; height:26px; flex:0 0 26px; accent-color:var(--ok); }
    .nk-nama { flex:1; min-width:0; font-weight:600; }
    .nk-nama small { display:block; font-weight:500; color:var(--slate); }
    .nk-status { padding:5px 14px; border-radius:999px; font-size:13.5px; font-weight:700; background:#EEF1F4; color:var(--slate); white-space:nowrap; }
    .nk-baris.dipilih { background:var(--ok-soft); }
    .nk-baris.dipilih .nk-status { background:#fff; color:var(--ok); }
    .nk-bar { position:sticky; bottom:0; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; padding:16px 20px; background:var(--white); border-top:2px solid var(--navy); border-radius:0 0 12px 12px; }
    .nk-angka b { font-size:1.6rem; margin-right:4px; }
    .nk-tahun summary { padding:12px 20px; font-weight:700; cursor:pointer; border-top:1px solid var(--line); }
</style>
@endpush

@section('content')

<div class="alert alert-info">
    <strong>Cara pakai:</strong>
    <ol class="mb-0">
        <li>Centang siswa, pilih kelas tujuan, lalu tekan <strong>Naikkan</strong>. Yang tidak dicentang tetap menunggu.</li>
        <li>Ulangi untuk kelas tujuan lain.</li>
        <li>Terakhir, centang siswa yang memang tidak naik, lalu tekan <strong>Tinggal kelas</strong>.</li>
    </ol>
</div>

<form method="GET" action="{{ route('kenaikan.index') }}" id="gantiKelas"></form>

<form method="POST" action="{{ route('kenaikan.store') }}" id="formNaik">
    @csrf
    <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">

    <div class="card mb-3"><div class="card-body nk-langkah">
        <div>
            <label class="form-label" for="asal">Dari kelas</label>
            <select class="form-select" id="asal" name="kelas" form="gantiKelas" onchange="this.form.submit()">
                @foreach($kelasSaya as $k)
                    <option value="{{ $k->id }}" @selected($k->id === $kelas->id)>{{ $k->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="nk-panah"><i class="bi bi-arrow-right-circle-fill" aria-hidden="true"></i></div>
        <div>
            <label class="form-label" for="tujuan">Naik ke kelas</label>
            <select class="form-select" id="tujuan" name="tujuan_id">
                <option value="">Pilih kelas tujuan</option>
                @foreach([
                    'Tingkat berikutnya (disarankan)' => $tujuan->whereIn('id', $saran),
                    'Kelas lainnya' => $tujuan->whereNotIn('id', $saran),
                ] as $judul => $daftar)
                    @if($daftar->isNotEmpty())
                        <optgroup label="{{ $judul }}">
                            @foreach($daftar as $k)
                                @php $wali = $k->homeroomAssignment?->teacher; @endphp
                                <option value="{{ $k->id }}" data-nama="{{ $k->name }}"
                                        data-saran="{{ in_array($k->id, $saran) ? 1 : 0 }}">
                                    {{ $k->name }} ({{ $wali ? 'wali: '.($wali->nama ?? $wali->name) : 'belum ada wali kelas' }})
                                </option>
                            @endforeach
                        </optgroup>
                    @endif
                @endforeach
            </select>
        </div>
    </div></div>

    @if($tujuan->isEmpty())
        <div class="alert alert-warning">Belum ada kelas lain. Minta admin menambahkannya di menu Data Kelas.</div>
    @endif

    <div class="card">
        @if($belum->isEmpty())
            <div class="empty-state">
                <h3>Tidak ada siswa yang perlu diproses</h3>
                <p>Semua siswa di kelas ini sudah diproses, atau kelasnya masih kosong.</p>
            </div>
        @else
            <label class="nk-baris card-header">
                <input type="checkbox" id="semua">
                <span class="nk-nama">Centang semua ({{ $belum->count() }} siswa menunggu)</span>
            </label>

            @foreach($belum as $s)
                <label class="nk-baris">
                    <input type="checkbox" class="pilih" name="pilih[]" value="{{ $s->id }}">
                    <span class="nk-nama">{{ $s->name }}<small>NIS {{ $s->nis }}</small></span>
                    <span class="nk-status"></span>
                </label>
            @endforeach

            <div class="nk-bar">
                <div class="nk-angka" aria-live="polite"><b id="jPilih">0</b>siswa dicentang</div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-warning btn-lg aksi" data-aksi="tinggal">
                        <i class="bi bi-arrow-repeat" aria-hidden="true"></i> Tinggal kelas
                    </button>
                    <button type="button" class="btn btn-primary btn-lg aksi" data-aksi="naik" @disabled($tujuan->isEmpty())>
                        <i class="bi bi-arrow-up-circle" aria-hidden="true"></i> <span id="teksNaik">Naikkan</span>
                    </button>
                </div>
            </div>
            <input type="hidden" name="aksi" id="aksi">
        @endif
    </div>
</form>

@if($sudahNaik->isNotEmpty())
    @php
        $perTahun = $sudahNaik->groupBy(function ($r) {
            if (! empty($r->tahun_ajaran)) return $r->tahun_ajaran;
            if (empty($r->created_at)) return 'tidak diketahui';

            // Kenaikan s.d. Juli dihitung sebagai penutup tahun ajaran sebelumnya
            $tgl = \Carbon\Carbon::parse($r->created_at);
            $awal = $tgl->month >= 8 ? $tgl->year : $tgl->year - 1;

            return $awal.'/'.($awal + 1);
        })->sortKeysDesc();
    @endphp

    <div class="card mt-3">
        <div class="card-header">Sudah dinaikkan dari kelas {{ $kelas->name }}</div>
        @foreach($perTahun as $ta => $daftar)
            <details class="nk-tahun" @if($loop->first) open @endif>
                <summary>Tahun ajaran {{ $ta }} ({{ $daftar->count() }} siswa)</summary>
                <ul class="list-group list-group-flush">
                    @foreach($daftar as $r)
                        <li class="list-group-item d-flex justify-content-between">
                            {{ $r->siswa }} <span class="badge bg-success">Naik ke {{ $r->kelas }}</span>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endforeach
    </div>
@endif

@if($diproses->isNotEmpty())
    <div class="card mt-3">
        <div class="card-header">Siswa di kelas ini yang sudah diproses ({{ $tahun }})</div>
        <ul class="list-group list-group-flush">
            @foreach($diproses as $s)
                <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                    <span class="me-auto">{{ $s->name }}</span>
                    @if($sudah[$s->id]->status === 'tinggal')
                        <span class="badge bg-warning">Tinggal kelas</span>
                        <form method="POST" action="{{ route('kenaikan.store') }}">
                            @csrf
                            <input type="hidden" name="aksi" value="batal">
                            <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                            <input type="hidden" name="pilih[]" value="{{ $s->id }}">
                            <button class="btn btn-sm btn-outline-secondary">Batalkan</button>
                        </form>
                    @else
                        <span class="badge bg-success">Baru naik ke kelas ini</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif

<div class="modal fade" id="konfirmasi" tabindex="-1" aria-labelledby="judulKonfirmasi">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title" id="judulKonfirmasi">Periksa sekali lagi</h2></div>
        <div class="modal-body" id="isiKonfirmasi"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cek ulang</button>
            <button type="button" class="btn btn-primary" id="yakin">Ya, proses</button>
        </div>
    </div></div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('formNaik'), semua = document.getElementById('semua');
    if (!semua) return;
    var tujuan = document.getElementById('tujuan'), aksi = document.getElementById('aksi');
    var cek = Array.from(form.querySelectorAll('.pilih'));
    var modal = document.getElementById('konfirmasi');

    function namaTujuan() { return tujuan.selectedOptions[0].dataset.nama || ''; }

    function perbarui() {
        var n = 0;
        cek.forEach(function (c) {
            var baris = c.closest('.nk-baris');
            baris.classList.toggle('dipilih', c.checked);
            baris.querySelector('.nk-status').textContent = c.checked ? 'Dipilih' : 'Menunggu';
            if (c.checked) n++;
        });
        document.getElementById('jPilih').textContent = n;
        document.getElementById('teksNaik').textContent = namaTujuan() ? 'Naikkan ke ' + namaTujuan() : 'Naikkan';
        semua.checked = n === cek.length;
        semua.indeterminate = n > 0 && n < cek.length;
    }

    semua.addEventListener('change', function () {
        cek.forEach(function (c) { c.checked = semua.checked; });
        perbarui();
    });
    cek.forEach(function (c) { c.addEventListener('change', perbarui); });
    tujuan.addEventListener('change', perbarui);

    form.querySelectorAll('.aksi').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var n = cek.filter(function (c) { return c.checked; }).length;
            var naik = tombol.dataset.aksi === 'naik';
            var isi = document.getElementById('isiKonfirmasi');
            var yakin = document.getElementById('yakin');
            aksi.value = tombol.dataset.aksi;
            yakin.hidden = true;

            if (!n) {
                isi.textContent = 'Centang dulu siswanya.';
            } else if (naik && !tujuan.value) {
                isi.textContent = 'Pilih dulu kelas tujuannya.';
            } else {
                yakin.hidden = false;
                isi.textContent = naik
                    ? n + ' siswa akan dinaikkan ke kelas ' + namaTujuan() + '.'
                    : n + ' siswa akan ditetapkan TINGGAL KELAS.';
                if (naik && tujuan.selectedOptions[0].dataset.saran !== '1') {
                    isi.textContent += ' Perhatian: ini bukan tingkat berikutnya.';
                }
            }
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    });

    document.getElementById('yakin').addEventListener('click', function () {
        this.disabled = true;
        form.submit();
    });
    perbarui();
})();
</script>
@endpush