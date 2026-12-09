<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wilayah', function (Blueprint $table) {
            $table->id('wilayah_id');
            $table->string('kode_wilayah', 10)->unique();
            $table->string('nama_wilayah', 120);
            $table->longText('geom_json');
            $table->decimal('point_on_surface_lng', 11, 7);
            $table->decimal('point_on_surface_lat', 11, 7);
            $table->decimal('luas_km2', 12, 2)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('periode', function (Blueprint $table) {
            $table->id('periode_id');
            $table->integer('tahun')->unique();
            $table->string('status_periode', 20)->default('DRAFT'); // RESMI, SIMULASI, DRAFT
            $table->string('status_publikasi', 20)->default('DRAFT'); // TERBIT, DRAFT
            $table->text('catatan')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status_publikasi', 'tahun']);
        });

        Schema::create('sumber_data', function (Blueprint $table) {
            $table->id('sumber_id');
            $table->string('kode_sumber', 60)->nullable()->unique();
            $table->string('nama_dataset', 255);
            $table->string('instansi', 255);
            $table->text('url')->nullable();
            $table->date('tanggal_akses')->nullable();
            $table->string('periode_cakupan', 120)->nullable();
            $table->string('cakupan', 255)->nullable();
            $table->string('satuan', 80)->nullable();
            $table->string('status_data', 20)->default('RESMI');
            $table->text('lisensi_catatan')->nullable();
            $table->boolean('is_open_required')->default(false);
            $table->timestamps();
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id('pengguna_id');
            $table->string('username', 80)->unique();
            $table->string('nama_tampilan', 120);
            $table->string('password_hash');
            $table->string('role', 30)->default('admin'); // admin, admin_data, admin_metode, analis
            $table->boolean('izin_data')->default(true);
            $table->boolean('izin_metode')->default(true);
            $table->boolean('status_aktif')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('parameter_perhitungan', function (Blueprint $table) {
            $table->id('parameter_id');
            $table->string('kode_parameter', 60);
            $table->decimal('nilai', 12, 6);
            $table->string('satuan', 60);
            $table->integer('berlaku_mulai');
            $table->integer('berlaku_sampai')->nullable();
            $table->foreignId('sumber_id')->nullable()->constrained('sumber_data', 'sumber_id')->nullOnDelete();
            $table->string('versi', 30);
            $table->boolean('is_active')->default(true);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['kode_parameter', 'versi']);
        });

        Schema::create('batch_import', function (Blueprint $table) {
            $table->id('batch_id');
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna', 'pengguna_id')->nullOnDelete();
            $table->foreignId('periode_id')->nullable()->constrained('periode', 'periode_id')->nullOnDelete();
            $table->string('jenis_dataset', 40);
            $table->string('nama_file', 255);
            $table->timestamp('waktu_upload');
            $table->string('status', 30); // PREVIEW, TERSIMPAN, DITOLAK, DIBATALKAN
            $table->integer('total_baris')->default(0);
            $table->integer('baris_valid')->default(0);
            $table->integer('baris_ditolak')->default(0);
            $table->longText('ringkasan_error')->nullable();
            $table->timestamps();

            $table->index(['jenis_dataset', 'waktu_upload']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_import');
        Schema::dropIfExists('parameter_perhitungan');
        Schema::dropIfExists('pengguna');
        Schema::dropIfExists('sumber_data');
        Schema::dropIfExists('periode');
        Schema::dropIfExists('wilayah');
    }
};
