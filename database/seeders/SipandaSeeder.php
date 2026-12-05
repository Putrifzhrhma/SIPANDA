<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\BatchImport;
use App\Models\BobotKriteria;
use App\Models\Fasilitas;
use App\Models\HasilAksesibilitas;
use App\Models\HasilSkoring;
use App\Models\KonsumsiPerkapita;
use App\Models\LuasSawah;
use App\Models\ModelSkoring;
use App\Models\ParameterPerhitungan;
use App\Models\Penduduk;
use App\Models\Pengguna;
use App\Models\Periode;
use App\Models\ProduksiPadi;
use App\Models\RuasJalan;
use App\Models\SumberData;
use App\Models\Wilayah;
use App\Services\RiceBalanceCalculatorService;
use App\Services\ScoringModelService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SipandaSeeder extends Seeder
{
    public function run(RiceBalanceCalculatorService $calculator): void
    {
        DB::transaction(function () use ($calculator) {
            // 1. Default system accounts (bcrypt hashed, never plaintext)
            $adminPass = env('SIPANDA_SEED_ADMIN_PASS', 'SipandaAdmin2026!');
            $admin = Pengguna::updateOrCreate(
                ['username' => 'admin'],
                [
                    'nama_tampilan' => 'Administrator SIPANDA',
                    'password_hash' => Hash::make($adminPass),
                    'role' => 'admin',
                    'izin_data' => true,
                    'izin_metode' => true,
                    'status_aktif' => true,
                ]
            );

            Pengguna::updateOrCreate(
                ['username' => 'admin_data'],
                [
                    'nama_tampilan' => 'Administrator Data SI-04',
                    'password_hash' => Hash::make($adminPass),
                    'role' => 'admin_data',
                    'izin_data' => true,
                    'izin_metode' => false,
                    'status_aktif' => true,
                ]
            );

            // 2. Sumber data terbuka & rujukan
            $sourcesRaw = json_decode(file_get_contents(database_path('seeders/data/sumber_data.json')), true);
            $sourcesByKode = [];
            foreach ($sourcesRaw as $s) {
                $src = SumberData::updateOrCreate(['kode_sumber' => $s['kode_sumber']], $s);
                $sourcesByKode[$s['kode_sumber']] = $src;
            }

            // 3. Master 15 wilayah analisis (EPSG:4326, tanpa 1800 & tanpa poligon Danau)
            $wilayahRaw = json_decode(file_get_contents(database_path('seeders/data/wilayah_master.json')), true);
            $wilayahByKode = [];
            foreach ($wilayahRaw as $w) {
                $kode = $w['kode_wilayah'];
                if (!in_array($kode, config('sipanda.valid_region_codes'), true)) {
                    continue;
                }
                $model = Wilayah::updateOrCreate(
                    ['kode_wilayah' => $kode],
                    [
                        'nama_wilayah' => $w['nama_wilayah'],
                        'geom_json' => json_encode($w['geometry']),
                        'point_on_surface_lng' => $w['point_on_surface'][0],
                        'point_on_surface_lat' => $w['point_on_surface'][1],
                        'luas_km2' => $w['luas_km2'],
                        'status_aktif' => true,
                    ]
                );
                $wilayahByKode[$kode] = $model;
            }

            // 4. Parameter konversi GKG -> beras (0.5748)
            ParameterPerhitungan::updateOrCreate(
                ['kode_parameter' => RiceBalanceCalculatorService::PARAMETER_KODE_KONVERSI, 'versi' => 'v1.0-bps'],
                [
                    'nilai' => 0.5748,
                    'satuan' => 'rasio konversi (ton beras / ton GKG)',
                    'berlaku_mulai' => 2021,
                    'berlaku_sampai' => null,
                    'sumber_id' => $sourcesByKode['SRC-PRODUKSI-LAMPUNG']->sumber_id,
                    'is_active' => true,
                    'catatan' => 'Parameter konversi awal proyek berdasarkan perbandingan data BPS; menunggu Lampiran rujukan primer spesifik BPS (OD-08).',
                ]
            );

            // 5. Master periode 2021-2025
            $periodes = [];
            foreach ([2021, 2022, 2023, 2024, 2025] as $tahun) {
                $periodes[$tahun] = Periode::updateOrCreate(
                    ['tahun' => $tahun],
                    [
                        'status_periode' => 'RESMI',
                        'status_publikasi' => 'TERBIT',
                        'catatan' => $tahun === 2025
                            ? 'Periode resmi dengan catatan: konsumsi per kapita 2025 memakai angka 2024 sebagai ASUMSI dan rincian produksi 2025 per kab/kota dicocokkan pada total provinsi.'
                            : 'Periode resmi baseline 2021–2025.',
                        'published_at' => now(),
                    ]
                );
            }

            // 6. Seed Produksi Padi dari produksi-tanaman-padi-ton (1).csv (abaikan X/Y, tolak 1800)
            $prodCsvPath = database_path('seeders/data/produksi-tanaman-padi-ton (1).csv');
            $prodLines = file($prodCsvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $prodHeaders = str_getcsv(array_shift($prodLines));
            $anomalies1800 = [];
            $prodValidCount = 0;

            $prodBatch = BatchImport::create([
                'pengguna_id' => $admin->pengguna_id,
                'periode_id' => $periodes[2025]->periode_id,
                'jenis_dataset' => 'produksi_padi',
                'nama_file' => 'produksi-tanaman-padi-ton (1).csv',
                'waktu_upload' => now(),
                'status' => 'TERSIMPAN',
                'total_baris' => count($prodLines),
                'baris_valid' => 0,
                'baris_ditolak' => 0,
            ]);

            foreach ($prodLines as $line) {
                $row = array_combine($prodHeaders, str_getcsv($line));
                $kode = trim((string) $row['kode_kabupaten_kota']);
                if ($kode === config('sipanda.excluded_aggregate_code')) {
                    $anomalies1800[] = [
                        'kode_wilayah' => '1800',
                        'nilai_csv_2021' => $row['2021'],
                        'catatan' => 'Baris agregat 1800 dikeluarkan dari unit analisis; tahun 2021 CSV tertulis 285453 (anomali terhadap jumlah 15 wilayah 2.485.452,78 ton). Kolom X/Y diabaikan.',
                    ];
                    continue;
                }
                if (!isset($wilayahByKode[$kode])) {
                    continue;
                }
                $w = $wilayahByKode[$kode];
                foreach ([2021, 2022, 2023, 2024, 2025] as $yr) {
                    ProduksiPadi::updateOrCreate(
                        ['wilayah_id' => $w->wilayah_id, 'periode_id' => $periodes[$yr]->periode_id],
                        [
                            'sumber_id' => $sourcesByKode['SRC-PRODUKSI-LAMPUNG']->sumber_id,
                            'batch_id' => $prodBatch->batch_id,
                            'produksi_gkg_ton' => (float) $row[(string) $yr],
                            'status_data' => 'RESMI',
                            'catatan' => $yr === 2025 ? 'Total provinsi cocok dengan BPS; verifikasi per kab/kota 2025 masih dicatat sebagai catatan kualitas data.' : null,
                        ]
                    );
                }
                $prodValidCount++;
            }

            $prodBatch->update([
                'baris_valid' => $prodValidCount,
                'baris_ditolak' => count($anomalies1800),
                'ringkasan_error' => json_encode($anomalies1800, JSON_UNESCAPED_UNICODE),
            ]);

            // 7. Seed Penduduk (2021-2025)
            $popLines = file(database_path('seeders/data/penduduk_2021_2025.csv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $popHeaders = str_getcsv(array_shift($popLines));
            foreach ($popLines as $line) {
                $r = array_combine($popHeaders, str_getcsv($line));
                $w = $wilayahByKode[$r['kode_wilayah']];
                $yr = (int) $r['tahun'];
                Penduduk::updateOrCreate(
                    ['wilayah_id' => $w->wilayah_id, 'periode_id' => $periodes[$yr]->periode_id],
                    [
                        'sumber_id' => $sourcesByKode['SRC-PENDUDUK-BPS']->sumber_id,
                        'jumlah_jiwa' => (int) $r['jumlah_jiwa'],
                        'status_data' => $r['status_data'],
                    ]
                );
            }

            // 8. Seed Konsumsi Perkapita (2021-2025)
            $konsLines = file(database_path('seeders/data/konsumsi_2021_2025.csv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $konsHeaders = str_getcsv(array_shift($konsLines));
            foreach ($konsLines as $line) {
                $r = array_combine($konsHeaders, str_getcsv($line));
                $yr = (int) $r['tahun'];
                KonsumsiPerkapita::updateOrCreate(
                    ['periode_id' => $periodes[$yr]->periode_id, 'level_data' => $r['level_data']],
                    [
                        'sumber_id' => $sourcesByKode['SRC-KONSUMSI-LAMPUNG']->sumber_id,
                        'konsumsi_kg' => (float) $r['konsumsi_kg_perkapita_tahun'],
                        'status_asumsi' => (bool) ((int) $r['status_asumsi']),
                        'status_data' => $r['status_data'],
                        'keterangan' => $r['keterangan'],
                    ]
                );
            }

            // 9. Seed Luas Sawah April 2025
            $sawahLines = file(database_path('seeders/data/luas_sawah_2025.csv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $sawahHeaders = str_getcsv(array_shift($sawahLines));
            foreach ($sawahLines as $line) {
                $r = array_combine($sawahHeaders, str_getcsv($line));
                $w = $wilayahByKode[$r['kode_wilayah']];
                $yr = (int) $r['tahun'];
                LuasSawah::updateOrCreate(
                    ['wilayah_id' => $w->wilayah_id, 'periode_id' => $periodes[$yr]->periode_id],
                    [
                        'sumber_id' => $sourcesByKode['SRC-SIMOTANDI-SAWAH']->sumber_id,
                        'luas_baku_ha' => (float) $r['luas_baku_ha'],
                        'tanggal_snapshot' => $r['tanggal_snapshot'],
                        'status_data' => $r['status_data'],
                    ]
                );
            }

            // 10. Seed Baseline 9 Fasilitas
            $facRaw = json_decode(file_get_contents(database_path('seeders/data/fasilitas_baseline_9.json')), true);
            $facByKode = [];
            foreach ($facRaw as $f) {
                $w = $wilayahByKode[$f['kode_wilayah']] ?? null;
                $facModel = Fasilitas::updateOrCreate(
                    ['kode_fasilitas' => $f['kode_fasilitas']],
                    [
                        'nama' => $f['nama'],
                        'jenis' => $f['jenis'],
                        'wilayah_id' => $w?->wilayah_id,
                        'sumber_id' => $sourcesByKode['SRC-DIGITASI-FASILITAS']->sumber_id,
                        'longitude' => $f['longitude'],
                        'latitude' => $f['latitude'],
                        'koordinat_status' => $f['koordinat_status'],
                        'status_verifikasi' => $f['status_verifikasi'],
                        'status_aktif' => $f['status_aktif'],
                        'sumber_koordinat' => $f['sumber_koordinat'],
                        'catatan' => $f['catatan'],
                        'url_bukti' => $f['url_bukti'],
                        'tanggal_verifikasi' => $f['tanggal_verifikasi'],
                    ]
                );
                $facByKode[$f['kode_fasilitas']] = $facModel;
            }

            // 10b. Seed Jaringan Jalan OSM (trunk, primary, secondary) jika file jalan.geojson tersedia
            $roadsPath = database_path('seeders/data/jalan.geojson');
            if (file_exists($roadsPath) && RuasJalan::count() === 0) {
                $roadsJson = json_decode(file_get_contents($roadsPath), true);
                $roadSourceId = $sourcesByKode['SRC-OSM-GEOFABRIK']->sumber_id ?? null;
                $roadNow = now();
                $roadBatch = [];
                foreach ($roadsJson['features'] ?? [] as $feat) {
                    $geom = $feat['geometry'] ?? null;
                    if (!is_array($geom) || !in_array($geom['type'] ?? '', ['LineString', 'MultiLineString'], true)) {
                        continue;
                    }
                    $props = $feat['properties'] ?? [];
                    $roadBatch[] = [
                        'osm_id' => isset($props['osm_id']) ? (string) $props['osm_id'] : null,
                        'kelas_jalan' => strtolower((string) ($props['highway'] ?? $props['kelas_jalan'] ?? 'primary')),
                        'nama_jalan' => $props['name'] ?? ($props['nama_jalan'] ?? null),
                        'ref' => $props['ref'] ?? null,
                        'geom_json' => json_encode($geom),
                        'panjang_km' => null,
                        'network_version' => 'OSM-QuickOSM-QGIS-2026',
                        'sumber_id' => $roadSourceId,
                        'created_at' => $roadNow,
                        'updated_at' => $roadNow,
                    ];
                }
                foreach (array_chunk($roadBatch, 250) as $chunk) {
                    RuasJalan::insert($chunk);
                }
            }

            // Map nama fasilitas dari kolom QGIS ke kode_fasilitas kanonis
            $qgisFacilityMap = [
                'Gudang Bulog Campang Raya' => 'BULOG-1871-01',
                'Gudang Campang Raya' => 'BULOG-1871-01',
                'Gudang Bulog GSP Bhakti Rasa' => 'BULOG-1803-01',
                'Gudang GSP Bhakti Rasa' => 'BULOG-1803-01',
                'Gudang Bulog Gedong Dalam' => 'BULOG-1804-01',
                'Gudang Gedong Dalam' => 'BULOG-1804-01',
                'Gudang Bulog Menggala (Pagar Dewa)' => 'BULOG-1808-01',
                'Gudang Menggala/Pagar Dewa' => 'BULOG-1808-01',
                'Gudang Bulog Mulang Maya (Kotabumi)' => 'BULOG-1806-01',
                'Gudang Mulang Maya' => 'BULOG-1806-01',
                'Gudang Bulog Pisang Baru' => 'BULOG-1807-01',
                'Gudang Pisang Baru' => 'BULOG-1807-01',
                'Gudang Bulog Rantau Tijang' => 'BULOG-1802-01',
                'Gudang Rantau Tijang' => 'BULOG-1802-01',
                'Gudang Bulog Ganjar Agung' => 'BULOG-1872-01',
                'Gudang Ganjar Agung' => 'BULOG-1872-01',
                'Pelabuhan Panjang' => 'PORT-1871-01',
            ];

            $qgisGeoJson = json_decode(file_get_contents(database_path('seeders/data/kabkota_neraca_akses.geojson')), true);
            $qgisPropsByKode = [];
            foreach ($qgisGeoJson['features'] ?? [] as $feat) {
                $p = $feat['properties'] ?? [];
                $pcode = (string) ($p['adm2_pcode'] ?? '');
                $kode = str_starts_with($pcode, 'ID') ? substr($pcode, 2) : $pcode;
                if (isset($wilayahByKode[$kode])) {
                    $qgisPropsByKode[$kode] = $p;
                }
            }

            // 11. Seed Hasil Aksesibilitas Jaringan Jalan dari analisis QGIS (15 wilayah)
            $nowTs = now();
            foreach ($wilayahByKode as $kode => $w) {
                $p = $qgisPropsByKode[$kode] ?? null;
                if (!$p) {
                    continue;
                }

                $gudangName = (string) ($p['gudang_terdekat'] ?? '');
                $gudangKode = $qgisFacilityMap[$gudangName] ?? null;
                $gudangFac = $gudangKode ? ($facByKode[$gudangKode] ?? null) : null;

                $portName = (string) ($p['pelabuhan_terdekat'] ?? 'Pelabuhan Panjang');
                $portKode = $qgisFacilityMap[$portName] ?? 'PORT-1871-01';
                $portFac = $facByKode[$portKode] ?? null;

                $metodeJarak = (string) ($p['jarak_metode'] ?? 'jaringan jalan OSM (trunk/primary/secondary) + offset lurus');

                HasilAksesibilitas::updateOrCreate(
                    ['wilayah_id' => $w->wilayah_id, 'jenis_fasilitas' => 'Gudang Bulog'],
                    [
                        'fasilitas_id' => $gudangFac?->fasilitas_id,
                        'jarak_km' => isset($p['jarak_gudang_km']) ? (float) $p['jarak_gudang_km'] : null,
                        'geom_rute_json' => null,
                        'titik_asal_metode' => 'Centroid kabupaten/kota + offset lurus ke jaringan jalan',
                        'titik_asal_lng' => null,
                        'titik_asal_lat' => null,
                        'network_version' => 'OSM-QuickOSM-QGIS-2026',
                        'metode' => $metodeJarak,
                        'tanggal_hitung' => $nowTs,
                        'status_rute' => 'TERHITUNG',
                        'catatan' => "Dihitung di QGIS menuju " . ($gudangFac?->nama ?? $gudangName) . " melalui {$metodeJarak}. Tanpa waktu tempuh.",
                    ]
                );

                HasilAksesibilitas::updateOrCreate(
                    ['wilayah_id' => $w->wilayah_id, 'jenis_fasilitas' => 'Pelabuhan'],
                    [
                        'fasilitas_id' => $portFac?->fasilitas_id,
                        'jarak_km' => isset($p['jarak_pelabuhan_km']) ? (float) $p['jarak_pelabuhan_km'] : null,
                        'geom_rute_json' => null,
                        'titik_asal_metode' => 'Centroid kabupaten/kota + offset lurus ke jaringan jalan',
                        'titik_asal_lng' => null,
                        'titik_asal_lat' => null,
                        'network_version' => 'OSM-QuickOSM-QGIS-2026',
                        'metode' => $metodeJarak,
                        'tanggal_hitung' => $nowTs,
                        'status_rute' => 'TERHITUNG',
                        'catatan' => "Dihitung di QGIS menuju " . ($portFac?->nama ?? $portName) . " melalui {$metodeJarak}. Tanpa waktu tempuh.",
                    ]
                );
            }

            // 12. Initialize P4 Scoring Model final (DISETUJUI) + hasil_skoring statis QGIS (data 2025)
            ModelSkoring::where('is_active', true)->update(['is_active' => false]);

            $p4Model = ModelSkoring::updateOrCreate(
                ['nama_model' => 'Model Ketahanan Beras Lampung (P4)', 'versi' => 'v1.0-final'],
                [
                    'metode' => 'Weighted Linear Combination (QGIS, BOBOT_GUD = 0.5)',
                    'periode_acuan' => '2025',
                    'batas_rendah_maks' => 0.47,
                    'batas_sedang_maks' => 0.66,
                    'status_persetujuan' => 'DISETUJUI',
                    'disetujui_oleh' => 'Kelompok SI-04',
                    'disetujui_pada' => $nowTs,
                    'catatan' => 'Model final P4 berdasarkan data 2025 dan tren 2021–2025 (hasil statis QGIS): rasio 0,40; aksesibilitas 0,30 (mode gudang 0,5 / pelabuhan 0,5); produktivitas 0,15; tren produksi 0,15. Batas kelas: Rendah < 0,47; Sedang 0,47–<0,66; Tinggi >= 0,66.',
                    'is_active' => true,
                ]
            );

            $p4Weights = [
                'rasio_neraca' => [
                    'bobot' => 0.40,
                    'catatan' => 'Komponen rasio neraca beras 2025 (bobot 0,40; n_rasio pada QGIS).',
                ],
                'jarak_fasilitas_km' => [
                    'bobot' => 0.30,
                    'catatan' => 'Komponen aksesibilitas jaringan jalan ke gudang & pelabuhan (bobot 0,30; mode gudang BOBOT_GUD = 0,5; n_akses pada QGIS).',
                ],
                'produktivitas_relatif' => [
                    'bobot' => 0.15,
                    'catatan' => 'Komponen produktivitas relatif lahan sawah 2025 (bobot 0,15; n_prod pada QGIS).',
                ],
                'indeks_tren_produksi' => [
                    'bobot' => 0.15,
                    'catatan' => 'Komponen tren pertumbuhan produksi padi 2021–2025 (bobot 0,15; n_tren pada QGIS).',
                ],
            ];

            foreach (ScoringModelService::REQUIRED_CRITERIA as $kode => $meta) {
                BobotKriteria::updateOrCreate(
                    ['model_id' => $p4Model->model_id, 'kode_kriteria' => $kode],
                    [
                        'nama_kriteria' => $meta['nama'],
                        'bobot' => $p4Weights[$kode]['bobot'],
                        'arah_pengaruh' => $meta['arah'],
                        'metode_normalisasi' => 'MIN_MAX',
                        'satuan' => $meta['satuan'],
                        'catatan' => $p4Weights[$kode]['catatan'],
                    ]
                );
            }

            foreach ($wilayahByKode as $kode => $w) {
                $p = $qgisPropsByKode[$kode] ?? null;
                if (!$p || !isset($p['skor'], $p['kelas'])) {
                    continue;
                }

                HasilSkoring::updateOrCreate(
                    [
                        'wilayah_id' => $w->wilayah_id,
                        'periode_id' => $periodes[2025]->periode_id,
                        'model_id' => $p4Model->model_id,
                    ],
                    [
                        'nilai_skor' => (float) $p['skor'],
                        'kelas' => (string) $p['kelas'],
                        'rincian_normalisasi' => json_encode([
                            'n_rasio' => isset($p['n_rasio']) ? (float) $p['n_rasio'] : null,
                            'n_akses' => isset($p['n_akses']) ? (float) $p['n_akses'] : null,
                            'n_gud' => isset($p['n_gud']) ? (float) $p['n_gud'] : null,
                            'n_pel' => isset($p['n_pel']) ? (float) $p['n_pel'] : null,
                            'n_prod' => isset($p['n_prod']) ? (float) $p['n_prod'] : null,
                            'n_tren' => isset($p['n_tren']) ? (float) $p['n_tren'] : null,
                            'tren_prod_persen' => isset($p['tren_prod']) ? round((float) $p['tren_prod'], 2) : null,
                            'bobot_gudang' => 0.5,
                            'sensitivitas' => [
                                'skor_A' => $p['skor_A'] ?? null,
                                'kelas_A' => $p['kelas_A'] ?? null,
                                'skor_B' => $p['skor_B'] ?? null,
                                'kelas_B' => $p['kelas_B'] ?? null,
                                'skor_C' => $p['skor_C'] ?? null,
                                'kelas_C' => $p['kelas_C'] ?? null,
                            ],
                        ], JSON_UNESCAPED_UNICODE),
                        'calculated_at' => $nowTs,
                    ]
                );
            }

            // 13. Audit log baseline seed
            AuditLog::create([
                'pengguna_id' => $admin->pengguna_id,
                'aksi' => 'SEED_BASELINE',
                'entitas' => 'sistem',
                'entitas_id' => '2021-2025',
                'waktu' => now(),
                'ringkasan_perubahan' => 'Inisialisasi baseline SIPANDA 15 wilayah (2021–2025), 9 fasilitas, dan pencatatan anomali baris 1800 CSV produksi.',
                'detail_json' => json_encode(['anomali_1800' => $anomalies1800], JSON_UNESCAPED_UNICODE),
            ]);
        });

        // 14. Calculate hasil_neraca for 2021..2025 outside inner transaction or sequentially
        foreach ([2021, 2022, 2023, 2024, 2025] as $tahun) {
            $periode = Periode::where('tahun', $tahun)->firstOrFail();
            $calculator->recalculatePeriod($periode);
        }
    }
}
