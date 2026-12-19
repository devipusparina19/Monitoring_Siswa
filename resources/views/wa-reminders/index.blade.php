@extends('layouts.app')

@section('title', 'Pengingat WhatsApp')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> / Pengingat WhatsApp
@endsection

@push('styles')
    @include('partials.ui-extras')
@endpush

@section('content')

@php
    $hari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    $contoh = "Assalamu'alaikum Bapak/Ibu {nama} 👋\n\nHari ini ({tanggal}) adalah jadwal penilaian perkembangan siswa mingguan.\n\nSiswa yang belum dinilai ({jumlah}):\n{daftar}\n\nMohon isi penilaian di:\n{link}\n\nTerima kasih.";
@endphp

<div class="page-head">
    <p>Pengingat otomatis ke WhatsApp guru agar menilai siswa setiap Jumat. Pesan terkirim otomatis saat jam jadwal tiba (lewat nomor WA sekolah, Fonnte). Tombol "Kirim sekarang" hanya untuk mengirim lebih awal sebelum jamnya.</p>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

{{-- FORM TAMBAH --}}
<div class="card mb-4">
    <div class="card-body">
        <h3 class="panel-title">Tambah Pengingat</h3>

        <form method="POST" action="{{ route('wa-reminders.store') }}" class="row g-3">
            @csrf

            <div class="col-12 col-md-6">
                <label class="form-label" for="title">Judul</label>
                <input id="title" name="title" class="form-control" maxlength="100"
                       placeholder="mis. Pengingat penilaian Jumat pagi" value="{{ old('title') }}" required>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label" for="day_of_week">Hari</label>
                <select id="day_of_week" name="day_of_week" class="form-select">
                    <option value="">Setiap hari</option>
                    @foreach($hari as $n => $nama)
                        <option value="{{ $n }}" @selected(old('day_of_week', 5) == $n)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label" for="send_time">Jam (WITA)</label>
                <input id="send_time" type="time" name="send_time" class="form-control"
                       value="{{ old('send_time', '08:00') }}" required>
            </div>

            <div class="col-12">
                <label class="form-label" for="message">Isi pesan</label>
                <textarea id="message" name="message" rows="8" class="form-control" maxlength="1000" required>{{ old('message', $contoh) }}</textarea>
                <div class="form-text">
                    Kode otomatis: <code>{nama}</code> nama guru, <code>{tanggal}</code> hari ini,
                    <code>{jumlah}</code> dan <code>{daftar}</code> siswa yang belum dinilai minggu ini,
                    <code>{link}</code> tautan form penilaian.
                </div>
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="only_unfilled" value="1" id="only_unfilled" @checked(old('only_unfilled'))>
                    <label class="form-check-label" for="only_unfilled">
                        Hanya kirim ke guru yang <strong>belum</strong> menilai semua siswanya minggu ini (untuk pengingat susulan)
                    </label>
                </div>
            </div>

            <div class="col-12">
                <button class="btn btn-primary" type="submit">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah
                </button>
            </div>
        </form>
    </div>
</div>

{{-- DAFTAR --}}
<div class="card data-card">
    <div class="data-card-top">
        <strong>Daftar Pengingat</strong>
        <span class="badge text-bg-primary">{{ $reminders->count() }}</span>
    </div>

    @if($reminders->isEmpty())
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true"><i class="bi bi-bell"></i></div>
            <h3>Belum ada pengingat</h3>
            <p>Tambahkan pengingat Jumat pagi di formulir di atas.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Jadwal</th>
                        <th>Sasaran</th>
                        <th>Status</th>
                        <th>Terakhir terkirim</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($reminders as $r)
                        @php [$statusTeks, $statusKelas] = $r->statusLabel(); @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $r->title }}</div>
                                <div class="cell-muted small">{{ \Illuminate\Support\Str::limit($r->message, 60) }}</div>
                            </td>

                            <td class="text-nowrap">
                                {{ $r->day_of_week ? $hari[$r->day_of_week] : 'Setiap hari' }},
                                {{ \Illuminate\Support\Str::substr($r->send_time, 0, 5) }}
                            </td>

                            <td>
                                @if($r->only_unfilled)
                                    <span class="badge text-bg-warning">Yang belum menilai</span>
                                @else
                                    <span class="badge text-bg-secondary">Semua guru</span>
                                @endif
                            </td>

                            <td>
                                <span class="badge {{ $statusKelas }}">{{ $statusTeks }}</span>
                            </td>

                            <td class="cell-muted small">
                                {{ $r->last_sent_on?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                            </td>

                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap gap-1 justify-content-end">

                                    @if($r->canSendNow())
                                        <form method="POST" action="{{ route('wa-reminders.send', $r) }}"
                                              onsubmit="return confirm('Kirim pengingat ini ke guru SEKARANG (lebih awal dari jadwal)?');">
                                            @csrf
                                            <button class="btn btn-secondary btn-sm" type="submit">
                                                <i class="bi bi-send" aria-hidden="true"></i> Kirim sekarang
                                            </button>
                                        </form>
                                    @else
                                        <button class="btn btn-secondary btn-sm" type="button" disabled
                                                title="Hanya bisa dikirim manual di hari jadwal, sebelum jam kirim, dan belum terkirim.">
                                            <i class="bi bi-send" aria-hidden="true"></i>
                                            {{ $r->sentToday() ? 'Sudah terkirim' : 'Tidak tersedia' }}
                                        </button>
                                    @endif

                                    <form method="POST" action="{{ route('wa-reminders.toggle', $r) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-secondary btn-sm" type="submit">
                                            {{ $r->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('wa-reminders.destroy', $r) }}"
                                          onsubmit="return confirm('Hapus pengingat ini?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm" type="submit">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection