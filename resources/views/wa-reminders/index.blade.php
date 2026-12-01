@extends('layouts.app')

@section('content')
<h2>Pengingat WhatsApp untuk Guru</h2>

@if (session('success')) <p>{{ session('success') }}</p> @endif

<form method="POST" action="{{ route('wa-reminders.store') }}">
    @csrf
    <input name="title" placeholder="Judul (mis. Update perkembangan mingguan)" required>
    <textarea name="message" placeholder="Isi pesan pengingat" required></textarea>
    <select name="day_of_week">
        <option value="">Setiap hari</option>
        @foreach ([1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'] as $n => $hari)
            <option value="{{ $n }}">{{ $hari }}</option>
        @endforeach
    </select>
    <input type="time" name="send_time" required>
    <button>Tambah</button>
</form>

<table>
    <tr><th>Judul</th><th>Hari</th><th>Jam</th><th>Status</th><th></th></tr>
    @foreach ($reminders as $r)
    <tr>
        <td>{{ $r->title }}</td>
        <td>{{ $r->day_of_week ? [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'][$r->day_of_week] : 'Setiap hari' }}</td>
        <td>{{ \Illuminate\Support\Str::substr($r->send_time, 0, 5) }}</td>
        <td>{{ $r->is_active ? 'Aktif' : 'Nonaktif' }}</td>
        <td>
            <form method="POST" action="{{ route('wa-reminders.destroy', $r) }}">
                @csrf @method('DELETE')
                <button>Hapus</button>
            </form>
        </td>
    </tr>
    @endforeach
</table>
@endsection