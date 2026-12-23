<?php

namespace App\Support;

/** Satu aturan baca nama kelas: "II A", "2-a", "Kelas 2A" semuanya = "2A". */
class NamaKelas
{
    private const ROMAWI = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6];

    /** @return array{0:int,1:string}|null [tingkat, rombel], null bila tidak valid */
    public static function urai(string $nama): ?array
    {
        $s = strtoupper($nama);
        $s = preg_replace('/^\s*KELAS/', '', $s);
        $s = preg_replace('/[\s.\-]+/', '', $s);

        // rombel dibatasi A-H supaya "VI" tidak terbaca sebagai "V rombel I"
        if (! preg_match('/^(III|II|IV|VI|V|I|[1-6])([A-H]?)$/', $s, $m)) {
            return null;
        }

        return [self::ROMAWI[$m[1]] ?? (int) $m[1], $m[2]];
    }

    public static function normal(string $nama): ?string
    {
        $h = self::urai($nama);

        return $h ? $h[0].$h[1] : null;
    }

    public static function tingkat(string $nama): ?int
    {
        return self::urai($nama)[0] ?? null;
    }
}