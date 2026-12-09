<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fasilitas', function (Blueprint $table) {
            $table->id('fasilitas_id');
            $table->string('kode_fasilitas', 40)->unique();
            $table->string('nama', 160);
            $table->string('jenis', 40); // Gudang Bulog, Pelabuhan
            $table->foreignId('wilayah_id')->nullable()->constrained('wilayah', 'wilayah_id')->nullOnDelete();
            $table->foreignId('sumber_id')->nullable()->constrained('sumber_data', 'sumber_id')->nullOnDelete();
            $table->decimal('longitude', 11, 7)->nullable();
            $table->decimal('latitude', 11, 7)->nullable();
            $table->string('koordinat_status', 40)->default('MENUNGGU_FILE_DIGITASI');
            $table->string('status_verifikasi', 80);
            $table->string('status_aktif', 80);
            $table->text('sumber_koordinat')->nullable();
            $table->text('catatan')->nullable();
            $table->text('url_bukti')->nullable();
            $table->date('tanggal_verifikasi')->nullable();
            $table->timestamps();

            $table->index(['jenis', 'wilayah_id']);
        });

        Schema::create('ruas_jalan', function (Blueprint $table) {
            $table->id('jalan_id');
            $table->string('osm_id', 50)->nullable();
            $table->string('kelas_jalan', 30);
            $table->string('nama_jalan', 160)->nullable();
            $table->string('ref', 50)->nullable();
            $table->longText('geom_json');
            $table->decimal('panjang_km', 10, 3)->nullable();
            $table->string('network_version', 60);
            $table->foreignId('sumber_id')->nullable()->constrained('sumber_data', 'sumber_id')->nullOnDelete();
            $table->timestamps();

            $table->index(['kelas_jalan', 'network_version']);
        });

        Schema::create('hasil_neraca', function (Blueprint $table) {
            $table->id('hasil_neraca_id');
            $table->foreignId('wilayah_id')->constrained('wilayah', 'wilayah_id')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode', 'periode_id')->cascadeOnDelete();
            $table->decimal('produksi_gkg_ton', 14, 2);
            $table->decimal('produksi_beras_ton', 14, 2);
            $table->unsignedBigInteger('jumlah_penduduk');
            $table->decimal('konsumsi_kg', 8, 4);
            $table->decimal('kebutuhan_ton', 14, 2);
            $table->decimal('neraca_ton', 14, 2);
            $table->decimal('rasio', 10, 4)->nullable();
            $table->unsignedTinyInteger('kelas_p5')->nullable();
            $table->string('status_neraca', 80);
            $table->string('status_data_periode', 20)->default('RESMI');
            $table->string('status_konsumsi', 20)->default('RESMI');
            $table->string('parameter_version', 30);
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->unique(['wilayah_id', 'periode_id']);
            $table->index(['periode_id', 'kelas_p5']);
        });

        Schema::create('hasil_aksesibilitas', function (Blueprint $table) {
            $table->id('akses_id');
            $table->foreignId('wilayah_id')->constrained('wilayah', 'wilayah_id')->cascadeOnDelete();
            $table->foreignId('fasilitas_id')->nullable()->constrained('fasilitas', 'fasilitas_id')->nullOnDelete();
            $table->string('jenis_fasilitas', 40); // Gudang Bulog, Pelabuhan
            $table->decimal('jarak_km', 10, 3)->nullable();
            $table->longText('geom_rute_json')->nullable();
            $table->string('titik_asal_metode', 120)->nullable();
            $table->decimal('titik_asal_lng', 11, 7)->nullable();
            $table->decimal('titik_asal_lat', 11, 7)->nullable();
            $table->string('network_version', 60)->nullable();
            $table->string('metode', 120)->nullable();
            $table->timestamp('tanggal_hitung')->nullable();
            $table->string('status_rute', 40)->default('BELUM_DIHITUNG');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['wilayah_id', 'jenis_fasilitas']);
        });

        Schema::create('model_skoring', function (Blueprint $table) {
            $table->id('model_id');
            $table->string('nama_model', 120);
            $table->string('versi', 30);
            $table->string('metode', 80)->default('Weighted Linear Combination');
            $table->string('periode_acuan', 30)->nullable();
            $table->decimal('batas_rendah_maks', 8, 4)->nullable();
            $table->decimal('batas_sedang_maks', 8, 4)->nullable();
            $table->string('status_persetujuan', 30)->default('MENUNGGU_PENETAPAN'); // MENUNGGU_PENETAPAN, DRAFT, DISETUJUI, ARSIP
            $table->string('disetujui_oleh', 120)->nullable();
            $table->timestamp('disetujui_pada')->nullable();
            $table->text('catatan')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->unique(['nama_model', 'versi']);
        });

        Schema::create('bobot_kriteria', function (Blueprint $table) {
            $table->id('bobot_id');
            $table->foreignId('model_id')->constrained('model_skoring', 'model_id')->cascadeOnDelete();
            $table->string('kode_kriteria', 40);
            $table->string('nama_kriteria', 120);
            $table->decimal('bobot', 8, 4)->nullable();
            $table->string('arah_pengaruh', 20); // POSITIF (higher better), NEGATIF (lower better)
            $table->string('metode_normalisasi', 40)->nullable();
            $table->string('satuan', 40);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['model_id', 'kode_kriteria']);
        });

        Schema::create('hasil_skoring', function (Blueprint $table) {
            $table->id('skor_id');
            $table->foreignId('wilayah_id')->constrained('wilayah', 'wilayah_id')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode', 'periode_id')->cascadeOnDelete();
            $table->foreignId('model_id')->constrained('model_skoring', 'model_id')->cascadeOnDelete();
            $table->decimal('nilai_skor', 10, 4);
            $table->string('kelas', 20); // Rendah, Sedang, Tinggi
            $table->longText('rincian_normalisasi');
            $table->timestamp('calculated_at');
            $table->timestamps();

            $table->unique(['wilayah_id', 'periode_id', 'model_id']);
        });

        Schema::create('skenario', function (Blueprint $table) {
            $table->id('skenario_id');
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna', 'pengguna_id')->nullOnDelete();
            $table->foreignId('periode_id')->constrained('periode', 'periode_id')->cascadeOnDelete();
            $table->string('nama_skenario', 160)->nullable();
            $table->decimal('konsumsi_kg', 8, 4);
            $table->decimal('konsumsi_dasar_kg', 8, 4);
            $table->string('label', 30)->default('SIMULASI');
            $table->string('status_simulasi', 30)->default('SIMULASI');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('hasil_skenario', function (Blueprint $table) {
            $table->id('hasil_skenario_id');
            $table->foreignId('skenario_id')->constrained('skenario', 'skenario_id')->cascadeOnDelete();
            $table->foreignId('wilayah_id')->constrained('wilayah', 'wilayah_id')->cascadeOnDelete();
            $table->decimal('kebutuhan_ton', 14, 2);
            $table->decimal('neraca_ton', 14, 2);
            $table->decimal('rasio', 10, 4)->nullable();
            $table->unsignedTinyInteger('kelas_p5')->nullable();
            $table->string('status_neraca', 80);
            $table->timestamps();

            $table->unique(['skenario_id', 'wilayah_id']);
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->id('audit_id');
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna', 'pengguna_id')->nullOnDelete();
            $table->string('aksi', 60);
            $table->string('entitas', 60);
            $table->string('entitas_id', 60)->nullable();
            $table->timestamp('waktu');
            $table->text('ringkasan_perubahan');
            $table->longText('detail_json')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['entitas', 'waktu']);
        });

        // Optional PostGIS native spatial column upgrade if running on PostgreSQL with PostGIS extension
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE hasil_aksesibilitas ADD CONSTRAINT chk_jarak_nonneg CHECK (jarak_km IS NULL OR jarak_km >= 0)');
            DB::statement('ALTER TABLE bobot_kriteria ADD CONSTRAINT chk_bobot_nonneg CHECK (bobot IS NULL OR bobot >= 0)');
            DB::statement('
                DO $$
                BEGIN
                    IF EXISTS (SELECT 1 FROM pg_available_extensions WHERE name = \'postgis\') THEN
                        CREATE EXTENSION IF NOT EXISTS postgis;
                        ALTER TABLE wilayah ADD COLUMN IF NOT EXISTS geom geometry(MultiPolygon, 4326);
                        ALTER TABLE fasilitas ADD COLUMN IF NOT EXISTS geom geometry(Point, 4326);
                        ALTER TABLE ruas_jalan ADD COLUMN IF NOT EXISTS geom geometry(LineString, 4326);
                        ALTER TABLE hasil_aksesibilitas ADD COLUMN IF NOT EXISTS geom_rute geometry(Geometry, 4326);
                        CREATE INDEX IF NOT EXISTS idx_wilayah_geom_gist ON wilayah USING GIST (geom);
                        CREATE INDEX IF NOT EXISTS idx_fasilitas_geom_gist ON fasilitas USING GIST (geom);
                        CREATE INDEX IF NOT EXISTS idx_ruas_jalan_geom_gist ON ruas_jalan USING GIST (geom);
                        CREATE INDEX IF NOT EXISTS idx_hasil_akses_rute_gist ON hasil_aksesibilitas USING GIST (geom_rute);
                    END IF;
                END
                $$;
            ');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('hasil_skenario');
        Schema::dropIfExists('skenario');
        Schema::dropIfExists('hasil_skoring');
        Schema::dropIfExists('bobot_kriteria');
        Schema::dropIfExists('model_skoring');
        Schema::dropIfExists('hasil_aksesibilitas');
        Schema::dropIfExists('hasil_neraca');
        Schema::dropIfExists('ruas_jalan');
        Schema::dropIfExists('fasilitas');
    }
};
