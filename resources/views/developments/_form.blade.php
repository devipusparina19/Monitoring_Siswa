@php $d = $development ?? null; @endphp

<div class="row g-3">
    <div class="col-md-7">
        <label class="form-label" for="subject_id">Mata Pelajaran</label>
        <select id="subject_id" name="subject_id" class="form-select @error('subject_id') is-invalid @enderror" required>
            <option value="">Pilih mata pelajaran</option>
            @foreach($subjects as $subject)
                <option value="{{ $subject->id }}" @selected(old('subject_id', $d?->subject_id) == $subject->id)>{{ $subject->name }}</option>
            @endforeach
        </select>
        @error('subject_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-5">
        <label class="form-label" for="monitoring_date">Tanggal Monitoring</label>
        <input id="monitoring_date" type="date" name="monitoring_date" required max="{{ now()->format('Y-m-d') }}"
            class="form-control @error('monitoring_date') is-invalid @enderror"
            value="{{ old('monitoring_date', ($d?->monitoring_date ?? now())->format('Y-m-d')) }}">
        @error('monitoring_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @foreach ([
        ['ability', 'Kemampuan yang Diamati', true],
        ['development', 'Perkembangan', true],
        ['note', 'Catatan (boleh kosong)', false],
        ['suggestion', 'Saran Belajar (boleh kosong)', false],
    ] as [$nama, $label, $wajib])
        <div class="col-12">
            <label class="form-label" for="{{ $nama }}">{{ $label }}</label>
            <textarea id="{{ $nama }}" name="{{ $nama }}" rows="3" maxlength="2000" @required($wajib)
                class="form-control @error($nama) is-invalid @enderror">{{ old($nama, $d?->{$nama}) }}</textarea>
            @error($nama) <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    @endforeach

    <div class="col-12">
        <label class="form-label" for="video_url">Link Video Belajar YouTube (boleh kosong)</label>
        <input id="video_url" type="url" name="video_url" maxlength="255" placeholder="https://youtu.be/..."
            class="form-control @error('video_url') is-invalid @enderror" value="{{ old('video_url', $d?->video_url) }}">
        @error('video_url') <div class="invalid-feedback">Masukkan link YouTube yang benar.</div> @enderror
    </div>
</div>