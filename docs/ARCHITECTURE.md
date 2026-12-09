# ARCHITECTURE — SIPANDA WEBGIS

## 1. Gambaran Arsitektur Terapan

SIPANDA dibangun dengan arsitektur **Full PHP 8.3 / Laravel 13 MVC** pada backend dan server-rendered **Blade Views**, dipadukan dengan **Leaflet.js 1.9.4**, **Chart.js 4.4.6**, dan **Lucide Icons** untuk visualisasi peta dan grafik ringan, serta basis data **MySQL** (`sipanda_lampung`).

```text
+------------------------------------------------------------------------+
| Browser Klien (Desktop / Tablet / Mobile)                              |
|  - Layout & Blade Views: resources/views/layouts/app.blade.php,        |
|    partials/*, pages/{dashboard,peta,neraca,distribusi,tren,data,admin}|
|  - Stylesheet: public/css/sipanda.css                                  |
|  - Vendor Lokal: Leaflet 1.9.4, Chart.js 4.4.6, Lucide                 |
+-----------------------+------------------------------+-----------------+
                        | HTTP Form/Page + /api/*      | Tile HTTPS
                        v                              v
+----------------------------------------+    +--------------------------+
| Laravel Backend (PHP 8.3 MVC + API)    |    | OpenStreetMap Tile       |
|  - Routes: routes/web.php              |    | Service (configurable    |
|  - Middleware: EnsureSipandaRole       |    | via SIPANDA_TILE_URL)    |
|  - Web MVC Controllers:                |    +--------------------------+
|     * DashboardController, PetaController, NeracaController,           |
|       DistribusiController, TrenController, DataController,            |
|       SearchWebController, AuthWebController, AdminWebController       |
|  - REST API Controllers (/api/* dipertahankan untuk lazy-load & test): |
|     * PublicMapApiController, AnalysisAndScenarioController,           |
|       AuthController, AdminDataController                              |
|  - Domain Services:                    |
|     * RiceBalanceCalculatorService, JenksClassifier,                   |
|       CsvImportService (+ arsip imports/), ScoringModelService,        |
|       AuditLogger                                                      |
+-----------------------+----------------+
                        | PDO (MySQL sipanda_lampung)
                        v
+----------------------------------------+
| Basis Data Relasional & Spasial MySQL  |
|  - Master: wilayah (15), periode,      |
|    sumber_data, pengguna, parameter    |
|  - Input: produksi_padi, penduduk,     |
|    konsumsi_perkapita, luas_sawah      |
|  - Spasial: fasilitas (9), ruas_jalan  |
|  - Output: hasil_neraca,               |
|    hasil_aksesibilitas, hasil_skoring  |
|  - Tata kelola: model_skoring (P4),    |
|    bobot_kriteria, batch_import,       |
|    audit_log                           |
+----------------------------------------+
```

## 2. Pemisahan Tanggung Jawab Lapisan

1. **Pemisahan Basemap OSM vs Data Spasial Analitik:**
   - Tile basemap OpenStreetMap dimuat oleh Leaflet.js sebagai konteks visual dan selalu menampilkan atribusi `© OpenStreetMap contributors`. URL tile terpusat pada `config/sipanda.php` dan `.env` (`SIPANDA_TILE_URL`).
   - Poligon 15 wilayah, titik representatif `point_on_surface`, titik fasilitas (`fasilitas`), serta segmen jalan vektor (`ruas_jalan`) dikelola pada basis data MySQL SIPANDA dalam format GeoJSON `EPSG:4326`.
   - Pada `/peta`, layer `P1`–`P6` dikirim langsung dari `PetaController` ke Blade, sedangkan jaringan jalan (`GET /api/maps/roads`) dimuat secara *lazy-load* hanya saat sub-layer jalan diaktifkan.

2. **Alur Impor CSV 1-Langkah & Arsip Fisik:**
   - Pada tab **Impor CSV** di `/admin`, file divalidasi langsung oleh `CsvImportService::preview()`. Jika valid, salinan file fisik diarsipkan ke `database/seeders/data/imports/` dengan nama ter-sanitasi (`YYYYMMDD_HHMMSS_<dataset_type>_<tahun>_<nama>.csv`), lalu disimpan atomik ke MySQL lewat `CsvImportService::commit()`.
   - Rute `/api/*` (termasuk `/api/admin/imports/preview`, `/api/admin/imports`, dan `/api/export/balance.csv`) tetap dipertahankan untuk kompatibilitas dan pengujian otomatis (`SipandaAcceptanceTest`).

3. **Kontrol Akses & Keamanan:**
   - Publik dapat membaca seluruh modul analisis (`/dashboard`, `/peta`, `/neraca`, `/distribusi`, `/tren`, `/data`, `/cari`) tanpa login.
   - Autentikasi administrator menggunakan sesi Laravel terproteksi CSRF (`AuthWebController`) dan middleware `EnsureSipandaRole` yang memisahkan izin `data` dan `metode` (khusus model skoring P4).
