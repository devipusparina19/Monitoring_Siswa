<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#142C46">
<meta name="description" content="Sistem Informasi Monitoring Perkembangan Belajar Siswa UPTD SDN Kandangan Baru">
<title>Masuk | Monitoring Perkembangan Belajar Siswa</title>
@include('partials.favicon')
<link rel="preload" as="image" href="{{ asset('images/sekolah.jpg') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* ===== TOKENS: biru tua (utama) + emas (aksen) + netral ===== */
:root{
  --navy:#17365D; --navy-hover:#1F4676; --midnight:#142C46; --blue:#426789;
  --sky:#BFD9EE; --soft:#EAF1F7; --paper:#FAFAF7; --text:#1F2D3D; --muted:#4A5A6C;
  --line:#CBD5E0; --gold:#E8B53C; --bad:#A31D16; --bad-soft:#FBEAE8;
  --font:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
  --r-s:12px; --r-m:16px; --r-l:24px; --ease:cubic-bezier(.22,.8,.25,1);
}
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{min-height:100dvh;display:flex;flex-direction:column;font:16px/1.6 var(--font);background:var(--midnight);color:var(--text);-webkit-font-smoothing:antialiased;overflow-x:hidden}
:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}

/* ===== LATAR: foto sekolah asli, tajam ===== */
.bg{position:fixed;inset:0;z-index:-2}
.bg img{width:100%;height:100%;object-fit:cover;display:block;filter:contrast(1.05) saturate(1.06)}
.shade{position:fixed;inset:0;z-index:-1;background:linear-gradient(90deg,rgba(10,24,42,.9),rgba(20,44,70,.62) 45%,rgba(20,44,70,.2) 100%)}

/* ===== HEADER ===== */
.header{padding:20px 48px;background:linear-gradient(180deg,rgba(10,24,42,.7),transparent)}
.brand{display:flex;align-items:center;gap:13px;color:#fff;animation:rise .8s var(--ease) both}
.brand-logo{width:52px;height:52px;flex:0 0 52px;padding:3px;border-radius:var(--r-m);background:#fff;box-shadow:0 8px 22px rgba(0,0,0,.28)}
.brand-logo img{width:100%;height:100%;object-fit:contain;border-radius:var(--r-s);display:block}
.brand strong{display:block;font-size:1rem;font-weight:800;line-height:1.3}
.brand span{font-size:.875rem;color:rgba(255,255,255,.85)}

/* ===== TATA LETAK ===== */
.main{flex:1;display:flex;align-items:center;padding:12px 48px 40px}
.wrap{width:100%;max-width:1240px;margin:0 auto;display:grid;grid-template-columns:minmax(0,1fr) 450px;align-items:center;gap:64px}

/* ===== KIRI: sapaan + ilustrasi ===== */
.hero{color:#fff;min-width:0}
.hero h1{font-size:clamp(2.2rem,4.4vw,3.8rem);line-height:1.08;font-weight:800;letter-spacing:-.035em;max-width:620px;text-shadow:0 2px 24px rgba(5,15,32,.5)}
.hero h1 .line{display:block;overflow:hidden;padding-bottom:.06em}
.hero h1 .line>span{display:block;transform:translateY(105%);animation:reveal .95s var(--ease) forwards}
.hero h1 .line:nth-child(2)>span{animation-delay:.15s}
.hero h1 .line:first-child>span{animation-delay:.05s}
.stroke{display:block;width:190px;height:16px;margin-top:8px}
.stroke path{fill:none;stroke:var(--gold);stroke-width:4;stroke-linecap:round;stroke-dasharray:1;stroke-dashoffset:1;animation:draw 1.2s ease .7s forwards}
.hero p{max-width:480px;margin-top:16px;font-size:1.125rem;line-height:1.7;color:rgba(255,255,255,.94);text-shadow:0 1px 14px rgba(5,15,32,.55);animation:rise .9s var(--ease) .4s both}

.visual{position:relative;width:min(560px,100%);height:330px;margin-top:24px}
.book{position:absolute;left:50%;bottom:0;width:min(470px,88%);transform:translateX(-50%);filter:drop-shadow(0 22px 30px rgba(4,12,26,.4));animation:rise 1s var(--ease) .4s both}
.book svg{width:100%;height:auto;display:block;overflow:visible}
.pg-l,.pg-r{transform-box:fill-box;opacity:0;animation:open 1.4s var(--ease) .7s forwards}
.pg-l{transform-origin:100% 50%} .pg-r{transform-origin:0 50%}
.bar{transform-box:fill-box;transform-origin:50% 100%;transform:scaleY(0);animation:grow 1s var(--ease) forwards}
.bar:nth-of-type(1){animation-delay:1.6s}.bar:nth-of-type(2){animation-delay:1.72s}.bar:nth-of-type(3){animation-delay:1.84s}.bar:nth-of-type(4){animation-delay:1.96s}.bar:nth-of-type(5){animation-delay:2.08s}
.trend{stroke-dasharray:1;stroke-dashoffset:1;animation:draw 1.6s ease 2.1s forwards}
.dot{opacity:0;animation:fade .5s ease 3.5s forwards}

.fx{position:absolute}
.fx.f1{left:0;top:2%;--d:1.2s;--fl:float-a;--t:7s}
.fx.f2{right:0;top:26%;--d:1.5s;--fl:float-b;--t:9s}
.fx.f3{left:4%;bottom:14%;--d:1.8s;--fl:float-a;--t:8s}
.info{display:flex;align-items:center;gap:12px;width:236px;padding:13px 16px;border-radius:var(--r-m);background:#fff;color:var(--navy);font-size:.9rem;font-weight:700;line-height:1.35;box-shadow:0 20px 44px rgba(4,12,26,.36);animation:pop .8s var(--ease) var(--d) both,var(--fl) var(--t) ease-in-out calc(var(--d) + .8s) infinite}
.info i{width:38px;height:38px;flex:0 0 38px;display:grid;place-items:center;border-radius:var(--r-s);background:var(--soft);color:var(--navy)}
.info svg{width:19px;height:19px}

/* ===== KARTU LOGIN ===== */
.card{position:relative;padding:40px 38px 32px;border-radius:var(--r-l);background:var(--paper);box-shadow:0 34px 80px rgba(4,12,26,.45);animation:rise .9s var(--ease) .2s both}
.card::before{content:"";position:absolute;left:38px;top:0;width:84px;height:5px;border-radius:0 0 6px 6px;background:var(--gold)}
.hello{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:999px;background:var(--soft);color:var(--navy);font-size:.875rem;font-weight:700}
.hello svg{width:16px;height:16px}
.card h2{margin-top:14px;font-size:1.9rem;line-height:1.2;font-weight:800;letter-spacing:-.025em;color:var(--navy)}
.card .sub{margin-top:8px;color:var(--muted)}

.alert{display:flex;gap:10px;align-items:flex-start;margin-top:20px;padding:13px 15px;border-radius:var(--r-s);background:var(--bad-soft);color:var(--bad);font-size:.9375rem;font-weight:600;animation:nudge .45s ease}
.alert[hidden]{display:none}
.alert svg{width:20px;height:20px;flex:0 0 20px;margin-top:3px}
.alert small{display:block;margin-top:3px;font-weight:500}

form{margin-top:24px}
.field{margin-bottom:18px}
.field label{display:block;margin-bottom:8px;font-weight:700;color:var(--navy)}
.input-wrap{position:relative}
.lead{position:absolute;left:16px;top:50%;width:20px;height:20px;transform:translateY(-50%);color:var(--muted);pointer-events:none;transition:color .2s}
.input-wrap:focus-within .lead{color:var(--blue)}
.input{width:100%;height:56px;padding:0 16px 0 48px;border:1.5px solid var(--line);border-radius:var(--r-s);background:#fff;color:var(--text);font:1rem var(--font);transition:border-color .2s,box-shadow .2s}
.input::placeholder{color:#6B7B8C}
.input:hover{border-color:#A9B8C7}
.input:focus{outline:none;border-color:var(--blue);box-shadow:0 0 0 4px rgba(66,103,137,.2)}
.input.is-invalid{border-color:var(--bad)}
.input.has-toggle{padding-right:112px}
.toggle{position:absolute;top:50%;right:6px;transform:translateY(-50%);height:44px;padding:0 12px;display:inline-flex;align-items:center;gap:6px;border:0;border-radius:10px;background:transparent;color:var(--muted);font:700 .875rem var(--font);cursor:pointer;transition:background .2s,color .2s}
.toggle:hover{background:var(--soft);color:var(--navy)}
.toggle svg{width:20px;height:20px}
.toggle .hide{display:none}
.toggle.on .show{display:none}.toggle.on .hide{display:block}
.hint{margin-top:6px;font-size:.875rem;color:var(--muted)}
.hint[hidden]{display:none}

.button{position:relative;overflow:hidden;width:100%;height:58px;margin-top:8px;border:0;border-radius:var(--r-s);background:var(--navy);color:#fff;font:800 1.0625rem var(--font);cursor:pointer;box-shadow:0 12px 26px rgba(20,44,70,.3);transition:transform .25s,box-shadow .25s,background .25s}
.button::before{content:"";position:absolute;top:0;left:-60%;width:40%;height:100%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.28),transparent);transform:skewX(-20deg)}
.button:hover{background:var(--navy-hover);transform:translateY(-2px);box-shadow:0 18px 34px rgba(20,44,70,.38)}
.button:hover::before{animation:sheen .9s ease}
.button:active{transform:scale(.99)}
.button .in{position:relative;display:inline-flex;align-items:center;justify-content:center;gap:10px}
.arrow{width:20px;height:20px;transition:transform .25s}
.button:hover .arrow{transform:translateX(5px)}
.spinner{display:none;width:20px;height:20px;border:3px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .8s linear infinite}
.button.loading{pointer-events:none;opacity:.92}
.button.loading .spinner{display:inline-block}.button.loading .arrow{display:none}

.help{display:flex;gap:12px;margin-top:22px;padding:14px 16px;border-radius:var(--r-s);background:var(--soft);color:var(--muted);font-size:.9375rem}
.help svg{width:22px;height:22px;flex:0 0 22px;margin-top:2px;color:var(--navy)}
.help strong{display:block;color:var(--navy)}

.footer{padding:24px 48px 20px;background:linear-gradient(0deg,rgba(10,24,42,.75),transparent);color:rgba(255,255,255,.88);font-size:.875rem}
.footer strong{color:#fff}

/* ===== ANIMASI ===== */
@keyframes rise{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:none}}
@keyframes reveal{to{transform:none}}
@keyframes fade{to{opacity:1}}
@keyframes pop{from{opacity:0;transform:translateY(16px) scale(.94)}to{opacity:1;transform:none}}
@keyframes open{from{opacity:0;transform:scaleX(.04)}to{opacity:1;transform:scaleX(1)}}
@keyframes grow{to{transform:scaleY(1)}}
@keyframes draw{to{stroke-dashoffset:0}}
@keyframes float-a{0%,100%{transform:translateY(0)}50%{transform:translateY(-12px)}}
@keyframes float-b{0%,100%{transform:translateY(0)}50%{transform:translateY(12px)}}
@keyframes sheen{to{left:130%}}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes nudge{0%,100%{transform:translateX(0)}25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

/* ===== RESPONSIF ===== */
@media(max-width:1220px){.header,.main,.footer{padding-left:32px;padding-right:32px}.wrap{grid-template-columns:minmax(0,1fr) 420px;gap:36px}.info{width:210px}}
@media(max-width:980px){
  .shade{background:linear-gradient(180deg,rgba(10,24,42,.82),rgba(20,44,70,.6) 46%,rgba(10,24,42,.8))}
  .header{padding:16px 20px}.main{align-items:flex-start;padding:8px 20px 28px}.footer{padding:18px 20px}
  .wrap{grid-template-columns:1fr;gap:22px;max-width:520px}
  .hero h1{font-size:2.1rem}.hero p{font-size:1rem;margin-top:12px}.stroke{width:150px}
  .visual{height:200px;margin-top:14px}.book{width:min(320px,80%)}.fx.f2{display:none}.fx.f3{left:auto;right:0;bottom:18%}.info{width:190px;padding:11px 13px;font-size:.84rem}
  .card{padding:34px 24px 26px}.card::before{left:24px}.card h2{font-size:1.7rem}
}
@media(max-width:560px){.visual{display:none}.header{padding:14px}.main{padding:6px 14px 24px}.card{padding:32px 20px 24px}.card::before{left:20px}.brand-logo{width:46px;height:46px;flex-basis:46px}}
@media(prefers-reduced-motion:reduce){
  *,*::before,*::after{animation-duration:.01ms!important;animation-delay:0ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}
  .spinner{animation-duration:1.5s!important;animation-iteration-count:infinite!important}
}
</style>
</head>
<body>
<a href="#email" class="sr-only">Langsung ke form masuk</a>

<div class="bg" aria-hidden="true"><img src="{{ asset('images/sekolah.jpg') }}" alt="" fetchpriority="high" decoding="async"></div>
<div class="shade" aria-hidden="true"></div>

<header class="header">
  <div class="brand">
    <div class="brand-logo"><img src="{{ asset('images/logosekolah.jpg') }}" alt="Logo UPTD SDN Kandangan Baru"></div>
    <div><strong>UPTD SDN Kandangan Baru</strong><span>Monitoring Perkembangan Siswa</span></div>
  </div>
</header>

<main class="main">
<div class="wrap">

  <section class="hero">
    <h1><span class="line"><span>Setiap Perkembangan</span></span><span class="line"><span>Anak, Berarti.</span></span></h1>
    <svg class="stroke" viewBox="0 0 190 16" aria-hidden="true"><path pathLength="1" d="M3 11 C 40 2, 80 4, 118 8 S 170 12, 187 5"/></svg>
    <p>Dari ruang kelas sampai ke rumah, guru dan orang tua melihat perjalanan belajar anak yang sama.</p>

    <div class="visual" aria-hidden="true">
      <div class="book">
        <svg viewBox="0 0 500 300" fill="none">
          <ellipse cx="250" cy="278" rx="210" ry="14" fill="rgba(0,0,0,.22)"/>
          <g class="pg-l">
            <path d="M250 70C200 48 110 48 40 66L40 250C110 232 200 232 250 254Z" fill="#FAF7F2"/>
            <path d="M250 70C200 48 110 48 40 66L40 76C110 58 200 58 250 80Z" fill="#E4EBF2"/>
            <g stroke="#CFE3F3" stroke-width="3" stroke-linecap="round"><path d="M70 110H170"/><path d="M70 130H200"/><path d="M70 150H150"/><path d="M70 170H190"/></g>
            <circle cx="86" cy="205" r="9" fill="#E8B53C"/><path d="M106 205H190" stroke="#CFE3F3" stroke-width="3" stroke-linecap="round"/>
          </g>
          <g class="pg-r">
            <path d="M250 70C300 48 390 48 460 66L460 250C390 232 300 232 250 254Z" fill="#fff"/>
            <path d="M250 70C300 48 390 48 460 66L460 76C390 58 300 58 250 80Z" fill="#E4EBF2"/>
            <rect class="bar" x="285" y="190" width="24" height="42" rx="6" fill="#CFE3F3"/>
            <rect class="bar" x="319" y="168" width="24" height="64" rx="6" fill="#8FB3D1"/>
            <rect class="bar" x="353" y="146" width="24" height="86" rx="6" fill="#4F7396"/>
            <rect class="bar" x="387" y="120" width="24" height="112" rx="6" fill="#315B82"/>
            <rect class="bar" x="421" y="96" width="24" height="136" rx="6" fill="#17365D"/>
          </g>
          <path class="trend" pathLength="1" d="M296 176C320 160 338 150 365 128S420 98 433 78" stroke="#E8B53C" stroke-width="4" stroke-linecap="round"/>
          <circle class="dot" cx="433" cy="78" r="7" fill="#E8B53C"/><circle class="dot" cx="433" cy="78" r="13" stroke="#E8B53C" stroke-opacity=".45"/>
          <path d="M250 70V254" stroke="rgba(16,40,74,.18)" stroke-width="2"/>
        </svg>
      </div>
      <div class="fx f1"><div class="info"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg></i>Guru mencatat perkembangan</div></div>
      <div class="fx f2"><div class="info"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg></i>Orang tua menerima kabar</div></div>
      <div class="fx f3"><div class="info"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg></i>Anak terus berkembang</div></div>
    </div>
  </section>

  <section class="card" aria-labelledby="judul">
    <span class="hello"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.5 6.6 19.5l1.2-6L3.3 9.3l6.1-.7Z"/></svg>Untuk guru dan orang tua murid</span>
    <h2 id="judul">Selamat Datang</h2>
    <p class="sub">Masuk untuk melihat cerita belajar anak hari ini.</p>

    @if($errors->any())
      <div class="alert" role="alert" id="loginError">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v5"/><path d="M12 16.5v.01"/></svg>
        <span>{{ $errors->first() }}<small>Tidak apa-apa, coba lagi. Tekan "Lihat" untuk memastikan kata sandi sudah benar.</small></span>
      </div>
    @endif

    <div class="alert" role="alert" id="clientError" hidden>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v5"/><path d="M12 16.5v.01"/></svg>
      <span id="clientErrorText"></span>
    </div>

    {{-- Route, method, CSRF, dan name input tidak berubah --}}
    <form id="loginForm" action="{{ route('login.process') }}" method="POST" novalidate>
      @csrf
      <div class="field">
        <label for="email">Email</label>
        <div class="input-wrap">
          <svg class="lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
          <input type="email" id="email" name="email" class="input @if($errors->has('email')) is-invalid @endif" value="{{ old('email') }}" placeholder="Contoh: nama@email.com" autocomplete="email" inputmode="email" autocapitalize="none" spellcheck="false" @if($errors->has('email')) aria-invalid="true" aria-describedby="loginError" @endif required>
        </div>
      </div>

      <div class="field">
        <label for="password">Kata sandi</label>
        <div class="input-wrap">
          <svg class="lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
          <input type="password" id="password" name="password" class="input has-toggle @if($errors->has('password')) is-invalid @endif" placeholder="Masukkan kata sandi" autocomplete="current-password" @if($errors->has('password')) aria-invalid="true" aria-describedby="loginError" @endif required>
          <button type="button" class="toggle" id="toggle" aria-controls="password" aria-label="Tampilkan kata sandi">
            <svg class="show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="hide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.9 17.9A10.7 10.7 0 0 1 12 19c-6.4 0-10-7-10-7a18 18 0 0 1 4.1-5"/><path d="M9.9 5.2A10 10 0 0 1 12 5c6.4 0 10 7 10 7a18 18 0 0 1-2.2 3.2"/><path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="m2 2 20 20"/></svg>
            <span id="toggleText">Lihat</span>
          </button>
        </div>
        <p class="hint" id="caps" role="status" hidden>Caps Lock sedang menyala, huruf akan tertulis kapital semua.</p>
      </div>

      <button type="submit" class="button" id="btn">
        <span class="in">
          <span class="spinner" aria-hidden="true"></span>
          <span id="btnText">Masuk</span>
          <svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
        </span>
      </button>
    </form>

    <div class="help">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4.5"/><path d="M12 17.5v.01"/></svg>
      <span><strong>Lupa kata sandi? Tenang, kami bantu.</strong>Hubungi guru kelas atau admin sekolah.</span>
    </div>
  </section>

</div>
</main>

<footer class="footer">&copy; {{ date('Y') }} <strong>UPTD SDN Kandangan Baru</strong></footer>

<script>
(function(){
  var $=function(i){return document.getElementById(i)};
  var pw=$('password'),email=$('email'),tg=$('toggle');

  /* Lihat / sembunyikan kata sandi */
  tg.addEventListener('click',function(){
    var show=pw.type==='password';
    pw.type=show?'text':'password';
    tg.classList.toggle('on',show);
    $('toggleText').textContent=show?'Sembunyi':'Lihat';
    tg.setAttribute('aria-label',show?'Sembunyikan kata sandi':'Tampilkan kata sandi');
    pw.focus();
  });

  /* Peringatan Caps Lock */
  pw.addEventListener('keyup',function(e){$('caps').hidden=!(e.getModifierState&&e.getModifierState('CapsLock'))});
  pw.addEventListener('blur',function(){$('caps').hidden=true});

  /* Cek kolom kosong dengan bahasa yang jelas, lalu animasi memuat */
  var form=$('loginForm'),btn=$('btn'),txt=$('btnText'),box=$('clientError');
  form.addEventListener('submit',function(e){
    var msg='';
    if(!email.value.trim()){msg='Email belum diisi. Ketik email yang didaftarkan sekolah.';email.focus()}
    else if(email.value.indexOf('@')<1){msg='Email belum lengkap. Pastikan ada tanda @, contoh: nama@email.com';email.focus()}
    else if(!pw.value){msg='Kata sandi belum diisi. Ketik kata sandi Anda, lalu tekan Masuk.';pw.focus()}
    if(msg){e.preventDefault();$('clientErrorText').textContent=msg;box.hidden=false;return}
    box.hidden=true;
    setTimeout(function(){btn.classList.add('loading');btn.setAttribute('aria-busy','true');txt.textContent='Memproses...'},0);
  });
  window.addEventListener('pageshow',function(e){
    if(e.persisted){btn.classList.remove('loading');btn.removeAttribute('aria-busy');txt.textContent='Masuk'}
  });

  /* Fokus otomatis hanya di desktop (di HP keyboard akan menutupi layar) */
  if(matchMedia('(hover: hover) and (pointer: fine) and (min-width: 981px)').matches){
    (document.querySelector('.input.is-invalid')||email).focus({preventScroll:true});
  }
})();
</script>
</body>
</html>