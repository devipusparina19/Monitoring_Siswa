@php
    preg_match('~(?:youtu\.be/|v=|shorts/|embed/)([A-Za-z0-9_-]{11})~', (string) ($url ?? ''), $yt);
    $ytId = $yt[1] ?? null;
@endphp

@if($ytId)

    @if(! empty($autoload))
        <div class="ratio ratio-16x9 yt-frame">
            <iframe src="https://www.youtube.com/embed/{{ $ytId }}"
                    title="Video rekomendasi belajar"
                    loading="lazy"
                    allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"></iframe>
        </div>
    @else
        <div class="ratio ratio-16x9 yt-lazy" data-yt="{{ $ytId }}">
            <button type="button" class="yt-play" aria-label="Putar video rekomendasi belajar">
                <img src="https://i.ytimg.com/vi/{{ $ytId }}/hqdefault.jpg" alt="" loading="lazy">
                <span class="yt-icon"><i class="bi bi-play-fill" aria-hidden="true"></i></span>
            </button>
        </div>
    @endif

    <a href="{{ $url }}" target="_blank" rel="noopener" class="small d-inline-block mt-2">
        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Buka di YouTube
    </a>

@elseif(! empty($url))

    <a href="{{ $url }}" target="_blank" rel="noopener">{{ $url }}</a>

@endif

@once
    <style>
        .yt-frame, .yt-lazy { border-radius: 12px; overflow: hidden; background: #000; }
        .yt-play { border: 0; padding: 0; background: #000; cursor: pointer; position: relative; }
        .yt-play img { width: 100%; height: 100%; object-fit: cover; opacity: .9; transition: opacity .15s; }
        .yt-play:hover img { opacity: 1; }
        .yt-icon {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
            width: 64px; height: 44px; border-radius: 12px; background: #f00; color: #fff;
            display: flex; align-items: center; justify-content: center; font-size: 2rem;
        }
    </style>

    <script>
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.yt-lazy .yt-play');
            if (!btn) return;

            var box = btn.closest('.yt-lazy');
            var id = box.getAttribute('data-yt');

            var frame = document.createElement('iframe');
            frame.src = 'https://www.youtube.com/embed/' + id + '?autoplay=1&rel=0';
            frame.title = 'Video rekomendasi belajar';
            frame.allow = 'autoplay; encrypted-media; picture-in-picture';
            frame.allowFullscreen = true;
            frame.referrerPolicy = 'strict-origin-when-cross-origin';

            box.innerHTML = '';
            box.appendChild(frame);
        });
    </script>
@endonce