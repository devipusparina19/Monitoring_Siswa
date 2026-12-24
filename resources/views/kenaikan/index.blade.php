@extends('layouts.app')

@section('title', 'Kenaikan Kelas')
@section('subtitle', 'Tahun ajaran '.$tahun)

@push('styles')
<style>
    .nk-langkah { display:flex; flex-wrap:wrap; gap:16px; align-items:end; }
    .nk-langkah > div { flex:1 1 220px; }
    .nk-baris { display:flex; align-items:center; gap:14px; padding:14px 20px; border-bottom:1px solid var(--line); margin:0; }
    .nk-baris input { width:26px; height:26px; flex:0 0 26px; accent-color:var(--ok); }
    .nk-nama { flex:1; min-width:0; font-weight:600; }
    .nk-nama small { display:block; font-weight:500; color:var(--slate); }
    .nk-status { padding:5px 14px; border-radius:999px; font-size:13.5px; font-weight:700; background:#EEF1F4; color:var(--slate); white-space:nowrap; }
    .nk-baris.dipilih { background:var(--ok-soft); }
    .nk-bar { position:sticky; bottom:0; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; padding:16px 20px; background:var(--white); border-top:2px solid var(--navy); }
    .nk-tahun summary { padding:12px 20px; font-weight:700; cursor:pointer; border-top:1px solid var(--line); }
</style>
@endpush

@section('content')
@php $adaPilihan = $siswa->contains(fn ($s) => ! $s->kunci); @endphp

<div class="alert alert-info">
    Centang siswa lalu tekan <strong>Naikkan</strong> atau <strong>Tinggal kelas</strong>.
    Siswa yang baru diproses bisa diputuskan lagi pada tahun ajaran berikutnya.
</div>

<form method="GET" action="{{ route('kenaikan.index') }}" id="gantiKelas"></form>

<form method="POST" action="{{ route('kenaikan.store') }}" id="formBatal">
    @csrf
    <input type="hidden" name="aksi" value="batal">
    <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
</form>

<form method="POST" action="{{ route('kenaikan.store') }}" id="formNaik">
    @csrf
    <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
    <input type="hidden" name="aksi" id="aksi">

    <div class="card mb-3"><div class="card-body nk-langkah">
        <div>
            <label class="form-label" for="asal">Dari kelas</label>
            <select class="form-select" id="asal" name="kelas" form="gantiKelas" onchange="this.form.submit()">
                @foreach($kelasSaya as $k)
                    <option value="{{ $k->id }}" @selected($k->id === $kelas->id)>{{ $k->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="tujuan">Naik ke kelas</label>
            <select class="form-select" id="tujuan" name="tujuan_id">
                @forelse($tujuan as $k)
                    @php $wali = $k->homeroomAssignment?->teacher; @endphp
                    <option value="{{ $k->id }}" data-nama="{{ $k->name }}">
                        {{ $k->name }} ({{ $wali ? 'wali: '.($wali->nama ?? $wali->name) : 'belum ada wali kelas' }})
                    </option>
                @empty
                    <option value="">Tidak ada tingkat berikutnya</option>
                @endforelse
            </select>
        </div>
    </div></div>

    <div class="card">
        <div class="card-header">Siswa kelas {{ $kelas->name }} ({{ $siswa->count() }} siswa)</div>

        @if($adaPilihan)
            <label class="nk-baris">
                <input type="checkbox" id="semua">
                <span class="nk-nama">Centang semua yang menunggu</span>
            </label>
        @endif

        @forelse($siswa as $s)
            <div class="nk-baris">
                <input type="checkbox" id="s{{ $s->id }}" value="{{ $s->id }}"
                       @if($s->kunci) disabled @else class="pilih" name="pilih[]" @endif>
                <label class="nk-nama" for="s{{ $s->id }}">{{ $s->name }}<small>NIS {{ $s->nis }}</small></label>
                <span class="nk-status">{{ $s->ket }}</span>
                @if($s->bisaBatal)
                    <button type="submit" form="formBatal" name="pilih[]" value="{{ $s->id }}"
                            class="btn btn-sm btn-outline-secondary">Batalkan</button>
                @endif
            </div>
        @empty
            <div class="empty-state"><h3>Belum ada siswa di kelas ini</h3></div>
        @endforelse

        @if($adaPilihan)
            <div class="nk-bar">
                <div aria-live="polite"><b id="jPilih">0</b> siswa dicentang</div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-warning btn-lg aksi" data-aksi="tinggal">Tinggal kelas</button>
                    <button type="button" class="btn btn-primary btn-lg aksi" data-aksi="naik" @disabled($tujuan->isEmpty())>Naikkan</button>
                </div>
            </div>
        @endif
    </div>
</form>

@if($riwayat->isNotEmpty())
    <div class="card mt-3">
        <div class="card-header">Riwayat siswa lalu kelas {{ $kelas->name }}</div>
        @foreach($riwayat as $ta => $daftar)
            <details class="nk-tahun" @if($loop->first) open @endif>
                <summary>Tahun ajaran {{ $ta }} ({{ $daftar->count() }} siswa)</summary>
                <ul class="list-group list-group-flush">
                    @foreach($daftar as $r)
                        <li class="list-group-item d-flex justify-content-between">
                            {{ $r->siswa }}
                            @if($r->status === 'naik')
                                <span class="badge bg-success">Naik ke {{ $r->kelas }}</span>
                            @else
                                <span class="badge bg-warning">Tinggal kelas</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </details>
        @endforeach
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
    var tujuan = document.getElementById('tujuan');
    var cek = Array.from(form.querySelectorAll('.pilih'));
    var yakin = document.getElementById('yakin');

    function jumlah() { return cek.filter(function (c) { return c.checked; }).length; }

    function perbarui() {
        var n = jumlah();
        cek.forEach(function (c) { c.closest('.nk-baris').classList.toggle('dipilih', c.checked); });
        document.getElementById('jPilih').textContent = n;
        semua.checked = n === cek.length;
        semua.indeterminate = n > 0 && n < cek.length;
    }

    semua.addEventListener('change', function () {
        cek.forEach(function (c) { c.checked = semua.checked; });
        perbarui();
    });
    cek.forEach(function (c) { c.addEventListener('change', perbarui); });

    form.querySelectorAll('.aksi').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var n = jumlah(), naik = tombol.dataset.aksi === 'naik';
            document.getElementById('aksi').value = tombol.dataset.aksi;
            yakin.hidden = !n;
            document.getElementById('isiKonfirmasi').textContent = !n
                ? 'Centang dulu siswanya.'
                : naik
                    ? n + ' siswa akan dinaikkan ke kelas ' + tujuan.selectedOptions[0].dataset.nama + '.'
                    : n + ' siswa akan ditetapkan TINGGAL KELAS.';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('konfirmasi')).show();
        });
    });

    yakin.addEventListener('click', function () {
        this.disabled = true;
        form.submit();
    });
    perbarui();
})();
</script>
@endpush