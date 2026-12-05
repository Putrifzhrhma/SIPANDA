<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fasilitas;
use App\Models\HasilAksesibilitas;
use App\Models\HasilNeraca;
use App\Models\HasilSkoring;
use App\Models\LuasSawah;
use App\Models\ModelSkoring;
use App\Models\Periode;
use App\Models\Wilayah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AnalysisAndScenarioController extends Controller
{
    public function regionDetail(string $kode, Request $request): JsonResponse
    {
        if ($kode === config('sipanda.excluded_aggregate_code')) {
            return response()->json([
                'message' => 'Kode wilayah 1800 merupakan agregat provinsi dan tidak diperlakukan sebagai unit kabupaten/kota.',
            ], 400);
        }

        $wilayah = Wilayah::where('kode_wilayah', $kode)->first();
        if (! $wilayah) {
            return response()->json(['message' => "Wilayah dengan kode '{$kode}' tidak ditemukan."], 404);
        }

        $year = $request->query('year');
        $periode = $year
            ? Periode::where('tahun', (int) $year)->where('status_publikasi', 'TERBIT')->first()
            : Periode::published()->orderByDesc('tahun')->first();

        if (! $periode) {
            return response()->json(['message' => 'Periode yang diminta tidak tersedia atau belum dipublikasikan.'], 404);
        }

        $neraca = HasilNeraca::where('wilayah_id', $wilayah->wilayah_id)
            ->where('periode_id', $periode->periode_id)
            ->first();

        $trendRows = HasilNeraca::with('periode')
            ->where('wilayah_id', $wilayah->wilayah_id)
            ->whereHas('periode', fn ($q) => $q->where('status_publikasi', 'TERBIT'))
            ->get()
            ->sortBy(fn ($r) => $r->periode->tahun)
            ->values();

        $base2021 = $trendRows->firstWhere('periode.tahun', 2021)?->produksi_gkg_ton;
        $trend = $trendRows->map(fn (HasilNeraca $r) => [
            'tahun' => $r->periode->tahun,
            'status_periode' => $r->periode->status_periode,
            'produksi_gkg_ton' => (float) $r->produksi_gkg_ton,
            'produksi_beras_ton' => (float) $r->produksi_beras_ton,
            'jumlah_penduduk' => (int) $r->jumlah_penduduk,
            'konsumsi_kg' => (float) $r->konsumsi_kg,
            'status_konsumsi' => $r->status_konsumsi,
            'kebutuhan_ton' => (float) $r->kebutuhan_ton,
            'neraca_ton' => (float) $r->neraca_ton,
            'rasio' => $r->rasio !== null ? (float) $r->rasio : null,
            'kelas_p5' => $r->kelas_p5,
            'indeks_2021' => ($base2021 && $base2021 > 0)
                ? round(((float) $r->produksi_gkg_ton / (float) $base2021) * 100, 2)
                : null,
        ]);

        $sawah = LuasSawah::where('wilayah_id', $wilayah->wilayah_id)->first();
        $prod2025 = $trendRows->firstWhere('periode.tahun', 2025)?->produksi_gkg_ton;
        $prodRel2025 = ($sawah && $sawah->luas_baku_ha > 0 && $prod2025 !== null)
            ? round((float) $prod2025 / (float) $sawah->luas_baku_ha, 2)
            : null;

        $akses = HasilAksesibilitas::with('fasilitas')
            ->where('wilayah_id', $wilayah->wilayah_id)
            ->get()
            ->map(fn (HasilAksesibilitas $a) => [
                'jenis_fasilitas' => $a->jenis_fasilitas,
                'fasilitas_nama' => $a->fasilitas?->nama,
                'jarak_km' => $a->jarak_km !== null ? (float) $a->jarak_km : null,
                'status_rute' => $a->status_rute,
                'network_version' => $a->network_version,
                'metode' => $a->metode,
                'tanggal_hitung' => $a->tanggal_hitung?->toIso8601String(),
                'catatan' => $a->catatan,
            ])->values();

        $facilitiesInRegion = Fasilitas::where('wilayah_id', $wilayah->wilayah_id)->get()->map(fn ($f) => [
            'nama' => $f->nama,
            'jenis' => $f->jenis,
            'status_verifikasi' => $f->status_verifikasi,
            'status_aktif' => $f->status_aktif,
            'has_coordinates' => $f->hasCoordinates(),
            'catatan' => $f->catatan,
        ])->values();

        $activeP4 = ModelSkoring::where('status_persetujuan', 'DISETUJUI')->where('is_active', true)->first();
        $skorP4 = $activeP4
            ? HasilSkoring::where('model_id', $activeP4->model_id)
                ->where('wilayah_id', $wilayah->wilayah_id)
                ->first()
            : null;

        return response()->json([
            'wilayah' => [
                'kode_wilayah' => $wilayah->kode_wilayah,
                'nama_wilayah' => $wilayah->nama_wilayah,
                'luas_km2' => $wilayah->luas_km2,
                'point_on_surface' => [$wilayah->point_on_surface_lng, $wilayah->point_on_surface_lat],
            ],
            'tahun' => $periode->tahun,
            'status_periode' => $periode->status_periode,
            'indikator' => $neraca ? [
                'produksi_gkg_ton' => (float) $neraca->produksi_gkg_ton,
                'produksi_beras_ton' => (float) $neraca->produksi_beras_ton,
                'jumlah_penduduk' => (int) $neraca->jumlah_penduduk,
                'konsumsi_kg' => (float) $neraca->konsumsi_kg,
                'status_konsumsi' => $neraca->status_konsumsi,
                'kebutuhan_ton' => (float) $neraca->kebutuhan_ton,
                'neraca_ton' => (float) $neraca->neraca_ton,
                'rasio' => $neraca->rasio !== null ? (float) $neraca->rasio : null,
                'kelas_p5' => $neraca->kelas_p5,
                'status_neraca' => $neraca->status_neraca,
                'is_deficit' => $neraca->rasio !== null ? ((float) $neraca->rasio < 1.0) : null,
                'parameter_version' => $neraca->parameter_version,
                'label_hasil' => 'ESTIMASI',
            ] : null,
            'produktivitas_relatif_2025' => [
                'luas_baku_ha' => $sawah ? (float) $sawah->luas_baku_ha : null,
                'tanggal_snapshot' => $sawah?->tanggal_snapshot?->format('Y-m-d'),
                'nilai_ton_gkg_per_ha' => $prodRel2025,
                'catatan' => 'Produktivitas relatif 2025 memakai luas baku sawah April 2025, bukan luas panen resmi.',
            ],
            'aksesibilitas' => $akses,
            'skoring_p4' => $skorP4 ? [
                'versi_model' => $activeP4->versi,
                'periode_acuan' => $activeP4->periode_acuan,
                'nilai_skor' => (float) $skorP4->nilai_skor,
                'kelas' => $skorP4->kelas,
                'rincian_normalisasi' => json_decode((string) $skorP4->rincian_normalisasi, true),
            ] : null,
            'fasilitas_dalam_wilayah' => $facilitiesInRegion,
            'trend' => $trend,
            'caveats' => config('sipanda.caveats'),
        ]);
    }

    public function regionTrend(string $kode): JsonResponse
    {
        if ($kode === config('sipanda.excluded_aggregate_code')) {
            return response()->json(['message' => 'Kode 1800 bukan unit analisis wilayah.'], 400);
        }

        $wilayah = Wilayah::where('kode_wilayah', $kode)->first();
        if (! $wilayah) {
            return response()->json(['message' => 'Wilayah tidak ditemukan.'], 404);
        }

        $rows = HasilNeraca::with('periode')
            ->where('wilayah_id', $wilayah->wilayah_id)
            ->whereHas('periode', fn ($q) => $q->where('status_publikasi', 'TERBIT'))
            ->get()
            ->sortBy(fn ($r) => $r->periode->tahun)
            ->values();

        $base2021 = $rows->firstWhere('periode.tahun', 2021)?->produksi_gkg_ton;

        return response()->json([
            'kode_wilayah' => $wilayah->kode_wilayah,
            'nama_wilayah' => $wilayah->nama_wilayah,
            'series' => $rows->map(fn (HasilNeraca $r) => [
                'tahun' => $r->periode->tahun,
                'status_periode' => $r->periode->status_periode,
                'produksi_gkg_ton' => (float) $r->produksi_gkg_ton,
                'produksi_beras_ton' => (float) $r->produksi_beras_ton,
                'kebutuhan_ton' => (float) $r->kebutuhan_ton,
                'neraca_ton' => (float) $r->neraca_ton,
                'rasio' => $r->rasio !== null ? (float) $r->rasio : null,
                'indeks_produksi_2021' => ($base2021 && $base2021 > 0)
                    ? round(((float) $r->produksi_gkg_ton / (float) $base2021) * 100, 2)
                    : null,
            ]),
        ]);
    }

    public function compareTrends(Request $request): JsonResponse
    {
        $codesParam = (string) $request->query('codes', '');
        $codes = array_values(array_filter(array_map('trim', explode(',', $codesParam))));
        if (empty($codes)) {
            $codes = ['1805', '1804', '1808', '1811', '1871'];
        }
        $codes = array_values(array_intersect($codes, config('sipanda.valid_region_codes')));

        $periods = Periode::published()->get();
        $regions = Wilayah::whereIn('kode_wilayah', $codes)->orderBy('kode_wilayah')->get();

        $series = [];
        foreach ($regions as $w) {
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
                    'rasio' => $r && $r->rasio !== null ? (float) $r->rasio : null,
                    'neraca_ton' => $r ? (float) $r->neraca_ton : null,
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

        return response()->json([
            'years' => $periods->pluck('tahun'),
            'regions' => $series,
        ]);
    }

    public function accessibility(Request $request): JsonResponse
    {
        $regionCode = $request->query('region');
        $query = HasilAksesibilitas::with(['wilayah', 'fasilitas'])
            ->whereHas('wilayah', fn ($q) => $q->whereIn('kode_wilayah', config('sipanda.valid_region_codes')));

        if ($regionCode) {
            $query->whereHas('wilayah', fn ($q) => $q->where('kode_wilayah', $regionCode));
        }

        $records = $query->get();
        $computedCount = $records->where('status_rute', 'TERHITUNG')->count();

        $byRegion = $records->groupBy(fn ($r) => $r->wilayah->kode_wilayah)->sortKeys()->map(function ($group, $kode) {
            $w = $group->first()->wilayah;
            $bulog = $group->firstWhere('jenis_fasilitas', 'Gudang Bulog');
            $port = $group->firstWhere('jenis_fasilitas', 'Pelabuhan');

            return [
                'kode_wilayah' => $kode,
                'nama_wilayah' => $w->nama_wilayah,
                'point_on_surface' => [$w->point_on_surface_lng, $w->point_on_surface_lat],
                'gudang_bulog' => $bulog ? [
                    'fasilitas' => $bulog->fasilitas?->nama ?? $bulog->catatan,
                    'jarak_km' => $bulog->jarak_km !== null ? (float) $bulog->jarak_km : null,
                    'status_rute' => $bulog->status_rute,
                    'network_version' => $bulog->network_version,
                    'metode' => $bulog->metode,
                    'tanggal_hitung' => $bulog->tanggal_hitung?->toIso8601String(),
                    'has_route_geom' => $bulog->geom_rute_json !== null,
                    'route_geom' => $bulog->geom_rute_json ? json_decode($bulog->geom_rute_json, true) : null,
                    'catatan' => $bulog->catatan,
                ] : null,
                'pelabuhan' => $port ? [
                    'fasilitas' => $port->fasilitas?->nama ?? $port->catatan,
                    'jarak_km' => $port->jarak_km !== null ? (float) $port->jarak_km : null,
                    'status_rute' => $port->status_rute,
                    'network_version' => $port->network_version,
                    'metode' => $port->metode,
                    'tanggal_hitung' => $port->tanggal_hitung?->toIso8601String(),
                    'has_route_geom' => $port->geom_rute_json !== null,
                    'route_geom' => $port->geom_rute_json ? json_decode($port->geom_rute_json, true) : null,
                    'catatan' => $port->catatan,
                ] : null,
            ];
        })->values();

        return response()->json([
            'status' => $computedCount > 0 ? 'TERSEDIA' : 'BELUM_DIHITUNG',
            'computed_records' => $computedCount,
            'total_records' => $records->count(),
            'message' => $computedCount > 0
                ? 'Hasil jarak jaringan jalan (km) tersedia dari analisis QGIS (centroid kabupaten/kota melalui jaringan jalan OSM trunk/primary/secondary + offset lurus menuju 9 fasilitas baseline). Tidak menampilkan waktu tempuh.'
                : 'Belum dihitung / Menunggu konfigurasi jaringan: titik asal wilayah (OD-02), aturan kelas jalan/konektivitas (OD-03), dan kelengkapan koordinat 7 gudang Bulog belum disahkan. Sistem tidak mengganti jarak jaringan dengan jarak garis lurus ataupun menampilkan waktu tempuh tanpa model kecepatan.',
            'open_decisions' => $computedCount > 0 ? [] : [
                'OD-02: Titik asal kabupaten/kota (ibu kota kabupaten, centroid, atau point-on-surface) belum diputuskan final.',
                'OD-03: Kelas jalan OSM (trunk/primary/secondary), konektivitas, snapping, dan profil kendaraan belum disahkan.',
                'OD-05 & OD-11: Koordinat 7 gudang Bulog dari berkas tim (fasilitas_distribusi_beras.geojson) belum tersedia di workspace.',
            ],
            'regions' => $byRegion,
        ]);
    }

    public function exportBalanceCsv(Request $request): Response
    {
        $year = (int) $request->query('year', 2025);
        $periode = Periode::where('tahun', $year)->where('status_publikasi', 'TERBIT')->with('konsumsi')->firstOrFail();
        $rows = HasilNeraca::with('wilayah')
            ->where('periode_id', $periode->periode_id)
            ->get()
            ->sortBy(fn ($r) => $r->wilayah->kode_wilayah);

        $out = fopen('php://temp', 'r+');
        // Metadata lines preserve provenance & SIMULASI / ASUMSI labels (AT-13, NFR-18)
        fputcsv($out, ['# SIPANDA — Sistem Informasi Pangan dan Distribusi Beras Provinsi Lampung']);
        fputcsv($out, ['# Tahun', $periode->tahun, 'Status Periode', $periode->status_periode, 'Label Output', $periode->status_periode === 'SIMULASI' ? 'SIMULASI' : 'ESTIMASI BASELINE']);
        fputcsv($out, ['# Konsumsi (kg/kapita/tahun)', $periode->konsumsi?->konsumsi_kg, 'Status Konsumsi', $periode->konsumsi?->status_asumsi ? 'ASUMSI' : $periode->konsumsi?->status_data]);
        fputcsv($out, ['# Keterbatasan', 'Hasil neraca adalah ESTIMASI (belum menghitung susut, benih, pakan, dan perdagangan antarwilayah).']);
        fputcsv($out, ['kode_wilayah', 'nama_wilayah', 'tahun', 'status_data', 'produksi_gkg_ton', 'produksi_beras_estimasi_ton', 'jumlah_penduduk_jiwa', 'konsumsi_kg_perkapita_tahun', 'kebutuhan_beras_estimasi_ton', 'neraca_estimasi_ton', 'rasio_ketersediaan', 'kelas_p5', 'status_neraca']);

        foreach ($rows as $r) {
            $statusTag = $periode->status_periode === 'SIMULASI'
                ? 'SIMULASI'
                : ($r->status_konsumsi === 'ASUMSI' ? 'ESTIMASI (KONSUMSI ASUMSI)' : 'ESTIMASI');
            fputcsv($out, [
                $r->wilayah->kode_wilayah, $r->wilayah->nama_wilayah, $periode->tahun, $statusTag,
                $r->produksi_gkg_ton, $r->produksi_beras_ton, $r->jumlah_penduduk, $r->konsumsi_kg,
                $r->kebutuhan_ton, $r->neraca_ton, $r->rasio, $r->kelas_p5, $r->status_neraca,
            ]);
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $suffix = strtolower($periode->status_periode);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"sipanda_neraca_{$periode->tahun}_{$suffix}.csv\"",
        ]);
    }
}
