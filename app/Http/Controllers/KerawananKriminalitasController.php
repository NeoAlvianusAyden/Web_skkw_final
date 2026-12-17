<?php

namespace App\Http\Controllers;

use App\Models\Region;
use App\Services\WilayahService;

/**
 * Peta Kerawanan Kriminalitas per desa (skoring berbobot + klasifikasi interval sama).
 * Data: database/data/kriminalitas_ngemplak.json. Kejadian tanpa nama desa (desa = null) tidak dihitung.
 *
 * Skor = 3 x kekerasan/korban jiwa + 2 x pidana lain + 1 x pelanggaran.
 */
class KerawananKriminalitasController extends Controller
{
    private const BOBOT = ['kekerasan' => 3, 'pidana' => 2, 'pelanggaran' => 1];

    public function index(WilayahService $wilayah)
    {
        $data = json_decode(file_get_contents(database_path('data/kriminalitas_ngemplak.json')), true);
        $regions = Region::orderBy('name')->get(['id', 'name', 'boundary']);
        $perDesa = collect($data['kejadian'])->whereNotNull('desa')->groupBy('desa');

        $desa = $regions->map(function ($region) use ($perDesa) {
            $kejadian = $perDesa->get($region->name, collect());
            $jumlah = [];
            $skor = 0;
            foreach (self::BOBOT as $kategori => $bobot) {
                $jumlah[$kategori] = $kejadian->where('kategori', $kategori)->count();
                $skor += $bobot * $jumlah[$kategori];
            }

            return ['id' => $region->id, 'name' => $region->name, 'skor' => $skor, 'total' => $kejadian->count()] + $jumlah;
        });

        // Interval sama: (skor tertinggi - skor terendah) / 3
        $min = (int) $desa->min('skor');
        $interval = ((int) $desa->max('skor') - $min) / 3;

        $desa = $desa->map(function ($d) use ($min, $interval) {
            $d['kelas'] = match (true) {
                $d['skor'] <= $min + $interval => 'rendah',
                $d['skor'] <= $min + 2 * $interval => 'sedang',
                default => 'tinggi',
            };

            return $d;
        })->sortByDesc('skor')->values();

        return view('kriminalitas.index', [
            'desa' => $desa,
            'regions' => $regions,
            'kecamatan' => ['boundary' => $wilayah->kecamatanRings(), 'bounds' => $wilayah->bounds()],
            'sumber' => $data['sumber'],
            'jumlahDipetakan' => $desa->sum('total'),
            'jumlahKejadian' => count($data['kejadian']),
        ]);
    }
}
