{{-- Favicon & ikon aplikasi: logo UPTD SDN Kandangan Baru.
     File ikon ada di folder public/ (dibuat dari public/images/logosekolah.jpg).
     Parameter ?v= (waktu ubah file) memaksa browser memuat ulang ikon ketika file diganti,
     karena browser biasanya menyimpan favicon sangat lama di cache. --}}
@php $faviconVer = @filemtime(public_path('favicon.ico')) ?: 1; @endphp
<link rel="icon" href="{{ asset('favicon.ico') }}?v={{ $faviconVer }}" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v={{ $faviconVer }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v={{ $faviconVer }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v={{ $faviconVer }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}?v={{ $faviconVer }}">