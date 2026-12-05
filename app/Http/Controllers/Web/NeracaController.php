<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\HasilAksesibilitas;
use App\Models\HasilNeraca;
use App\Models\HasilSkoring;
use App\Models\LuasSawah;
use App\Models\ModelSkoring;
use App\Models\Periode;
use App\Models\Wilayah;
use App\Services\RiceBalanceCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NeracaController extends Controller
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

        $statusFilter = $request->query('status', 'all');
        $sortBy = $request->query('sort', 'kode');

        $allRows = $periode
            ? HasilNeraca::with('wilayah')
                ->where('periode_id', $periode->periode_id)
                ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', config('sipanda.valid_region_codes')))
                ->get()
            : collect();

        $summary = $this->calculator->aggregateProvinceFromRows($allRows);

        $filtered = $allRows->filter(function (HasilNeraca $r) use ($statusFilter) {
            if ($statusFilter === 'defisit') {
                return $r->rasio !== null && (float) $r->rasio < 1.0;
            }
            if ($statusFilter === 'surplus') {
                return $r->rasio !== null && (float) $r->rasio >= 1.0;
            }
            return true;
        });

        $rows = match ($sortBy) {
            'neraca_desc' => $filtered->sortByDesc('neraca_ton'),
            'neraca_asc' => $filtered->sortBy('neraca_ton'),
            'rasio_desc' => $filtered->sortByDesc('rasio'),
            'rasio_asc' => $filtered->sortBy('rasio'),
            'produksi_desc' => $filtered->sortByDesc('produksi_beras_ton'),
            default => $filtered->sortBy(fn ($r) => $r->wilayah->kode_wilayah),
        };

        $konsumsi = $periode?->konsumsi;
        $statusKonsumsi = $konsumsi ? ($konsumsi->status_asumsi ? 'ASUMSI' : $konsumsi->status_data) : 'RESMI';

        return view('pages.neraca', [
            'periods' => $periods,
            'periode' => $periode,
            'rows' => $rows->values(),
            'summary' => $summary,
            'statusFilter' => $statusFilter,
            'sortBy' => $sortBy,
            'statusKonsumsi' => $statusKonsumsi,
            'konsumsiKg' => $konsumsi ? (float) $konsumsi->konsumsi_kg : null,
            'p5Classes' => collect(config('sipanda.p5_classes'))->keyBy('kelas'),
        ]);
    }

    public function detail(string $kode, Request $request): View
    {
        if ($kode === config('sipanda.excluded_aggregate_code')) {
            abort(404, 'Kode wilayah 1800 adalah agregat provinsi dan tidak diperlakukan sebagai unit kabupaten/kota.');
        }

        $wilayah = Wilayah::where('kode_wilayah', $kode)->firstOrFail();

        $periods = Periode::published()->orderBy('tahun')->get();
        $requestedYear = $request->query('tahun') ?? $request->query('year');
        $periode = $requestedYear
            ? $periods->firstWhere('tahun', (int) $requestedYear)
            : $periods->last();

        if (!$periode) {
            $periode = $periods->last();
        }

        $neraca = $periode
            ? HasilNeraca::where('wilayah_id', $wilayah->wilayah_id)
                ->where('periode_id', $periode->periode_id)
                ->first()
            : null;

        $trendRows = HasilNeraca::with('periode')
            ->where('wilayah_id', $wilayah->wilayah_id)
            ->whereHas('periode', fn ($q) => $q->where('status_publikasi', 'TERBIT'))
            ->get()
            ->sortBy(fn ($r) => $r->periode->tahun)
            ->values();

        $base2021 = $trendRows->firstWhere('periode.tahun', 2021)?->produksi_gkg_ton;
        $trend = $trendRows->map(fn (HasilNeraca $r) => [
            'tahun' => $r->periode->tahun,
            'produksi_gkg_ton' => (float) $r->produksi_gkg_ton,
            'produksi_beras_ton' => (float) $r->produksi_beras_ton,
            'kebutuhan_ton' => (float) $r->kebutuhan_ton,
            'neraca_ton' => (float) $r->neraca_ton,
            'rasio' => $r->rasio !== null ? (float) $r->rasio : null,
            'indeks_2021' => ($base2021 && $base2021 > 0)
                ? round(((float) $r->produksi_gkg_ton / (float) $base2021) * 100, 2)
                : null,
        ])->values();

        $sawah = LuasSawah::where('wilayah_id', $wilayah->wilayah_id)->first();
        $prod2025 = $trendRows->firstWhere('periode.tahun', 2025)?->produksi_gkg_ton;
        $prodRel2025 = ($sawah && $sawah->luas_baku_ha > 0 && $prod2025 !== null)
            ? round((float) $prod2025 / (float) $sawah->luas_baku_ha, 2)
            : null;

        $akses = HasilAksesibilitas::with('fasilitas')
            ->where('wilayah_id', $wilayah->wilayah_id)
            ->get();

        $activeP4 = ModelSkoring::where('status_persetujuan', 'DISETUJUI')->where('is_active', true)->first();
        $skorP4 = $activeP4
            ? HasilSkoring::where('model_id', $activeP4->model_id)
                ->where('wilayah_id', $wilayah->wilayah_id)
                ->first()
            : null;

        $facilitiesInRegion = Fasilitas::where('wilayah_id', $wilayah->wilayah_id)->get();

        return view('pages.region-detail', [
            'wilayah' => $wilayah,
            'periods' => $periods,
            'periode' => $periode,
            'neraca' => $neraca,
            'trend' => $trend,
            'sawah' => $sawah,
            'prodRel2025' => $prodRel2025,
            'akses' => $akses,
            'activeP4' => $activeP4,
            'skorP4' => $skorP4,
            'facilitiesInRegion' => $facilitiesInRegion,
        ]);
    }
}
