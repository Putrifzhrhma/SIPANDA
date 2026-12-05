<?php

namespace Tests\Feature;

use App\Models\BatchImport;
use App\Models\Fasilitas;
use App\Models\LuasSawah;
use App\Models\Pengguna;
use App\Models\Periode;
use App\Models\ProduksiPadi;
use App\Models\SumberData;
use Database\Seeders\SipandaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SipandaMvcTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_mvc_pages_render_successfully(): void
    {
        $this->seed(SipandaSeeder::class);

        $routes = [
            '/',
            '/dashboard',
            '/peta',
            '/neraca',
            '/neraca/wilayah/1801',
            '/distribusi',
            '/tren',
            '/data',
            '/login',
            '/cari?q=Mesuji',
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertStatus(200);
        }

        $this->get('/data')
            ->assertStatus(200)
            ->assertSee('Faktor Konversi GKG ke Beras');

        $this->get('/cari?q=Mesuji')
            ->assertStatus(200)
            ->assertSee('/neraca/wilayah/1811');
    }

    public function test_admin_mvc_requires_auth_and_renders_for_admin(): void
    {
        $this->seed(SipandaSeeder::class);

        $this->get('/admin')->assertRedirect('/login');

        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        foreach (['periode', 'impor', 'spasial', 'parameter', 'metode', 'audit'] as $tab) {
            $this->get("/admin?tab={$tab}")->assertStatus(200);
        }
    }

    public function test_admin_mvc_one_step_csv_import_archives_file_and_saves_to_database(): void
    {
        $this->seed(SipandaSeeder::class);
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $csvContent = "kode_wilayah,tahun,produksi_gkg_ton,status_data,sumber_id\n";
        foreach (config('sipanda.valid_region_codes') as $kode) {
            $csvContent .= "{$kode},2027,75000.50,SIMULASI,1\n";
        }

        $uploaded = UploadedFile::fake()->createWithContent('uji_produksi_2027.csv', $csvContent);

        $archivedFilePath = null;
        try {
            $response = $this->post('/admin/imports', [
                'dataset_type' => 'produksi_padi',
                'tahun' => 2027,
                'status_data' => 'SIMULASI',
                'csv_file' => $uploaded,
            ]);

            $response->assertRedirect('/admin?tab=impor');
            $response->assertSessionHas('success');

            $periode = Periode::where('tahun', 2027)->first();
            $this->assertNotNull($periode);
            $this->assertEquals(15, ProduksiPadi::where('periode_id', $periode->periode_id)->count());

            $batch = BatchImport::where('periode_id', $periode->periode_id)->latest('batch_id')->first();
            $this->assertNotNull($batch);
            $this->assertStringContainsString('produksi_padi_2027_uji_produksi_2027.csv', $batch->nama_file);

            $archivedFilePath = database_path('seeders/data/imports/' . $batch->nama_file);
            $this->assertFileExists($archivedFilePath);
        } finally {
            if ($archivedFilePath && File::exists($archivedFilePath)) {
                File::delete($archivedFilePath);
            }
        }
    }

    public function test_admin_mvc_manual_input_saves_luas_sawah_and_rejects_1800(): void
    {
        $this->seed(SipandaSeeder::class);
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        // Reject 1800 aggregate code
        $rejectRes = $this->from('/admin?tab=periode')->post('/admin/manual-input', [
            'tahun' => 2027,
            'status_data' => 'SIMULASI',
            'konsumsi_kg' => 79.20,
            'rows' => [
                ['kode_wilayah' => '1800', 'produksi_gkg_ton' => 1000, 'jumlah_jiwa' => 50000],
            ],
        ]);
        $rejectRes->assertSessionHas('error');

        // Save valid row with luas_baku_ha
        $saveRes = $this->post('/admin/manual-input', [
            'tahun' => 2027,
            'status_data' => 'SIMULASI',
            'konsumsi_kg' => 79.20,
            'rows' => [
                ['kode_wilayah' => 'ID1801', 'produksi_gkg_ton' => 61000.25, 'jumlah_jiwa' => 310000, 'luas_baku_ha' => 10520.50],
            ],
        ]);
        $saveRes->assertRedirect('/admin?tab=periode&edit_year=2027');
        $saveRes->assertSessionHas('success');

        $periode = Periode::where('tahun', 2027)->firstOrFail();
        $sawah = LuasSawah::where('periode_id', $periode->periode_id)->first();
        $this->assertNotNull($sawah);
        $this->assertEquals('2027-04-22', $sawah->tanggal_snapshot->format('Y-m-d'));
    }

    public function test_admin_mvc_can_update_facility_and_source(): void
    {
        $this->seed(SipandaSeeder::class);
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin);

        $facility = Fasilitas::firstOrFail();
        $this->put("/admin/facilities/{$facility->fasilitas_id}", [
            'longitude' => 105.266700,
            'latitude' => -5.429200,
            'status_verifikasi' => 'Terverifikasi (Uji MVC)',
            'status_aktif' => 'Aktif',
        ])->assertRedirect('/admin?tab=spasial')->assertSessionHas('success');

        $this->assertDatabaseHas('fasilitas', [
            'fasilitas_id' => $facility->fasilitas_id,
            'status_verifikasi' => 'Terverifikasi (Uji MVC)',
        ]);

        $source = SumberData::firstOrFail();
        $this->put("/admin/sources/{$source->sumber_id}", [
            'nama_dataset' => $source->nama_dataset,
            'instansi' => 'Instansi Uji MVC',
            'status_data' => $source->status_data,
        ])->assertRedirect('/admin?tab=parameter')->assertSessionHas('success');

        $this->assertDatabaseHas('sumber_data', [
            'sumber_id' => $source->sumber_id,
            'instansi' => 'Instansi Uji MVC',
        ]);
    }
}
