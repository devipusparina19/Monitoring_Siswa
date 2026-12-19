@extends('layouts.app')

@section('title', 'Riwayat WhatsApp')
@section('subtitle', 'Daftar pesan yang dikirim ke orang tua dan guru')

@section('content')

<div class="alert alert-info d-flex gap-2">
    <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
    <div>
        <strong>Terkirim</strong> berarti pesan sudah diterima layanan pengirim (belum tentu sudah dibaca).
        <strong>Gagal</strong> berarti pesan tidak sampai.
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach ([
        ['Semua pesan', $total, 'bi-chat-dots-fill'],
        ['Terkirim', $sent, 'bi-check-circle-fill'],
        ['Gagal', $failed, 'bi-x-circle-fill'],
        ['Masih menunggu', $pending, 'bi-hourglass-split'],
    ] as [$label, $angka, $ikon])
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="stat-icon d-none d-sm-grid"><i class="bi {{ $ikon }}"></i></div>
                <div>
                    <div class="stat-value">{{ $angka }}</div>
                    <div class="stat-label">{{ $label }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card mb-4">
    <div class="card-body">
        <form action="{{ route('wa-logs.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-6 col-xl-4">
                <label for="search" class="form-label">Cari nomor, nama, atau isi pesan</label>
                <input type="text" id="search" name="search" class="form-control"
                       value="{{ request('search') }}" placeholder="Contoh: 62812... atau nama anak / orang tua">
            </div>
            <div class="col-md-6 col-xl-2">
                <label for="type" class="form-label">Jenis</label>
                <select id="type" name="type" class="form-select">
                    <option value="">Semua</option>
                    <option value="development" @selected(request('type') === 'development')>Penilaian</option>
                    <option value="manual" @selected(request('type') === 'manual')>Manual</option>
                    <option value="reminder" @selected(request('type') === 'reminder')>Pengingat</option>
                </select>
            </div>
            <div class="col-md-6 col-xl-2">
                <label for="status" class="form-label">Hasil</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="sent" @selected(request('status') === 'sent')>Terkirim</option>
                    <option value="failed" @selected(request('status') === 'failed')>Gagal</option>
                    <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
                </select>
            </div>
            <div class="col-md-6 col-xl-2">
                <label for="date" class="form-label">Tanggal</label>
                <input type="date" id="date" name="date" class="form-control" value="{{ request('date') }}">
            </div>
            <div class="col-xl-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">Cari</button>
                <a href="{{ route('wa-logs.index') }}" class="btn btn-secondary">Ulang</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Daftar Pesan</span>
        @if ($total > 0)
            <button type="button" class="btn btn-outline-danger btn-sm"
                    data-bs-toggle="modal" data-bs-target="#modalHapus"
                    data-url="{{ route('wa-logs.destroy-all') }}"
                    data-teks="SEMUA riwayat pesan ({{ $total }} data) akan dihapus, termasuk yang tidak tampil di pencarian.">
                <i class="bi bi-trash3"></i> Hapus Semua
            </button>
        @endif
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-stack">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Waktu</th>
                        <th>Nomor Tujuan</th>
                        <th>Jenis</th>
                        <th>Hasil</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($logs as $log)
                    @php
                        [$teks, $warna] = match ($log->status) {
                            'sent'    => ['Terkirim', 'success'],
                            'failed'  => ['Gagal', 'danger'],
                            'pending' => ['Menunggu', 'warning'],
                            default   => ['Tidak diketahui', 'secondary'],
                        };

                        $jenis = match ($log->type) {
                            'development' => 'Penilaian',
                            'manual'      => 'Manual',
                            'reminder'    => 'Pengingat',
                            default       => 'Lainnya',
                        };

                        $res = strtolower((string) $log->response);
                        $saran = match (true) {
                            str_contains($res, 'curl error 60') => 'Pengaturan keamanan di komputer server belum lengkap. Hubungi pembuat sistem.',
                            str_contains($res, 'curl error')    => 'Server tidak bisa tersambung. Periksa internet, lalu coba lagi.',
                            str_contains($res, 'token')         => 'Kunci layanan WhatsApp bermasalah. Hubungi pembuat sistem.',
                            str_contains($res, 'disconnect')    => 'WhatsApp sekolah terputus. Sambungkan ulang di Fonnte.',
                            default                             => 'Periksa nomor tujuan dan WhatsApp sekolah, lalu coba lagi.',
                        };

                        // Data penerima (orang tua), anak, dan kelas dari controller
                        $p = $penerima[$log->id] ?? null;
                        $daftarAnak = $p ? collect($p['anak'])->pluck('nama')->filter()->join(', ') : '';
                    @endphp
                    <tr>
                        <td data-label="No.">{{ $logs->firstItem() + $loop->index }}</td>
                        <td data-label="Waktu">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                        <td data-label="Nomor">
                            {{ $log->target ?: '-' }}
                            @if ($p)
                                <div class="small text-muted">
                                    {{ $p['ortu'] ?: 'Orang tua' }}
                                    @if ($daftarAnak !== '')
                                        (orang tua {{ $daftarAnak }})
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td data-label="Jenis">{{ $jenis }}</td>
                        <td data-label="Hasil">
                            <span class="badge bg-{{ $warna }}">{{ $teks }}</span>
                            @if ($log->status === 'failed')
                                <div class="small text-muted mt-1">{{ $saran }}</div>
                            @endif
                        </td>
                        <td data-label="Aksi">
                            <div class="d-flex gap-2 justify-content-end justify-content-md-start">
                                <button type="button" class="btn btn-secondary btn-sm"
                                        data-bs-toggle="collapse" data-bs-target="#detail{{ $log->id }}">
                                    <i class="bi bi-eye"></i> Lihat
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#modalHapus"
                                        data-url="{{ route('wa-logs.destroy', $log->id) }}"
                                        data-teks="Riwayat pesan ke {{ $log->target }} akan dihapus.">
                                    <i class="bi bi-trash3"></i> Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr class="collapse" id="detail{{ $log->id }}">
                        <td colspan="6">
                            <div class="text-start w-100">

                                <strong>Penerima pesan:</strong>
                                @if ($p)
                                    <div class="mt-1 mb-3">
                                        <div class="small text-muted">Nama orang tua</div>
                                        <div class="mb-2">{{ $p['ortu'] ?: '-' }}</div>

                                        <div class="small text-muted">Nama anak dan kelas</div>
                                        @forelse ($p['anak'] as $anak)
                                            <div>
                                                {{ $anak['nama'] ?: '-' }}
                                                <span class="text-muted">- Kelas {{ $anak['kelas'] ?: '-' }}</span>
                                            </div>
                                        @empty
                                            <div>-</div>
                                        @endforelse
                                    </div>
                                @else
                                    <div class="text-muted mt-1 mb-3">
                                        Data anak tidak ditemukan untuk nomor {{ $log->target ?: '-' }}.
                                        Mungkin pesan ini untuk guru, nomor orang tua sudah berubah, atau datanya sudah dihapus.
                                    </div>
                                @endif

                                <strong>Isi pesan:</strong>
                                <div style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $log->message ?: '-' }}</div>

                                @if ($log->response)
                                    <details class="mt-2">
                                        <summary class="text-muted">Detail teknis (untuk pembuat sistem)</summary>
                                        <code style="overflow-wrap: anywhere;">{{ $log->response }}</code>
                                    </details>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state w-100">
                                <div class="empty-icon"><i class="bi bi-chat-left-dots"></i></div>
                                <h3>Belum ada pesan</h3>
                                <p>Riwayat muncul setelah sistem mengirim pesan WhatsApp.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
                <span class="text-muted">Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}</span>
                <div class="d-flex gap-2">
                    @if (! $logs->onFirstPage())
                        <a href="{{ $logs->previousPageUrl() }}" class="btn btn-secondary btn-sm">Sebelumnya</a>
                    @endif
                    @if ($logs->hasMorePages())
                        <a href="{{ $logs->nextPageUrl() }}" class="btn btn-secondary btn-sm">Selanjutnya</a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

@endsection

@push('scripts')
<div class="modal fade" id="modalHapus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content" id="formHapus">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h5 class="modal-title">Yakin ingin menghapus?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p id="teksHapus"></p>
                <p class="mb-0 text-muted">Data yang sudah dihapus tidak bisa dikembalikan.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.getElementById('modalHapus').addEventListener('show.bs.modal', function (e) {
        document.getElementById('formHapus').action = e.relatedTarget.dataset.url;
        document.getElementById('teksHapus').textContent = e.relatedTarget.dataset.teks;
    });
</script>
@endpush