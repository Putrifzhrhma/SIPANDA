<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\Periode;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchWebController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $regions = collect();
        $facilities = collect();

        if ($q !== '') {
            $lower = mb_strtolower($q);

            $regions = Wilayah::whereIn('kode_wilayah', config('sipanda.valid_region_codes'))
                ->orderBy('nama_wilayah')
                ->get()
                ->filter(fn (Wilayah $w) => str_contains(mb_strtolower($w->nama_wilayah), $lower)
                    || str_contains($w->kode_wilayah, $lower))
                ->values();

            $facilities = Fasilitas::with('wilayah')
                ->orderBy('nama')
                ->get()
                ->filter(fn (Fasilitas $f) => str_contains(mb_strtolower($f->nama), $lower)
                    || str_contains(mb_strtolower($f->jenis), $lower)
                    || str_contains(mb_strtolower($f->wilayah?->nama_wilayah ?? ''), $lower))
                ->values();
        }

        $latestPeriod = Periode::published()->orderByDesc('tahun')->first();

        return view('pages.search', [
            'query' => $q,
            'regions' => $regions,
            'facilities' => $facilities,
            'latestPeriod' => $latestPeriod,
        ]);
    }
}
