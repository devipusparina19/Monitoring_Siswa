<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#0F2A47">
<meta name="description" content="Sistem Informasi Monitoring Perkembangan Belajar Siswa UPTD SDN Kandangan Baru">
<title>Masuk | Monitoring Perkembangan Belajar Siswa</title>
@include('partials.favicon')
<link rel="preload" as="image" href="{{ asset('images/sekolah.jpg') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{
  --navy:#17365D; --navy-2:#1F4676; --deep:#0F2A47; --blue:#426789;
  --soft:#EAF1F7; --paper:#FFFFFF; --text:#1F2D3D; --muted:#4F5F71;
  --line:#C9D4DF; --gold:#E8B53C; --gold-deep:#B8861A; --bad:#A31D16; --bad-soft:#FBEAE8;
  --serif:"Fraunces",Georgia,"Times New Roman",serif;
  --sans:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;
  --r:14px; --ease:cubic-bezier(.22,.8,.25,1);
}
*,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{min-height:100dvh;display:flex;flex-direction:column;font:16px/1.6 var(--sans);color:var(--text);background:var(--deep);-webkit-font-smoothing:antialiased;overflow-x:hidden}
:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
.sr-only{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap}

/* ===== FOTO LATAR: tajam, tanpa blur / zoom / filter yang menurunkan kualitas ===== */
.bg{position:fixed;inset:0;z-index:-2;background:var(--deep)}
.bg img{width:100%;height:100%;object-fit:cover;object-position:center 45%;display:block}
.shade{position:fixed;inset:0;z-index:-1;
  background:
    linear-gradient(90deg,rgba(9,24,43,.86) 0%,rgba(9,24,43,.55) 42%,rgba(9,24,43,.12) 100%),
    linear-gradient(180deg,rgba(9,24,43,.55) 0%,transparent 22%,transparent 70%,rgba(9,24,43,.7) 100%)}

/* ===== HEADER ===== */
.header{padding:22px clamp(20px,4vw,56px)}
.brand{display:flex;align-items:center;gap:14px;color:#fff}
.brand-logo{width:56px;height:56px;flex:0 0 56px;padding:4px;border-radius:50%;background:#fff;box-shadow:0 0 0 3px var(--gold),0 10px 24px rgba(0,0,0,.35)}
.brand-logo img{width:100%;height:100%;object-fit:contain;border-radius:50%;display:block}
.brand strong{display:block;font-size:1.0625rem;font-weight:800;line-height:1.25}
.brand span{font-size:.9rem;color:rgba(255,255,255,.88)}

/* ===== TATA LETAK ===== */
.main{flex:1;display:flex;align-items:center;padding:8px clamp(20px,4vw,56px) 40px}
.wrap{width:100%;max-width:1280px;margin:0 auto;display:grid;grid-template-columns:minmax(0,1fr) 460px;gap:72px;align-items:center}

/* ===== KIRI ===== */
.hero{color:#fff;min-width:0}
.hero h1{font-family:var(--serif);font-weight:700;font-size:clamp(2.4rem,4.6vw,4.1rem);line-height:1.08;letter-spacing:-.02em;max-width:640px;text-shadow:0 2px 28px rgba(4,12,26,.55)}
.rule{display:block;width:96px;height:5px;margin:20px 0 18px;border-radius:3px;background:var(--gold)}
.hero > p{max-width:500px;font-size:1.1875rem;line-height:1.7;color:rgba(255,255,255,.95);text-shadow:0 1px 14px rgba(4,12,26,.6)}

.steps{list-style:none;display:grid;grid-template-columns:repeat(3,1fr);gap:12px;max-width:600px;margin-top:34px}
.steps li{display:flex;align-items:center;gap:12px;padding:14px 14px;border-radius:var(--r);background:rgba(15,42,71,.62);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);font-size:.9375rem;font-weight:600;line-height:1.35}
.steps b{flex:0 0 34px;height:34px;display:grid;place-items:center;border-radius:50%;background:var(--gold);color:var(--deep);font-size:1rem;font-weight:800}

/* ===== KARTU LOGIN: seperti sampul buku rapor ===== */
.card{position:relative;padding:44px 40px 32px;border-radius:20px;background:var(--paper);box-shadow:0 40px 90px rgba(4,12,26,.5);animation:rise .8s var(--ease) both}
.card::after{content:"";position:absolute;inset:10px;border:1.5px solid #E3EAF1;border-radius:14px;pointer-events:none}
.ribbon{position:absolute;top:-4px;right:40px;width:46px;height:78px;background:var(--gold);clip-path:polygon(0 0,100% 0,100% 100%,50% 82%,0 100%);display:grid;place-items:start center;padding-top:16px;z-index:2;filter:drop-shadow(0 6px 8px rgba(0,0,0,.2))}
.ribbon svg{width:22px;height:22px;color:var(--deep)}
.card-in{position:relative;z-index:1}
.card h2{font-family:var(--serif);font-size:2.1rem;line-height:1.15;font-weight:700;color:var(--navy);letter-spacing:-.01em;padding-right:56px}
.card .sub{margin-top:8px;color:var(--muted);font-size:1.0625rem}

.alert{display:flex;gap:10px;align-items:flex-start;margin-top:20px;padding:13px 15px;border-radius:12px;background:var(--bad-soft);color:var(--bad);font-size:.9375rem;font-weight:600;animation:nudge .45s ease}
.alert[hidden]{display:none}
.alert svg{width:20px;height:20px;flex:0 0 20px;margin-top:3px}
.alert small{display:block;margin-top:3px;font-weight:500}

form{margin-top:24px}
.field{margin-bottom:18px}
.field label{display:block;margin-bottom:8px;font-weight:700;font-size:1.0625rem;color:var(--navy)}
.input-wrap{position:relative}
.lead{position:absolute;left:16px;top:50%;width:21px;height:21px;transform:translateY(-50%);color:var(--muted);pointer-events:none;transition:color .2s}
.input-wrap:focus-within .lead{color:var(--blue)}
.input{width:100%;height:58px;padding:0 16px 0 50px;border:2px solid var(--line);border-radius:12px;background:#fff;color:var(--text);font:1.0625rem var(--sans);transition:border-color .2s,box-shadow .2s}
.input::placeholder{color:#6B7B8C}
.input:hover{border-color:#A3B3C4}
.input:focus{outline:none;border-color:var(--blue);box-shadow:0 0 0 4px rgba(66,103,137,.2)}
.input.is-invalid{border-color:var(--bad)}
.input.has-toggle{padding-right:118px}
.toggle{position:absolute;top:50%;right:6px;transform:translateY(-50%);height:46px;padding:0 12px;display:inline-flex;align-items:center;gap:6px;border:0;border-radius:10px;background:var(--soft);color:var(--navy);font:700 .9rem var(--sans);cursor:pointer;transition:background .2s}
.toggle:hover{background:#D9E6F1}
.toggle svg{width:20px;height:20px}
.toggle .hide{display:none}
.toggle.on .show{display:none}.toggle.on .hide{display:block}
.hint{margin-top:6px;font-size:.9rem;color:var(--muted)}
.hint[hidden]{display:none}

.button{position:relative;overflow:hidden;width:100%;height:60px;margin-top:6px;border:0;border-radius:12px;background:var(--navy);color:#fff;font:800 1.125rem var(--sans);cursor:pointer;box-shadow:0 12px 26px rgba(15,42,71,.32);transition:transform .2s,box-shadow .2s,background .2s}
.button:hover{background:var(--navy-2);transform:translateY(-2px);box-shadow:0 18px 34px rgba(15,42,71,.4)}
.button:active{transform:scale(.99)}
.button .in{display:inline-flex;align-items:center;justify-content:center;gap:10px}
.arrow{width:21px;height:21px;transition:transform .2s}
.button:hover .arrow{transform:translateX(5px)}
.spinner{display:none;width:20px;height:20px;border:3px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:spin .8s linear infinite}
.button.loading{pointer-events:none;opacity:.92}
.button.loading .spinner{display:inline-block}.button.loading .arrow{display:none}

.help{display:flex;gap:12px;margin-top:22px;padding:14px 16px;border-radius:12px;background:var(--soft);color:var(--muted);font-size:.9375rem}
.help svg{width:22px;height:22px;flex:0 0 22px;margin-top:2px;color:var(--navy)}
.help strong{display:block;color:var(--navy)}

.footer{padding:20px clamp(20px,4vw,56px);color:rgba(255,255,255,.9);font-size:.875rem}
.footer strong{color:#fff}

@keyframes rise{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes nudge{0%,100%{transform:translateX(0)}25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

/* ===== RESPONSIF ===== */
@media(max-width:1120px){.wrap{grid-template-columns:minmax(0,1fr) 420px;gap:40px}.steps{grid-template-columns:1fr}.steps li{padding:10px 14px}}
@media(max-width:900px){
  .shade{background:linear-gradient(180deg,rgba(9,24,43,.82),rgba(9,24,43,.6) 50%,rgba(9,24,43,.85))}
  .main{align-items:flex-start;padding-top:4px}
  .wrap{grid-template-columns:1fr;gap:26px;max-width:520px}
  .hero h1{font-size:2.2rem}.hero > p{font-size:1.0625rem}.steps{display:none}
  .rule{margin:14px 0}
}
@media(max-width:560px){.card{padding:38px 22px 26px}.ribbon{right:26px}.card h2{font-size:1.75rem}.brand-logo{width:48px;height:48px;flex-basis:48px}}
@media(prefers-reduced-motion:reduce){
  *,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}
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
    <h1>Setiap perkembangan anak, berarti.</h1>
    <span class="rule" aria-hidden="true"></span>
    <p>Dari ruang kelas sampai ke rumah, guru dan orang tua melihat perjalanan belajar anak yang sama.</p>

    <ol class="steps" aria-label="Cara masuk">
      <li><b>1</b>Ketik email dari sekolah</li>
      <li><b>2</b>Ketik kata sandi</li>
      <li><b>3</b>Tekan tombol Masuk</li>
    </ol>
  </section>

  <section class="card" aria-labelledby="judul">
    <div class="ribbon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2Z"/><path d="M8 7h6"/></svg>
    </div>

    <div class="card-in">
      <h2 id="judul">Selamat datang</h2>
      <p class="sub">Masuk untuk melihat perkembangan belajar anak.</p>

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
        <span><strong>Lupa kata sandi?</strong>Hubungi guru kelas atau admin sekolah.</span>
      </div>
    </div>
  </section>

</div>
</main>

<footer class="footer">&copy; {{ date('Y') }} <strong>UPTD SDN Kandangan Baru</strong></footer>

<script>
(function(){
  var $=function(i){return document.getElementById(i)};
  var pw=$('password'),email=$('email'),tg=$('toggle');

  tg.addEventListener('click',function(){
    var show=pw.type==='password';
    pw.type=show?'text':'password';
    tg.classList.toggle('on',show);
    $('toggleText').textContent=show?'Sembunyi':'Lihat';
    tg.setAttribute('aria-label',show?'Sembunyikan kata sandi':'Tampilkan kata sandi');
    pw.focus();
  });

  pw.addEventListener('keyup',function(e){$('caps').hidden=!(e.getModifierState&&e.getModifierState('CapsLock'))});
  pw.addEventListener('blur',function(){$('caps').hidden=true});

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

  if(matchMedia('(hover: hover) and (pointer: fine) and (min-width: 901px)').matches){
    (document.querySelector('.input.is-invalid')||email).focus({preventScroll:true});
  }
})();
</script>
</body>
</html>