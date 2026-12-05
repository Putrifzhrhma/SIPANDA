<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\HasilNeraca;
use App\Models\Periode;
use App\Services\RiceBalanceCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly RiceBalanceCalculatorService $calculator) {}

    public function index(Request $request): View
    {
        $periods = Periode::published()->with('konsumsi')->orderBy('tahun')->get();
        $requestedYear = $request->query('year') ?? $request->query('tahun');

        $periode = $requestedYear
            ? $periods->firstWhere('tahun', (int) $requestedYear)
            : $periods->last();

        if (!$periode) {
            $periode = $periods->last();
        }

        $rows = collect();
        $summary = [
            'jumlah_wilayah' => 0,
            'total_produksi_gkg_ton' => 0,
            'total_produksi_beras_ton' => 0,
            'total_penduduk' => 0,
            'total_kebutuhan_ton' => 0,
            'neraca_provinsi_ton' => 0,
            'rasio_provinsi' => null,
            'jumlah_defisit' => 0,
            'jumlah_non_defisit' => 0,
        ];

        if ($periode) {
            $rows = HasilNeraca::with('wilayah')
                ->where('periode_id', $periode->periode_id)
                ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', config('sipanda.valid_region_codes')))
                ->get()
                ->sortBy(fn ($r) => $r->wilayah->kode_wilayah)
                ->values();

            $summary = $this->calculator->aggregateProvinceFromRows($rows);
        }

        // Provincial trend across published periods
        $trend = [];
        $baseGkg2021 = null;
        foreach ($periods as $p) {
            $pRows = HasilNeraca::where('periode_id', $p->periode_id)->get();
            $pAgg = $this->calculator->aggregateProvinceFromRows($pRows);
            if ($p->tahun === 2021) {
                $baseGkg2021 = $pAgg['total_produksi_gkg_ton'];
            }
            $trend[] = [
                'tahun' => $p->tahun,
                'status_periode' => $p->status_periode,
                'produksi_gkg_ton' => $pAgg['total_produksi_gkg_ton'],
                'produksi_beras_ton' => $pAgg['total_produksi_beras_ton'],
                'kebutuhan_ton' => $pAgg['total_kebutuhan_ton'],
                'neraca_ton' => $pAgg['neraca_provinsi_ton'],
                'rasio_provinsi' => $pAgg['rasio_provinsi'],
            ];
        }
        if ($baseGkg2021 && $baseGkg2021 > 0) {
            foreach ($trend as &$t) {
                $t['indeks_produksi_2021'] = round(($t['produksi_gkg_ton'] / $baseGkg2021) * 100, 2);
            }
            unset($t);
        }

        // Mini P5 GeoJSON for Leaflet preview
        $classes = collect(config('sipanda.p5_classes'))->keyBy('kelas');
        $p5Features = $rows->map(function (HasilNeraca $r) use ($classes, $periode) {
            $cls = $classes->get($r->kelas_p5);
            return [
                'type' => 'Feature',
                'properties' => [
                    'kode_wilayah' => $r->wilayah->kode_wilayah,
                    'nama_wilayah' => $r->wilayah->nama_wilayah,
                    'tahun' => $periode?->tahun,
                    'neraca_ton' => (float) $r->neraca_ton,
                    'rasio' => $r->rasio !== null ? (float) $r->rasio : null,
                    'kelas_p5' => $r->kelas_p5,
                    'label_kelas' => $cls['label'] ?? '-',
                    'color' => $cls['color'] ?? '#E2E8F0',
                    'border_color' => $cls['border_color'] ?? '#64748B',
                    'is_deficit' => $r->rasio !== null ? ((float) $r->rasio < 1.0) : null,
                ],
                'geometry' => $r->wilayah->decodedGeometry(),
            ];
        })->values();

        $facilities = Fasilitas::with('wilayah')
            ->whereNotNull('longitude')
            ->whereNotNull('latitude')
            ->get()
            ->map(fn (Fasilitas $f) => [
                'nama' => $f->nama,
                'jenis' => $f->jenis,
                'wilayah' => $f->wilayah?->nama_wilayah,
                'lat' => (float) $f->latitude,
                'lng' => (float) $f->longitude,
            ])->values();

        $topSurplus = $rows->sortByDesc('neraca_ton')->first();
        $deficitRegions = $rows->filter(fn ($r) => $r->rasio !== null && (float) $r->rasio < 1.0)->values();
        $konsumsi = $periode?->konsumsi;
        $statusKonsumsi = $konsumsi ? ($konsumsi->status_asumsi ? 'ASUMSI' : $konsumsi->status_data) : 'RESMI';

        return view('pages.dashboard', [
            'periods' => $periods,
            'periode' => $periode,
            'summary' => $summary,
            'rows' => $rows,
            'trend' => $trend,
            'topSurplus' => $topSurplus,
            'deficitRegions' => $deficitRegions,
            'statusKonsumsi' => $statusKonsumsi,
            'konsumsiKg' => $konsumsi ? (float) $konsumsi->konsumsi_kg : null,
            'p5GeoJson' => ['type' => 'FeatureCollection', 'features' => $p5Features],
            'p5Classes' => config('sipanda.p5_classes'),
            'facilities' => $facilities,
            'mapConfig' => config('sipanda.map'),
        ]);
    }
}
