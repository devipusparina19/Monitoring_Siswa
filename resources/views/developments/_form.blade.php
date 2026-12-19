@php
    $d = $development ?? null;

    $tanggal = old('monitoring_date', $d?->monitoring_date?->format('Y-m-d') ?? now()->toDateString());

    $mapelTerpilih = old(
        'subject_id',
        $d?->subject_id ?? ($subjects->count() === 1 ? $subjects->first()->id : null)
    );
@endphp

<div class="row g-3">

    <div class="col-12 col-md-6">
        <label class="form-label" for="subject_id">Mata pelajaran <span class="text-danger">*</span></label>
        <select id="subject_id" name="subject_id" class="form-select @error('subject_id') is-invalid @enderror" required>
            <option value="">Pilih mata pelajaran</option>
            @foreach($subjects as $mapel)
                <option value="{{ $mapel->id }}" @selected((int) $mapelTerpilih === (int) $mapel->id)>{{ $mapel->name }}</option>
            @endforeach
        </select>
        @error('subject_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-6">
        <label class="form-label" for="monitoring_date">Tanggal monitoring <span class="text-danger">*</span></label>
        <input id="monitoring_date" type="date" name="monitoring_date"
               class="form-control @error('monitoring_date') is-invalid @enderror"
               value="{{ $tanggal }}" max="{{ now()->toDateString() }}" required>
        <div class="form-text">Penilaian rutin dilakukan seminggu sekali, setiap hari Jumat.</div>
        @error('monitoring_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="ability">Kemampuan yang diamati <span class="text-danger">*</span></label>
        <textarea id="ability" name="ability" rows="3" maxlength="2000"
                  class="form-control @error('ability') is-invalid @enderror"
                  placeholder="Contoh: Membaca kalimat sederhana dengan lancar" required>{{ old('ability', $d?->ability) }}</textarea>
        @error('ability') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="development">Perkembangan <span class="text-danger">*</span></label>
        <textarea id="development" name="development" rows="4" maxlength="2000"
                  class="form-control @error('development') is-invalid @enderror"
                  placeholder="Jelaskan perkembangan siswa pada minggu ini" required>{{ old('development', $d?->development) }}</textarea>
        @error('development') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-6">
        <label class="form-label" for="note">Catatan <span class="cell-muted">(opsional)</span></label>
        <textarea id="note" name="note" rows="3" maxlength="2000"
                  class="form-control @error('note') is-invalid @enderror"
                  placeholder="Hal lain yang perlu dicatat">{{ old('note', $d?->note) }}</textarea>
        @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-6">
        <label class="form-label" for="suggestion">Saran belajar <span class="cell-muted">(opsional)</span></label>
        <textarea id="suggestion" name="suggestion" rows="3" maxlength="2000"
                  class="form-control @error('suggestion') is-invalid @enderror"
                  placeholder="Saran untuk belajar di rumah">{{ old('suggestion', $d?->suggestion) }}</textarea>
        @error('suggestion') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    {{-- VIDEO REKOMENDASI --}}
    <div class="col-12">
        <div class="border rounded-3 p-3">
            <label class="form-label mb-1" for="video_url">
                <i class="bi bi-youtube text-danger" aria-hidden="true"></i>
                Video rekomendasi belajar <span class="cell-muted">(opsional)</span>
            </label>
            <input id="video_url" type="url" name="video_url" inputmode="url" autocomplete="off"
                   class="form-control @error('video_url') is-invalid @enderror"
                   placeholder="https://www.youtube.com/watch?v=..."
                   value="{{ old('video_url', $d?->video_url) }}">
            <div class="form-text">Tempel tautan YouTube. Video akan tampil langsung di catatan ini dan bisa dilihat orang tua lewat website.</div>
            @error('video_url') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

            <div id="videoPreview" class="mt-3" aria-live="polite"></div>
        </div>
    </div>

</div>

<script>
    (function () {
        var input = document.getElementById('video_url');
        var box = document.getElementById('videoPreview');
        var lastId = null;

        function extractId(url) {
            var m = url.match(/(?:youtu\.be\/|v=|shorts\/|embed\/)([A-Za-z0-9_-]{11})/);
            return m ? m[1] : null;
        }

        function render() {
            var value = input.value.trim();

            if (!value) {
                lastId = null;
                box.innerHTML = '';
                return;
            }

            var id = extractId(value);

            if (!id) {
                lastId = null;
                box.innerHTML = '<div class="text-danger small">Tautan belum dikenali sebagai video YouTube.</div>';
                return;
            }

            if (id === lastId) return;
            lastId = id;

            box.innerHTML =
                '<div class="small cell-muted mb-2">Pratinjau video:</div>' +
                '<div class="ratio ratio-16x9" style="max-width:560px;border-radius:12px;overflow:hidden">' +
                '<iframe src="https://www.youtube.com/embed/' + id + '" title="Pratinjau video" allowfullscreen ' +
                'referrerpolicy="strict-origin-when-cross-origin"></iframe></div>';
        }

        var timer;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(render, 400);
        });
        input.addEventListener('change', render);

        render();
    })();
</script>