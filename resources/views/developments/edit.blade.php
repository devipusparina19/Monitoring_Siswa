@extends('layouts.app')

@section('title', 'Edit Monitoring')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}">Dashboard</a> /
    <a href="{{ route('developments.index') }}">Monitoring</a> /
    <a href="{{ route('developments.show', $development) }}">Detail</a> /
    Edit
@endsection

@push('styles')
    @include('partials.ui-extras')
@endpush

@section('content')

<div class="student-banner form-card">
    <div class="person-avatar lg" aria-hidden="true">{{ strtoupper(mb_substr($development->student->name, 0, 1)) }}</div>
    <div class="min-w-0">
        <div class="name">{{ $development->student->name }}</div>
        <div class="meta">NIS {{ $development->student->nis }} · Kelas {{ $development->student->classroom?->name ?? '-' }}</div>
    </div>
</div>

<div class="card form-card">
    <div class="card-body">
        <form action="{{ route('developments.update', $development) }}" method="POST" data-lock>
            @csrf
            @method('PUT')

            @include('developments._form')

            <div class="info-box mt-3">
                <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                <span>Mengubah catatan tidak mengirim ulang pesan WhatsApp ke orang tua.</span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg" aria-hidden="true"></i> Simpan Perubahan
                </button>
                <a href="{{ route('developments.show', $development) }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

@include('partials.form-lock')

@endsection