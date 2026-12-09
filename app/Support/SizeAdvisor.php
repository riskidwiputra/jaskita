<?php

namespace App\Support;

/**
 * Menentukan ukuran jas dari ukuran badan pelanggan.
 *
 * Tabel dada dan panjang jas mengikuti tabel ukuran JasKita (cm). Batas berat dan
 * tinggi badan hanya perkiraan untuk pelanggan yang tidak tahu lebar dadanya.
 */
class SizeAdvisor
{
    public const SIZES = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

    /**
     * dada / panjang = [min, maks] dari tabel ukuran toko.
     * berat / tinggi = batas atas perkiraan (kg, cm).
     * celana = lingkar pinggang (inci) yang biasa dipasangkan, selain ukuran huruf yang sama.
     */
    public const CHART = [
        'pria' => [
            'S' => ['dada' => [92, 96], 'panjang' => [68, 70], 'berat' => 58, 'tinggi' => 165, 'celana' => ['28', '29']],
            'M' => ['dada' => [97, 102], 'panjang' => [70, 72], 'berat' => 66, 'tinggi' => 170, 'celana' => ['30', '31']],
            'L' => ['dada' => [103, 108], 'panjang' => [72, 74], 'berat' => 75, 'tinggi' => 175, 'celana' => ['32', '33']],
            'XL' => ['dada' => [109, 114], 'panjang' => [74, 76], 'berat' => 85, 'tinggi' => 180, 'celana' => ['34', '35']],
            'XXL' => ['dada' => [115, 120], 'panjang' => [76, 78], 'berat' => 95, 'tinggi' => 185, 'celana' => ['36', '37']],
            'XXXL' => ['dada' => [121, 126], 'panjang' => [78, 80], 'berat' => INF, 'tinggi' => INF, 'celana' => ['38', '39', '40']],
        ],
        'wanita' => [
            'S' => ['dada' => [84, 88], 'panjang' => [58, 60], 'berat' => 50, 'tinggi' => 155, 'celana' => ['26', '27']],
            'M' => ['dada' => [89, 94], 'panjang' => [60, 62], 'berat' => 57, 'tinggi' => 160, 'celana' => ['28', '29']],
            'L' => ['dada' => [95, 100], 'panjang' => [62, 64], 'berat' => 64, 'tinggi' => 165, 'celana' => ['30', '31']],
            'XL' => ['dada' => [101, 106], 'panjang' => [64, 66], 'berat' => 72, 'tinggi' => 170, 'celana' => ['32', '33']],
            'XXL' => ['dada' => [107, 112], 'panjang' => [66, 68], 'berat' => 80, 'tinggi' => 175, 'celana' => ['34', '35']],
            'XXXL' => ['dada' => [113, 118], 'panjang' => [68, 70], 'berat' => INF, 'tinggi' => INF, 'celana' => ['36', '37', '38']],
        ],
    ];

    /** Ukuran dari lebar dada dan panjang badan; ambil yang lebih besar agar jas tidak sesak atau kependekan. */
    public static function fromChest(string $gender, float $lebarDada, float $panjangBadan): string
    {
        return self::larger(
            self::firstFitting($gender, fn (array $row) => $lebarDada <= $row['dada'][1]),
            self::firstFitting($gender, fn (array $row) => $panjangBadan <= $row['panjang'][1]),
        );
    }

    /** Ukuran perkiraan dari berat dan tinggi badan. */
    public static function fromBody(string $gender, float $beratBadan, float $tinggiBadan): string
    {
        return self::larger(
            self::firstFitting($gender, fn (array $row) => $beratBadan <= $row['berat']),
            self::firstFitting($gender, fn (array $row) => $tinggiBadan <= $row['tinggi']),
        );
    }

    /**
     * Ukuran sebuah jas di gudang: dari lebar dada/panjang badan barang bila diisi,
     * kalau tidak dari kolom ukuran ("3XL" dianggap sama dengan "XXXL").
     */
    public static function itemSize(string $gender, mixed $label, ?float $lebarDada = null, ?float $panjangBadan = null): ?string
    {
        if ($lebarDada) {
            return self::fromChest($gender, $lebarDada, $panjangBadan ?: 0);
        }

        return self::normalize($label);
    }

    /** Ukuran bawahan yang cocok: huruf yang sama dengan jas, atau lingkar pinggang padanannya. */
    public static function bottomSizes(string $gender, string $size): array
    {
        return array_merge([$size], self::CHART[$gender][$size]['celana'] ?? []);
    }

    /** Ukuran tepat satu tingkat di bawah dan di atas. */
    public static function neighbours(string $size): array
    {
        $index = array_search($size, self::SIZES, true);
        if ($index === false) {
            return [];
        }

        return array_values(array_filter([self::SIZES[$index - 1] ?? null, self::SIZES[$index + 1] ?? null]));
    }

    public static function normalize(mixed $label): ?string
    {
        $label = strtoupper(str_replace(' ', '', trim((string) $label)));
        $label = ['3XL' => 'XXXL', '2XL' => 'XXL'][$label] ?? $label;

        return $label === '' || $label === '-' ? null : $label;
    }

    private static function firstFitting(string $gender, callable $fits): string
    {
        foreach (self::CHART[$gender] as $size => $row) {
            if ($fits($row)) {
                return $size;
            }
        }

        return array_key_last(self::CHART[$gender]);
    }

    private static function larger(string $a, string $b): string
    {
        return array_search($a, self::SIZES, true) >= array_search($b, self::SIZES, true) ? $a : $b;
    }
}
