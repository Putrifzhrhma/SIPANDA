# IMPLEMENTATION PLAN — SIPANDA WEBGIS

**Acuan Utama:** `SRS.md` v1.0, `design.md` v1.1, `point_laporan.md` (2 Des 2026), `docs/PROJECT_AUDIT.md`.

---

## Tahap 1 — Fondasi Aplikasi & Skema Database Spasial
**Tujuan:** Menyiapkan proyek Laravel, konfigurasi environment, dan seluruh 20 tabel database sesuai ERD & constraint `SRS.md` §10.

- **Tugas Utama:**
  1. Inisialisasi proyek Laravel di `d:\SIG TUGAS\SIG WEB` (mempertahankan `SRS.md`, `design.md`, `README_SIPANDA_SPEC.md`, `point_laporan.md`, `srs_assets/`, `docs/`).
  2. Konfigurasi `.env.example`, `.env` (default `sqlite` siap pakai lokal + konfigurasi siap-pakai `pgsql` untuk PostgreSQL 14, serta `MAP_TILE_URL` & `MAP_TILE_ATTRIBUTION` terpusat).
  3. Buat migrasi lengkap 20 tabel ERD SRS:
     `wilayah`, `periode`, `sumber_data`, `pengguna`, `batch_import`, `produksi_padi`, `penduduk`, `konsumsi_perkapita`, `luas_sawah`, `parameter_perhitungan`, `fasilitas`, `ruas_jalan`, `hasil_neraca`, `hasil_aksesibilitas`, `model_skoring`, `bobot_kriteria`, `hasil_skoring`, `skenario`, `hasil_skenario`, `audit_log`.
  4. Terapkan `UNIQUE(kode_wilayah)`, `UNIQUE(wilayah_id, periode_id)`, `UNIQUE(periode_id, level_data)` pada `konsumsi_perkapita`, constraint non-negatif/positif, dan guard PostGIS (`geometry` + indeks GiST bila ekstensi PostGIS aktif pada PostgreSQL).
  5. Siapkan autentikasi admin aman (`Hash::make`, session CSRF, middleware role `admin_data` & `admin_metode` sesuai prinsip SRS §2.3).
- **Verifikasi:** `php artisan migrate:fresh` berhasil pada SQLite (dan diuji kompatibilitas sintaks pada PostgreSQL jika tersedia).

## Tahap 2 — Seeding Data Tervalidasi & Layanan Kalkulasi Inti
**Tujuan:** Mengisi data nyata 15 wilayah 2021–2025, menghitung neraca & produktivitas relatif, dan memverifikasi hasil terhadap baseline SRS §13.1.

- **Tugas Utama:**
  1. Ekstrak & verifikasi data seed bersih dari `batas_kabupaten_lampung.geojson`, `produksi-tanaman-padi-ton (1).csv` (abaikan `X`/`Y`, tolak `1800` dari master wilayah, catat anomali 2021 `1800` pada log kualitas data), dan `point_laporan.md` §6 & §8 (`penduduk`, `konsumsi_perkapita`, `luas_sawah`, 9 `fasilitas` baseline).
  2. Hitung `point_on_surface` & `centroid` geometris masing-masing 15 poligon pada sisi server untuk simbol proporsional P3 (dengan catatan titik representatif).
  3. Implementasikan `RiceBalanceCalculatorService` (`BR-01`..`BR-07`, pembagian nol aman, provenance `parameter_version` `0.5748`), `RelativeProductivityService` (2025, Jenks 5 kelas), dan `TrendService` (indeks 2021=100).
  4. Implementasikan seluruh REST API publik (`GET /api/periods`, `/api/dashboard`, `/api/maps/boundaries`, `/api/maps/facilities`, `/api/maps/production`, `/api/maps/ratio`, `/api/maps/productivity`, `/api/maps/scoring`, `/api/regions/{kode}/detail`, `/api/regions/{kode}/trend`, `/api/accessibility`, `/api/datasets`, `/api/export/...`).
- **Verifikasi:** PHPUnit tests memvalidasi angka 2021–2025 persis sesuai tabel SRS §13.1 dan `point_laporan.md` §8.4–8.5 (`AT-01`..`AT-11`).

## Tahap 3 — Antarmuka Map-Centric WebGIS (P1–P6, Dashboard, Detail Wilayah)
**Tujuan:** Membangun UI sesuai `design.md` v1.1 dengan peta interaktif sebagai pusat kerja dan sinkronisasi periode lintas komponen.

- **Tugas Utama:**
  1. Layout utama sesuai `design.md` §05: `AppHeader` ringkas + pencarian wilayah/fasilitas, `MainSidebar` (General, Analysis, Data) dengan navigasi responsif mobile drawer, area kerja utama.
  2. **Peta Interaktif (`MapWorkspace`)**:
     - Basemap OSM configurable dengan atribusi selalu terlihat & error handler jika tile gagal.
     - Kontrol peta nyata: Zoom +/-, Reset Extent Lampung, Fullscreen, Scale bar, North indicator, Coordinate readout, Panel Layer P1–P6, Legenda dinamis dengan judul/satuan/periode/sumber/metode/status/catatan estimasi, dan **Year Slider** (2021–2025 + periode baru lengkap).
     - **P1:** Batas 15 kab/kota + label wilayah + konteks jaringan jalan bila tersedia (`ruas_jalan`).
     - **P2:** 9 baseline fasilitas dengan simbologi nominal berbeda (`Gudang Bulog` vs `Pelabuhan Panjang`), menampilkan badge status verifikasi & catatan (khususnya `Ganjar Agung` & `Mulang Maya`, serta indikator jujur untuk 7 titik yang menunggu file koordinat digitasi).
     - **P3:** Lingkaran proporsional (luas lingkaran sebanding nilai GKG 2025, satu hue) pada `point_on_surface` beserta legenda ukuran lingkaran.
     - **P4:** Status eksplisit `Metode skor menunggu penetapan` (tidak memalsukan skor/kelas final).
     - **P5:** Koroplet 5 kelas manual (`<1`, `1–<1,5`, `1,5–<3`, `3–<6`, `>=6`) dengan skema sequential biru (`#EFF6FF`–`#1E3A8A`) dan pemisah tegas batas `1` (defisit vs non-defisit), tersinkronisasi penuh dengan slider tahun, tabel, grafik, dan panel detail.
     - **P6:** Koroplet produktivitas relatif 2025 (Jenks 5 kelas) dengan label & caveat wajib.
  3. **Dashboard**, **Panel Detail Wilayah** (desktop side panel / mobile bottom sheet), **Tren Tahunan** (Chart.js 2D garis/batang), **Analisis Neraca** (tabel terformat `id-ID` + ekspor CSV), **Daftar Data** (minimal 3+ sumber terbuka + tautan + keterbatasan).

## Tahap 4 — Analisis Distribusi, Modul P4 Draft, & Simulasi Konsumsi DSS
**Tujuan:** Menyediakan analisis aksesibilitas jaringan (jujur terhadap dependency), konfigurator P4 (pending/draft berversi), dan simulasi konsumsi terpisah dari baseline.

- **Tugas Utama:**
  1. **Analisis Distribusi (`Analisis Distribusi`):** Menampilkan 9 baseline fasilitas, filter/status verifikasi, hasil `hasil_aksesibilitas` per kabupaten/kota; bila belum ada hasil routing valid, tampilkan status `Belum dihitung / Menunggu konfigurasi jaringan` serta daftar keputusan terbuka (`OD-02`, `OD-03`) dan form import hasil routing QGIS (`aksesibilitas_kabkota.csv` / GeoJSON rute) untuk admin.
  2. **Simulasi Konsumsi DSS (`Simulasi DSS` + overlay Peta):** Input konsumsi alternatif (`kg/kapita/tahun`) pada periode terpilih; hitung ulang 15 wilayah tanpa menyentuh tabel baseline (`hasil_neraca`); tampilkan perbandingan sebelum/sesudah, tabel, grafik, overlay peta skenario, label `SIMULASI`, waktu hitung, opsi simpan skenario (`skenario` + `hasil_skenario`), dan aksi satu klik **Kembali ke data dasar**.
  3. **Konfigurasi Model P4 (Admin Metode):** Tampilkan 4 kandidat kriteria (`rasio neraca`, `tren produksi`, `produktivitas relatif`, `jarak fasilitas`), arah pengaruh, normalisasi, validasi bobot = 1 dan non-negatif, sistem versioning baru pada perubahan, serta penguncian publikasi selama status belum `DISETUJUI`.

## Tahap 5 — Manajemen Data Admin, Import CSV Transaksional, & Demo 2026
**Tujuan:** Memenuhi alur admin aman (`FR-24`..`FR-30`, `FR-36`) dan demo penambahan periode 2026 berlabel `SIMULASI`.

- **Tugas Utama:**
  1. Halaman login admin (`pengguna`), daftar `sumber_data` & CRUD sumber, pengelolaan `fasilitas` (termasuk pengisian/edit koordinat & URL bukti dengan `audit_log`), dan riwayat `batch_import` + `audit_log`.
  2. **Import CSV & Pratinjau Validasi:**
     - Unduh template CSV UTF-8 (`produksi_padi`, `penduduk`, `konsumsi_perkapita`, `luas_sawah`, serta format lebar satu-data atau template panjang Lampiran B).
     - Validasi server-side: header, delimiter/desimal, 15 kode wilayah (`1801`–`1813`, `1871`, `1872`), tolak kode `1800` sebagai unit analisis, deteksi duplikat wilayah-tahun, nilai null/negatif, status (`RESMI`/`ASUMSI`/`SIMULASI`/`DRAFT`/`INVALID`).
     - Pratinjau baris valid vs invalid sebelum konfirmasi; penyimpanan dalam DB transaction; periode berstatus `DRAFT` hingga seluruh indikator wajib lengkap 15 wilayah; tombol **Publikasikan Periode** menghitung ulang `hasil_neraca` dan memunculkan tahun baru (mis. `2026 [SIMULASI]`) secara otomatis di slider, peta, grafik, dan ekspor.

## Tahap 6 — Pengujian Otomatis, Browser Verification, & Finalisasi Dokumentasi
**Tujuan:** Memastikan seluruh acceptance tests (`AT-01`–`AT-20`), responsivitas desktop/mobile, keamanan, dan dokumentasi terpenuhi.

- **Tugas Utama:**
  1. Jalankan suite PHPUnit (unit + feature/integration tests mencakup `AT-01` s.d. `AT-20`).
  2. Jalankan server lokal (`php artisan serve`) dan uji seluruh halaman, API, peta P1–P6, slider waktu, detail wilayah, simulasi konsumsi, import CSV (valid, duplikat, 14 wilayah, kode `1800`), dan layout desktop/mobile via browser.
  3. Lengkapi dokumen: `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/API.md`, `docs/DATA_DICTIONARY.md`, `docs/TEST_REPORT.md`, dan `CHANGELOG.md`.
