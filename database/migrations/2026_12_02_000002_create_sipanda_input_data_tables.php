<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produksi_padi', function (Blueprint $table) {
            $table->id('produksi_id');
            $table->foreignId('wilayah_id')->constrained('wilayah', 'wilayah_id')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode', 'periode_id')->cascadeOnDelete();
            $table->foreignId('sumber_id')->constrained('sumber_data', 'sumber_id')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('batch_import', 'batch_id')->nullOnDelete();
            $table->decimal('produksi_gkg_ton', 14, 2);
            $table->string('status_data', 20)->default('RESMI');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['wilayah_id', 'periode_id']);
        });

        Schema::create('penduduk', function (Blueprint $table) {
            $table->id('penduduk_id');
            $table->foreignId('wilayah_id')->constrained('wilayah', 'wilayah_id')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode', 'periode_id')->cascadeOnDelete();
            $table->foreignId('sumber_id')->constrained('sumber_data', 'sumber_id')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('batch_import', 'batch_id')->nullOnDelete();
            $table->unsignedBigInteger('jumlah_jiwa');
            $table->string('status_data', 20)->default('RESMI');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['wilayah_id', 'periode_id']);
        });

        Schema::create('konsumsi_perkapita', function (Blueprint $table) {
            $table->id('konsumsi_id');
            $table->foreignId('periode_id')->constrained('periode', 'periode_id')->cascadeOnDelete();
            $table->foreignId('sumber_id')->constrained('sumber_data', 'sumber_id')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('batch_import', 'batch_id')->nullOnDelete();
            $table->decimal('konsumsi_kg', 8, 4);
            $table->string('level_data', 30)->default('PROVINSI');
            $table->boolean('status_asumsi')->default(false);
            $table->string('status_data', 20)->default('RESMI');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['periode_id', 'level_data']);
        });

        Schema::create('luas_sawah', function (Blueprint $table) {
            $table->id('sawah_id');
            $table->foreignId('wilayah_id')->constrained('wilayah', 'wilayah_id')->cascadeOnDelete();
            $table->foreignId('periode_id')->constrained('periode', 'periode_id')->cascadeOnDelete();
            $table->foreignId('sumber_id')->constrained('sumber_data', 'sumber_id')->restrictOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('batch_import', 'batch_id')->nullOnDelete();
            $table->decimal('luas_baku_ha', 12, 2);
            $table->date('tanggal_snapshot');
            $table->string('status_data', 20)->default('RESMI');
            $table->timestamps();

            $table->unique(['wilayah_id', 'periode_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE produksi_padi ADD CONSTRAINT chk_produksi_nonneg CHECK (produksi_gkg_ton >= 0)');
            DB::statement('ALTER TABLE penduduk ADD CONSTRAINT chk_penduduk_pos CHECK (jumlah_jiwa > 0)');
            DB::statement('ALTER TABLE konsumsi_perkapita ADD CONSTRAINT chk_konsumsi_pos CHECK (konsumsi_kg > 0)');
            DB::statement('ALTER TABLE luas_sawah ADD CONSTRAINT chk_sawah_pos CHECK (luas_baku_ha > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('luas_sawah');
        Schema::dropIfExists('konsumsi_perkapita');
        Schema::dropIfExists('penduduk');
        Schema::dropIfExists('produksi_padi');
    }
};
