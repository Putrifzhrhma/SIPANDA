# DATABASE — SIPANDA WEBGIS

## 1. Gambaran Umum Skema

Database SIPANDA mengimplementasikan 20 tabel inti sesuai ERD dan rancangan `SRS.md` §10.2–§10.3 melalui 3 berkas migrasi di `database/migrations/`:

1. `2026_12_02_000001_create_sipanda_master_tables.php`
2. `2026_12_02_000002_create_sipanda_input_data_tables.php`
3. `2026_12_02_000003_create_sipanda_spatial_and_analysis_tables.php`

Dukungan mesin basis data:
- **Default pengembangan lokal:** SQLite (`database/database.sqlite`), siap jalan tanpa konfigurasi daemon terpisah.
- **Target produksi / spasial penuh:** PostgreSQL 14+ (`DB_CONNECTION=pgsql`). Pada PostgreSQL, migrasi otomatis menambahkan `CHECK` constraint tingkat basis data serta blok kondisional yang mengaktifkan `CREATE EXTENSION IF NOT EXISTS postgis` + kolom `geometry(..., 4326)` dan indeks spasial `GIST` apabila ekstensi PostGIS tersedia pada server PostgreSQL target. *(Catatan audit lokal: PostgreSQL 14.5-1 bawaan Laragon di mesin pengembangan belum memiliki paket ekstensi PostGIS terpasang, sehingga geometri tetap tersimpan konsisten sebagai `geom_json` EPSG:4326 dan koordinat `decimal(11,7)`).*

---

## 2. Daftar Tabel, Relasi, dan Constraint

### 2.1 Master & Tata Kelola
- **`wilayah`**: `wilayah_id` (PK), `kode_wilayah` (UNIQUE, tepat 15 kode `1801`–`1813`, `1871`, `1872`), `nama_wilayah`, `geom_json` (EPSG:4326 MultiPolygon/Polygon), `point_on_surface_lng`, `point_on_surface_lat`, `luas_km2`, `status_aktif`.
- **`periode`**: `periode_id` (PK), `tahun` (UNIQUE), `status_periode` (`RESMI` / `SIMULASI` / `DRAFT`), `status_publikasi` (`TERBIT` / `DRAFT`), `catatan`, `published_at`. Indeks pada `(status_publikasi, tahun)`.
- **`sumber_data`**: `sumber_id` (PK), `kode_sumber` (UNIQUE nullable), `nama_dataset`, `instansi`, `url`, `tanggal_akses`, `periode_cakupan`, `cakupan`, `satuan`, `status_data`, `lisensi_catatan`, `is_open_required`.
- **`pengguna`**: `pengguna_id` (PK), `username` (UNIQUE), `nama_tampilan`, `password_hash`, `role`, `izin_data`, `izin_metode`, `status_aktif`, `remember_token`.
- **`parameter_perhitungan`**: `parameter_id` (PK), `kode_parameter`, `nilai`, `satuan`, `berlaku_mulai`, `berlaku_sampai`, `sumber_id` (FK), `versi`, `is_active`, `catatan`. `UNIQUE(kode_parameter, versi)`.
- **`batch_import`**: `batch_id` (PK), `pengguna_id` (FK), `periode_id` (FK nullable), `jenis_dataset`, `nama_file`, `waktu_upload`, `status`, `total_baris`, `baris_valid`, `baris_ditolak`, `ringkasan_error`.

### 2.2 Data Masukan Tahunan (Normalisasi Wilayah–Periode)
- **`produksi_padi`**: `produksi_id` (PK), `wilayah_id` (FK), `periode_id` (FK), `sumber_id` (FK), `batch_id` (FK nullable), `produksi_gkg_ton`, `status_data`, `catatan`. `UNIQUE(wilayah_id, periode_id)`.
- **`penduduk`**: `penduduk_id` (PK), `wilayah_id` (FK), `periode_id` (FK), `sumber_id` (FK), `batch_id` (FK nullable), `jumlah_jiwa`, `status_data`, `catatan`. `UNIQUE(wilayah_id, periode_id)`.
- **`konsumsi_perkapita`**: `konsumsi_id` (PK), `periode_id` (FK), `sumber_id` (FK), `batch_id` (FK nullable), `konsumsi_kg`, `level_data` (default `PROVINSI`), `status_asumsi`, `status_data`, `keterangan`. `UNIQUE(periode_id, level_data)`.
- **`luas_sawah`**: `sawah_id` (PK), `wilayah_id` (FK), `periode_id` (FK), `sumber_id` (FK), `batch_id` (FK nullable), `luas_baku_ha`, `tanggal_snapshot`, `status_data`. `UNIQUE(wilayah_id, periode_id)`.

### 2.3 Data Spasial, Hasil Analisis, Skenario, & Audit
- **`fasilitas`**: `fasilitas_id` (PK), `kode_fasilitas` (UNIQUE), `nama`, `jenis`, `wilayah_id` (FK nullable), `sumber_id` (FK nullable), `longitude`, `latitude`, `koordinat_status`, `status_verifikasi`, `status_aktif`, `sumber_koordinat`, `catatan`, `url_bukti`, `tanggal_verifikasi`.
- **`ruas_jalan`**: `jalan_id` (PK), `osm_id`, `kelas_jalan`, `nama_jalan`, `ref`, `geom_json`, `panjang_km`, `network_version`, `sumber_id` (FK nullable).
- **`hasil_neraca`**: `hasil_neraca_id` (PK), `wilayah_id` (FK), `periode_id` (FK), `produksi_gkg_ton`, `produksi_beras_ton`, `jumlah_penduduk`, `konsumsi_kg`, `kebutuhan_ton`, `neraca_ton`, `rasio`, `kelas_p5`, `status_neraca`, `status_data_periode`, `status_konsumsi`, `parameter_version`, `calculated_at`. `UNIQUE(wilayah_id, periode_id)`.
- **`hasil_aksesibilitas`**: `akses_id` (PK), `wilayah_id` (FK), `fasilitas_id` (FK nullable), `jenis_fasilitas`, `jarak_km`, `geom_rute_json`, `titik_asal_metode`, `titik_asal_lng`, `titik_asal_lat`, `network_version`, `metode`, `tanggal_hitung`, `status_rute`, `catatan`. `UNIQUE(wilayah_id, jenis_fasilitas)`.
- **`model_skoring`**: `model_id` (PK), `nama_model`, `versi`, `metode`, `periode_acuan`, `batas_rendah_maks`, `batas_sedang_maks`, `status_persetujuan`, `disetujui_oleh`, `disetujui_pada`, `catatan`, `is_active`. `UNIQUE(nama_model, versi)`.
- **`bobot_kriteria`**: `bobot_id` (PK), `model_id` (FK), `kode_kriteria`, `nama_kriteria`, `bobot`, `arah_pengaruh`, `metode_normalisasi`, `satuan`, `catatan`. `UNIQUE(model_id, kode_kriteria)`.
- **`hasil_skoring`**: `skor_id` (PK), `wilayah_id` (FK), `periode_id` (FK), `model_id` (FK), `nilai_skor`, `kelas`, `rincian_normalisasi`, `calculated_at`. `UNIQUE(wilayah_id, periode_id, model_id)`.
- **`skenario`**: `skenario_id` (PK), `pengguna_id` (FK nullable), `periode_id` (FK), `nama_skenario`, `konsumsi_kg`, `konsumsi_dasar_kg`, `label`, `status_simulasi`, `catatan`.
- **`hasil_skenario`**: `hasil_skenario_id` (PK), `skenario_id` (FK), `wilayah_id` (FK), `kebutuhan_ton`, `neraca_ton`, `rasio`, `kelas_p5`, `status_neraca`. `UNIQUE(skenario_id, wilayah_id)`.
- **`audit_log`**: `audit_id` (PK), `pengguna_id` (FK nullable), `aksi`, `entitas`, `entitas_id`, `waktu`, `ringkasan_perubahan`, `detail_json`, `ip_address`.

---

## 3. Cara Migrasi & Seeding

### 3.1 SQLite (Default Siap Pakai)
```sh
php artisan migrate:fresh --seed
```

### 3.2 PostgreSQL 14 (+ PostGIS Opsional)
1. Buat database `sipanda_lampung` pada PostgreSQL.
2. Sesuaikan `.env`:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=sipanda_lampung
   DB_USERNAME=postgres
   DB_PASSWORD=
   ```
3. Jalankan migrasi dan seeder:
   ```sh
   php artisan migrate:fresh --seed
   ```
