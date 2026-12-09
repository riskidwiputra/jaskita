<?php

namespace App\Support;

use App\Models\Barang;

/**
 * Jas dan bawahan yang tersedia untuk ukuran pelanggan. Pelanggan melihat kode barang
 * (misalnya JP001), bukan nama barang; setiap kode adalah satu barang fisik.
 */
class SuitCatalog
{
    /** Jenis barang di admin per kategori, untuk pria dan wanita. */
    public const TYPES = [
        'pria' => ['jas' => ['Jas Pria'], 'celana' => ['Celana Pria']],
        'wanita' => ['jas' => ['Jas Wanita'], 'celana' => ['Celana Wanita', 'Rok Wanita']],
    ];

    /**
     * Bila ukuran yang pas sedang kosong, ukuran terdekat (satu tingkat di bawah/di atas)
     * ditampilkan dan ditandai di "nearest".
     */
    public static function forSize(string $gender, string $size): array
    {
        $types = self::TYPES[$gender];
        $neighbours = SizeAdvisor::neighbours($size);

        $jas = self::items($types['jas'], $gender, [$size]);
        $nearestJas = $jas === [];
        if ($nearestJas) {
            $jas = self::items($types['jas'], $gender, $neighbours);
        }

        $bottomSizes = SizeAdvisor::bottomSizes($gender, $size);
        $celana = self::items($types['celana'], $gender, $bottomSizes);
        $nearestCelana = $celana === [];
        if ($nearestCelana) {
            $nearby = array_merge(...array_map(fn ($s) => SizeAdvisor::bottomSizes($gender, $s), $neighbours));
            $celana = self::items($types['celana'], $gender, $nearby);
        }

        return [
            'gender' => $gender,
            'size' => $size,
            'bottomSizes' => $bottomSizes,
            'catalog' => ['jas' => $jas, 'celana' => $celana],
            'nearest' => ['jas' => $nearestJas && $jas !== [], 'celana' => $nearestCelana && $celana !== []],
        ];
    }

    /**
     * Barang tersedia dari jenis tertentu yang ukurannya ada di $sizes.
     *
     * @return array<int, array{code: string, size: ?string, photo: ?string, video: ?string}>
     */
    private static function items(array $types, string $gender, array $sizes): array
    {
        return Barang::query()
            ->whereIn('type', $types)
            ->where('status', 'tersedia')
            ->where(fn ($query) => $query->whereNull('jumlah_barang')->orWhere('jumlah_barang', '>', 0))
            ->whereNotNull('kode_barang')
            ->where('kode_barang', '!=', '')
            ->orderBy('kode_barang')
            ->get(['kode_barang', 'ukuran', 'type', 'foto', 'video', 'lebar_dada', 'panjang_badan'])
            ->map(fn (Barang $barang) => [
                'code' => trim($barang->kode_barang),
                'size' => str_starts_with((string) $barang->type, 'Jas')
                    ? SizeAdvisor::itemSize($gender, $barang->ukuran, $barang->lebar_dada, $barang->panjang_badan)
                    : SizeAdvisor::normalize($barang->ukuran),
                'photo' => $barang->foto ? asset('storage/'.$barang->foto) : null,
                'video' => $barang->video ? asset('storage/'.$barang->video) : null,
            ])
            ->filter(fn (array $item) => in_array($item['size'], $sizes, true))
            ->values()
            ->all();
    }
}
