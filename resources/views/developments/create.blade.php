@extends('layouts.app')

@section('title', 'Input Monitoring')

@push('styles')
    @include('partials.ui-extras')
@endpush

@section('content')

<div class="student-banner form-card">
    <div class="person-avatar lg">{{ strtoupper(mb_substr($student->name, 0, 1)) }}</div>
    <div class="min-w-0">
        <div class="name">{{ $student->name }}</div>
        <div class="meta">NIS {{ $student->nis }} · Kelas {{ $student->classroom?->name ?? '-' }}</div>
    </div>
</div>

<div class="card form-card">
    <div class="card-body">
        <form action="{{ route('developments.store') }}" method="POST" data-lock>
            @csrf
            <input type="hidden" name="student_id" value="{{ $student->id }}">

            @include('developments._form')

            @if(config('services.fonnte.enabled'))
                <div class="info-box mt-3">
                    <i class="bi bi-whatsapp"></i>
                    <span>Setelah disimpan, orang tua menerima pemberitahuan lewat WhatsApp.</span>
                </div>
            @endif

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan Monitoring</button>
                <a href="{{ route('teacher.students.show', $student) }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

@include('partials.form-lock')

@endsection