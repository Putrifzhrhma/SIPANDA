<?php

namespace App\Http\Controllers\Web;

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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class AdminWebController extends Controller
{
    /** @var array<int, int> */
    private const PROTECTED_BASELINE_YEARS = [2021, 2022, 2023, 2024, 2025];

    public function __construct(
        private readonly RiceBalanceCalculatorService $calculator,
        private readonly CsvImportService $importer,
        private readonly ScoringModelService $scoringService,
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'periode');
        $validTabs = ['periode', 'impor', 'spasial', 'parameter', 'metode', 'audit'];
        if (! in_array($tab, $validTabs, true)) {
            $tab = 'periode';
        }

        $periods = Periode::with('konsumsi')->orderBy('tahun')->get()->map(function (Periode $p) {
            $p->completeness = $this->calculator->checkPeriodCompleteness($p);
            $p->can_delete = ! in_array($p->tahun, self::PROTECTED_BASELINE_YEARS, true);

            return $p;
        });

        $validCodes = config('sipanda.valid_region_codes');
        $regions = Wilayah::whereIn('kode_wilayah', $validCodes)->orderBy('kode_wilayah')->get();

        // Manual input year selector (default 2026 or ?edit_year=)
        $editYear = (int) ($request->query('edit_year') ?? 2026);
        $editPeriode = Periode::with('konsumsi')->where('tahun', $editYear)->first();
        $prodByWilayah = $editPeriode
            ? ProduksiPadi::where('periode_id', $editPeriode->periode_id)->get()->keyBy('wilayah_id')
            : collect();
        $popByWilayah = $editPeriode
            ? Penduduk::where('periode_id', $editPeriode->periode_id)->get()->keyBy('wilayah_id')
            : collect();
        $sawahByWilayah = $editPeriode
            ? LuasSawah::where('periode_id', $editPeriode->periode_id)->get()->keyBy('wilayah_id')
            : collect();

        $manualRows = $regions->map(fn (Wilayah $w) => [
            'kode_wilayah' => $w->kode_wilayah,
            'nama_wilayah' => $w->nama_wilayah,
            'produksi_gkg_ton' => $prodByWilayah->get($w->wilayah_id)?->produksi_gkg_ton,
            'jumlah_jiwa' => $popByWilayah->get($w->wilayah_id)?->jumlah_jiwa,
            'luas_baku_ha' => $sawahByWilayah->get($w->wilayah_id)?->luas_baku_ha,
        ]);

        return view('pages.admin.index', [
            'tab' => $tab,
            'periods' => $periods,
            'editYear' => $editYear,
            'editPeriode' => $editPeriode,
            'manualRows' => $manualRows,
            'batches' => BatchImport::with(['pengguna', 'periode'])->orderByDesc('batch_id')->limit(20)->get(),
            'facilities' => Fasilitas::with('wilayah')->orderBy('jenis')->orderBy('nama')->get(),
            'roadsCount' => RuasJalan::count(),
            'parameters' => ParameterPerhitungan::orderByDesc('parameter_id')->get(),
            'sources' => SumberData::orderBy('sumber_id')->get(),
            'scoringModels' => ModelSkoring::with('bobotKriteria')->orderByDesc('model_id')->get(),
            'auditLogs' => AuditLog::with('pengguna')->orderByDesc('audit_id')->limit(30)->get(),
        ]);
    }

    public function saveManualInput(Request $request): RedirectResponse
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
        $seenCodes = [];

        foreach ($validated['rows'] as $idx => $r) {
            $rawKode = trim((string) $r['kode_wilayah']);
            $kode = preg_replace('/^ID(?=\d{4}$)/i', '', $rawKode) ?? $rawKode;
            if ($kode === config('sipanda.excluded_aggregate_code')) {
                return back()->withInput()->with('error', 'Kode 1800 adalah agregat provinsi dan ditolak sebagai unit analisis.');
            }
            if (! in_array($kode, $validCodes, true)) {
                return back()->withInput()->with('error', 'Baris #' . ($idx + 1) . ": kode wilayah '{$kode}' tidak valid (wajib 1801–1813, 1871, atau 1872).");
            }
            if (isset($seenCodes[$kode])) {
                return back()->withInput()->with('error', "Duplikat kode wilayah '{$kode}' terdeteksi pada formulir input.");
            }
            $seenCodes[$kode] = true;
        }

        $regionsByCode = Wilayah::whereIn('kode_wilayah', $validCodes)->get()->keyBy('kode_wilayah');
        $defaultSource = isset($validated['sumber_id'])
            ? SumberData::findOrFail((int) $validated['sumber_id'])
            : SumberData::firstOrFail();

        $statusPeriode = ($statusData === 'SIMULASI' || $statusKonsumsi === 'SIMULASI' || ($tahun >= 2026 && $statusData !== 'RESMI'))
            ? 'SIMULASI'
            : ($statusData === 'DRAFT' ? 'DRAFT' : 'RESMI');

        $savedResult = DB::transaction(function () use ($validated, $tahun, $statusData, $statusKonsumsi, $statusPeriode, $regionsByCode, $defaultSource) {
            $periode = Periode::firstOrCreate(
                ['tahun' => $tahun],
                [
                    'status_periode' => $statusPeriode,
                    'status_publikasi' => 'DRAFT',
                    'catatan' => $validated['catatan'] ?? 'Diinput melalui panel admin Web MVC.',
                ]
            );

            $periode->update(array_filter([
                'status_periode' => $statusPeriode,
                'catatan' => $validated['catatan'] ?? $periode->catatan,
            ], fn ($v) => $v !== null));

            $prodSaved = 0;
            $popSaved = 0;

            foreach ($validated['rows'] as $row) {
                $rawKode = trim((string) $row['kode_wilayah']);
                $kode = preg_replace('/^ID(?=\d{4}$)/i', '', $rawKode) ?? $rawKode;
                $wilayah = $regionsByCode->get($kode);
                if (! $wilayah) {
                    continue;
                }

                if (isset($row['produksi_gkg_ton']) && $row['produksi_gkg_ton'] !== '') {
                    ProduksiPadi::updateOrCreate(
                        ['wilayah_id' => $wilayah->wilayah_id, 'periode_id' => $periode->periode_id],
                        [
                            'sumber_id' => $defaultSource->sumber_id,
                            'produksi_gkg_ton' => round((float) $row['produksi_gkg_ton'], 2),
                            'status_data' => $statusData,
                        ]
                    );
                    $prodSaved++;
                }

                if (isset($row['jumlah_jiwa']) && $row['jumlah_jiwa'] !== '') {
                    Penduduk::updateOrCreate(
                        ['wilayah_id' => $wilayah->wilayah_id, 'periode_id' => $periode->periode_id],
                        [
                            'sumber_id' => $defaultSource->sumber_id,
                            'jumlah_jiwa' => (int) $row['jumlah_jiwa'],
                            'status_data' => $statusData,
                        ]
                    );
                    $popSaved++;
                }

                if (isset($row['luas_baku_ha']) && $row['luas_baku_ha'] !== '') {
                    LuasSawah::updateOrCreate(
                        ['wilayah_id' => $wilayah->wilayah_id, 'periode_id' => $periode->periode_id],
                        [
                            'sumber_id' => $defaultSource->sumber_id,
                            'luas_baku_ha' => round((float) $row['luas_baku_ha'], 2),
                            'tanggal_snapshot' => "{$tahun}-04-22",
                            'status_data' => $statusData,
                        ]
                    );
                }
            }

            if (isset($validated['konsumsi_kg']) && $validated['konsumsi_kg'] !== '') {
                KonsumsiPerkapita::updateOrCreate(
                    ['periode_id' => $periode->periode_id, 'level_data' => 'PROVINSI'],
                    [
                        'sumber_id' => $defaultSource->sumber_id,
                        'konsumsi_kg' => round((float) $validated['konsumsi_kg'], 4),
                        'status_data' => $statusKonsumsi,
                        'status_asumsi' => in_array($statusKonsumsi, ['ASUMSI', 'SIMULASI'], true),
                    ]
                );
            }

            return compact('periode', 'prodSaved', 'popSaved');
        });

        $periode = $savedResult['periode'];
        $comp = $this->calculator->checkPeriodCompleteness($periode);

        if ($comp['is_complete']) {
            $this->calculator->recalculatePeriod($periode);
            if (! empty($validated['publish'])) {
                $periode->update(['status_publikasi' => 'TERBIT', 'published_at' => now()]);
            }
        }

        AuditLogger::log(
            'MANUAL_INPUT_PERIODE',
            'periode',
            $periode->periode_id,
            "Menyimpan input manual periode {$tahun} ({$savedResult['prodSaved']} produksi, {$savedResult['popSaved']} penduduk)."
        );

        if (! empty($validated['publish']) && ! $comp['is_complete']) {
            return redirect("/admin?tab=periode&edit_year={$tahun}")
                ->with('error', "Data periode {$tahun} tersimpan sebagai DRAFT, tetapi belum dapat dipublikasikan karena belum lengkap 15 kabupaten/kota (Produksi {$comp['produksi_count']}/15, Penduduk {$comp['penduduk_count']}/15).");
        }

        return redirect("/admin?tab=periode&edit_year={$tahun}")
            ->with('success', "Data periode {$tahun} berhasil disimpan ke MySQL ({$savedResult['prodSaved']} produksi, {$savedResult['popSaved']} penduduk).");
    }

    public function publishPeriod(int $tahun): RedirectResponse
    {
        $periode = Periode::where('tahun', $tahun)->firstOrFail();
        $comp = $this->calculator->checkPeriodCompleteness($periode);

        if (! $comp['is_complete']) {
            return back()->with('error', "Periode {$tahun} belum lengkap untuk 15 kabupaten/kota.");
        }

        try {
            $this->calculator->recalculatePeriod($periode);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $periode->update(['status_publikasi' => 'TERBIT', 'published_at' => now()]);
        AuditLogger::log('PUBLISH_PERIODE', 'periode', $periode->periode_id, "Memublikasikan periode {$tahun}.");

        return back()->with('success', "Periode {$tahun} berhasil dipublikasikan.");
    }

    public function unpublishPeriod(int $tahun): RedirectResponse
    {
        if (in_array($tahun, self::PROTECTED_BASELINE_YEARS, true)) {
            return back()->with('error', "Periode baseline resmi {$tahun} tidak dapat ditarik dari publikasi.");
        }

        $periode = Periode::where('tahun', $tahun)->firstOrFail();
        $periode->update(['status_publikasi' => 'DRAFT', 'published_at' => null]);
        AuditLogger::log('UNPUBLISH_PERIODE', 'periode', $periode->periode_id, "Menarik publikasi periode {$tahun} ke DRAFT.");

        return back()->with('success', "Periode {$tahun} ditarik ke status DRAFT.");
    }

    public function deletePeriod(int $tahun): RedirectResponse
    {
        if (in_array($tahun, self::PROTECTED_BASELINE_YEARS, true)) {
            return back()->with('error', "Periode baseline resmi {$tahun} dilindungi dan tidak dapat dihapus.");
        }

        $periode = Periode::where('tahun', $tahun)->firstOrFail();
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

        AuditLogger::log('DELETE_PERIODE', 'periode', $periodeId, "Menghapus periode {$tahun}.");

        return redirect('/admin?tab=periode')->with('success', "Periode {$tahun} berhasil dihapus dari MySQL.");
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dataset_type' => ['required', 'in:produksi_padi,penduduk,konsumsi_perkapita,luas_sawah'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status_data' => ['nullable', 'in:RESMI,ASUMSI,SIMULASI,DRAFT'],
            'csv_file' => ['required', 'file', 'max:5120'],
        ]);

        $tahun = (int) $validated['tahun'];
        $content = file_get_contents($request->file('csv_file')->getRealPath()) ?: '';

        try {
            $preview = $this->importer->preview(
                $validated['dataset_type'],
                $tahun,
                $content,
                $validated['status_data'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return redirect('/admin?tab=impor')->with('error', $e->getMessage());
        }

        if (empty($preview['can_save']) || ($preview['invalid_count'] ?? 0) > 0) {
            return redirect('/admin?tab=impor')
                ->with('error', 'Impor CSV ditolak karena terdapat kesalahan validasi. Database tidak diubah.')
                ->with('import_errors', $preview);
        }

        $archivedName = $this->importer->archiveUploadedCsv(
            $request->file('csv_file'),
            $validated['dataset_type'],
            $tahun
        );

        $saved = $this->importer->commit($preview, $archivedName, Auth::id());

        $recalcMsg = '';
        if ($saved['periode']) {
            $comp = $this->calculator->checkPeriodCompleteness($saved['periode']);
            if ($comp['is_complete']) {
                $this->calculator->recalculatePeriod($saved['periode']);
                $recalcMsg = ' Neraca otomatis dihitung ulang (15/15 wilayah lengkap).';
            }
        }

        return redirect('/admin?tab=impor')->with(
            'success',
            "Impor {$validated['dataset_type']} tahun {$tahun} selesai ({$saved['batch']->baris_valid} baris valid tersimpan ke MySQL; arsip: {$archivedName}).{$recalcMsg}"
        );
    }

    public function updateFacility(int $fasilitasId, Request $request): RedirectResponse
    {
        $facility = Fasilitas::findOrFail($fasilitasId);
        $validated = $request->validate([
            'longitude' => ['nullable', 'numeric', 'between:103.0,106.5'],
            'latitude' => ['nullable', 'numeric', 'between:-6.5,-3.5'],
            'status_verifikasi' => ['required', 'string', 'max:80'],
            'status_aktif' => ['required', 'string', 'max:80'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $hasCoords = isset($validated['longitude'], $validated['latitude']);
        $facility->update(array_merge($validated, [
            'koordinat_status' => $hasCoords ? 'TERSEDIA_TERINPUT_ADMIN' : 'MENUNGGU_FILE_DIGITASI',
        ]));

        AuditLogger::log('UPDATE_FASILITAS', 'fasilitas', $facility->fasilitas_id, "Memperbarui fasilitas '{$facility->nama}'.");

        return redirect('/admin?tab=spasial')->with('success', "Fasilitas '{$facility->nama}' berhasil diperbarui.");
    }

    public function importFacilitiesGeoJson(Request $request): RedirectResponse
    {
        $request->validate(['geojson_file' => ['required', 'file', 'max:2048']]);
        $decoded = json_decode(file_get_contents($request->file('geojson_file')->getRealPath()), true);

        if (! is_array($decoded) || ($decoded['type'] ?? '') !== 'FeatureCollection' || ! is_array($decoded['features'] ?? null)) {
            return redirect('/admin?tab=spasial')->with('error', 'File harus berupa GeoJSON FeatureCollection yang valid.');
        }

        $facilities = Fasilitas::all();
        $updated = 0;

        DB::transaction(function () use ($decoded, $facilities, &$updated) {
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

                if ($match) {
                    $match->update([
                        'longitude' => (float) $coords[0],
                        'latitude' => (float) $coords[1],
                        'koordinat_status' => 'TERSEDIA_GEOJSON_TIM',
                    ]);
                    $updated++;
                }
            }
        });

        AuditLogger::log('IMPORT_FASILITAS_GEOJSON', 'fasilitas', null, "Memperbarui {$updated} koordinat fasilitas dari GeoJSON.");

        return redirect('/admin?tab=spasial')->with('success', "{$updated} fasilitas baseline berhasil diperbarui koordinatnya.");
    }

    public function importRoadsGeoJson(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'geojson_file' => ['required', 'file', 'max:15360'],
            'network_version' => ['required', 'string', 'max:60'],
        ]);

        $decoded = json_decode(file_get_contents($request->file('geojson_file')->getRealPath()), true);
        if (! is_array($decoded) || ($decoded['type'] ?? '') !== 'FeatureCollection') {
            return redirect('/admin?tab=spasial')->with('error', 'File ruas jalan harus berupa GeoJSON FeatureCollection.');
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
        });

        AuditLogger::log('IMPORT_RUAS_JALAN', 'ruas_jalan', $validated['network_version'], "Mengimpor {$inserted} segmen jalan OSM.");

        return redirect('/admin?tab=spasial')->with('success', "{$inserted} segmen jaringan jalan berhasil diimpor.");
    }

    public function updateParameter(int $parameterId, Request $request): RedirectResponse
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

            return ParameterPerhitungan::create([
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
        });

        if (! empty($validated['recalculate'])) {
            foreach (Periode::published()->get() as $p) {
                $this->calculator->recalculatePeriod($p);
            }
        }

        AuditLogger::log('UPDATE_PARAMETER', 'parameter_perhitungan', $newParam->parameter_id, "Memperbarui parameter ke versi {$newParam->versi} ({$newParam->nilai}).");

        return redirect('/admin?tab=parameter')->with('success', "Parameter '{$newParam->versi}' berhasil disimpan.");
    }

    public function storeSource(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode_sumber' => ['required', 'string', 'max:40', 'unique:sumber_data,kode_sumber'],
            'nama_dataset' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:1000'],
            'periode_cakupan' => ['nullable', 'string', 'max:120'],
            'satuan' => ['nullable', 'string', 'max:80'],
            'status_data' => ['required', 'in:RESMI,ASUMSI,SIMULASI,DRAFT,INVALID'],
            'lisensi_catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $src = SumberData::create($validated);
        AuditLogger::log('CREATE_SUMBER_DATA', 'sumber_data', $src->sumber_id, "Menambahkan sumber data '{$src->nama_dataset}'.");

        return redirect('/admin?tab=parameter')->with('success', 'Sumber data baru berhasil ditambahkan.');
    }

    public function updateSource(int $sumberId, Request $request): RedirectResponse
    {
        $src = SumberData::findOrFail($sumberId);
        $validated = $request->validate([
            'nama_dataset' => ['required', 'string', 'max:255'],
            'instansi' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url', 'max:1000'],
            'periode_cakupan' => ['nullable', 'string', 'max:120'],
            'satuan' => ['nullable', 'string', 'max:80'],
            'status_data' => ['required', 'in:RESMI,ASUMSI,SIMULASI,DRAFT,INVALID'],
            'lisensi_catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $src->update($validated);
        AuditLogger::log('UPDATE_SUMBER_DATA', 'sumber_data', $src->sumber_id, "Memperbarui sumber data '{$src->nama_dataset}'.");

        return redirect('/admin?tab=parameter')->with('success', "Sumber data '{$src->nama_dataset}' diperbarui.");
    }

    public function storeScoringModel(Request $request): RedirectResponse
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
        ]);

        try {
            $model = $this->scoringService->createVersion($validated, Auth::id());
        } catch (InvalidArgumentException $e) {
            return redirect('/admin?tab=metode')->with('error', $e->getMessage())->withInput();
        }

        return redirect('/admin?tab=metode')->with('success', "Versi model skor P4 '{$model->versi}' berhasil disimpan ({$model->status_persetujuan}).");
    }
}
