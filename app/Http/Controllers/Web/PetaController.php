<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\HasilNeraca;
use App\Models\ModelSkoring;
use App\Models\Periode;
use App\Models\Wilayah;
use App\Services\RiceBalanceCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetaController extends Controller
{
    public function __construct(private readonly RiceBalanceCalculatorService $calculator) {}

    public function index(Request $request): View
    {
        $periods = Periode::published()->with('konsumsi')->orderBy('tahun')->get();
        $requestedYear = $request->query('tahun') ?? $request->query('year');
        $periode = $requestedYear
            ? $periods->firstWhere('tahun', (int) $requestedYear)
            : $periods->last();

        if (!$periode) {
            $periode = $periods->last();
        }

        $activeLayer = strtoupper((string) $request->query('layer', 'P5'));
        if (!in_array($activeLayer, ['P5', 'P4', 'P6', 'P1'], true)) {
            $activeLayer = 'P5';
        }

        $selectedWilayah = (string) $request->query('wilayah', '');

        $wilayahList = Wilayah::whereIn('kode_wilayah', config('sipanda.valid_region_codes'))
            ->where('status_aktif', true)
            ->orderBy('kode_wilayah')
            ->get()
            ->keyBy('kode_wilayah');

        $neracaRows = $periode
            ? HasilNeraca::with('wilayah')
                ->where('periode_id', $periode->periode_id)
                ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', config('sipanda.valid_region_codes')))
                ->get()
                ->keyBy(fn ($r) => $r->wilayah->kode_wilayah)
            : collect();

        // P1: Boundaries
        $p1Features = $wilayahList->map(fn (Wilayah $w) => [
            'type' => 'Feature',
            'properties' => [
                'kode_wilayah' => $w->kode_wilayah,
                'nama_wilayah' => $w->nama_wilayah,
                'luas_km2' => $w->luas_km2 ? (float) $w->luas_km2 : null,
                'center' => [$w->point_on_surface_lat, $w->point_on_surface_lng],
            ],
            'geometry' => $w->decodedGeometry(),
        ])->values();

        // P5: Ratio Choropleth
        $p5Classes = collect(config('sipanda.p5_classes'))->keyBy('kelas');
        $p5Features = $neracaRows->map(function (HasilNeraca $r) use ($p5Classes, $periode) {
            $cls = $p5Classes->get($r->kelas_p5);
            return [
                'type' => 'Feature',
                'properties' => [
                    'kode_wilayah' => $r->wilayah->kode_wilayah,
                    'nama_wilayah' => $r->wilayah->nama_wilayah,
                    'tahun' => $periode?->tahun,
                    'produksi_gkg_ton' => (float) $r->produksi_gkg_ton,
                    'produksi_beras_ton' => (float) $r->produksi_beras_ton,
                    'jumlah_penduduk' => (int) $r->jumlah_penduduk,
                    'konsumsi_kg' => (float) $r->konsumsi_kg,
                    'kebutuhan_ton' => (float) $r->kebutuhan_ton,
                    'neraca_ton' => (float) $r->neraca_ton,
                    'rasio' => $r->rasio !== null ? (float) $r->rasio : null,
                    'kelas_p5' => $r->kelas_p5,
                    'label_kelas' => $cls['label'] ?? '-',
                    'color' => $cls['color'] ?? '#E2E8F0',
                    'border_color' => $cls['border_color'] ?? '#64748B',
                    'is_deficit' => $r->rasio !== null ? ((float) $r->rasio < 1.0) : null,
                    'center' => [$r->wilayah->point_on_surface_lat, $r->wilayah->point_on_surface_lng],
                ],
                'geometry' => $r->wilayah->decodedGeometry(),
            ];
        })->values();

        // P3: Proportional Circles (Production GKG)
        $maxGkg = max(1.0, (float) $neracaRows->max('produksi_gkg_ton'));
        $p3Features = $neracaRows->map(fn (HasilNeraca $r) => [
            'type' => 'Feature',
            'properties' => [
                'kode_wilayah' => $r->wilayah->kode_wilayah,
                'nama_wilayah' => $r->wilayah->nama_wilayah,
                'produksi_gkg_ton' => (float) $r->produksi_gkg_ton,
                'produksi_beras_ton' => (float) $r->produksi_beras_ton,
            ],
            'geometry' => [
                'type' => 'Point',
                'coordinates' => [(float) $r->wilayah->point_on_surface_lng, (float) $r->wilayah->point_on_surface_lat],
            ],
        ])->values();

        // P4: Scoring Map
        $activeModel = ModelSkoring::with('bobotKriteria')
            ->where('status_persetujuan', 'DISETUJUI')
            ->where('is_active', true)
            ->first();
        $p4ClassesConfig = collect(config('sipanda.p4_classes'))->keyBy('kelas');
        $p4Features = collect();
        if ($activeModel) {
            $p4Results = $activeModel->hasilSkoring()->with('wilayah')->get();
            $p4Features = $p4Results->map(function ($r) use ($p4ClassesConfig) {
                $w = $r->wilayah;
                $cls = $p4ClassesConfig->get($r->kelas);
                return [
                    'type' => 'Feature',
                    'properties' => [
                        'kode_wilayah' => $w->kode_wilayah,
                        'nama_wilayah' => $w->nama_wilayah,
                        'nilai_skor' => (float) $r->nilai_skor,
                        'kelas' => $r->kelas,
                        'label_kelas' => $cls['label'] ?? $r->kelas,
                        'color' => $cls['color'] ?? '#E2E8F0',
                        'border_color' => $cls['border_color'] ?? '#1E293B',
                        'center' => [$w->point_on_surface_lat, $w->point_on_surface_lng],
                    ],
                    'geometry' => $w->decodedGeometry(),
                ];
            })->values();
        }

        // P6: Productivity 2025
        $p6Data = $this->calculator->getRelativeProductivity2025();
        $p6Features = collect();
        $p6Classes = [];
        if ($p6Data['available'] ?? false) {
            $p6Classes = $p6Data['classes'] ?? [];
            $byCode = collect($p6Data['regions'])->keyBy('kode_wilayah');
            $p6Features = $wilayahList->filter(fn ($w) => $byCode->has($w->kode_wilayah))
                ->map(function (Wilayah $w) use ($byCode) {
                    $item = $byCode->get($w->kode_wilayah);
                    $item['center'] = [$w->point_on_surface_lat, $w->point_on_surface_lng];
                    return [
                        'type' => 'Feature',
                        'properties' => $item,
                        'geometry' => $w->decodedGeometry(),
                    ];
                })->values();
        }

        // P2: Facilities
        $facilities = Fasilitas::with('wilayah')
            ->whereNotNull('longitude')
            ->whereNotNull('latitude')
            ->get()
            ->map(fn (Fasilitas $f) => [
                'id' => $f->fasilitas_id,
                'nama' => $f->nama,
                'jenis' => $f->jenis,
                'wilayah' => $f->wilayah?->nama_wilayah,
                'status_verifikasi' => $f->status_verifikasi,
                'lat' => (float) $f->latitude,
                'lng' => (float) $f->longitude,
            ])->values();

        return view('pages.peta', [
            'periods' => $periods,
            'periode' => $periode,
            'activeLayer' => $activeLayer,
            'selectedWilayah' => $selectedWilayah,
            'mapConfig' => config('sipanda.map'),
            'p1GeoJson' => ['type' => 'FeatureCollection', 'features' => $p1Features],
            'p5GeoJson' => ['type' => 'FeatureCollection', 'features' => $p5Features],
            'p3GeoJson' => ['type' => 'FeatureCollection', 'features' => $p3Features, 'max_gkg' => $maxGkg],
            'p4GeoJson' => ['type' => 'FeatureCollection', 'approved' => (bool) $activeModel, 'features' => $p4Features],
            'p6GeoJson' => ['type' => 'FeatureCollection', 'available' => (bool) ($p6Data['available'] ?? false), 'features' => $p6Features],
            'p5Classes' => config('sipanda.p5_classes'),
            'p4Classes' => config('sipanda.p4_classes'),
            'p6Classes' => $p6Classes,
            'facilities' => $facilities,
            'wilayahOptions' => $wilayahList->values(),
        ]);
    }
}
