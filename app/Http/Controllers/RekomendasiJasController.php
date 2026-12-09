<?php

namespace App\Http\Controllers;

use App\Support\SizeAdvisor;
use App\Support\SuitCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Jas dan bawahan yang cocok dengan ukuran badan pelanggan (pemilih jas di landing page).
 * Pakai lebar dada + panjang badan, atau berat + tinggi badan bila pelanggan tidak tahu lebar dadanya.
 */
class RekomendasiJasController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $byChest = $request->input('mode') !== 'badan';

        $data = $request->validate([
            'jenis' => 'required|in:pria,wanita',
            ...($byChest ? [
                'lebar_dada' => 'required|numeric|between:60,160',
                'panjang_badan' => 'required|numeric|between:40,110',
            ] : [
                'berat_badan' => 'required|numeric|between:30,200',
                'tinggi_badan' => 'required|numeric|between:130,220',
            ]),
        ], [
            'jenis.required' => 'Pilih jas pria atau jas wanita.',
            'jenis.in' => 'Pilih jas pria atau jas wanita.',
            'lebar_dada.required' => 'Isi lebar dada kamu.',
            'lebar_dada.between' => 'Lebar dada biasanya antara 60 dan 160 cm.',
            'panjang_badan.required' => 'Isi panjang badan kamu.',
            'panjang_badan.between' => 'Panjang badan biasanya antara 40 dan 110 cm.',
            'berat_badan.required' => 'Isi berat badan kamu.',
            'berat_badan.between' => 'Berat badan biasanya antara 30 dan 200 kg.',
            'tinggi_badan.required' => 'Isi tinggi badan kamu.',
            'tinggi_badan.between' => 'Tinggi badan biasanya antara 130 dan 220 cm.',
            '*.numeric' => 'Isi dengan angka.',
        ]);

        $gender = $data['jenis'];
        $size = $byChest
            ? SizeAdvisor::fromChest($gender, (float) $data['lebar_dada'], (float) $data['panjang_badan'])
            : SizeAdvisor::fromBody($gender, (float) $data['berat_badan'], (float) $data['tinggi_badan']);

        return response()->json(SuitCatalog::forSize($gender, $size) + ['estimated' => ! $byChest]);
    }
}
