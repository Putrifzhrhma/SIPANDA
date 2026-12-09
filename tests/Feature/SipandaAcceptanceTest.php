<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Fasilitas;
use App\Models\HasilNeraca;
use App\Models\ParameterPerhitungan;
use App\Models\Pengguna;
use App\Models\Periode;
use App\Models\Wilayah;
use Database\Seeders\SipandaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SipandaAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SipandaSeeder::class);
    }

    public function test_at01_exactly_15_regions_exist_without_danau_or_1800(): void
    {
        $this->assertSame(15, Wilayah::count());
        $this->assertNull(Wilayah::where('kode_wilayah', '1800')->first());
        $this->assertNull(Wilayah::where('nama_wilayah', 'Danau')->first());

        $res = $this->getJson('/api/maps/boundaries');
        $res->assertOk();
        $this->assertCount(15, $res->json('features'));

        $codes = collect($res->json('features'))->pluck('properties.kode_wilayah')->all();
        $this->assertNotContains('1800', $codes);
        $this->assertContains('1801', $codes);
        $this->assertContains('1871', $codes);
        $this->assertContains('1872', $codes);
    }

    public function test_at02_to_at08_baseline_2021_to_2025_calculations_match_srs_and_point_laporan(): void
    {
        // AT-03: 2021 GKG = 2,485,452.78 (rejecting CSV 1800 anomaly 285,453)
        $d2021 = $this->getJson('/api/dashboard?year=2021')->assertOk()->json();
        $this->assertEqualsWithDelta(2485452.78, $d2021['summary']['total_produksi_gkg_ton'], 0.02);
        $this->assertEqualsWithDelta(1428638.26, $d2021['summary']['total_produksi_beras_ton'], 0.05);
        $this->assertSame(9096500, $d2021['summary']['total_penduduk']);
        $this->assertEqualsWithDelta(735906.85, $d2021['summary']['total_kebutuhan_ton'], 0.05);
        $this->assertEqualsWithDelta(1.94, $d2021['summary']['rasio_provinsi'], 0.01);

        // AT-04, AT-05, AT-06, AT-07, AT-08: 2025 aggregate & all non-deficit except Bandar Lampung
        $d2025 = $this->getJson('/api/dashboard?year=2025')->assertOk()->json();
        $this->assertEqualsWithDelta(3252627.27, $d2025['summary']['total_produksi_gkg_ton'], 0.02);
        $this->assertEqualsWithDelta(1869610.15, $d2025['summary']['total_produksi_beras_ton'], 0.05);
        $this->assertSame(9522900, $d2025['summary']['total_penduduk']);
        $this->assertEqualsWithDelta(754213.68, $d2025['summary']['total_kebutuhan_ton'], 0.05);
        $this->assertEqualsWithDelta(2.48, $d2025['summary']['rasio_provinsi'], 0.01);
        $this->assertSame('ASUMSI', $d2025['metadata']['status_konsumsi']);
        $this->assertSame(1, $d2025['summary']['jumlah_defisit']);
        $this->assertSame(14, $d2025['summary']['jumlah_non_defisit']);

        $deficitRegions = collect($d2025['regions'])->where('is_deficit', true)->pluck('kode_wilayah')->all();
        $this->assertSame(['1871'], $deficitRegions);
    }

    public function test_at09_and_at10_time_slider_and_bandar_lampung_detail(): void
    {
        $periods = $this->getJson('/api/periods')->assertOk()->json('periods');
        $this->assertSame([2021, 2022, 2023, 2024, 2025], collect($periods)->pluck('tahun')->all());

        $bl21 = $this->getJson('/api/regions/1871/detail?year=2021')->assertOk()->json();
        $this->assertSame('Bandar Lampung', $bl21['wilayah']['nama_wilayah']);
        $this->assertTrue($bl21['indikator']['is_deficit']);
        $this->assertGreaterThanOrEqual(0.01, $bl21['indikator']['rasio']);
        $this->assertLessThanOrEqual(0.03, $bl21['indikator']['rasio']);

        foreach ($bl21['trend'] as $pt) {
            $this->assertLessThan(1.0, $pt['rasio']);
        }

        // Code 1800 must be rejected as region detail
        $this->getJson('/api/regions/1800/detail?year=2025')->assertStatus(400);
    }

    public function test_at11_baseline_facilities_count_is_9_with_accurate_verification_metadata(): void
    {
        $res = $this->getJson('/api/maps/facilities')->assertOk()->json();
        $this->assertSame(9, $res['metadata']['total_baseline']);
        $this->assertSame(9, $res['metadata']['mapped_count']);
        $this->assertSame(0, $res['metadata']['unmapped_count']);
        $this->assertCount(9, $res['features']);
        $this->assertCount(9, $res['facilities']);

        $bulog = collect($res['facilities'])->where('jenis', 'Gudang Bulog');
        $port = collect($res['facilities'])->where('jenis', 'Pelabuhan');
        $this->assertCount(8, $bulog);
        $this->assertCount(1, $port);
        $this->assertSame('Pelabuhan Panjang', $port->first()['nama']);

        $campang = $bulog->firstWhere('nama', 'Gudang Campang Raya');
        $this->assertEqualsWithDelta(105.2942758, $campang['longitude'], 0.00001);
        $this->assertEqualsWithDelta(-5.4092632, $campang['latitude'], 0.00001);

        $ganjar = $bulog->firstWhere('nama', 'Gudang Ganjar Agung');
        $this->assertStringContainsString('bukan terverifikasi', $ganjar['status_verifikasi']);
        $this->assertSame('Perkiraan', $ganjar['status_aktif']);
    }

    public function test_simulasi_dss_feature_is_removed_while_baseline_remains_intact(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('Simulasi DSS', $html);
        $this->assertStringNotContainsString('view-simulasi', $html);
        $this->assertStringNotContainsString('Simulasi Skenario Konsumsi Beras per Kapita (DSS)', $html);

        $this->get('/simulasi')->assertStatus(404);
        $this->getJson('/api/scenarios')->assertStatus(404);
        $this->postJson('/api/scenarios', [
            'year' => 2025,
            'konsumsi_kg' => 92.4,
        ])->assertStatus(404);

        $row = HasilNeraca::whereHas('wilayah', fn ($q) => $q->where('kode_wilayah', '1805'))
            ->whereHas('periode', fn ($q) => $q->where('tahun', 2025))
            ->firstOrFail();
        $this->assertEqualsWithDelta(3.27, (float) $row->rasio, 0.01);
    }

    public function test_at13_at18_at19_csv_import_validation_duplicate_incomplete_and_2026_simulation(): void
    {
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // AT-18: Duplicate region-year rejected
        $dupCsv = "kode_wilayah,tahun,produksi_gkg_ton,status_data,sumber_id\n1801,2026,60000.00,SIMULASI,1\n1801,2026,61000.00,SIMULASI,1\n";
        $dupRes = $this->postJson('/api/admin/imports/preview', [
            'dataset_type' => 'produksi_padi',
            'tahun' => 2026,
            'csv_text' => $dupCsv,
        ])->assertOk()->json();
        $this->assertFalse($dupRes['can_save']);
        $this->assertSame(1, $dupRes['invalid_count']);

        // Reject 1800 as analysis unit
        $csv1800 = "kode_wilayah,tahun,produksi_gkg_ton,status_data,sumber_id\n1800,2026,3000000,SIMULASI,1\n1801,2026,60000,SIMULASI,1\n";
        $res1800 = $this->postJson('/api/admin/imports/preview', [
            'dataset_type' => 'produksi_padi',
            'tahun' => 2026,
            'csv_text' => $csv1800,
        ])->assertOk()->json();
        $this->assertCount(1, $res1800['excluded_1800']);
        $this->assertFalse($res1800['is_complete_15']);

        // Normalize ID-prefixed adm2_pcode & kode_kab header alias
        $csvIdPrefix = "kode_kab,tahun,produksi_gkg_ton,status_data,sumber_id\nID1801,2026,60000,SIMULASI,1\n";
        $resIdPrefix = $this->postJson('/api/admin/imports/preview', [
            'dataset_type' => 'produksi_padi',
            'tahun' => 2026,
            'csv_text' => $csvIdPrefix,
        ])->assertOk()->json();
        $this->assertTrue($resIdPrefix['can_save']);
        $this->assertSame('1801', $resIdPrefix['valid_rows'][0]['kode_wilayah']);

        // AT-19: 14 regions cannot be published to public slider
        $codes = config('sipanda.valid_region_codes');
        $prod14 = "kode_wilayah,tahun,produksi_gkg_ton,status_data,sumber_id\n";
        foreach (array_slice($codes, 0, 14) as $c) {
            $prod14 .= "{$c},2026,60000,SIMULASI,1\n";
        }
        $this->postJson('/api/admin/imports', [
            'dataset_type' => 'produksi_padi',
            'tahun' => 2026,
            'csv_text' => $prod14,
        ])->assertCreated();

        $this->postJson('/api/admin/periods/2026/publish')->assertStatus(422);
        $publicYears = collect($this->getJson('/api/periods')->json('periods'))->pluck('tahun')->all();
        $this->assertNotContains(2026, $publicYears);

        // AT-13: Complete 15 regions for produksi, penduduk, konsumsi 2026 -> publish with SIMULASI label
        $prod15 = "kode_wilayah,tahun,produksi_gkg_ton,status_data,sumber_id\n";
        $pop15 = "kode_wilayah,tahun,jumlah_jiwa,status_data,sumber_id\n";
        foreach ($codes as $c) {
            $prod15 .= "{$c},2026,65000.50,SIMULASI,1\n";
            $pop15 .= "{$c},2026,400000,SIMULASI,2\n";
        }
        $kons26 = "tahun,konsumsi_kg_perkapita_tahun,status_data,sumber_id,keterangan\n2026,79.20,SIMULASI,3,Simulasi 2026\n";

        $this->postJson('/api/admin/imports', ['dataset_type' => 'produksi_padi', 'tahun' => 2026, 'csv_text' => $prod15])->assertCreated();
        $this->postJson('/api/admin/imports', ['dataset_type' => 'penduduk', 'tahun' => 2026, 'csv_text' => $pop15])->assertCreated();
        $this->postJson('/api/admin/imports', ['dataset_type' => 'konsumsi_perkapita', 'tahun' => 2026, 'csv_text' => $kons26])->assertCreated();

        $this->postJson('/api/admin/periods/2026/publish')->assertOk();

        $periodsAfter = $this->getJson('/api/periods')->assertOk()->json('periods');
        $p2026 = collect($periodsAfter)->firstWhere('tahun', 2026);
        $this->assertNotNull($p2026);
        $this->assertSame('SIMULASI', $p2026['status_periode']);
        $this->assertTrue($p2026['is_simulasi']);
    }

    public function test_at14_p4_scoring_serves_approved_qgis_model_and_enforces_role_and_weight_rules(): void
    {
        $p4 = $this->getJson('/api/maps/scoring')->assertOk()->json();
        $this->assertTrue($p4['approved']);
        $this->assertSame('DISETUJUI', $p4['status']);
        $this->assertCount(15, $p4['features']);

        $byClass = collect($p4['features'])->groupBy(fn ($f) => $f['properties']['kelas'])->map->count();
        $this->assertSame(2, $byClass->get('Rendah'));
        $this->assertSame(7, $byClass->get('Sedang'));
        $this->assertSame(6, $byClass->get('Tinggi'));

        $lamsel = collect($p4['features'])->firstWhere('properties.kode_wilayah', '1803');
        $this->assertEqualsWithDelta(0.8992, $lamsel['properties']['nilai_skor'], 0.0005);
        $this->assertSame('Tinggi', $lamsel['properties']['kelas']);
        $this->assertSame('#7F2704', $lamsel['properties']['color']);

        $lambar = collect($p4['features'])->firstWhere('properties.kode_wilayah', '1801');
        $this->assertEqualsWithDelta(0.2574, $lambar['properties']['nilai_skor'], 0.0005);
        $this->assertSame('Rendah', $lambar['properties']['kelas']);
        $this->assertSame('#FFF5EB', $lambar['properties']['color']);

        // admin_data without izin_metode cannot modify scoring model (NFR-08)
        $adminData = Pengguna::where('username', 'admin_data')->firstOrFail();
        $this->actingAs($adminData);
        $this->postJson('/api/admin/scoring-models', ['versi' => 'v1.0'])->assertStatus(403);

        // admin with izin_metode gets validation error if weight sum != 1
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);
        $this->postJson('/api/admin/scoring-models', [
            'versi' => 'v0.2-invalid',
            'status_persetujuan' => 'DISETUJUI',
            'periode_acuan' => '2025',
            'batas_rendah_maks' => 0.33,
            'batas_sedang_maks' => 0.66,
            'kriteria' => [
                ['kode_kriteria' => 'rasio_neraca', 'bobot' => 0.40],
                ['kode_kriteria' => 'indeks_tren_produksi', 'bobot' => 0.20],
                ['kode_kriteria' => 'produktivitas_relatif', 'bobot' => 0.20],
                ['kode_kriteria' => 'jarak_fasilitas_km', 'bobot' => 0.10],
            ],
        ])->assertStatus(422);
    }

    public function test_at15_at17_at20_datasets_privacy_accessibility_and_audit_log(): void
    {
        // AT-15: Daftar Data has >= 3 open datasets with links
        $ds = $this->getJson('/api/datasets')->assertOk()->json();
        $this->assertGreaterThanOrEqual(3, $ds['required_open_count']);

        // Accessibility is populated from QGIS road-network routing results (15 regions x 2 facility types)
        $acc = $this->getJson('/api/accessibility')->assertOk()->json();
        $this->assertSame('TERSEDIA', $acc['status']);
        $this->assertSame(30, $acc['computed_records']);
        $this->assertCount(15, $acc['regions']);

        $blAcc = collect($acc['regions'])->firstWhere('kode_wilayah', '1871');
        $this->assertEqualsWithDelta(4.49, $blAcc['gudang_bulog']['jarak_km'], 0.02);
        $this->assertEqualsWithDelta(9.52, $blAcc['pelabuhan']['jarak_km'], 0.02);
        $this->assertSame('TERHITUNG', $blAcc['gudang_bulog']['status_rute']);

        // AT-17: No PII columns on wilayah/penduduk
        $this->assertFalse(Schema::hasColumn('penduduk', 'nik'));
        $this->assertFalse(Schema::hasColumn('wilayah', 'nik'));

        // AT-20: Facility & parameter updates write audit_log
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $fac = Fasilitas::firstOrFail();
        $this->putJson("/api/admin/facilities/{$fac->fasilitas_id}", [
            'longitude' => $fac->longitude,
            'latitude' => $fac->latitude,
            'status_verifikasi' => $fac->status_verifikasi,
            'status_aktif' => $fac->status_aktif,
            'catatan' => 'Audit uji catatan fasilitas',
        ])->assertOk();

        $param = ParameterPerhitungan::where('is_active', true)->firstOrFail();
        $this->putJson("/api/admin/parameters/{$param->parameter_id}", [
            'nilai' => 0.5748,
            'versi' => 'v1.1-test-audit',
            'catatan' => 'Pengujian audit log perubahan parameter',
            'recalculate' => false,
        ])->assertOk();

        $this->assertTrue(AuditLog::where('aksi', 'UPDATE_FASILITAS')->exists());
        $this->assertTrue(AuditLog::where('aksi', 'UPDATE_PARAMETER')->exists());
    }

    public function test_web_routes_p3_p6_exports_and_auth_protection(): void
    {
        foreach (['/', '/dashboard', '/peta', '/neraca', '/distribusi', '/tren', '/data'] as $uri) {
            $this->get($uri)->assertOk()->assertSee('SIPANDA');
        }

        // Unauthenticated admin overview blocked (NFR-08)
        $this->getJson('/api/admin/overview')->assertStatus(401);

        // P3 proportional production 2025 (15 points, reference 100k/300k/600k)
        $p3 = $this->getJson('/api/maps/production?year=2025')->assertOk()->json();
        $this->assertCount(15, $p3['features']);
        $this->assertSame('Point', $p3['features'][0]['geometry']['type']);
        $this->assertSame([100000, 300000, 600000], $p3['metadata']['reference_values']);

        // P6 relative productivity 2025 (Jenks 5 classes, corrected Tanggamus 9.09 -> class 3 #8C96C6)
        $p6 = $this->getJson('/api/maps/productivity')->assertOk()->json();
        $this->assertCount(15, $p6['features']);
        $this->assertCount(5, $p6['metadata']['classes']);
        $this->assertEqualsWithDelta(8.94, $p6['metadata']['provinsi']['produktivitas_relatif'], 0.01);
        $tanggamus = collect($p6['features'])->firstWhere('properties.kode_wilayah', '1802');
        $this->assertSame(3, $tanggamus['properties']['kelas_jenks']);
        $this->assertSame('#8C96C6', $tanggamus['properties']['color']);

        // P5 ratio map uses QGIS hexes
        $p5 = $this->getJson('/api/maps/ratio?year=2025')->assertOk()->json();
        $blP5 = collect($p5['features'])->firstWhere('properties.kode_wilayah', '1871');
        $this->assertSame('#EFF3FF', $blP5['properties']['color']);

        // CSV exports preserve ESTIMASI and ASUMSI labels
        $csvBase = $this->get('/api/export/balance.csv?year=2025')->assertOk()->getContent();
        $this->assertStringContainsString('ASUMSI', $csvBase);
        $this->assertStringContainsString('ESTIMASI', $csvBase);
    }

    public function test_direct_web_form_input_validation_draft_and_publish_2026_simulation(): void
    {
        $this->getJson('/api/admin/periods/2026/inputs')->assertStatus(401);

        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $template = $this->getJson('/api/admin/periods/2026/inputs')->assertOk()->json();
        $this->assertCount(15, $template['rows']);

        // Reject code 1800
        $this->postJson('/api/admin/periods/manual-input', [
            'tahun' => 2026,
            'status_data' => 'SIMULASI',
            'konsumsi_kg' => 79.20,
            'rows' => [['kode_wilayah' => '1800', 'produksi_gkg_ton' => 1000, 'jumlah_jiwa' => 5000]],
        ])->assertStatus(422);

        // Reject 14 regions on publish
        $codes = config('sipanda.valid_region_codes');
        $rows14 = array_map(fn ($c) => [
            'kode_wilayah' => $c,
            'produksi_gkg_ton' => 70000.0,
            'jumlah_jiwa' => 450000,
        ], array_slice($codes, 0, 14));

        $this->postJson('/api/admin/periods/manual-input', [
            'tahun' => 2026,
            'status_data' => 'SIMULASI',
            'konsumsi_kg' => 79.20,
            'publish' => true,
            'rows' => $rows14,
        ])->assertStatus(422);

        $this->assertNotContains(2026, collect($this->getJson('/api/periods')->json('periods'))->pluck('tahun')->all());

        // Accept 15 regions & publish 2026 SIMULASI
        $rows15 = array_map(fn ($c) => [
            'kode_wilayah' => $c,
            'produksi_gkg_ton' => 72000.0,
            'jumlah_jiwa' => 450000,
        ], $codes);

        $this->postJson('/api/admin/periods/manual-input', [
            'tahun' => 2026,
            'status_data' => 'SIMULASI',
            'konsumsi_kg' => 79.20,
            'publish' => true,
            'rows' => $rows15,
        ])->assertCreated();

        $dash2026 = $this->getJson('/api/dashboard?year=2026')->assertOk()->json();
        $this->assertTrue($dash2026['metadata']['is_simulasi']);
        $this->assertEqualsWithDelta(1080000.0, $dash2026['summary']['total_produksi_gkg_ton'], 0.01);
        $this->assertTrue(AuditLog::where('aksi', 'INPUT_WEB_PERIODE')->exists());
        $this->assertStringContainsString('SIMULASI', $this->get('/api/export/balance.csv?year=2026')->assertOk()->getContent());

        // Verify 2025 inputs expose separated status_wilayah (RESMI) & status_konsumsi (ASUMSI)
        $inputs2025 = $this->getJson('/api/admin/periods/2025/inputs')->assertOk()->json();
        $this->assertSame('RESMI', $inputs2025['status_wilayah']);
        $this->assertSame('ASUMSI', $inputs2025['status_konsumsi']);

        // Verify manual-input supports mixed RESMI region data + ASUMSI consumption without overwriting either status
        $this->postJson('/api/admin/periods/manual-input', [
            'tahun' => 2025,
            'status_data' => 'RESMI',
            'status_konsumsi' => 'ASUMSI',
            'konsumsi_kg' => 79.20,
            'publish' => true,
            'rows' => $rows15,
        ])->assertCreated();

        $overview = $this->getJson('/api/admin/overview')->assertOk()->json();
        $p2025 = collect($overview['periods'])->firstWhere('tahun', 2025);
        $this->assertSame('RESMI', $p2025['status_periode']);
        $this->assertSame('RESMI', $p2025['completeness']['produksi_status']);
        $this->assertSame('RESMI', $p2025['completeness']['penduduk_status']);
        $this->assertSame('ASUMSI', $p2025['completeness']['konsumsi_status']);
        $this->assertFalse($p2025['can_delete']);

        // Protected baseline periods (2021-2025) cannot be unpublished or deleted
        $this->postJson('/api/admin/periods/2025/unpublish')->assertStatus(422);
        $this->deleteJson('/api/admin/periods/2025')->assertStatus(422);

        // Added period (2026) can be unpublished back to DRAFT and deleted cleanly
        $p2026 = collect($overview['periods'])->firstWhere('tahun', 2026);
        $this->assertTrue($p2026['can_delete']);

        $this->postJson('/api/admin/periods/2026/unpublish')->assertOk();
        $this->assertNotContains(2026, collect($this->getJson('/api/periods')->json('periods'))->pluck('tahun')->all());
        $this->assertTrue(AuditLog::where('aksi', 'UNPUBLISH_PERIODE')->exists());

        $this->deleteJson('/api/admin/periods/2026')->assertOk();
        $this->assertNull(Periode::where('tahun', 2026)->first());
        $this->assertSame(0, HasilNeraca::whereHas('periode', fn ($q) => $q->where('tahun', 2026))->count());
        $this->assertTrue(AuditLog::where('aksi', 'DELETE_PERIODE')->exists());
    }
}
