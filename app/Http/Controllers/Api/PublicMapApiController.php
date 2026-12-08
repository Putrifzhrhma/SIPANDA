<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\HasilNeraca;
use App\Models\KonsumsiPerkapita;
use App\Models\ModelSkoring;
use App\Models\ParameterPerhitungan;
use App\Models\Periode;
use App\Models\RuasJalan;
use App\Models\SumberData;
use App\Models\Wilayah;
use App\Services\RiceBalanceCalculatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicMapApiController extends Controller
{
    public function __construct(private readonly RiceBalanceCalculatorService $calculator) {}

    public function config(): JsonResponse
    {
        $param = ParameterPerhitungan::where('kode_parameter', RiceBalanceCalculatorService::PARAMETER_KODE_KONVERSI)
            ->where('is_active', true)
            ->orderByDesc('parameter_id')
            ->first();

        return response()->json([
            'app_name' => config('sipanda.app_name'),
            'app_full_name' => config('sipanda.app_full_name'),
            'study_topic' => config('sipanda.study_topic'),
            'province_name' => config('sipanda.province_name'),
            'map' => config('sipanda.map'),
            'p4_classes' => config('sipanda.p4_classes'),
            'p5_classes' => config('sipanda.p5_classes'),
            'p6_palette' => config('sipanda.p6_palette'),
            'conversion_parameter' => $param ? [
                'kode' => $param->kode_parameter,
                'nilai' => $param->nilai,
                'versi' => $param->versi,
                'satuan' => $param->satuan,
            ] : null,
            'caveats' => config('sipanda.caveats'),
        ]);
    }

    public function periods(): JsonResponse
    {
        $periods = Periode::published()
            ->with('konsumsi')
            ->get()
            ->map(function (Periode $p) {
                $k = $p->konsumsi;

                return [
                    'tahun' => $p->tahun,
                    'status_periode' => $p->status_periode,
                    'status_publikasi' => $p->status_publikasi,
                    'is_simulasi' => $p->status_periode === 'SIMULASI',
                    'konsumsi_kg' => $k ? (float) $k->konsumsi_kg : null,
                    'status_konsumsi' => $k ? ($k->status_asumsi ? 'ASUMSI' : $k->status_data) : null,
                    'catatan' => $p->catatan,
                ];
            })
            ->values();

        return response()->json([
            'periods' => $periods,
            'default_year' => $periods->last()['tahun'] ?? 2025,
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $periode = $this->resolvePublishedPeriod($request->query('year'));
        if (!$periode) {
            return response()->json([
                'message' => 'Data untuk tahun yang diminta belum lengkap atau belum dipublikasikan.',
            ], 404);
        }

        $rows = HasilNeraca::with('wilayah')
            ->where('periode_id', $periode->periode_id)
            ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', config('sipanda.valid_region_codes')))
            ->get()
            ->sortBy(fn ($r) => $r->wilayah->kode_wilayah)
            ->values();

        $aggregate = $this->calculator->aggregateProvinceFromRows($rows);
        $konsumsi = $periode->konsumsi;

        // Provincial trend across all published periods
        $allPeriods = Periode::published()->with('konsumsi')->get();
        $trend = [];
        $baseGkg2021 = null;

        foreach ($allPeriods as $p) {
            $pRows = HasilNeraca::where('periode_id', $p->periode_id)->get();
            $pAgg = $this->calculator->aggregateProvinceFromRows($pRows);
            if ($p->tahun === 2021) {
                $baseGkg2021 = $pAgg['total_produksi_gkg_ton'];
            }
            $trend[] = [
                'tahun' => $p->tahun,
                'status_periode' => $p->status_periode,
                'is_simulasi' => $p->status_periode === 'SIMULASI',
                'status_konsumsi' => $p->konsumsi ? ($p->konsumsi->status_asumsi ? 'ASUMSI' : $p->konsumsi->status_data) : 'RESMI',
                'konsumsi_kg' => $p->konsumsi ? (float) $p->konsumsi->konsumsi_kg : null,
                'produksi_gkg_ton' => $pAgg['total_produksi_gkg_ton'],
                'produksi_beras_ton' => $pAgg['total_produksi_beras_ton'],
                'kebutuhan_ton' => $pAgg['total_kebutuhan_ton'],
                'neraca_ton' => $pAgg['neraca_provinsi_ton'],
                'rasio_provinsi' => $pAgg['rasio_provinsi'],
                'jumlah_defisit' => $pAgg['jumlah_defisit'],
                'jumlah_non_defisit' => $pAgg['jumlah_non_defisit'],
            ];
        }

        if ($baseGkg2021 && $baseGkg2021 > 0) {
            foreach ($trend as &$t) {
                $t['indeks_produksi_2021'] = round(($t['produksi_gkg_ton'] / $baseGkg2021) * 100, 2);
            }
            unset($t);
        }

        $regions = $rows->map(fn (HasilNeraca $r) => [
            'kode_wilayah' => $r->wilayah->kode_wilayah,
            'nama_wilayah' => $r->wilayah->nama_wilayah,
            'produksi_gkg_ton' => (float) $r->produksi_gkg_ton,
            'produksi_beras_ton' => (float) $r->produksi_beras_ton,
            'jumlah_penduduk' => (int) $r->jumlah_penduduk,
            'konsumsi_kg' => (float) $r->konsumsi_kg,
            'kebutuhan_ton' => (float) $r->kebutuhan_ton,
            'neraca_ton' => (float) $r->neraca_ton,
            'rasio' => $r->rasio !== null ? (float) $r->rasio : null,
            'kelas_p5' => $r->kelas_p5,
            'status_neraca' => $r->status_neraca,
            'is_deficit' => $r->rasio !== null ? ((float) $r->rasio < 1.0) : null,
        ]);

        $facilitiesCount = Fasilitas::count();
        $facilitiesMappedCount = Fasilitas::whereNotNull('longitude')->whereNotNull('latitude')->count();

        return response()->json([
            'metadata' => [
                'tahun' => $periode->tahun,
                'status_periode' => $periode->status_periode,
                'is_simulasi' => $periode->status_periode === 'SIMULASI',
                'konsumsi_kg' => $konsumsi ? (float) $konsumsi->konsumsi_kg : null,
                'status_konsumsi' => $konsumsi ? ($konsumsi->status_asumsi ? 'ASUMSI' : $konsumsi->status_data) : null,
                'parameter_version' => $rows->first()?->parameter_version ?? 'v1.0-bps',
                'label_hasil' => 'ESTIMASI',
                'catatan_periode' => $periode->catatan,
                'fasilitas_total' => $facilitiesCount,
                'fasilitas_berkoordinat' => $facilitiesMappedCount,
            ],
            'summary' => $aggregate,
            'regions' => $regions,
            'provincial_trend' => $trend,
            'caveats' => config('sipanda.caveats'),
        ]);
    }

    public function boundaries(): JsonResponse
    {
        $regions = Wilayah::whereIn('kode_wilayah', config('sipanda.valid_region_codes'))
            ->where('status_aktif', true)
            ->orderBy('kode_wilayah')
            ->get();

        $features = $regions->map(fn (Wilayah $w) => [
            'type' => 'Feature',
            'properties' => [
                'kode_wilayah' => $w->kode_wilayah,
                'nama_wilayah' => $w->nama_wilayah,
                'luas_km2' => $w->luas_km2,
                'point_on_surface' => [$w->point_on_surface_lng, $w->point_on_surface_lat],
            ],
            'geometry' => $w->decodedGeometry(),
        ])->values();

        return response()->json([
            'type' => 'FeatureCollection',
            'metadata' => [
                'layer_id' => 'P1',
                'judul' => 'P1 — Lokasi Studi dan Batas Administrasi 15 Kabupaten/Kota',
                'crs' => 'EPSG:4326',
                'jumlah_wilayah' => $features->count(),
                'sumber' => 'UN OCHA / HDX (COD-AB Level 2, valid_on 1 April 2020; disederhanakan ~30 m; tanpa poligon Danau & tanpa baris 1800)',
            ],
            'features' => $features,
        ]);
    }

    public function roads(): JsonResponse
    {
        $roads = RuasJalan::all();
        $features = $roads->map(fn (RuasJalan $r) => [
            'type' => 'Feature',
            'properties' => [
                'osm_id' => $r->osm_id,
                'kelas_jalan' => $r->kelas_jalan,
                'nama_jalan' => $r->nama_jalan,
                'ref' => $r->ref,
                'network_version' => $r->network_version,
            ],
            'geometry' => json_decode($r->geom_json, true),
        ])->values();

        return response()->json([
            'type' => 'FeatureCollection',
            'metadata' => [
                'layer_id' => 'P1-ROADS',
                'available' => $features->isNotEmpty(),
                'count' => $features->count(),
                'network_version' => $roads->first()?->network_version,
                'message' => $features->isEmpty()
                    ? 'Layer vektor jaringan jalan utama (Geofabrik OSM) belum diunggah ke database; konteks jalan tetap terlihat melalui basemap OpenStreetMap.'
                    : 'Jaringan jalan utama OSM terpisah dari tile basemap.',
            ],
            'features' => $features,
        ]);
    }

    public function facilities(): JsonResponse
    {
        $all = Fasilitas::with('wilayah')->orderBy('jenis')->orderBy('nama')->get();

        $features = [];
        $list = [];

        foreach ($all as $f) {
            $item = [
                'fasilitas_id' => $f->fasilitas_id,
                'kode_fasilitas' => $f->kode_fasilitas,
                'nama' => $f->nama,
                'jenis' => $f->jenis,
                'kode_wilayah' => $f->wilayah?->kode_wilayah,
                'nama_wilayah' => $f->wilayah?->nama_wilayah,
                'longitude' => $f->longitude,
                'latitude' => $f->latitude,
                'has_coordinates' => $f->hasCoordinates(),
                'koordinat_status' => $f->koordinat_status,
                'status_verifikasi' => $f->status_verifikasi,
                'status_aktif' => $f->status_aktif,
                'sumber_koordinat' => $f->sumber_koordinat,
                'catatan' => $f->catatan,
                'url_bukti' => $f->url_bukti,
                'tanggal_verifikasi' => $f->tanggal_verifikasi?->format('Y-m-d'),
            ];
            $list[] = $item;

            if ($f->hasCoordinates()) {
                $features[] = [
                    'type' => 'Feature',
                    'properties' => $item,
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [(float) $f->longitude, (float) $f->latitude],
                    ],
                ];
            }
        }

        return response()->json([
            'type' => 'FeatureCollection',
            'metadata' => [
                'layer_id' => 'P2',
                'judul' => 'P2 — Sebaran Fasilitas Distribusi Beras (Baseline 9 Titik)',
                'tingkat_ukur' => 'Nominal (Gudang Bulog vs Pelabuhan Panjang)',
                'total_baseline' => count($list),
                'mapped_count' => count($features),
                'unmapped_count' => count($list) - count($features),
                'sumber' => 'Digitasi mandiri (Google Maps, Citra Satelit/Street View, RKPD Lampung 2026, pemberitaan resmi)',
                'keterbatasan' => 'Baseline 9 titik hanya mencakup fasilitas lolos kriteria dan bukan seluruh 13 kompleks gudang induk / ~40 gudang sewa Bulog maupun seluruh pelabuhan RKPD.',
            ],
            'features' => $features,
            'facilities' => $list,
        ]);
    }

    public function ratioMap(Request $request): JsonResponse
    {
        $periode = $this->resolvePublishedPeriod($request->query('year'));
        if (!$periode) {
            return response()->json(['message' => 'Data untuk tahun ini belum lengkap untuk 15 kabupaten/kota.'], 404);
        }

        $rows = HasilNeraca::with('wilayah')
            ->where('periode_id', $periode->periode_id)
            ->get()
            ->sortBy(fn ($r) => $r->wilayah->kode_wilayah)
            ->values();

        $classes = collect(config('sipanda.p5_classes'))->keyBy('kelas');
        $konsumsi = $periode->konsumsi;

        $features = $rows->map(function (HasilNeraca $r) use ($classes, $periode) {
            $cls = $classes->get($r->kelas_p5);

            return [
                'type' => 'Feature',
                'properties' => [
                    'kode_wilayah' => $r->wilayah->kode_wilayah,
                    'nama_wilayah' => $r->wilayah->nama_wilayah,
                    'tahun' => $periode->tahun,
                    'status_periode' => $periode->status_periode,
                    'is_simulasi' => $periode->status_periode === 'SIMULASI',
                    'produksi_gkg_ton' => (float) $r->produksi_gkg_ton,
                    'produksi_beras_ton' => (float) $r->produksi_beras_ton,
                    'jumlah_penduduk' => (int) $r->jumlah_penduduk,
                    'konsumsi_kg' => (float) $r->konsumsi_kg,
                    'status_konsumsi' => $r->status_konsumsi,
                    'kebutuhan_ton' => (float) $r->kebutuhan_ton,
                    'neraca_ton' => (float) $r->neraca_ton,
                    'rasio' => $r->rasio !== null ? (float) $r->rasio : null,
                    'kelas_p5' => $r->kelas_p5,
                    'label_kelas' => $cls['label'] ?? 'Tidak terdefinisi',
                    'interval_kelas' => $cls['interval_label'] ?? '-',
                    'color' => $cls['color'] ?? '#E2E8F0',
                    'border_color' => $cls['border_color'] ?? '#64748B',
                    'status_neraca' => $r->status_neraca,
                    'is_deficit' => $r->rasio !== null ? ((float) $r->rasio < 1.0) : null,
                ],
                'geometry' => $r->wilayah->decodedGeometry(),
            ];
        })->values();

        return response()->json([
            'type' => 'FeatureCollection',
            'metadata' => [
                'layer_id' => 'P5',
                'judul' => "P5 — Rasio Ketersediaan Beras terhadap Kebutuhan ({$periode->tahun})",
                'variabel' => 'Rasio produksi beras estimasi terhadap kebutuhan beras estimasi',
                'tingkat_ukur' => 'Rasio relatif (koroplet 5 kelas manual tetap)',
                'metode_klasifikasi' => 'Manual 5 kelas tetap (<1; 1–<1,5; 1,5–<3; 3–<6; ≥6); batas utama 1 memisahkan defisit estimasi dari non-defisit',
                'satuan' => 'rasio (tanpa satuan; ton beras ÷ ton kebutuhan)',
                'tahun' => $periode->tahun,
                'status_periode' => $periode->status_periode,
                'is_simulasi' => $periode->status_periode === 'SIMULASI',
                'konsumsi_kg' => $konsumsi ? (float) $konsumsi->konsumsi_kg : null,
                'status_konsumsi' => $konsumsi ? ($konsumsi->status_asumsi ? 'ASUMSI' : $konsumsi->status_data) : null,
                'sumber' => 'Satu Data Lampung & Proyeksi Penduduk BPS SP2020; dihitung dengan parameter konversi ' . ($rows->first()?->parameter_version ?? 'v1.0-bps'),
                'keterbatasan' => 'Hasil adalah estimasi tanpa memperhitungkan susut, benih, pakan, dan perdagangan antarwilayah; konsumsi level provinsi diterapkan seragam.',
                'classes' => config('sipanda.p5_classes'),
            ],
            'features' => $features,
        ]);
    }

    public function productionMap(Request $request): JsonResponse
    {
        $requestedYear = $request->query('year', 2025);
        $periode = $this->resolvePublishedPeriod($requestedYear) ?? Periode::where('tahun', 2025)->first();
        if (!$periode) {
            return response()->json(['message' => 'Data produksi tidak tersedia.'], 404);
        }

        $rows = HasilNeraca::with('wilayah')
            ->where('periode_id', $periode->periode_id)
            ->get()
            ->sortBy(fn ($r) => $r->wilayah->kode_wilayah)
            ->values();

        $maxGkg = max(1.0, (float) $rows->max('produksi_gkg_ton'));
        $minGkg = (float) $rows->min('produksi_gkg_ton');
        $publishedIds = Periode::published()->pluck('periode_id');
        $globalMaxGkg = max(
            $maxGkg,
            (float) (HasilNeraca::whereIn('periode_id', $publishedIds)->max('produksi_gkg_ton') ?? 0)
        );

        $features = $rows->map(fn (HasilNeraca $r) => [
            'type' => 'Feature',
            'properties' => [
                'kode_wilayah' => $r->wilayah->kode_wilayah,
                'nama_wilayah' => $r->wilayah->nama_wilayah,
                'tahun' => $periode->tahun,
                'status_periode' => $periode->status_periode,
                'produksi_gkg_ton' => (float) $r->produksi_gkg_ton,
                'produksi_beras_ton' => (float) $r->produksi_beras_ton,
                'titik_representatif' => 'Point on Surface (titik di dalam poligon, bukan pusat administratif resmi)',
            ],
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [
                    (float) $r->wilayah->point_on_surface_lng,
                    (float) $r->wilayah->point_on_surface_lat,
                ],
            ],
        ])->values();

        return response()->json([
            'type' => 'FeatureCollection',
            'metadata' => [
                'layer_id' => 'P3',
                'judul' => "P3 — Produksi Padi GKG per Kabupaten/Kota ({$periode->tahun})",
                'variabel' => 'Produksi Padi GKG (rasio absolut)',
                'satuan' => 'ton GKG',
                'tahun' => $periode->tahun,
                'status_periode' => $periode->status_periode,
                'metode_simbologi' => 'Simbol lingkaran proporsional (luas lingkaran sebanding nilai produksi; bukan choropleth poligon)',
                'penskalaan' => 'Area-proportional (r = r_max * sqrt(nilai / nilai_maks))',
                'min_value' => $minGkg,
                'max_value' => $globalMaxGkg,
                'year_max_value' => $maxGkg,
                'reference_values' => [100000, 300000, 600000],
                'sumber' => 'Dinas Ketahanan Pangan, Tanaman Pangan, dan Hortikultura Provinsi Lampung (Satu Data Lampung)',
                'keterbatasan' => 'Titik penempatan menggunakan Point on Surface di dalam masing-masing poligon kabupaten/kota, bukan lokasi ibu kota atau sentra sawah spesifik.',
            ],
            'features' => $features,
        ]);
    }

    public function productivityMap(): JsonResponse
    {
        $p6 = $this->calculator->getRelativeProductivity2025();
        if (!$p6['available']) {
            return response()->json($p6, 404);
        }

        $regionsByCode = Wilayah::all()->keyBy('kode_wilayah');
        $byCode = collect($p6['regions'])->keyBy('kode_wilayah');

        $features = $regionsByCode->filter(fn ($w) => $byCode->has($w->kode_wilayah))
            ->sortBy('kode_wilayah')
            ->map(function (Wilayah $w) use ($byCode) {
                $item = $byCode->get($w->kode_wilayah);

                return [
                    'type' => 'Feature',
                    'properties' => $item,
                    'geometry' => $w->decodedGeometry(),
                ];
            })->values();

        return response()->json([
            'type' => 'FeatureCollection',
            'metadata' => [
                'layer_id' => 'P6',
                'judul' => 'P6 — Produktivitas Relatif Lahan Sawah Tahun 2025 (Opsional)',
                'variabel' => $p6['label'],
                'satuan' => 'ton GKG/ha',
                'tahun' => 2025,
                'metode_klasifikasi' => $p6['metode_klasifikasi'],
                'provinsi' => $p6['provinsi'],
                'classes' => $p6['classes'],
                'sumber' => 'Produksi GKG 2025 (Satu Data Lampung) ÷ Luas Baku Sawah April 2025 (Kementerian Pertanian SIMOTANDI Edisi 214)',
                'keterbatasan' => $p6['catatan'],
            ],
            'features' => $features,
        ]);
    }

    public function scoringMap(): JsonResponse
    {
        $activeModel = ModelSkoring::with('bobotKriteria')
            ->where('status_persetujuan', 'DISETUJUI')
            ->where('is_active', true)
            ->first();

        if (!$activeModel) {
            $draft = ModelSkoring::with('bobotKriteria')->orderByDesc('model_id')->first();

            return response()->json([
                'layer_id' => 'P4',
                'approved' => false,
                'status' => 'MENUNGGU_PENETAPAN',
                'judul' => 'P4 — Kelas Ketahanan Beras Berbobot',
                'message' => 'Metode skor menunggu penetapan: bobot 4 kriteria, metode normalisasi, periode acuan, dan batas kelas rendah/sedang/tinggi belum disahkan.',
                'draft_model' => $draft ? [
                    'nama_model' => $draft->nama_model,
                    'versi' => $draft->versi,
                    'status_persetujuan' => $draft->status_persetujuan,
                    'catatan' => $draft->catatan,
                    'kriteria' => $draft->bobotKriteria->map(fn ($b) => [
                        'kode_kriteria' => $b->kode_kriteria,
                        'nama_kriteria' => $b->nama_kriteria,
                        'bobot' => $b->bobot,
                        'arah_pengaruh' => $b->arah_pengaruh,
                        'satuan' => $b->satuan,
                        'metode_normalisasi' => $b->metode_normalisasi,
                    ])->values(),
                ] : null,
            ]);
        }

        // Approved scoring model: return GeoJSON FeatureCollection + metadata + stored results
        $results = $activeModel->hasilSkoring()
            ->with(['wilayah', 'periode'])
            ->get()
            ->sortByDesc('nilai_skor')
            ->values();

        $classesConfig = collect(config('sipanda.p4_classes'))->keyBy('kelas');
        $countsByClass = $results->groupBy('kelas')->map->count();

        $features = $results->map(function ($r) use ($classesConfig, $activeModel) {
            $w = $r->wilayah;
            $cls = $classesConfig->get($r->kelas);

            return [
                'type' => 'Feature',
                'properties' => [
                    'kode_wilayah' => $w->kode_wilayah,
                    'nama_wilayah' => $w->nama_wilayah,
                    'point_on_surface' => [$w->point_on_surface_lng, $w->point_on_surface_lat],
                    'tahun' => $r->periode?->tahun ?? 2025,
                    'periode_acuan' => $activeModel->periode_acuan ?? '2025',
                    'nilai_skor' => (float) $r->nilai_skor,
                    'kelas' => $r->kelas,
                    'label_kelas' => $cls['label'] ?? $r->kelas,
                    'color' => $cls['color'] ?? '#E2E8F0',
                    'border_color' => $cls['border_color'] ?? '#1E293B',
                    'text_color' => $cls['text_color'] ?? '#0F172A',
                    'rincian_normalisasi' => json_decode((string) $r->rincian_normalisasi, true),
                ],
                'geometry' => $w->decodedGeometry(),
            ];
        })->values();

        $classesMeta = collect(config('sipanda.p4_classes'))->map(function ($c) use ($countsByClass) {
            return array_merge($c, [
                'count' => (int) ($countsByClass->get($c['kelas']) ?? 0),
            ]);
        })->values();

        return response()->json([
            'type' => 'FeatureCollection',
            'layer_id' => 'P4',
            'approved' => true,
            'status' => 'DISETUJUI',
            'metadata' => [
                'layer_id' => 'P4',
                'judul' => 'P4 — Kelas Ketahanan Beras Berbobot (Berdasarkan Data 2025)',
                'periode_acuan' => $activeModel->periode_acuan ?? '2025',
                'versi' => $activeModel->versi,
                'metode' => $activeModel->metode,
                'batas_rendah_maks' => $activeModel->batas_rendah_maks,
                'batas_sedang_maks' => $activeModel->batas_sedang_maks,
                'classes' => $classesMeta,
                'kriteria' => $activeModel->bobotKriteria->map(fn ($b) => [
                    'kode_kriteria' => $b->kode_kriteria,
                    'nama_kriteria' => $b->nama_kriteria,
                    'bobot' => $b->bobot !== null ? (float) $b->bobot : null,
                    'arah_pengaruh' => $b->arah_pengaruh,
                    'satuan' => $b->satuan,
                    'metode_normalisasi' => $b->metode_normalisasi,
                ])->values(),
                'sumber' => 'Hasil analisis statis QGIS kelompok SI-04 berdasarkan data 2025 dan tren produksi 2021–2025.',
                'keterbatasan' => 'Berdasarkan data 2025; skor merupakan indeks komposit terbobot statis (rasio 0,40; aksesibilitas 0,30 dengan mode gudang 0,5; produktivitas 0,15; tren 0,15).',
            ],
            'model' => $activeModel,
            'results' => $results,
            'features' => $features,
        ]);
    }

    public function datasets(): JsonResponse
    {
        $sources = SumberData::orderByDesc('is_open_required')->orderBy('sumber_id')->get();

        return response()->json([
            'datasets' => $sources,
            'required_open_count' => $sources->where('is_open_required', true)->count(),
            'caveats' => config('sipanda.caveats'),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['regions' => [], 'facilities' => []]);
        }

        $lower = mb_strtolower($q);
        $regions = Wilayah::whereIn('kode_wilayah', config('sipanda.valid_region_codes'))
            ->get()
            ->filter(fn (Wilayah $w) => str_contains(mb_strtolower($w->nama_wilayah), $lower) || str_contains($w->kode_wilayah, $lower))
            ->map(fn (Wilayah $w) => [
                'kode_wilayah' => $w->kode_wilayah,
                'nama_wilayah' => $w->nama_wilayah,
                'point_on_surface' => [$w->point_on_surface_lng, $w->point_on_surface_lat],
            ])
            ->values();

        $facilities = Fasilitas::with('wilayah')
            ->get()
            ->filter(fn (Fasilitas $f) => str_contains(mb_strtolower($f->nama), $lower) || str_contains(mb_strtolower($f->jenis), $lower) || str_contains(mb_strtolower($f->wilayah?->nama_wilayah ?? ''), $lower))
            ->map(fn (Fasilitas $f) => [
                'fasilitas_id' => $f->fasilitas_id,
                'nama' => $f->nama,
                'jenis' => $f->jenis,
                'nama_wilayah' => $f->wilayah?->nama_wilayah,
                'has_coordinates' => $f->hasCoordinates(),
                'coordinates' => $f->hasCoordinates() ? [$f->longitude, $f->latitude] : null,
                'status_verifikasi' => $f->status_verifikasi,
            ])
            ->values();

        return response()->json([
            'query' => $q,
            'regions' => $regions,
            'facilities' => $facilities,
        ]);
    }

    private function resolvePublishedPeriod(mixed $yearParam): ?Periode
    {
        if ($yearParam !== null && $yearParam !== '') {
            return Periode::where('tahun', (int) $yearParam)
                ->where('status_publikasi', 'TERBIT')
                ->with('konsumsi')
                ->first();
        }

        return Periode::published()->with('konsumsi')->orderByDesc('tahun')->first();
    }
}
