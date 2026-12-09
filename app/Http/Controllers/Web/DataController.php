<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ModelSkoring;
use App\Models\ParameterPerhitungan;
use App\Models\SumberData;
use Illuminate\View\View;

class DataController extends Controller
{
    public function index(): View
    {
        $sources = SumberData::orderByDesc('is_open_required')
            ->orderBy('sumber_id')
            ->get();

        $parameters = ParameterPerhitungan::where('is_active', true)
            ->orderBy('parameter_id')
            ->get();

        $activeP4 = ModelSkoring::with('bobotKriteria')
            ->where('status_persetujuan', 'DISETUJUI')
            ->where('is_active', true)
            ->first();

        return view('pages.data', [
            'sources' => $sources,
            'requiredOpenCount' => $sources->where('is_open_required', true)->count(),
            'parameters' => $parameters,
            'activeP4' => $activeP4,
            'caveats' => config('sipanda.caveats', []),
        ]);
    }
}
