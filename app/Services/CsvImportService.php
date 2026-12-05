<?php

namespace App\Services;

use App\Models\BatchImport;
use App\Models\Fasilitas;
use App\Models\HasilAksesibilitas;
use App\Models\KonsumsiPerkapita;
use App\Models\LuasSawah;
use App\Models\Penduduk;
use App\Models\Periode;
use App\Models\ProduksiPadi;
use App\Models\SumberData;
use App\Models\Wilayah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

class CsvImportService
{
    public const VALID_STATUSES = ['RESMI', 'ASUMSI', 'SIMULASI', 'DRAFT', 'INVALID'];

    public const VALID_TYPES = ['produksi_padi', 'penduduk', 'konsumsi_perkapita', 'luas_sawah', 'aksesibilitas'];

    /**
     * Save an uploaded CSV copy to database/seeders/data/imports/ with a sanitized timestamped filename.
     */
    public function archiveUploadedCsv(UploadedFile $file, string $datasetType, int $tahun): string
    {
        $dir = database_path('seeders/data/imports');
        File::ensureDirectoryExists($dir);

        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $baseName) ?: 'upload';
        $safeBase = trim($safeBase, '_');
        if ($safeBase === '') {
            $safeBase = 'upload';
        }

        $archivedName = sprintf('%s_%s_%d_%s.csv', now()->format('Ymd_His'), $datasetType, $tahun, $safeBase);
        File::copy($file->getRealPath(), $dir . DIRECTORY_SEPARATOR . $archivedName);

        return $archivedName;
    }

    /**
     * Parse and validate uploaded CSV content without modifying published tables.
     *
     * @return array<string, mixed>
     */
    public function preview(string $datasetType, int $tahun, string $rawContent, ?string $defaultStatus = null, ?int $defaultSumberId = null): array
    {
        if (! in_array($datasetType, self::VALID_TYPES, true)) {
            throw new InvalidArgumentException("Jenis dataset '{$datasetType}' tidak didukung.");
        }

        $lines = $this->parseCsvLines($rawContent);
        if (count($lines) < 2) {
            return $this->emptyPreview($datasetType, $tahun, 0, ['File CSV kosong atau tidak memiliki baris data.']);
        }

        $delimiter = $this->detectDelimiter($lines[0]);
        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($lines[0], $delimiter));

        $headerCheck = $this->validateHeaders($datasetType, $headers);
        if (! $headerCheck['ok']) {
            return $this->emptyPreview($datasetType, $tahun, count($lines) - 1, [$headerCheck['error']]);
        }

        $validRegionCodes = config('sipanda.valid_region_codes');
        $excluded1800 = [];
        $validRows = [];
        $invalidRows = [];
        $seenKeys = [];

        for ($i = 1; $i < count($lines); $i++) {
            $rowNumber = $i + 1;
            $cols = str_getcsv($lines[$i], $delimiter);
            if (count($cols) !== count($headers)) {
                $invalidRows[] = [
                    'row' => $rowNumber,
                    'raw' => $lines[$i],
                    'reasons' => ['Jumlah kolom tidak sesuai dengan header (' . count($cols) . ' vs ' . count($headers) . ').'],
                ];
                continue;
            }

            $assoc = array_combine($headers, array_map(fn ($v) => trim((string) $v), $cols));
            $result = $this->validateRow($datasetType, $assoc, $tahun, $rowNumber, $seenKeys, $validRegionCodes, $defaultStatus, $defaultSumberId);

            if ($result['excluded_1800'] ?? false) {
                $excluded1800[] = $result['excluded_1800'];
                continue;
            }

            if ($result['valid']) {
                $validRows[] = $result['data'];
                if (isset($result['dedup_key'])) {
                    $seenKeys[$result['dedup_key']] = $rowNumber;
                }
            } else {
                $invalidRows[] = [
                    'row' => $rowNumber,
                    'kode_wilayah' => $assoc['kode_wilayah'] ?? ($assoc['kode_kab'] ?? null),
                    'raw' => $assoc,
                    'reasons' => $result['reasons'],
                ];
            }
        }

        $presentCodes = array_values(array_unique(array_filter(array_column($validRows, 'kode_wilayah'))));
        $missingCodes = $datasetType === 'konsumsi_perkapita'
            ? []
            : array_values(array_diff($validRegionCodes, $presentCodes));

        $errors = [];
        if ($datasetType !== 'konsumsi_perkapita' && count($missingCodes) > 0) {
            $errors[] = 'Periode belum lengkap: masih kurang ' . count($missingCodes) . ' kode wilayah (' . implode(', ', $missingCodes) . '). Jika disimpan, periode tetap berstatus DRAFT dan tidak masuk slider publik.';
        }
        if (count($invalidRows) > 0) {
            $errors[] = count($invalidRows) . ' baris gagal validasi. Perbaiki berkas sebelum konfirmasi penyimpanan.';
        }

        return [
            'can_save' => count($invalidRows) === 0 && count($validRows) > 0,
            'is_complete_15' => $datasetType === 'konsumsi_perkapita' ? count($validRows) === 1 : count($missingCodes) === 0,
            'dataset_type' => $datasetType,
            'tahun' => $tahun,
            'total_rows' => count($lines) - 1,
            'valid_count' => count($validRows),
            'invalid_count' => count($invalidRows),
            'excluded_1800' => $excluded1800,
            'missing_region_codes' => $missingCodes,
            'valid_rows' => $validRows,
            'invalid_rows' => $invalidRows,
            'errors' => $errors,
        ];
    }

    /**
     * Persist validated preview atomically inside a DB transaction.
     */
    public function commit(array $preview, string $filename, ?int $penggunaId, string $modePublikasi = 'DRAFT'): array
    {
        if (! ($preview['can_save'] ?? false)) {
            throw new InvalidArgumentException('Data pratinjau masih memiliki baris tidak valid atau kosong dan tidak dapat disimpan.');
        }

        $datasetType = $preview['dataset_type'];
        $tahun = (int) $preview['tahun'];
        $rows = $preview['valid_rows'];

        $statusesInRows = array_unique(array_column($rows, 'status_data'));
        $isSimulasi = in_array('SIMULASI', $statusesInRows, true) || $tahun >= 2026;
        $statusPeriode = $isSimulasi ? 'SIMULASI' : 'RESMI';

        return DB::transaction(function () use ($datasetType, $tahun, $rows, $preview, $filename, $penggunaId, $statusPeriode) {
            $periode = Periode::firstOrCreate(
                ['tahun' => $tahun],
                [
                    'status_periode' => $statusPeriode,
                    'status_publikasi' => 'DRAFT',
                    'catatan' => $statusPeriode === 'SIMULASI'
                        ? 'Data periode demo/simulasi; bukan publikasi resmi.'
                        : 'Periode diimpor melalui Manajemen Data.',
                ]
            );

            if ($statusPeriode === 'SIMULASI' && $periode->status_periode !== 'SIMULASI') {
                $periode->update(['status_periode' => 'SIMULASI']);
            }

            $batch = BatchImport::create([
                'pengguna_id' => $penggunaId,
                'periode_id' => $periode->periode_id,
                'jenis_dataset' => $datasetType,
                'nama_file' => $filename,
                'waktu_upload' => now(),
                'status' => 'TERSIMPAN',
                'total_baris' => $preview['total_rows'],
                'baris_valid' => $preview['valid_count'],
                'baris_ditolak' => $preview['invalid_count'],
                'ringkasan_error' => ! empty($preview['excluded_1800'])
                    ? json_encode(['excluded_1800' => $preview['excluded_1800']], JSON_UNESCAPED_UNICODE)
                    : null,
            ]);

            $this->persistDatasetRows($datasetType, $tahun, $rows, $periode, $batch);

            AuditLogger::log(
                'IMPORT_CSV',
                'batch_import',
                $batch->batch_id,
                "Impor {$datasetType} tahun {$tahun} ({$batch->baris_valid} baris valid, file: {$filename}).",
                ['excluded_1800' => $preview['excluded_1800'], 'archived_file' => $filename],
                $penggunaId
            );

            return [
                'batch' => $batch,
                'periode' => $periode->fresh(),
            ];
        });
    }

    private function persistDatasetRows(string $datasetType, int $tahun, array $rows, Periode $periode, BatchImport $batch): void
    {
        $regionsByCode = Wilayah::all()->keyBy('kode_wilayah');
        $fallbackSourceId = SumberData::firstOrFail()->sumber_id;

        match ($datasetType) {
            'produksi_padi' => $this->upsertRegionRows(
                ProduksiPadi::class,
                $rows,
                $periode,
                $batch,
                $fallbackSourceId,
                $regionsByCode,
                fn (array $r) => ['produksi_gkg_ton' => $r['produksi_gkg_ton'], 'status_data' => $r['status_data']]
            ),
            'penduduk' => $this->upsertRegionRows(
                Penduduk::class,
                $rows,
                $periode,
                $batch,
                $fallbackSourceId,
                $regionsByCode,
                fn (array $r) => ['jumlah_jiwa' => $r['jumlah_jiwa'], 'status_data' => $r['status_data']]
            ),
            'luas_sawah' => $this->upsertRegionRows(
                LuasSawah::class,
                $rows,
                $periode,
                $batch,
                $fallbackSourceId,
                $regionsByCode,
                fn (array $r) => [
                    'luas_baku_ha' => $r['luas_baku_ha'],
                    'tanggal_snapshot' => $r['tanggal_snapshot'] ?? "{$tahun}-04-22",
                    'status_data' => $r['status_data'],
                ]
            ),
            'konsumsi_perkapita' => KonsumsiPerkapita::updateOrCreate(
                ['periode_id' => $periode->periode_id, 'level_data' => 'PROVINSI'],
                [
                    'sumber_id' => $rows[0]['sumber_id'] ?? $fallbackSourceId,
                    'batch_id' => $batch->batch_id,
                    'konsumsi_kg' => $rows[0]['konsumsi_kg_perkapita_tahun'],
                    'status_asumsi' => in_array($rows[0]['status_data'], ['ASUMSI', 'SIMULASI'], true),
                    'status_data' => $rows[0]['status_data'],
                    'keterangan' => $rows[0]['keterangan'] ?? null,
                ]
            ),
            'aksesibilitas' => $this->persistAccessibilityRows($rows, $regionsByCode),
        };
    }

    /**
     * @param class-string $modelClass
     */
    private function upsertRegionRows(
        string $modelClass,
        array $rows,
        Periode $periode,
        BatchImport $batch,
        int $fallbackSourceId,
        $regionsByCode,
        callable $payloadBuilder
    ): void {
        foreach ($rows as $r) {
            $w = $regionsByCode->get($r['kode_wilayah']);
            $modelClass::updateOrCreate(
                ['wilayah_id' => $w->wilayah_id, 'periode_id' => $periode->periode_id],
                array_merge([
                    'sumber_id' => $r['sumber_id'] ?? $fallbackSourceId,
                    'batch_id' => $batch->batch_id,
                ], $payloadBuilder($r))
            );
        }
    }

    private function persistAccessibilityRows(array $rows, $regionsByCode): void
    {
        $facilitiesByName = Fasilitas::all()->keyBy(fn ($f) => strtolower(trim($f->nama)));

        foreach ($rows as $r) {
            $w = $regionsByCode->get($r['kode_wilayah']);
            foreach ([['Gudang Bulog', 'gudang_terdekat', 'jarak_gudang_km'], ['Pelabuhan', 'pelabuhan_terdekat', 'jarak_pelabuhan_km']] as [$jenis, $nameKey, $distKey]) {
                if (empty($r[$nameKey])) {
                    continue;
                }
                $fac = $facilitiesByName->get(strtolower(trim($r[$nameKey])));
                HasilAksesibilitas::updateOrCreate(
                    ['wilayah_id' => $w->wilayah_id, 'jenis_fasilitas' => $jenis],
                    [
                        'fasilitas_id' => $fac?->fasilitas_id,
                        'jarak_km' => $r[$distKey],
                        'network_version' => $r['network_version'] ?? 'QGIS-Import',
                        'metode' => $r['metode'] ?? 'Shortest path jaringan jalan OSM',
                        'titik_asal_metode' => $r['titik_asal_metode'] ?? 'Point on Surface',
                        'tanggal_hitung' => now(),
                        'status_rute' => 'TERHITUNG',
                        'catatan' => $r[$nameKey],
                    ]
                );
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function parseCsvLines(string $rawContent): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent) ?? $rawContent;
        $lines = preg_split('/\r\n|\r|\n/', trim($content));

        return array_values(array_filter($lines ?: [], fn ($l) => trim($l) !== ''));
    }

    private function normalizeRegionCode(?string $raw): string
    {
        $trimmed = trim((string) $raw);

        return preg_replace('/^ID(?=\d{4}$)/i', '', $trimmed) ?? $trimmed;
    }

    private function emptyPreview(string $datasetType, int $tahun, int $totalRows, array $errors): array
    {
        return [
            'can_save' => false,
            'dataset_type' => $datasetType,
            'tahun' => $tahun,
            'total_rows' => $totalRows,
            'valid_count' => 0,
            'invalid_count' => $totalRows,
            'excluded_1800' => [],
            'missing_region_codes' => $datasetType === 'konsumsi_perkapita' ? [] : config('sipanda.valid_region_codes'),
            'valid_rows' => [],
            'invalid_rows' => [],
            'errors' => $errors,
        ];
    }

    private function detectDelimiter(string $headerLine): string
    {
        return substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';
    }

    private function validateHeaders(string $type, array $headers): array
    {
        $hasRegionCode = in_array('kode_wilayah', $headers, true) || in_array('kode_kab', $headers, true);
        $required = match ($type) {
            'produksi_padi' => ['tahun', 'produksi_gkg_ton'],
            'penduduk' => ['tahun', 'jumlah_jiwa'],
            'konsumsi_perkapita' => ['tahun', 'konsumsi_kg_perkapita_tahun'],
            'luas_sawah' => ['tahun', 'luas_baku_ha'],
            'aksesibilitas' => [],
        };

        $missing = array_diff($required, $headers);
        if ($type !== 'konsumsi_perkapita' && ! $hasRegionCode) {
            array_unshift($missing, 'kode_wilayah');
        }
        if (! empty($missing)) {
            return [
                'ok' => false,
                'error' => 'Header CSV tidak sesuai template ' . $type . '. Kolom wajib hilang: ' . implode(', ', $missing),
            ];
        }

        if (in_array('x', $headers, true) && in_array('y', $headers, true)) {
            return [
                'ok' => false,
                'error' => 'Kolom X/Y mentah tidak diizinkan pada template impor standar sampai format koordinat terkonfirmasi.',
            ];
        }

        return ['ok' => true];
    }

    private function validateRow(
        string $type,
        array $row,
        int $expectedYear,
        int $rowNumber,
        array $seenKeys,
        array $validRegionCodes,
        ?string $defaultStatus,
        ?int $defaultSumberId,
    ): array {
        $reasons = [];

        if ($type !== 'konsumsi_perkapita') {
            $kode = $this->normalizeRegionCode($row['kode_wilayah'] ?? ($row['kode_kab'] ?? ''));
            if ($kode === '1800') {
                return [
                    'valid' => false,
                    'excluded_1800' => [
                        'row' => $rowNumber,
                        'kode_wilayah' => '1800',
                        'pesan' => 'Kode 1800 (agregat provinsi) ditolak sebagai unit analisis; agregat dihitung dari 15 wilayah.',
                    ],
                ];
            }
            if (! in_array($kode, $validRegionCodes, true)) {
                $reasons[] = "Kode wilayah '{$kode}' tidak valid (wajib 1801–1813, 1871, atau 1872).";
            }
        } else {
            $kode = 'PROVINSI';
        }

        $rowYearRaw = $row['tahun'] ?? (string) $expectedYear;
        if (! ctype_digit((string) $rowYearRaw) || (int) $rowYearRaw !== $expectedYear) {
            $reasons[] = "Kolom tahun '{$rowYearRaw}' harus integer dan sesuai periode impor ({$expectedYear}).";
        }

        $dedupKey = "{$kode}-{$expectedYear}";
        if (isset($seenKeys[$dedupKey])) {
            $reasons[] = "Duplikat wilayah-periode ({$dedupKey}), sudah muncul pada baris {$seenKeys[$dedupKey]}.";
        }

        $statusData = strtoupper($row['status_data'] ?? ($defaultStatus ?? ($expectedYear >= 2026 ? 'SIMULASI' : 'RESMI')));
        if (! in_array($statusData, self::VALID_STATUSES, true)) {
            $reasons[] = "Status data '{$statusData}' tidak valid (gunakan RESMI/ASUMSI/SIMULASI/DRAFT/INVALID).";
        }

        $sumberId = isset($row['sumber_id']) && $row['sumber_id'] !== '' ? (int) $row['sumber_id'] : $defaultSumberId;
        if ($sumberId !== null && ! SumberData::where('sumber_id', $sumberId)->exists()) {
            $reasons[] = "sumber_id={$sumberId} tidak ditemukan di tabel sumber_data.";
        }

        $parsedPayload = [
            'kode_wilayah' => $kode,
            'tahun' => $expectedYear,
            'status_data' => $statusData,
            'sumber_id' => $sumberId,
        ];

        $this->validateTypeSpecificFields($type, $row, $expectedYear, $parsedPayload, $reasons);

        if (! empty($reasons)) {
            return ['valid' => false, 'reasons' => $reasons];
        }

        return ['valid' => true, 'data' => $parsedPayload, 'dedup_key' => $dedupKey];
    }

    private function validateTypeSpecificFields(string $type, array $row, int $expectedYear, array &$parsedPayload, array &$reasons): void
    {
        if ($type === 'produksi_padi') {
            $val = $this->parseStrictDecimal($row['produksi_gkg_ton'] ?? '');
            if ($val === null || $val < 0) {
                $reasons[] = 'produksi_gkg_ton harus numerik valid (titik desimal) dan tidak negatif.';
            } else {
                $parsedPayload['produksi_gkg_ton'] = $val;
            }
        } elseif ($type === 'penduduk') {
            $rawPop = $row['jumlah_jiwa'] ?? '';
            if (! ctype_digit((string) $rawPop) || (int) $rawPop <= 0) {
                $reasons[] = 'jumlah_jiwa harus bilangan bulat positif (> 0).';
            } else {
                $parsedPayload['jumlah_jiwa'] = (int) $rawPop;
            }
        } elseif ($type === 'konsumsi_perkapita') {
            $val = $this->parseStrictDecimal($row['konsumsi_kg_perkapita_tahun'] ?? '');
            if ($val === null || $val <= 0) {
                $reasons[] = 'konsumsi_kg_perkapita_tahun harus numerik positif (> 0).';
            } else {
                $parsedPayload['konsumsi_kg_perkapita_tahun'] = $val;
                $parsedPayload['keterangan'] = $row['keterangan'] ?? null;
            }
        } elseif ($type === 'luas_sawah') {
            $val = $this->parseStrictDecimal($row['luas_baku_ha'] ?? '');
            if ($val === null || $val <= 0) {
                $reasons[] = 'luas_baku_ha harus numerik positif (> 0).';
            } else {
                $parsedPayload['luas_baku_ha'] = $val;
                $parsedPayload['tanggal_snapshot'] = $row['tanggal_snapshot'] ?? "{$expectedYear}-04-22";
            }
        } elseif ($type === 'aksesibilitas') {
            $jg = isset($row['jarak_gudang_km']) && $row['jarak_gudang_km'] !== '' ? $this->parseStrictDecimal($row['jarak_gudang_km']) : null;
            $jp = isset($row['jarak_pelabuhan_km']) && $row['jarak_pelabuhan_km'] !== '' ? $this->parseStrictDecimal($row['jarak_pelabuhan_km']) : null;
            if (($jg !== null && $jg < 0) || ($jp !== null && $jp < 0)) {
                $reasons[] = 'Jarak km tidak boleh negatif.';
            }
            $parsedPayload['jarak_gudang_km'] = $jg;
            $parsedPayload['gudang_terdekat'] = $row['gudang_terdekat'] ?? null;
            $parsedPayload['jarak_pelabuhan_km'] = $jp;
            $parsedPayload['pelabuhan_terdekat'] = $row['pelabuhan_terdekat'] ?? null;
            $parsedPayload['network_version'] = $row['network_version'] ?? null;
        }
    }

    /**
     * Reject ambiguous thousand/decimal formats (e.g. "1.234,56" or "1,234.56").
     */
    private function parseStrictDecimal(string $raw): ?float
    {
        $val = trim($raw);
        if ($val === '' || str_contains($val, ' ')) {
            return null;
        }
        if (str_contains($val, ',') && str_contains($val, '.')) {
            return null;
        }
        if (preg_match('/^-?\d+(\.\d+)?$/', $val)) {
            return (float) $val;
        }

        return null;
    }
}
