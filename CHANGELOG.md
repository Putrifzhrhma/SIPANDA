# CHANGELOG — SIPANDA WEBGIS

## [0.1.0] — 2026-12-02

### Ditambahkan
- **Audit & Perencanaan:** `docs/PROJECT_AUDIT.md`, `docs/IMPLEMENTATION_PLAN.md`, penyalinan dokumen baseline `SRS.md` v1.0, `design.md` v1.1, `README_SIPANDA_SPEC.md`, `point_laporan.md`, dan `srs_assets/`.
- **Database & Seeder (`SRS.md` §10):** 20 tabel relasional dan spasial (`wilayah`, `periode`, `sumber_data`, `pengguna`, `parameter_perhitungan`, `batch_import`, `produksi_padi`, `penduduk`, `konsumsi_perkapita`, `luas_sawah`, `fasilitas`, `ruas_jalan`, `hasil_neraca`, `hasil_aksesibilitas`, `model_skoring`, `bobot_kriteria`, `hasil_skoring`, `skenario`, `hasil_skenario`, `audit_log`), seeder tervalidasi 15 kabupaten/kota 2021–2025, 9 fasilitas baseline, dan pencatatan anomali baris `1800` CSV produksi.
- **Layanan Analitik & REST API (`FR-01`–`FR-36`):**
  - `RiceBalanceCalculatorService` (`BR-01`–`BR-07`, agregasi dari 15 wilayah, Jenks 5 kelas P6, pemisahan skenario konsumsi).
  - `CsvImportService` (template UTF-8, pratinjau validasi, penolakan kode `1800` & duplikat, transaksi aman, penguncian publikasi periode tidak lengkap).
  - `ScoringModelService` (4 kandidat kriteria P4, validasi bobot = 1, gerbang persetujuan `MENUNGGU_PENETAPAN`).
  - `AuditLogger` & middleware `EnsureSipandaRole`.
- **Antarmuka WebGIS Map-Centric (`design.md` v1.1):**
  - Blade shell (`resources/views/sipanda.blade.php`), stylesheet token (`public/css/sipanda.css`), dan 5 modul JS (`sipanda-app.js`, `sipanda-map.js`, `sipanda-charts.js`, `sipanda-admin.js`, `sipanda-utils.js`) beserta aset lokal Leaflet, Chart.js, dan Lucide.
  - Peta P1–P6 dengan slider waktu dinamis, legenda dinamis, kontrol peta, atribusi OSM persisten, panel detail wilayah/fasilitas, Dashboard, Analisis Neraca, Analisis Distribusi, Tren Tahunan, Simulasi DSS, Daftar Data, dan Manajemen Data Admin (termasuk formulir input langsung 15 wilayah di web serta unggah CSV).
- **Pengujian & Dokumentasi:** 17 unit & acceptance tests (`AT-01`–`AT-20`), `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/API.md`, `docs/DATA_DICTIONARY.md`, `docs/TEST_REPORT.md`, dan `README.md`.


## [0.2.0] — 2026-12-05

### Diubah & Disederhanakan
- **Migrasi Database ke MySQL (`sipanda_lampung`):** Memindahkan basis data dari SQLite ke MySQL agar seluruh tabel dan hasil CRUD dapat dipantau via phpMyAdmin.
- **Konversi Full PHP Laravel MVC:** Memecah shell SPA lama menjadi Controller Web MVC (`DashboardController`, `PetaController`, `NeracaController`, `DistribusiController`, `TrenController`, `DataController`, `SearchWebController`, `AuthWebController`, `AdminWebController`) dan Blade Views modular (`layouts/app.blade.php`, `partials/*`, `pages/*`), dengan Leaflet.js dan Chart.js ringan menerima data langsung dari PHP Blade.
- **Alur Impor CSV 1-Langkah & Arsip Fisik:** Menyederhanakan impor CSV Web MVC menjadi 1 langkah langsung dengan penyimpanan arsip file fisik ke `database/seeders/data/imports/`, serta merapikan `CsvImportService`.
- **Perbaikan Bug & UI:** Memperbaiki geometri tumpang tindih Pesisir Barat (`1813`) dan Lampung Barat (`1801`), memperbaiki header/sidebar *light-surface*, form tabel valid HTML5 pada `/admin`, `L.featureGroup()` pada layer P3 di `/peta`, serta kalkulasi otomatis `HasilSkoring` saat model P4 disetujui.
- **Retensi API:** Seluruh rute `/api/*` tetap dipertahankan untuk lazy-load jalan, ekspor CSV/template, dan pengujian otomatis `SipandaAcceptanceTest`.
