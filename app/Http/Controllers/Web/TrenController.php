<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\HasilNeraca;
use App\Models\Periode;
use App\Models\Wilayah;
use App\Services\RiceBalanceCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrenController extends Controller
{
    public function __construct(private readonly RiceBalanceCalculatorService $calculator) {}

    public function index(Request $request): View
    {
        $periods = Periode::published()->orderBy('tahun')->get();
        $allRegions = Wilayah::whereIn('kode_wilayah', config('sipanda.valid_region_codes'))
            ->where('status_aktif', true)
            ->orderBy('kode_wilayah')
            ->get();

        $selectedCodes = $request->query('codes', ['1805', '1804', '1808', '1811', '1871']);
        if (!is_array($selectedCodes)) {
            $selectedCodes = array_filter(array_map('trim', explode(',', (string) $selectedCodes)));
        }
        $selectedCodes = array_values(array_intersect($selectedCodes, config('sipanda.valid_region_codes')));
        if (empty($selectedCodes)) {
            $selectedCodes = ['1805', '1804', '1808', '1811', '1871'];
        }

        $metric = (string) $request->query('metric', 'produksi_gkg_ton');
        if (!in_array($metric, ['produksi_gkg_ton', 'neraca_ton', 'rasio', 'indeks_2021'], true)) {
            $metric = 'produksi_gkg_ton';
        }

        $selectedRegions = $allRegions->whereIn('kode_wilayah', $selectedCodes)->values();
        $series = [];

        foreach ($selectedRegions as $w) {
            $rows = HasilNeraca::where('wilayah_id', $w->wilayah_id)
                ->whereIn('periode_id', $periods->pluck('periode_id'))
                ->get()
                ->keyBy('periode_id');

            $base2021 = null;
            foreach ($periods as $p) {
                if ($p->tahun === 2021 && $rows->has($p->periode_id)) {
                    $base2021 = (float) $rows->get($p->periode_id)->produksi_gkg_ton;
                }
            }

            $points = [];
            foreach ($periods as $p) {
                $r = $rows->get($p->periode_id);
                $points[] = [
                    'tahun' => $p->tahun,
                    'status_periode' => $p->status_periode,
                    'produksi_gkg_ton' => $r ? (float) $r->produksi_gkg_ton : null,
                    'neraca_ton' => $r ? (float) $r->neraca_ton : null,
                    'rasio' => $r && $r->rasio !== null ? (float) $r->rasio : null,
                    'indeks_2021' => ($r && $base2021 && $base2021 > 0)
                        ? round(((float) $r->produksi_gkg_ton / $base2021) * 100, 2)
                        : null,
                ];
            }

            $series[] = [
                'kode_wilayah' => $w->kode_wilayah,
                'nama_wilayah' => $w->nama_wilayah,
                'points' => $points,
            ];
        }

        // Provincial summary trend
        $provincialTrend = [];
        foreach ($periods as $p) {
            $pRows = HasilNeraca::where('periode_id', $p->periode_id)->get();
            $agg = $this->calculator->aggregateProvinceFromRows($pRows);
            $provincialTrend[] = [
                'tahun' => $p->tahun,
                'status_periode' => $p->status_periode,
                'total_produksi_gkg_ton' => $agg['total_produksi_gkg_ton'],
                'total_produksi_beras_ton' => $agg['total_produksi_beras_ton'],
                'total_kebutuhan_ton' => $agg['total_kebutuhan_ton'],
                'neraca_provinsi_ton' => $agg['neraca_provinsi_ton'],
                'rasio_provinsi' => $agg['rasio_provinsi'],
            ];
        }

        return view('pages.tren', [
            'periods' => $periods,
            'years' => $periods->pluck('tahun')->values(),
            'allRegions' => $allRegions,
            'selectedCodes' => $selectedCodes,
            'metric' => $metric,
            'series' => $series,
            'provincialTrend' => $provincialTrend,
        ]);
    }
}
