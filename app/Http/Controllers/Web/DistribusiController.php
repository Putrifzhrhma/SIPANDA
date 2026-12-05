<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\HasilAksesibilitas;
use App\Models\Wilayah;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DistribusiController extends Controller
{
    public function index(Request $request): View
    {
        $selectedWilayah = (string) $request->query('wilayah', '');

        $wilayahList = Wilayah::whereIn('kode_wilayah', config('sipanda.valid_region_codes'))
            ->where('status_aktif', true)
            ->orderBy('kode_wilayah')
            ->get();

        $facilities = Fasilitas::with('wilayah')
            ->orderBy('jenis')
            ->orderBy('nama')
            ->get();

        $records = HasilAksesibilitas::with(['wilayah', 'fasilitas'])
            ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', config('sipanda.valid_region_codes')))
            ->get();

        $computedCount = $records->where('status_rute', 'TERHITUNG')->count();

        $accessibilityRows = $records->groupBy(fn ($r) => $r->wilayah->kode_wilayah)
            ->sortKeys()
            ->map(function ($group, $kode) {
                $w = $group->first()->wilayah;
                $bulog = $group->firstWhere('jenis_fasilitas', 'Gudang Bulog');
                $port = $group->firstWhere('jenis_fasilitas', 'Pelabuhan');

                return [
                    'kode_wilayah' => $kode,
                    'nama_wilayah' => $w->nama_wilayah,
                    'center' => [$w->point_on_surface_lat, $w->point_on_surface_lng],
                    'bulog_nama' => $bulog?->fasilitas?->nama ?? '-',
                    'bulog_km' => $bulog?->jarak_km !== null ? (float) $bulog->jarak_km : null,
                    'bulog_status' => $bulog?->status_rute ?? 'BELUM_DIHITUNG',
                    'bulog_route' => $bulog?->geom_rute_json ? json_decode($bulog->geom_rute_json, true) : null,
                    'port_nama' => $port?->fasilitas?->nama ?? '-',
                    'port_km' => $port?->jarak_km !== null ? (float) $port->jarak_km : null,
                    'port_status' => $port?->status_rute ?? 'BELUM_DIHITUNG',
                    'port_route' => $port?->geom_rute_json ? json_decode($port->geom_rute_json, true) : null,
                ];
            })
            ->values();

        if ($selectedWilayah !== '') {
            $filteredRoutes = $accessibilityRows->where('kode_wilayah', $selectedWilayah)->values();
        } else {
            $filteredRoutes = $accessibilityRows;
        }

        $boundariesGeoJson = [
            'type' => 'FeatureCollection',
            'features' => $wilayahList->map(fn (Wilayah $w) => [
                'type' => 'Feature',
                'properties' => [
                    'kode_wilayah' => $w->kode_wilayah,
                    'nama_wilayah' => $w->nama_wilayah,
                ],
                'geometry' => $w->decodedGeometry(),
            ])->values(),
        ];

        $facilitiesMap = $facilities->filter(fn (Fasilitas $f) => $f->hasCoordinates())->map(fn (Fasilitas $f) => [
            'nama' => $f->nama,
            'jenis' => $f->jenis,
            'wilayah' => $f->wilayah?->nama_wilayah ?? 'Lampung',
            'status_verifikasi' => $f->status_verifikasi,
            'lat' => (float) $f->latitude,
            'lng' => (float) $f->longitude,
        ])->values();

        return view('pages.distribusi', [
            'wilayahList' => $wilayahList,
            'selectedWilayah' => $selectedWilayah,
            'facilities' => $facilities,
            'facilitiesMap' => $facilitiesMap,
            'accessibilityRows' => $accessibilityRows,
            'routesData' => $filteredRoutes,
            'computedCount' => $computedCount,
            'boundariesGeoJson' => $boundariesGeoJson,
            'mapConfig' => config('sipanda.map'),
        ]);
    }
}
