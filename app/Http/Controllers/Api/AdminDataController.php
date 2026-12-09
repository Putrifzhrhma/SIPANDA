<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BatchImport;
use App\Models\Fasilitas;
use App\Models\HasilNeraca;
use App\Models\KonsumsiPerkapita;
use App\Models\LuasSawah;
use App\Models\ModelSkoring;
use App\Models\ParameterPerhitungan;
use App\Models\Penduduk;
use App\Models\Periode;
use App\Models\ProduksiPadi;
use App\Models\RuasJalan;
use App\Models\SumberData;
use App\Models\Wilayah;
use App\Services\AuditLogger;
use App\Services\CsvImportService;
use App\Services\RiceBalanceCalculatorService;
use App\Services\ScoringModelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AdminDataController extends Controller
{
    /** @var array<int, int> */
    private const PROTECTED_BASELINE_YEARS = [2021, 2022, 2023, 2024, 2025];

    public function __construct(
        private readonly RiceBalanceCalculatorService $calculator,
        private readonly CsvImportService $importer,
        private readonly ScoringModelService $scoringService,
    ) {}

    public function overview(): JsonResponse
    {
        $periods = Periode::with('konsumsi')->orderBy('tahun')->get()->map(function (Periode $p) {
            $comp = $this->calculator->checkPeriodCompleteness($p);

            return [
                'periode_id' => $p->periode_id,
                'tahun' => $p->tahun,
                'status_periode' => $p->status_periode,
                'status_publikasi' => $p->status_publikasi,
                'catatan' => $p->catatan,
                'published_at' => $p->published_at?->toIso8601String(),
                'can_delete' => ! in_array($p->tahun, self::PROTECTED_BASELINE_YEARS, true),
                'completeness' => $comp,
            ];
        });

        $batches = BatchImport::with(['pengguna', 'periode'])
            ->orderByDesc('batch_id')
            ->limit(25)
            ->get()
            ->map(fn (BatchImport $b) => [
                'batch_id' => $b->batch_id,
                'jenis_dataset' => $b->jenis_dataset,
                'tahun' => $b->periode?->tahun,
                'nama_file' => $b->nama_file,
                'pengguna' => $b->pengguna?->username ?? 'system',
                'waktu_upload' => $b->waktu_upload?->toIso8601String(),
                'status' => $b->status,
                'total_baris' => $b->total_baris,
                'baris_valid' => $b->baris_valid,
                'baris_ditolak' => $b->baris_ditolak,
                'ringkasan_error' => $b->ringkasan_error ? json_decode($b->ringkasan_error, true) : null,
            ]);

        $auditLogs = AuditLog::with('pengguna')
            ->orderByDesc('audit_id')
            ->limit(30)
            ->get()
            ->map(fn (AuditLog $a) => [
                'audit_id' => $a->audit_id,
                'pengguna' => $a->pengguna?->username ?? 'system',
                'aksi' => $a->aksi,
                'entitas' => $a->entitas,
                'entitas_id' => $a->entitas_id,
                'waktu' => $a->waktu?->toIso8601String(),
                'ringkasan_perubahan' => $a->ringkasan_perubahan,
            ]);

        $parameters = ParameterPerhitungan::orderByDesc('parameter_id')->get();
        $facilities = Fasilitas::with('wilayah')->orderBy('jenis')->orderBy('nama')->get();
        $sources = SumberData::orderBy('sumber_id')->get();
        $scoringModels = ModelSkoring::with('bobotKriteria')->orderByDesc('model_id')->get();

        return response()->json([
            'periods' => $periods,
            'batches' => $batches,
            'audit_logs' => $auditLogs,
            'parameters' => $parameters,
            'facilities' => $facilities,
            'sources' => $sources,
            'scoring_models' => $scoringModels,
        ]);
    }

    public function downloadTemplate(string $type): Response
    {
        $codes = config('sipanda.valid_region_codes');
        $out = fopen('php://temp', 'r+');

        if ($type === 'produksi_padi') {
            fputcsv($out, ['kode_wilayah', 'tahun', 'produksi_gkg_ton', 'status_data', 'sumber_id']);
            foreach ($codes as $c) {
                fputcsv($out, [$c, 2026, '', 'SIMULASI', 1]);
            }
        } elseif ($type === 'penduduk') {
            fputcsv($out, ['kode_wilayah', 'tahun', 'jumlah_jiwa', 'status_data', 'sumber_id']);
            foreach ($codes as $c) {
                fputcsv($out, [$c, 2026, '', 'SIMULASI', 2]);
            }
        } elseif ($type === 'konsumsi_perkapita') {
            fputcsv($out, ['tahun', 'konsumsi_kg_perkapita_tahun', 'status_data', 'sumber_id', 'keterangan']);
            fputcsv($out, [2026, '79.20', 'SIMULASI', 3, 'Contoh asumsi untuk demo 2026; bukan angka resmi']);
        } elseif ($type === 'luas_sawah') {
            fputcsv($out, ['kode_wilayah', 'tahun', 'luas_baku_ha', 'tanggal_snapshot', 'status_data', 'sumber_id']);
            foreach ($codes as $c) {
                fputcsv($out, [$c, 2026, '', '2026-04-22', 'SIMULASI', 6]);
            }
        } elseif ($type === 'aksesibilitas') {
            fputcsv($out, ['kode_wilayah', 'jarak_gudang_km', 'gudang_terdekat', 'jarak_pelabuhan_km', 'pelabuhan_terdekat', 'network_version']);
            foreach ($codes as $c) {
                fputcsv($out, [$c, '', '', '', 'Pelabuhan Panjang', 'OSM-Geofabrik-2026']);
            }
        } elseif ($type === 'simulasi_2026') {
            $sample = file_get_contents(database_path('seeders/data/input_2026_simulasi.csv'));
            fclose($out);

            return response($sample, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="input_2026_simulasi.csv"',
            ]);
        } else {
            fclose($out);
            abort(404, 'Template tidak ditemukan.');
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"template_{$type}.csv\"",
        ]);
    }

    public function previewImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dataset_type' => ['required', 'string'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status_data' => ['nullable', 'string'],
            'sumber_id' => ['nullable', 'integer'],
            'csv_file' => ['nullable', 'file', 'max:4096'],
            'csv_text' => ['nullable', 'string'],
        ]);

        $rawContent = $this->extractCsvContent($request);
        if ($rawContent === null) {
            return response()->json(['message' => 'Unggah file CSV atau isi konten CSV untuk dipratinjau.'], 422);
        }

        try {
            $preview = $this->importer->preview(
                $validated['dataset_type'],
                (int) $validated['tahun'],
                $rawContent,
                $validated['status_data'] ?? null,
                isset($validated['sumber_id']) ? (int) $validated['sumber_id'] : null,
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($preview);
    }

    public function commitImport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dataset_type' => ['required', 'string'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status_data' => ['nullable', 'string'],
            'sumber_id' => ['nullable', 'integer'],
            'csv_file' => ['nullable', 'file', 'max:4096'],
            'csv_text' => ['nullable', 'string'],
            'nama_file' => ['nullable', 'string', 'max:255'],
        ]);

        $rawContent = $this->extractCsvContent($request);
        if ($rawContent === null) {
            return response()->json(['message' => 'Berkas CSV tidak ditemukan pada permintaan impor.'], 422);
        }

        $filename = $request->file('csv_file')?->getClientOriginalName()
            ?? ($validated['nama_file'] ?? "upload_{$validated['dataset_type']}_{$validated['tahun']}.csv");

        $preview = $this->importer->preview(
            $validated['dataset_type'],
            (int) $validated['tahun'],
            $rawContent,
            $validated['status_data'] ?? null,
            isset($validated['sumber_id']) ? (int) $validated['sumber_id'] : null,
        );

        if (! $preview['can_save']) {
            BatchImport::create([
                'pengguna_id' => Auth::id(),
                'jenis_dataset' => $validated['dataset_type'],
                'nama_file' => $filename,
                'waktu_upload' => now(),
                'status' => 'DITOLAK',
                'total_baris' => $preview['total_rows'],
                'baris_valid' => $preview['valid_count'],
                'baris_ditolak' => $preview['invalid_count'],
                'ringkasan_error' => json_encode([
                    'errors' => $preview['errors'],
                    'invalid_rows' => $preview['invalid_rows'],
                    'excluded_1800' => $preview['excluded_1800'],
                ], JSON_UNESCAPED_UNICODE),
            ]);

            return response()->json([
                'message' => 'Impor ditolak karena validasi gagal. Data publik tidak diubah.',
                'preview' => $preview,
            ], 422);
        }

        $filename = $request->hasFile('csv_file')
            ? $this->importer->archiveUploadedCsv($request->file('csv_file'), $validated['dataset_type'], (int) $validated['tahun'])
            : ($validated['nama_file'] ?? "upload_{$validated['dataset_type']}_{$validated['tahun']}.csv");

        $saved = $this->importer->commit($preview, $filename, Auth::id());
        if ($saved['periode']->status_publikasi === 'TERBIT' && in_array($validated['dataset_type'], ['produksi_padi', 'penduduk', 'konsumsi_perkapita'], true)) {
            $saved['periode']->update([
                'status_publikasi' => 'DRAFT',
                'published_at' => null,
            ]);
            $saved['periode'] = $saved['periode']->fresh();
        }
        $completeness = $this->calculator->checkPeriodCompleteness($saved['periode']);

        return response()->json([
            'message' => $completeness['is_complete']
                ? "Data berhasil disimpan sebagai DRAFT. Seluruh indikator wajib tahun {$saved['periode']->tahun} lengkap dan siap dipublikasikan."
                : "Data berhasil disimpan sebagai DRAFT untuk periode {$saved['periode']->tahun}. Periode belum muncul di slider publik sampai 15 wilayah produksi, penduduk, dan konsumsi lengkap.",
            'batch' => $saved['batch'],
            'periode' => $saved['periode'],
            'completeness' => $completeness,
            'excluded_1800' => $preview['excluded_1800'],
        ], 201);
    }

    public function publishPeriod(int $tahun): JsonResponse
    {
        $periode = Periode::where('tahun', $tahun)->first();
        if (! $periode) {
            return response()->json(['message' => "Periode {$tahun} belum ditemukan."], 404);
        }

        $comp = $this->calculator->checkPeriodCompleteness($periode);
        if (! $comp['is_complete']) {
            return response()->json([
                'message' => "Periode {$tahun} tidak dapat dipublikasikan karena belum lengkap untuk 15 kabupaten/kota.",
                'completeness' => $comp,
            ], 422);
        }

        try {
            $results = $this->calculator->recalculatePeriod($periode);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $periode->update([
            'status_publikasi' => 'TERBIT',
            'published_at' => now(),
        ]);

        AuditLogger::log(
            'PUBLISH_PERIODE',
            'periode',
            $periode->periode_id,
            "Memublikasikan periode {$tahun} ({$periode->status_periode}) dan menghitung ulang ".count($results).' wilayah.'
        );

        return response()->json([
            'message' => "Periode {$tahun} ({$periode->status_periode}) berhasil dipublikasikan dan kini tampil pada slider serta dashboard.",
            'periode' => $periode->fresh(),
            'completeness' => $comp,
        ]);
    }

    public function unpublishPeriod(int $tahun): JsonResponse
    {
        if (in_array($tahun, self::PROTECTED_BASELINE_YEARS, true)) {
            return response()->json([
                'message' => "Periode baseline resmi {$tahun} tidak dapat ditarik dari publikasi.",
            ], 422);
        }

        $periode = Periode::where('tahun', $tahun)->first();
        if (! $periode) {
            return response()->json(['message' => "Periode {$tahun} tidak ditemukan."], 404);
        }

        $periode->update([
            'status_publikasi' => 'DRAFT',
            'published_at' => null,
        ]);

        AuditLogger::log(
            'UNPUBLISH_PERIODE',
            'periode',
            $periode->periode_id,
            "Menarik publikasi periode {$tahun} kembali ke status DRAFT."
        );

        return response()->json([
            'message' => "Periode {$tahun} berhasil ditarik dari tampilan publik ke status DRAFT.",
            'periode' => $periode->fresh(),
        ]);
    }

    public function deletePeriod(int $tahun): JsonResponse
    {
        if (in_array($tahun, self::PROTECTED_BASELINE_YEARS, true)) {
            return response()->json([
                'message' => "Periode baseline resmi {$tahun} dilindungi dan tidak dapat dihapus. Gunakan 'Edit di Form' jika ingin memperbarui datanya.",
            ], 422);
        }

        $periode = Periode::where('tahun', $tahun)->first();
        if (! $periode) {
            return response()->json(['message' => "Periode {$tahun} tidak ditemukan."], 404);
        }

        $statusLabel = "{$periode->status_periode}/{$periode->status_publikasi}";
        $periodeId = $periode->periode_id;

        DB::transaction(function () use ($periode, $periodeId) {
            HasilNeraca::where('periode_id', $periodeId)->delete();
            ProduksiPadi::where('periode_id', $periodeId)->delete();
            Penduduk::where('periode_id', $periodeId)->delete();
            KonsumsiPerkapita::where('periode_id', $periodeId)->delete();
            LuasSawah::where('periode_id', $periodeId)->delete();
            DB::table('skenario')->where('periode_id', $periodeId)->delete();
            BatchImport::where('periode_id', $periodeId)->update(['periode_id' => null]);
            $periode->delete();
        });

        AuditLogger::log(
            'DELETE_PERIODE',
            'periode',
            $periodeId,
            "Menghapus seluruh data periode {$tahun} ({$statusLabel}) termasuk hasil neraca."
        );

        return response()->json([
            'message' => "Seluruh data periode {$tahun} berhasil dihapus dari sistem dan tampilan publik.",
        ]);
    }

    public function getPeriodInputs(int $tahun): JsonResponse
    {
        $validCodes = config('sipanda.valid_region_codes');
        $regions = Wilayah::whereIn('kode_wilayah', $validCodes)->orderBy('kode_wilayah')->get();

        $periode = Periode::with('konsumsi')->where('tahun', $tahun)->first();
        $prodByW = $periode
            ? ProduksiPadi::where('periode_id', $periode->periode_id)->get()->keyBy('wilayah_id')
            : collect();
        $popByW = $periode
            ? Penduduk::where('periode_id', $periode->periode_id)->get()->keyBy('wilayah_id')
            : collect();
        $sawahByW = $periode
            ? LuasSawah::where('periode_id', $periode->periode_id)->get()->keyBy('wilayah_id')
            : collect();

        $refPeriode = Periode::with('konsumsi')->where('tahun', 2025)->first();
        $refProd = $refPeriode ? ProduksiPadi::where('periode_id', $refPeriode->periode_id)->get()->keyBy('wilayah_id') : collect();
        $refPop = $refPeriode ? Penduduk::where('periode_id', $refPeriode->periode_id)->get()->keyBy('wilayah_id') : collect();
        $refSawah = $refPeriode ? LuasSawah::where('periode_id', $refPeriode->periode_id)->get()->keyBy('wilayah_id') : collect();

        $prevKonsumsi = KonsumsiPerkapita::whereHas('periode', fn ($q) => $q->where('tahun', '<', $tahun))
            ->where('level_data', 'PROVINSI')
            ->with('periode')
            ->get()
            ->sortByDesc(fn ($k) => $k->periode?->tahun ?? 0)
            ->first();

        $prodStatus = $prodByW->pluck('status_data')->unique()->values();
        $popStatus = $popByW->pluck('status_data')->unique()->values();
        $defaultRegionStatus = $prodStatus->count() === 1
            ? $prodStatus->first()
            : ($popStatus->count() === 1 ? $popStatus->first() : ($periode?->status_periode ?? ($tahun >= 2026 ? 'SIMULASI' : 'RESMI')));

        $konsumsiModel = $periode?->konsumsi;
        $konsumsiStatus = $konsumsiModel
            ? ($konsumsiModel->status_asumsi && $konsumsiModel->status_data === 'RESMI' ? 'ASUMSI' : $konsumsiModel->status_data)
            : ($tahun >= 2026 ? 'SIMULASI' : 'ASUMSI');

        $rows = $regions->map(function (Wilayah $w) use ($prodByW, $popByW, $sawahByW, $refProd, $refPop, $refSawah) {
            $p = $prodByW->get($w->wilayah_id);
            $pop = $popByW->get($w->wilayah_id);
            $sw = $sawahByW->get($w->wilayah_id);

            return [
                'kode_wilayah' => $w->kode_wilayah,
                'nama_wilayah' => $w->nama_wilayah,
                'produksi_gkg_ton' => $p ? (float) $p->produksi_gkg_ton : null,
                'produksi_status' => $p?->status_data,
                'jumlah_jiwa' => $pop ? (int) $pop->jumlah_jiwa : null,
                'penduduk_status' => $pop?->status_data,
                'luas_baku_ha' => $sw ? (float) $sw->luas_baku_ha : null,
                'ref_2025_gkg' => $refProd->get($w->wilayah_id)?->produksi_gkg_ton ? (float) $refProd->get($w->wilayah_id)->produksi_gkg_ton : null,
                'ref_2025_jiwa' => $refPop->get($w->wilayah_id)?->jumlah_jiwa ? (int) $refPop->get($w->wilayah_id)->jumlah_jiwa : null,
                'ref_2025_sawah' => $refSawah->get($w->wilayah_id)?->luas_baku_ha ? (float) $refSawah->get($w->wilayah_id)->luas_baku_ha : null,
            ];
        })->values();

        return response()->json([
            'tahun' => $tahun,
            'exists' => $periode !== null,
            'status_periode' => $periode?->status_periode ?? ($tahun >= 2026 ? 'SIMULASI' : 'RESMI'),
            'status_publikasi' => $periode?->status_publikasi ?? 'DRAFT',
            'status_wilayah' => $defaultRegionStatus,
            'status_produksi' => $prodStatus->count() === 1 ? $prodStatus->first() : ($prodStatus->isEmpty() ? null : 'CAMPURAN'),
            'status_penduduk' => $popStatus->count() === 1 ? $popStatus->first() : ($popStatus->isEmpty() ? null : 'CAMPURAN'),
            'konsumsi_kg' => $konsumsiModel ? (float) $konsumsiModel->konsumsi_kg : ($prevKonsumsi ? (float) $prevKonsumsi->konsumsi_kg : 79.20),
            'status_konsumsi' => $konsumsiStatus,
            'prev_konsumsi_kg' => $prevKonsumsi ? (float) $prevKonsumsi->konsumsi_kg : 79.20,
            'prev_konsumsi_tahun' => $prevKonsumsi?->periode?->tahun ?? 2025,
            'catatan' => $periode?->catatan,
            'rows' => $rows,
        ]);
    }

    public function saveManualInput(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2021', 'max:2035'],
            'status_data' => ['required', 'in:RESMI,ASUMSI,SIMULASI,DRAFT'],
            'status_konsumsi' => ['nullable', 'in:RESMI,ASUMSI,SIMULASI,DRAFT'],
            'konsumsi_kg' => ['nullable', 'numeric', 'gt:0', 'max:500'],
            'sumber_id' => ['nullable', 'integer', 'exists:sumber_data,sumber_id'],
            'publish' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'rows' => ['required', 'array', 'min:1', 'max:15'],
            'rows.*.kode_wilayah' => ['required', 'string'],
            'rows.*.produksi_gkg_ton' => ['nullable', 'numeric', 'gte:0'],
            'rows.*.jumlah_jiwa' => ['nullable', 'integer', 'gt:0'],
            'rows.*.luas_baku_ha' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $tahun = (int) $validated['tahun'];
        $statusData = $validated['status_data'];
        $statusKonsumsi = $validated['status_konsumsi'] ?? $statusData;
        $validCodes = config('sipanda.valid_region_codes');
        $seen = [];

        foreach ($validated['rows'] as $idx => $r) {
            $rawKode = trim((string) $r['kode_wilayah']);
            $kode = preg_replace('/^ID(?=\d{4}$)/i', '', $rawKode) ?? $rawKode;
            if ($kode === config('sipanda.excluded_aggregate_code')) {
                return response()->json([
                    'message' => 'Kode 1800 adalah agregat provinsi dan ditolak sebagai unit analisis.',
                ], 422);
            }
            if (! in_array($kode, $validCodes, true)) {
                return response()->json([
                    'message' => 'Baris #'.($idx + 1).": kode wilayah '{$kode}' tidak valid (wajib 1801–1813, 1871, atau 1872).",
                ], 422);
            }
            if (isset($seen[$kode])) {
                return response()->json([
                    'message' => "Duplikat kode wilayah '{$kode}' terdeteksi pada formulir input.",
                ], 422);
            }
            $seen[$kode] = true;
        }

        $statusPeriode = ($statusData === 'SIMULASI' || $statusKonsumsi === 'SIMULASI' || ($tahun >= 2026 && $statusData !== 'RESMI'))
            ? 'SIMULASI'
            : ($statusData === 'DRAFT' ? 'DRAFT' : 'RESMI');

        $regionsByCode = Wilayah::whereIn('kode_wilayah', $validCodes)->get()->keyBy('kode_wilayah');
        $defaultSource = isset($validated['sumber_id'])
            ? SumberData::findOrFail((int) $validated['sumber_id'])
            : SumberData::firstOrFail();

        $savedResult = DB::transaction(function () use ($validated, $tahun, $statusData, $statusKonsumsi, $statusPeriode, $regionsByCode, $defaultSource) {
            $periode = Periode::firstOrCreate(
                ['tahun' => $tahun],
                [
                    'status_periode' => $statusPeriode,
                    'status_publikasi' => 'DRAFT',
                    'catatan' => $validated['catatan'] ?? ($statusPeriode === 'SIMULASI'
                        ? 'Diinput melalui form web SIPANDA (data simulasi/non-resmi).'
                        : 'Diinput melalui form web SIPANDA.'),
                ]
            );

            $periodeUpdates = [];
            if ($periode->status_periode !== $statusPeriode) {
                $periodeUpdates['status_periode'] = $statusPeriode;
            }
            if (array_key_exists('catatan', $validated) && $validated['catatan'] !== null) {
                $periodeUpdates['catatan'] = $validated['catatan'];
            }
            if (! empty($periodeUpdates)) {
                $periode->update($periodeUpdates);
            }

            $batch = BatchImport::create([
                'pengguna_id' => Auth::id(),
                'periode_id' => $periode->periode_id,
                'jenis_dataset' => 'input_web_periode',
                'nama_file' => "form_web_{$tahun}",
                'waktu_upload' => now(),
                'status' => 'TERSIMPAN',
                'total_baris' => count($validated['rows']),
                'baris_valid' => 0,
                'baris_ditolak' => 0,
            ]);

            $filledRows = 0;
            foreach ($validated['rows'] as $r) {
                $rawKode = trim((string) $r['kode_wilayah']);
                $normKode = preg_replace('/^ID(?=\d{4}$)/i', '', $rawKode) ?? $rawKode;
                $w = $regionsByCode->get($normKode);
                $hasAny = false;

                if (isset($r['produksi_gkg_ton']) && $r['produksi_gkg_ton'] !== null && $r['produksi_gkg_ton'] !== '') {
                    ProduksiPadi::updateOrCreate(
                        ['wilayah_id' => $w->wilayah_id, 'periode_id' => $periode->periode_id],
                        [
                            'sumber_id' => $defaultSource->sumber_id,
                            'batch_id' => $batch->batch_id,
                            'produksi_gkg_ton' => (float) $r['produksi_gkg_ton'],
                            'status_data' => $statusData,
                        ]
                    );
                    $hasAny = true;
                }

                if (isset($r['jumlah_jiwa']) && $r['jumlah_jiwa'] !== null && $r['jumlah_jiwa'] !== '') {
                    Penduduk::updateOrCreate(
                        ['wilayah_id' => $w->wilayah_id, 'periode_id' => $periode->periode_id],
                        [
                            'sumber_id' => $defaultSource->sumber_id,
                            'batch_id' => $batch->batch_id,
                            'jumlah_jiwa' => (int) $r['jumlah_jiwa'],
                            'status_data' => $statusData,
                        ]
                    );
                    $hasAny = true;
                }

                if (isset($r['luas_baku_ha']) && $r['luas_baku_ha'] !== null && $r['luas_baku_ha'] !== '') {
                    LuasSawah::updateOrCreate(
                        ['wilayah_id' => $w->wilayah_id, 'periode_id' => $periode->periode_id],
                        [
                            'sumber_id' => $defaultSource->sumber_id,
                            'batch_id' => $batch->batch_id,
                            'luas_baku_ha' => (float) $r['luas_baku_ha'],
                            'tanggal_snapshot' => "{$tahun}-04-22",
                            'status_data' => $statusData,
                        ]
                    );
                }

                if ($hasAny) {
                    $filledRows++;
                }
            }

            if (! empty($validated['konsumsi_kg'])) {
                KonsumsiPerkapita::updateOrCreate(
                    ['periode_id' => $periode->periode_id, 'level_data' => 'PROVINSI'],
                    [
                        'sumber_id' => $defaultSource->sumber_id,
                        'batch_id' => $batch->batch_id,
                        'konsumsi_kg' => (float) $validated['konsumsi_kg'],
                        'status_asumsi' => in_array($statusKonsumsi, ['ASUMSI', 'SIMULASI'], true),
                        'status_data' => $statusKonsumsi,
                        'keterangan' => $validated['catatan'] ?? "Konsumsi {$tahun} diinput melalui formulir web SIPANDA.",
                    ]
                );
            }

            $batch->update(['baris_valid' => $filledRows]);

            AuditLogger::log(
                'INPUT_WEB_PERIODE',
                'periode',
                $periode->periode_id,
                "Menyimpan input web periode {$tahun} ({$filledRows} wilayah terisi, status wilayah: {$statusData}, status konsumsi: {$statusKonsumsi})."
            );

            return $periode->fresh();
        });

        $completeness = $this->calculator->checkPeriodCompleteness($savedResult);

        if (! empty($validated['publish'])) {
            if (! $completeness['is_complete']) {
                return response()->json([
                    'message' => "Data tersimpan sebagai DRAFT, namun periode {$tahun} belum dapat dipublikasikan karena belum lengkap untuk 15 kabupaten/kota (produksi {$completeness['produksi_count']}/15, penduduk {$completeness['penduduk_count']}/15).",
                    'periode' => $savedResult,
                    'completeness' => $completeness,
                ], 422);
            }

            $this->calculator->recalculatePeriod($savedResult);
            $savedResult->update([
                'status_publikasi' => 'TERBIT',
                'published_at' => now(),
            ]);

            AuditLogger::log(
                'PUBLISH_PERIODE',
                'periode',
                $savedResult->periode_id,
                "Memublikasikan periode {$tahun} ({$savedResult->status_periode}) dari input formulir web."
            );

            return response()->json([
                'message' => "Periode {$tahun} ({$savedResult->status_periode}) berhasil disimpan, dihitung ulang, dan dipublikasikan ke Dashboard & Slider Peta!",
                'periode' => $savedResult->fresh(),
                'completeness' => $completeness,
            ], 201);
        }

        return response()->json([
            'message' => "Data periode {$tahun} berhasil disimpan sebagai DRAFT ({$completeness['produksi_count']}/15 produksi, {$completeness['penduduk_count']}/15 penduduk).",
            'periode' => $savedResult,
            'completeness' => $completeness,
        ], 201);
    }

    public function updateFacility(int $fasilitasId, Request $request): JsonResponse
    {
        $facility = Fasilitas::findOrFail($fasilitasId);
        $validated = $request->validate([
            'longitude' => ['nullable', 'numeric', 'between:103.0,106.5'],
            'latitude' => ['nullable', 'numeric', 'between:-6.5,-3.5'],
            'status_verifikasi' => ['required', 'string', 'max:80'],
            'status_aktif' => ['required', 'string', 'max:80'],
            'sumber_koordinat' => ['nullable', 'string', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'url_bukti' => ['nullable', 'url', 'max:500'],
            'tanggal_verifikasi' => ['nullable', 'date'],
        ]);

        $hasCoords = isset($validated['longitude'], $validated['latitude']);
        $oldSummary = [
            'longitude' => $facility->longitude,
            'latitude' => $facility->latitude,
            'status_verifikasi' => $facility->status_verifikasi,
            'url_bukti' => $facility->url_bukti,
        ];

        $facility->update(array_merge($validated, [
            'koordinat_status' => $hasCoords ? 'TERSEDIA_TERINPUT_ADMIN' : 'MENUNGGU_FILE_DIGITASI',
        ]));

        AuditLogger::log(
            'UPDATE_FASILITAS',
            'fasilitas',
            $facility->fasilitas_id,
            "Memperbarui metadata/lokasi fasilitas '{$facility->nama}' ({$facility->status_verifikasi}).",
            ['before' => $oldSummary, 'after' => $validated]
        );

        return response()->json([
            'message' => "Metadata fasilitas '{$facility->nama}' berhasil diperbarui dan dicatat pada log audit.",
            'facility' => $facility->fresh('wilayah'),
        ]);
    }

    public function importFacilitiesGeoJson(Request $request): JsonResponse
    {
        $request->validate([
            'geojson_file' => ['required', 'file', 'max:2048'],
        ]);

        $decoded = json_decode(file_get_contents($request->file('geojson_file')->getRealPath()), true);
        if (! is_array($decoded) || ($decoded['type'] ?? '') !== 'FeatureCollection' || ! is_array($decoded['features'] ?? null)) {
            return response()->json(['message' => 'File harus berupa GeoJSON FeatureCollection yang valid.'], 422);
        }

        $facilities = Fasilitas::all();
        $updated = [];
        $unmatched = [];

        DB::transaction(function () use ($decoded, $facilities, &$updated, &$unmatched) {
            foreach ($decoded['features'] as $feat) {
                $coords = $feat['geometry']['coordinates'] ?? null;
                $props = $feat['properties'] ?? [];
                $name = trim((string) ($props['nama'] ?? ''));
                if (! is_array($coords) || count($coords) < 2 || $name === '') {
                    continue;
                }

                $match = $facilities->first(function (Fasilitas $f) use ($name) {
                    $fn = mb_strtolower($f->nama);
                    $in = mb_strtolower($name);

                    return $fn === $in || str_contains($in, str_replace('gudang ', '', $fn)) || str_contains($fn, str_replace('gudang ', '', $in));
                });

                if (! $match) {
                    $unmatched[] = $name;

                    continue;
                }

                $match->update([
                    'longitude' => (float) $coords[0],
                    'latitude' => (float) $coords[1],
                    'koordinat_status' => 'TERSEDIA_GEOJSON_TIM',
                    'sumber_koordinat' => $props['sumber_koordinat'] ?? $match->sumber_koordinat,
                ]);
                $updated[] = $match->nama;
            }

            AuditLogger::log(
                'IMPORT_FASILITAS_GEOJSON',
                'fasilitas',
                null,
                'Memperbarui koordinat fasilitas dari GeoJSON ('.count($updated).' cocok, '.count($unmatched).' di luar baseline 9).',
                ['updated' => $updated, 'ignored_non_baseline' => $unmatched]
            );
        });

        return response()->json([
            'message' => count($updated).' fasilitas baseline berhasil diperbarui koordinatnya.',
            'updated' => $updated,
            'ignored_non_baseline' => $unmatched,
        ]);
    }

    public function importRoadsGeoJson(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'geojson_file' => ['required', 'file', 'max:15360'],
            'network_version' => ['required', 'string', 'max:60'],
        ]);

        $decoded = json_decode(file_get_contents($request->file('geojson_file')->getRealPath()), true);
        if (! is_array($decoded) || ($decoded['type'] ?? '') !== 'FeatureCollection') {
            return response()->json(['message' => 'File ruas jalan harus berupa GeoJSON FeatureCollection.'], 422);
        }

        $source = SumberData::where('kode_sumber', 'SRC-OSM-GEOFABRIK')->first();
        $inserted = 0;

        DB::transaction(function () use ($decoded, $validated, $source, &$inserted) {
            RuasJalan::where('network_version', $validated['network_version'])->delete();
            foreach ($decoded['features'] ?? [] as $feat) {
                $geom = $feat['geometry'] ?? null;
                if (! is_array($geom) || ! in_array($geom['type'] ?? '', ['LineString', 'MultiLineString'], true)) {
                    continue;
                }
                $props = $feat['properties'] ?? [];
                RuasJalan::create([
                    'osm_id' => isset($props['osm_id']) ? (string) $props['osm_id'] : null,
                    'kelas_jalan' => (string) ($props['highway'] ?? $props['kelas_jalan'] ?? 'primary'),
                    'nama_jalan' => $props['name'] ?? ($props['nama_jalan'] ?? null),
                    'ref' => $props['ref'] ?? null,
                    'geom_json' => json_encode($geom),
                    'network_version' => $validated['network_version'],
                    'sumber_id' => $source?->sumber_id,
                ]);
                $inserted++;
            }

            AuditLogger::log(
                'IMPORT_RUAS_JALAN',
                'ruas_jalan',
                $validated['network_version'],
                "Mengimpor {$inserted} segmen jaringan jalan OSM versi {$validated['network_version']}."
            );
        });

        return response()->json([
            'message' => "{$inserted} segmen jaringan jalan versi {$validated['network_version']} berhasil disimpan.",
            'count' => $inserted,
        ], 201);
    }

    public function updateParameter(int $parameterId, Request $request): JsonResponse
    {
        $oldParam = ParameterPerhitungan::findOrFail($parameterId);
        $validated = $request->validate([
            'nilai' => ['required', 'numeric', 'gt:0', 'max:2'],
            'versi' => ['required', 'string', 'max:30'],
            'catatan' => ['required', 'string', 'max:1000'],
            'recalculate' => ['nullable', 'boolean'],
        ]);

        $newParam = DB::transaction(function () use ($oldParam, $validated) {
            $oldParam->update(['is_active' => false]);

            $created = ParameterPerhitungan::create([
                'kode_parameter' => $oldParam->kode_parameter,
                'nilai' => (float) $validated['nilai'],
                'satuan' => $oldParam->satuan,
                'berlaku_mulai' => $oldParam->berlaku_mulai,
                'berlaku_sampai' => $oldParam->berlaku_sampai,
                'sumber_id' => $oldParam->sumber_id,
                'versi' => $validated['versi'],
                'is_active' => true,
                'catatan' => $validated['catatan'],
            ]);

            AuditLogger::log(
                'UPDATE_PARAMETER',
                'parameter_perhitungan',
                $created->parameter_id,
                "Mengubah parameter {$created->kode_parameter} dari {$oldParam->nilai} ({$oldParam->versi}) menjadi {$created->nilai} ({$created->versi}).",
                ['old_value' => $oldParam->nilai, 'new_value' => $created->nilai]
            );

            return $created;
        });

        if (! empty($validated['recalculate'])) {
            foreach (Periode::published()->get() as $p) {
                $this->calculator->recalculatePeriod($p);
            }
        }

        return response()->json([
            'message' => "Parameter versi '{$newParam->versi}' berhasil disimpan dan dicatat pada log audit.",
            'parameter' => $newParam,
        ]);
    }

    public function storeSource(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_dataset' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:1000'],
            'tanggal_akses' => ['nullable', 'date'],
            'periode_cakupan' => ['nullable', 'string', 'max:120'],
            'cakupan' => ['nullable', 'string', 'max:255'],
            'satuan' => ['nullable', 'string', 'max:80'],
            'status_data' => ['required', 'in:RESMI,ASUMSI,SIMULASI,DRAFT,INVALID'],
            'lisensi_catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $src = SumberData::create($validated);
        AuditLogger::log('CREATE_SUMBER_DATA', 'sumber_data', $src->sumber_id, "Menambahkan sumber data '{$src->nama_dataset}'.");

        return response()->json(['message' => 'Sumber data berhasil ditambahkan.', 'source' => $src], 201);
    }

    public function updateSource(int $sumberId, Request $request): JsonResponse
    {
        $src = SumberData::findOrFail($sumberId);
        $validated = $request->validate([
            'nama_dataset' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:1000'],
            'tanggal_akses' => ['nullable', 'date'],
            'periode_cakupan' => ['nullable', 'string', 'max:120'],
            'cakupan' => ['nullable', 'string', 'max:255'],
            'satuan' => ['nullable', 'string', 'max:80'],
            'status_data' => ['required', 'in:RESMI,ASUMSI,SIMULASI,DRAFT,INVALID'],
            'lisensi_catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $src->update($validated);
        AuditLogger::log('UPDATE_SUMBER_DATA', 'sumber_data', $src->sumber_id, "Memperbarui metadata sumber data '{$src->nama_dataset}'.");

        return response()->json(['message' => 'Metadata sumber data diperbarui.', 'source' => $src->fresh()]);
    }

    public function storeScoringModel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_model' => ['nullable', 'string', 'max:120'],
            'versi' => ['required', 'string', 'max:30'],
            'metode' => ['nullable', 'string', 'max:80'],
            'periode_acuan' => ['nullable', 'string', 'max:30'],
            'batas_rendah_maks' => ['nullable', 'numeric'],
            'batas_sedang_maks' => ['nullable', 'numeric'],
            'status_persetujuan' => ['required', 'in:MENUNGGU_PENETAPAN,DRAFT,DISETUJUI'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'kriteria' => ['required', 'array', 'size:4'],
            'kriteria.*.kode_kriteria' => ['required', 'string'],
            'kriteria.*.bobot' => ['nullable', 'numeric'],
            'kriteria.*.arah_pengaruh' => ['nullable', 'in:POSITIF,NEGATIF'],
            'kriteria.*.metode_normalisasi' => ['nullable', 'string', 'max:40'],
        ]);

        try {
            $model = $this->scoringService->createVersion($validated, Auth::id());
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "Versi model skor P4 '{$model->versi}' berhasil disimpan ({$model->status_persetujuan}).",
            'model' => $model,
        ], 201);
    }

    private function extractCsvContent(Request $request): ?string
    {
        if ($request->hasFile('csv_file')) {
            return file_get_contents($request->file('csv_file')->getRealPath()) ?: null;
        }
        $txt = $request->input('csv_text');

        return is_string($txt) && trim($txt) !== '' ? $txt : null;
    }
}
