@extends('layouts.app')

@section('title', 'Edit Monitoring')

@push('styles')
    @include('partials.ui-extras')
@endpush

@section('content')

<div class="student-banner form-card">
    <div class="person-avatar lg">{{ strtoupper(mb_substr($development->student->name, 0, 1)) }}</div>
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

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan Perubahan</button>
                <a href="{{ route('developments.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

@include('partials.form-lock')

@endsection