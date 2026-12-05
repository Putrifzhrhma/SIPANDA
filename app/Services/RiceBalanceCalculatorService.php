<?php

namespace App\Services;

use App\Models\HasilNeraca;
use App\Models\KonsumsiPerkapita;
use App\Models\LuasSawah;
use App\Models\ParameterPerhitungan;
use App\Models\Penduduk;
use App\Models\Periode;
use App\Models\ProduksiPadi;
use App\Models\Wilayah;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RiceBalanceCalculatorService
{
    public const PARAMETER_KODE_KONVERSI = 'FAKTOR_KONVERSI_GKG_BERAS';

    public function getConversionParameter(?int $tahun = null): ParameterPerhitungan
    {
        $query = ParameterPerhitungan::where('kode_parameter', self::PARAMETER_KODE_KONVERSI)
            ->where('is_active', true);

        if ($tahun !== null) {
            $query->where('berlaku_mulai', '<=', $tahun)
                ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhere('berlaku_sampai', '>=', $tahun));
        }

        $param = $query->orderByDesc('parameter_id')->first();
        if (! $param) {
            throw new InvalidArgumentException('Parameter faktor konversi GKG ke beras belum tersedia di database.');
        }

        return $param;
    }

    public function classifyP5(?float $ratio): ?int
    {
        if ($ratio === null) {
            return null;
        }
        if ($ratio < 1.0) {
            return 1;
        }
        if ($ratio < 1.5) {
            return 2;
        }
        if ($ratio < 3.0) {
            return 3;
        }
        if ($ratio < 6.0) {
            return 4;
        }

        return 5;
    }

    public function statusNeraca(?float $ratio, float $kebutuhan): string
    {
        if ($kebutuhan <= 0.0 || $ratio === null) {
            return 'INVALID_KEBUTUHAN_NOL';
        }

        return $ratio < 1.0
            ? 'Defisit estimasi'
            : 'Non-defisit / memenuhi kebutuhan secara estimasi';
    }

    /**
     * Calculate single region-period metrics using BR-01..BR-05.
     *
     * @return array<string, mixed>
     */
    public function computeMetrics(float $produksiGkgTon, int $jumlahPenduduk, float $konsumsiKgPerkapita, float $conversionFactor): array
    {
        if ($produksiGkgTon < 0) {
            throw new InvalidArgumentException('Produksi GKG tidak boleh bernilai negatif.');
        }
        if ($jumlahPenduduk < 0) {
            throw new InvalidArgumentException('Jumlah penduduk tidak boleh bernilai negatif.');
        }
        if ($konsumsiKgPerkapita <= 0) {
            throw new InvalidArgumentException('Konsumsi beras per kapita harus lebih besar dari nol.');
        }

        $produksiBeras = round($produksiGkgTon * $conversionFactor, 2);
        $kebutuhan = round(($jumlahPenduduk * $konsumsiKgPerkapita) / 1000.0, 2);
        $neraca = round($produksiBeras - $kebutuhan, 2);

        if ($kebutuhan <= 0.0) {
            return [
                'produksi_gkg_ton' => round($produksiGkgTon, 2),
                'produksi_beras_ton' => $produksiBeras,
                'jumlah_penduduk' => $jumlahPenduduk,
                'konsumsi_kg' => round($konsumsiKgPerkapita, 4),
                'kebutuhan_ton' => $kebutuhan,
                'neraca_ton' => $neraca,
                'rasio' => null,
                'kelas_p5' => null,
                'status_neraca' => 'INVALID_KEBUTUHAN_NOL',
                'is_deficit' => null,
            ];
        }

        // Unrounded ratio from precise intermediate values matches SRS 13.1 & point_laporan 8.4
        $rawProdBeras = $produksiGkgTon * $conversionFactor;
        $rawKebutuhan = ($jumlahPenduduk * $konsumsiKgPerkapita) / 1000.0;
        $rasio = round($rawProdBeras / $rawKebutuhan, 4);

        return [
            'produksi_gkg_ton' => round($produksiGkgTon, 2),
            'produksi_beras_ton' => $produksiBeras,
            'jumlah_penduduk' => $jumlahPenduduk,
            'konsumsi_kg' => round($konsumsiKgPerkapita, 4),
            'kebutuhan_ton' => $kebutuhan,
            'neraca_ton' => $neraca,
            'rasio' => $rasio,
            'kelas_p5' => $this->classifyP5($rasio),
            'status_neraca' => $this->statusNeraca($rasio, $kebutuhan),
            'is_deficit' => $rasio < 1.0,
        ];
    }

    /**
     * Check whether a period has complete valid data for all 15 regions.
     *
     * @return array<string, mixed>
     */
    public function checkPeriodCompleteness(Periode $periode): array
    {
        $validCodes = config('sipanda.valid_region_codes');
        $regionsCount = Wilayah::whereIn('kode_wilayah', $validCodes)->where('status_aktif', true)->count();

        $prodCount = ProduksiPadi::where('periode_id', $periode->periode_id)
            ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', $validCodes))
            ->whereIn('status_data', ['RESMI', 'ASUMSI', 'SIMULASI'])
            ->distinct('wilayah_id')
            ->count('wilayah_id');

        $popCount = Penduduk::where('periode_id', $periode->periode_id)
            ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', $validCodes))
            ->whereIn('status_data', ['RESMI', 'ASUMSI', 'SIMULASI'])
            ->distinct('wilayah_id')
            ->count('wilayah_id');

        $prodStatuses = ProduksiPadi::where('periode_id', $periode->periode_id)
            ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', $validCodes))
            ->whereIn('status_data', ['RESMI', 'ASUMSI', 'SIMULASI'])
            ->pluck('status_data')
            ->unique()
            ->values();

        $popStatuses = Penduduk::where('periode_id', $periode->periode_id)
            ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', $validCodes))
            ->whereIn('status_data', ['RESMI', 'ASUMSI', 'SIMULASI'])
            ->pluck('status_data')
            ->unique()
            ->values();

        $konsumsi = KonsumsiPerkapita::where('periode_id', $periode->periode_id)
            ->where('level_data', 'PROVINSI')
            ->whereIn('status_data', ['RESMI', 'ASUMSI', 'SIMULASI'])
            ->first();

        $isComplete = ($regionsCount === 15) && ($prodCount === 15) && ($popCount === 15) && ($konsumsi !== null && $konsumsi->konsumsi_kg > 0);

        return [
            'tahun' => $periode->tahun,
            'wilayah_aktif' => $regionsCount,
            'produksi_count' => $prodCount,
            'produksi_status' => $prodStatuses->count() === 1 ? $prodStatuses->first() : ($prodStatuses->isEmpty() ? null : 'CAMPURAN'),
            'penduduk_count' => $popCount,
            'penduduk_status' => $popStatuses->count() === 1 ? $popStatuses->first() : ($popStatuses->isEmpty() ? null : 'CAMPURAN'),
            'konsumsi_tersedia' => $konsumsi !== null,
            'konsumsi_kg' => $konsumsi?->konsumsi_kg,
            'konsumsi_status' => $konsumsi ? ($konsumsi->status_asumsi && $konsumsi->status_data === 'RESMI' ? 'ASUMSI' : $konsumsi->status_data) : null,
            'is_complete' => $isComplete,
        ];
    }

    /**
     * Recalculate and persist hasil_neraca for a complete period inside a DB transaction.
     *
     * @return array<int, HasilNeraca>
     */
    public function recalculatePeriod(Periode $periode): array
    {
        $check = $this->checkPeriodCompleteness($periode);
        if (! $check['is_complete']) {
            throw new InvalidArgumentException(
                "Data periode {$periode->tahun} belum lengkap untuk 15 kabupaten/kota (produksi: {$check['produksi_count']}/15, penduduk: {$check['penduduk_count']}/15, konsumsi: ".($check['konsumsi_tersedia'] ? 'ada' : 'belum ada').').'
            );
        }

        $param = $this->getConversionParameter($periode->tahun);
        $validCodes = config('sipanda.valid_region_codes');
        $regions = Wilayah::whereIn('kode_wilayah', $validCodes)->orderBy('kode_wilayah')->get();
        $konsumsi = KonsumsiPerkapita::where('periode_id', $periode->periode_id)
            ->where('level_data', 'PROVINSI')
            ->firstOrFail();

        $prodByRegion = ProduksiPadi::where('periode_id', $periode->periode_id)->get()->keyBy('wilayah_id');
        $popByRegion = Penduduk::where('periode_id', $periode->periode_id)->get()->keyBy('wilayah_id');

        $now = now();
        $results = [];

        DB::transaction(function () use ($regions, $periode, $konsumsi, $param, $prodByRegion, $popByRegion, $now, &$results) {
            foreach ($regions as $wilayah) {
                $prod = $prodByRegion->get($wilayah->wilayah_id);
                $pop = $popByRegion->get($wilayah->wilayah_id);
                $metrics = $this->computeMetrics(
                    (float) $prod->produksi_gkg_ton,
                    (int) $pop->jumlah_jiwa,
                    (float) $konsumsi->konsumsi_kg,
                    (float) $param->nilai
                );

                $results[] = HasilNeraca::updateOrCreate(
                    [
                        'wilayah_id' => $wilayah->wilayah_id,
                        'periode_id' => $periode->periode_id,
                    ],
                    [
                        'produksi_gkg_ton' => $metrics['produksi_gkg_ton'],
                        'produksi_beras_ton' => $metrics['produksi_beras_ton'],
                        'jumlah_penduduk' => $metrics['jumlah_penduduk'],
                        'konsumsi_kg' => $metrics['konsumsi_kg'],
                        'kebutuhan_ton' => $metrics['kebutuhan_ton'],
                        'neraca_ton' => $metrics['neraca_ton'],
                        'rasio' => $metrics['rasio'],
                        'kelas_p5' => $metrics['kelas_p5'],
                        'status_neraca' => $metrics['status_neraca'],
                        'status_data_periode' => $periode->status_periode,
                        'status_konsumsi' => $konsumsi->status_asumsi ? 'ASUMSI' : $konsumsi->status_data,
                        'parameter_version' => $param->versi,
                        'calculated_at' => $now,
                    ]
                );
            }
        });

        return $results;
    }

    /**
     * Compute provincial aggregate from the 15 analysis regions ONLY (BR-06, AT-02).
     *
     * @param  iterable<HasilNeraca|array>  $rows
     */
    public function aggregateProvinceFromRows(iterable $rows): array
    {
        $totGkg = 0.0;
        $totBeras = 0.0;
        $totPop = 0;
        $totKeb = 0.0;
        $deficitCount = 0;
        $nonDeficitCount = 0;
        $invalidCount = 0;
        $count = 0;

        foreach ($rows as $row) {
            $gkg = is_array($row) ? (float) $row['produksi_gkg_ton'] : (float) $row->produksi_gkg_ton;
            $beras = is_array($row) ? (float) $row['produksi_beras_ton'] : (float) $row->produksi_beras_ton;
            $pop = is_array($row) ? (int) $row['jumlah_penduduk'] : (int) $row->jumlah_penduduk;
            $keb = is_array($row) ? (float) $row['kebutuhan_ton'] : (float) $row->kebutuhan_ton;
            $rasio = is_array($row) ? $row['rasio'] : $row->rasio;

            $totGkg += $gkg;
            $totBeras += $beras;
            $totPop += $pop;
            $totKeb += $keb;
            $count++;

            if ($rasio === null || $keb <= 0.0) {
                $invalidCount++;
            } elseif ((float) $rasio < 1.0) {
                $deficitCount++;
            } else {
                $nonDeficitCount++;
            }
        }

        $neraca = round($totBeras - $totKeb, 2);
        $provRatio = $totKeb > 0.0 ? round($totBeras / $totKeb, 2) : null;

        return [
            'jumlah_wilayah' => $count,
            'total_produksi_gkg_ton' => round($totGkg, 2),
            'total_produksi_beras_ton' => round($totBeras, 2),
            'total_penduduk' => $totPop,
            'total_kebutuhan_ton' => round($totKeb, 2),
            'neraca_provinsi_ton' => $neraca,
            'rasio_provinsi' => $provRatio,
            'jumlah_defisit' => $deficitCount,
            'jumlah_non_defisit' => $nonDeficitCount,
            'jumlah_invalid' => $invalidCount,
        ];
    }

    /**
     * Compute P6 relative productivity for 2025 (ton GKG / ha standing paddy field April 2025).
     */
    public function getRelativeProductivity2025(): array
    {
        $periode2025 = Periode::where('tahun', 2025)->first();
        if (! $periode2025) {
            return ['available' => false, 'reason' => 'Periode 2025 belum tersedia.'];
        }

        $validCodes = config('sipanda.valid_region_codes');
        $regions = Wilayah::whereIn('kode_wilayah', $validCodes)->orderBy('kode_wilayah')->get();
        $prods = ProduksiPadi::where('periode_id', $periode2025->periode_id)->get()->keyBy('wilayah_id');
        $sawahs = LuasSawah::where('periode_id', $periode2025->periode_id)->get()->keyBy('wilayah_id');

        $items = [];
        $values = [];
        $totGkg = 0.0;
        $totHa = 0.0;

        foreach ($regions as $w) {
            $p = $prods->get($w->wilayah_id);
            $s = $sawahs->get($w->wilayah_id);
            if (! $p || ! $s || (float) $s->luas_baku_ha <= 0) {
                continue;
            }
            $val = round((float) $p->produksi_gkg_ton / (float) $s->luas_baku_ha, 2);
            $totGkg += (float) $p->produksi_gkg_ton;
            $totHa += (float) $s->luas_baku_ha;
            $values[] = $val;
            $items[] = [
                'kode_wilayah' => $w->kode_wilayah,
                'nama_wilayah' => $w->nama_wilayah,
                'produksi_gkg_2025_ton' => round((float) $p->produksi_gkg_ton, 2),
                'luas_baku_sawah_ha' => round((float) $s->luas_baku_ha, 2),
                'produktivitas_relatif' => $val,
            ];
        }

        $classes = JenksClassifier::classify($values, 5);
        $palette = config('sipanda.p6_palette');

        foreach ($items as &$item) {
            $cls = JenksClassifier::assignClass($item['produktivitas_relatif'], $classes);
            $item['kelas_jenks'] = $cls;
            $item['color'] = $palette[$cls - 1] ?? $palette[0];
        }
        unset($item);

        $classesWithColors = [];
        $prevMax = null;
        foreach ($classes as $c) {
            $c['color'] = $palette[$c['kelas'] - 1] ?? $palette[0];
            $maxFmt = number_format((float) $c['max'], 2, ',', '.');
            if ($prevMax === null) {
                $c['label'] = $maxFmt;
            } else {
                $prevFmt = number_format((float) $prevMax, 2, ',', '.');
                $c['label'] = "> {$prevFmt} – {$maxFmt}";
            }
            $prevMax = $c['max'];
            $classesWithColors[] = $c;
        }

        return [
            'available' => count($items) === 15,
            'tahun' => 2025,
            'label' => 'Produktivitas relatif (ton GKG/ha)',
            'metode_klasifikasi' => 'Natural Breaks (Jenks) 5 kelas, batas atas inklusif',
            'catatan' => 'Indikator produktivitas relatif (Produksi GKG 2025 ÷ Luas Baku Sawah April 2025 SIMOTANDI), bukan produktivitas agronomis resmi berbasis luas panen.',
            'provinsi' => [
                'total_produksi_gkg_ton' => round($totGkg, 2),
                'total_luas_baku_ha' => round($totHa, 2),
                'produktivitas_relatif' => $totHa > 0 ? round($totGkg / $totHa, 2) : null,
            ],
            'classes' => $classesWithColors,
            'regions' => $items,
        ];
    }
}
