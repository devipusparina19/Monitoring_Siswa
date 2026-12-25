<?php

$berkas = __DIR__ . '/resources/views/layouts/app.blade.php';
$isi = file_get_contents($berkas);
$asli = $isi;

$menu = <<<'BLADE'
    if ($role === 'admin') {
        $menu[] = ['label' => 'Rekapan', 'items' => [[
            'href'   => route('rekap.index'),
            'active' => request()->routeIs('rekap.*'),
            'icon'   => 'bi-clipboard-data-fill',
            'label'  => 'Rekapan Penilaian',
        ]]];
    }
BLADE;

$ubah = [
    'menu' => [
        '~[ \t]*/\* =+\s+REKAPAN PENILAIAN.*?(?=\R@endphp)~s',
        fn () => $menu,
    ],
    'judul halaman' => [
        '~@if\(\$rekap\)\s*<h1>Rekapan Penilaian</h1>.*?@else(.*?)@endif(?=\s*</div>\s*</div>\s*<div class="header-right">)~s',
        fn ($m) => trim($m[1]),
    ],
    'isi halaman' => [
        '~\{\{-- REKAPAN ADMIN.*?@else\s*@yield\(\'content\'\)\s*@endif~s',
        fn () => "@yield('content')",
    ],
];

foreach ($ubah as $nama => [$pola, $ganti]) {
    $isi = preg_replace_callback($pola, $ganti, $isi, -1, $jumlah);

    if ($jumlah !== 1) {
        exit("Bagian \"{$nama}\" tidak ditemukan. Layout tidak diubah.\n");
    }
}

file_put_contents($berkas . '.bak', $asli);
file_put_contents($berkas, $isi);

echo "Layout berhasil diubah. Cadangan: app.blade.php.bak\n";