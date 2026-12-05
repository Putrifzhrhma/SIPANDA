<?php

namespace App\Services;

use App\Models\BobotKriteria;
use App\Models\HasilAksesibilitas;
use App\Models\HasilNeraca;
use App\Models\HasilSkoring;
use App\Models\LuasSawah;
use App\Models\ModelSkoring;
use App\Models\Periode;
use App\Models\Wilayah;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ScoringModelService
{
    public const REQUIRED_CRITERIA = [
        'rasio_neraca' => ['nama' => 'Rasio Neraca Beras', 'arah' => 'POSITIF', 'satuan' => 'rasio'],
        'indeks_tren_produksi' => ['nama' => 'Tren Produksi Padi (Indeks 2021=100)', 'arah' => 'POSITIF', 'satuan' => 'indeks'],
        'produktivitas_relatif' => ['nama' => 'Produktivitas Relatif Lahan Sawah 2025', 'arah' => 'POSITIF', 'satuan' => 'ton GKG/ha'],
        'jarak_fasilitas_km' => ['nama' => 'Aksesibilitas Jarak Jaringan ke Fasilitas', 'arah' => 'NEGATIF', 'satuan' => 'km'],
    ];

    /**
     * Create a new scoring model version (draft or pending approval) while enforcing weight rules.
     */
    public function createVersion(array $payload, ?int $penggunaId = null): ModelSkoring
    {
        $criteriaInput = $payload['kriteria'] ?? [];
        $status = strtoupper($payload['status_persetujuan'] ?? 'DRAFT');

        if (!in_array($status, ['MENUNGGU_PENETAPAN', 'DRAFT', 'DISETUJUI'], true)) {
            throw new InvalidArgumentException('Status persetujuan model tidak valid.');
        }

        // Validate all 4 candidate criteria
        $byCode = [];
        $weightSum = 0.0;
        $allWeightsSet = true;

        foreach ($criteriaInput as $item) {
            $kode = $item['kode_kriteria'] ?? '';
            if (!isset(self::REQUIRED_CRITERIA[$kode])) {
                throw new InvalidArgumentException("Kriteria '{$kode}' bukan bagian dari 4 kandidat kriteria resmi.");
            }
            $bobot = isset($item['bobot']) && $item['bobot'] !== '' && $item['bobot'] !== null
                ? (float) $item['bobot']
                : null;
            if ($bobot !== null && $bobot < 0) {
                throw new InvalidArgumentException("Bobot kriteria '{$kode}' tidak boleh bernilai negatif.");
            }
            if ($bobot === null) {
                $allWeightsSet = false;
            } else {
                $weightSum += $bobot;
            }
            $byCode[$kode] = [
                'kode_kriteria' => $kode,
                'nama_kriteria' => self::REQUIRED_CRITERIA[$kode]['nama'],
                'bobot' => $bobot,
                'arah_pengaruh' => $item['arah_pengaruh'] ?? self::REQUIRED_CRITERIA[$kode]['arah'],
                'metode_normalisasi' => $item['metode_normalisasi'] ?? ($payload['metode_normalisasi'] ?? null),
                'satuan' => self::REQUIRED_CRITERIA[$kode]['satuan'],
                'catatan' => $item['catatan'] ?? null,
            ];
        }

        if (count($byCode) !== 4) {
            throw new InvalidArgumentException('Model skor P4 wajib menyertakan seluruh 4 kandidat kriteria dari laporan final.');
        }

        if ($status === 'DISETUJUI') {
            if (!$allWeightsSet || abs($weightSum - 1.0) > 0.0001) {
                throw new InvalidArgumentException('Model tidak dapat disetujui/diaktifkan bila bobot belum lengkap atau total bobot tidak sama dengan 1,0000.');
            }
            if (empty($payload['periode_acuan']) || $payload['batas_rendah_maks'] === null || $payload['batas_sedang_maks'] === null) {
                throw new InvalidArgumentException('Persetujuan model mewajibkan periode acuan serta batas kelas rendah/sedang/tinggi.');
            }
        } elseif ($allWeightsSet && abs($weightSum - 1.0) > 0.0001) {
            throw new InvalidArgumentException('Total bobot kriteria harus sama dengan 1,0000 apabila seluruh bobot diisi.');
        }

        return DB::transaction(function () use ($payload, $status, $byCode, $penggunaId) {
            if ($status === 'DISETUJUI') {
                ModelSkoring::where('is_active', true)->update(['is_active' => false]);
            }

            $model = ModelSkoring::create([
                'nama_model' => $payload['nama_model'] ?? 'Model Ketahanan Beras Lampung (P4)',
                'versi' => $payload['versi'],
                'metode' => $payload['metode'] ?? 'Weighted Linear Combination',
                'periode_acuan' => $payload['periode_acuan'] ?? null,
                'batas_rendah_maks' => $payload['batas_rendah_maks'] ?? null,
                'batas_sedang_maks' => $payload['batas_sedang_maks'] ?? null,
                'status_persetujuan' => $status,
                'disetujui_oleh' => $status === 'DISETUJUI' ? ($payload['disetujui_oleh'] ?? 'Admin Metode') : null,
                'disetujui_pada' => $status === 'DISETUJUI' ? now() : null,
                'catatan' => $payload['catatan'] ?? null,
                'is_active' => $status === 'DISETUJUI',
            ]);

            foreach ($byCode as $row) {
                BobotKriteria::create(array_merge($row, ['model_id' => $model->model_id]));
            }

            if ($status === 'DISETUJUI') {
                $this->computeAndStoreScores($model, $byCode);
            }

            AuditLogger::log(
                'CREATE_SCORING_MODEL_VERSION',
                'model_skoring',
                $model->model_id,
                "Membuat versi model skor P4 '{$model->versi}' dengan status {$model->status_persetujuan}.",
                ['criteria' => $byCode],
                $penggunaId
            );

            return $model->load('bobotKriteria');
        });
    }

    private function computeAndStoreScores(ModelSkoring $model, array $byCode): void
    {
        $tahun = (int) ($model->periode_acuan ?: 2025);
        $periode = Periode::where('tahun', $tahun)->first();
        if (! $periode) {
            throw new InvalidArgumentException("Periode acuan {$tahun} tidak ditemukan untuk menghitung skor P4.");
        }

        $regions = Wilayah::whereIn('kode_wilayah', config('sipanda.valid_region_codes'))->get();
        $neracaMap = HasilNeraca::where('periode_id', $periode->periode_id)->get()->keyBy('wilayah_id');
        if ($neracaMap->count() < $regions->count()) {
            throw new InvalidArgumentException("Data neraca periode acuan {$tahun} belum lengkap 15 wilayah untuk menghitung skor P4.");
        }

        $periode2021 = Periode::where('tahun', 2021)->first();
        $neraca2021 = $periode2021
            ? HasilNeraca::where('periode_id', $periode2021->periode_id)->get()->keyBy('wilayah_id')
            : collect();

        $sawahMap = LuasSawah::where('periode_id', $periode->periode_id)->get()->keyBy('wilayah_id');
        if ($sawahMap->isEmpty()) {
            $sawahMap = LuasSawah::all()->keyBy('wilayah_id');
        }

        $aksesGrouped = HasilAksesibilitas::all()->groupBy('wilayah_id');
        $rawValues = [];

        foreach ($regions as $w) {
            $n = $neracaMap->get($w->wilayah_id);
            $n21 = $neraca2021->get($w->wilayah_id);
            $sawah = $sawahMap->get($w->wilayah_id);
            $akses = $aksesGrouped->get($w->wilayah_id, collect());

            $prodYear = (float) ($n?->produksi_gkg_ton ?? 0);
            $prod21 = (float) ($n21?->produksi_gkg_ton ?? 0);
            $luas = (float) ($sawah?->luas_baku_ha ?? 0);

            $jarakGudang = $akses->firstWhere('jenis_fasilitas', 'Gudang Bulog')?->jarak_km;
            $jarakPelabuhan = $akses->firstWhere('jenis_fasilitas', 'Pelabuhan')?->jarak_km;
            $jarakGabungan = ($jarakGudang !== null && $jarakPelabuhan !== null)
                ? (0.5 * (float) $jarakGudang + 0.5 * (float) $jarakPelabuhan)
                : (float) ($jarakGudang ?? $jarakPelabuhan ?? 0);

            $rawValues[$w->wilayah_id] = [
                'rasio_neraca' => (float) ($n?->rasio ?? 0),
                'indeks_tren_produksi' => $prod21 > 0 ? ($prodYear / $prod21) * 100.0 : 100.0,
                'produktivitas_relatif' => $luas > 0 ? ($prodYear / $luas) : 0.0,
                'jarak_fasilitas_km' => $jarakGabungan,
            ];
        }

        $minMax = [];
        foreach (array_keys(self::REQUIRED_CRITERIA) as $code) {
            $col = array_column($rawValues, $code);
            $minMax[$code] = ['min' => min($col), 'max' => max($col)];
        }

        $lowMax = (float) $model->batas_rendah_maks;
        $medMax = (float) $model->batas_sedang_maks;

        foreach ($regions as $w) {
            $score = 0.0;
            $normDetails = [];

            foreach ($byCode as $code => $cfg) {
                $val = $rawValues[$w->wilayah_id][$code];
                $min = $minMax[$code]['min'];
                $max = $minMax[$code]['max'];
                $range = $max - $min;

                if ($range <= 0.0) {
                    $norm = 1.0;
                } elseif (($cfg['arah_pengaruh'] ?? 'POSITIF') === 'NEGATIF') {
                    $norm = ($max - $val) / $range;
                } else {
                    $norm = ($val - $min) / $range;
                }

                $normRounded = round($norm, 4);
                $normDetails[$code] = $normRounded;
                $score += ((float) $cfg['bobot']) * $norm;
            }

            $finalScore = round($score, 4);
            $kelas = $finalScore < $lowMax ? 'Rendah' : ($finalScore < $medMax ? 'Sedang' : 'Tinggi');

            HasilSkoring::create([
                'wilayah_id' => $w->wilayah_id,
                'periode_id' => $periode->periode_id,
                'model_id' => $model->model_id,
                'nilai_skor' => $finalScore,
                'kelas' => $kelas,
                'rincian_normalisasi' => json_encode($normDetails, JSON_UNESCAPED_UNICODE),
                'calculated_at' => now(),
            ]);
        }
    }
}
