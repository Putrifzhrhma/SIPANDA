# PROJECT AUDIT — SIPANDA WEBGIS

**Tanggal Audit:** 2 Desember 2026  
**Workspace Aktif:** `d:\SIG TUGAS\SIG WEB`  
**Status Awal Workspace:** Direktori kosong (proyek greenfield; belum ada kode aplikasi, migrasi database, maupun endpoint API berjalan).

---

## 1. Inventarisasi File Spesifikasi dan Bahan Data

### 1.1 Dokumen Spesifikasi yang Ditemukan & Dibaca Penuh

| Dokumen | Sumber Ditemukan | Versi / Tanggal | Status | Catatan Perbandingan |
|---|---|---|---|---|
| `SRS.pdf` | Lampiran percakapan (`media_1796182514427_5b64ee1c.pdf`, identik dengan `C:\Users\LENOVO\Downloads\SRS_SIPANDA_WebGIS_Neraca_Beras_Lampung.pdf`) | Versi 1.0 / 2 Desember 2026 | Draft kerja (menunggu review 3 peran) | 25 halaman; berisi Bab 1–15 dan Lampiran A–C. |
| `SRS.md` | `SIPANDA_SRS_Design_MD_Package.zip` (identik dengan `d:\download\SRS.md`) | Versi 1.0 / 2 Desember 2026 | Draft kerja (menunggu review 3 peran) | 1.030 baris. Konten Bab 1–15 & Lampiran A–C konsisten penuh dengan `SRS.pdf`; menambahkan preamble instruksi agen dan `Appendix D. Invariants for implementation agents`. |
| `design.md` (v1.1) | `d:\download\design (2).md` (direferensikan eksplisit oleh pengguna; disalin ke root workspace sebagai `design.md`) | Versi 1.1 / 2 Desember 2026 | Design baseline untuk implementasi | 1.317 baris. Catatan: `SIPANDA_SRS_Design_MD_Package.zip` tidak menyertakan `design.md`, sedangkan `SIPANDA_SRS_Design_MD_Package (1).zip` berisi `design.md` v1.0 (21.912 byte). Versi 1.1 dipakai sebagai acuan visual/interaksi sesuai hierarki proyek. |
| `README_SIPANDA_SPEC.md` | `SIPANDA_SRS_Design_MD_Package.zip` | 2 Desember 2026 | Petunjuk penggunaan paket | Meminta `SRS.md`, `design.md`, dan `srs_assets/` berada di root proyek. |
| `srs_assets/*` | `SIPANDA_SRS_Design_MD_Package.zip` | 2 Desember 2026 | 5 diagram PNG tersedia | `context.png`, `architecture.png`, `erd-data-input.png`, `erd-accessibility.png`, `erd-analysis-scenario.png`. |
| `point_laporan.md` | `d:\download\point_laporan.md` | Status 2 Desember 2026 | Fakta & angka final penelitian | Berisi angka final terverifikasi 15 kab/kota untuk produksi (2021–2025), penduduk (2021–2025), konsumsi (2021–2025), luas baku sawah (April 2025), rasio pembanding, 9 fasilitas baseline, keterbatasan, dan hal yang belum diputuskan. |
| `Laporan_Usulan_Judul_SI-04_Beras_dan_Karhutla.pdf` | `d:\download\Laporan_Usulan_Judul_SI-04_Beras_dan_Karhutla.pdf` | 25 November 2026 | Dokumen usulan awal | Memuat ringkasan usulan awal proyek sebelum revisi laporan final. |

### 1.2 Bahan Data yang Ditemukan

| Bahan Data | Lokasi Asal | Status Validasi | Keputusan Pemakaian |
|---|---|---|---|
| `produksi-tanaman-padi-ton (1).csv` | `d:\download\produksi-tanaman-padi-ton (1).csv` | Tervalidasi sebagian (memiliki anomali) | **Dipakai** untuk produksi GKG 15 kab/kota (2021–2025). Kolom `X`/`Y` diabaikan (pemisah desimal hilang). Baris `1800` dikeluarkan dari unit analisis dan agregasi (2021 CSV `285453` salah vs penjumlahan 15 wilayah `2.485.452,78`). |
| `batas_kabupaten_lampung.geojson` | `D:\SIG TUGAS\batas_kabupaten_lampung.geojson` | Tervalidasi (15 fitur EPSG:4326, semua ring tertutup, tidak ada poligon "Danau") | **Dipakai** sebagai geometri 15 wilayah (`kode_bps` `1801`–`1813`, `1871`, `1872`). |
| `lampung_kabupaten.geojson` | `D:\SIG TUGAS\lampung_kabupaten.geojson` | Referensi pemeriksaan | Berisi 16 fitur termasuk `18-88` ("Danau"). Tidak dipakai langsung; mengonfirmasi bahwa `batas_kabupaten_lampung.geojson` sudah memfilter "Danau". |
| `titik_fasilitas_distribusi_beras.geojson` | `D:\SIG TUGAS\titik_fasilitas_distribusi_beras.geojson` (26 Nov 2026) | Draft usang (12 titik: 4 gudang + 8 pelabuhan) | **Hanya diambil 2 koordinat** yang masuk baseline 9 titik (`Gudang Campang Raya` `[105.3182, -5.3905]` dan `Pelabuhan Panjang` `[105.317, -5.467]`). Titik lain di luar baseline 9 tidak dimasukkan ke layer analisis utama. |
| `neraca_beras.qgs` | `C:\Users\LENOVO\Downloads\neraca_beras.qgs` | Proyek QGIS referensi (merujuk file di mesin lain `C:\Users\ASUS\Downloads\...`) | Tidak memuat geometri eksternal lokal, tetapi mendokumentasikan daftar `sumber_koordinat` 9 fasilitas baseline termasuk koordinat alternatif `Kancab Lampung Utara (-4.8410, 104.8721)` dan struktur kolom layer `kabkota_neraca_akses` & `aksesibilitas_kabkota`. |
| `neraca_beras_lampung_2021_2025.csv`, `analisis_neraca_beras_lampung.geojson`, `analisis_neraca_beras_qgis.py` | `D:\SIG TUGAS\` (26 Nov 2026) | **Usang / Ditolak** | Draft awal dengan angka GKG pembulatan dan konsumsi `81,54` kg/kapita/th; bertentangan dengan `point_laporan.md` & `SRS.md`. Tidak digunakan. |

### 1.3 Dokumen dan Bahan Data yang HILANG / Belum Tersedia di Workspace

Sesuai aturan audit, seluruh bahan yang tidak tersedia di komputer/workspace ini dicatat eksplisit dan **tidak dibuat ulang berdasarkan tebakan**:

1. **`Pasted markdown(1).md`** — Tidak ditemukan di workspace maupun folder unduhan. Dokumen usulan `Laporan_Usulan_Judul_SI-04_Beras_dan_Karhutla.pdf` (25 Nov 2026) tersedia sebagai konteks usulan awal, namun sesuai hierarki acuan, `SRS.md` v1.0 dan `point_laporan.md` (2 Des 2026) dipakai sebagai otoritas final.
2. **`data_neraca_beras.csv`** — Disebut dalam `SRS.md` §13.1 dan `point_laporan.md` §12, tidak ada sebagai file terpisah di komputer ini. Namun seluruh tabel input pembentuknya (produksi GKG 15 wilayah 2021–2025, penduduk 15 wilayah 2021–2025, konsumsi 2021–2025, dan luas baku sawah April 2025) tersedia lengkap dan terverifikasi pada `point_laporan.md` §8.1–8.5.
3. **`fasilitas_distribusi_beras.geojson`** (dirujuk `neraca_beras.qgs` di `C:\Users\ASUS\Downloads\`) — File koordinat hasil digitasi untuk 7 dari 8 gudang Bulog (`GSP Bhakti Rasa`, `Gedong Dalam`, `Menggala/Pagar Dewa`, `Mulang Maya` titik utama, `Pisang Baru`, `Rantau Tijang`, `Ganjar Agung`) **tidak tersedia** di komputer ini.
4. **URL bukti primer per fasilitas & URL unduhan spesifik SIMOTANDI** — Belum lengkap dalam bahan (sesuai `SRS.md` OD-11).
5. **Dataset jaringan jalan OSM (`Geofabrik`) & `aksesibilitas_kabkota.csv` / geometri rute** — Tidak tersedia di komputer ini (merujuk `C:\Users\ASUS\Downloads\` pada `neraca_beras.qgs`), dan parameter routing (titik asal wilayah, kelas jalan, aturan konektivitas) belum disahkan secara final (`SRS.md` OD-02, OD-03).
6. **Dataset simulasi/resmi periode 2026** — Belum tersedia (`SRS.md` OD-13). Contoh CSV pada Lampiran B SRS hanyalah contoh template untuk 2 wilayah, bukan data 2026 lengkap.

---

## 2. Kondisi Stack, Database, dan Arsitektur Aktual

### 2.1 Lingkungan Terpasang di Mesin Pengembangan

- **Sistem Operasi:** Windows (Laragon environment)
- **PHP & Composer:** PHP `8.3.26` (CLI/NTS, dengan ekstensi aktif: `pdo_pgsql`, `pgsql`, `pdo_sqlite`, `pdo_mysql`, `gd`, `mbstring`), Composer `2.10.2`.
- **Node.js:** `v18.8.0` (`npm` tersedia).
- **Python:** `3.10.6` (library standar; belum ada package GIS/web eksternal terpasang).
- **PostgreSQL:** `PostgreSQL 14.5-1` terpasang di `D:\laragon\bin\postgresql\postgresql-14.5-1` (saat ini **tidak berjalan**; `postmaster.pid` lama pada `D:\laragon\data\postgresql-14`). **Temuan kritis:** Ekstensi **PostGIS (`postgis.control`) TIDAK terpasang** pada instalasi PostgreSQL Laragon tersebut.
- **SQLite3:** Tersedia (`pdo_sqlite` di PHP 8.3 dan `sqlite3.exe` di Laragon).
- **Akses Jaringan:** Koneksi HTTPS ke `tile.openstreetmap.org:443` berhasil (untuk basemap tile pada browser klien).

### 2.2 Keputusan Arsitektur yang Ditetapkan

Mengacu pada `SRS.md` §2.2, `design.md` §21, dan kondisi lingkungan nyata di Laragon:

- **Backend:** **PHP 8.3 / Laravel** (REST API + server-rendered shell + CSRF/Auth/Session/Validation + CSV transactional import + PHPUnit test suite). Ini selaras langsung dengan rekomendasi `SRS.md` ("PHP/Laravel atau backend setara; REST API") dan konvensi Laragon di mesin ini.
- **Frontend:** **HTML5, CSS3 murni (design token sesuai `design.md` v1.1), Vanilla JavaScript (ES Modules), Leaflet.js, Chart.js, Lucide Icons** — tanpa React, Tailwind, atau Inertia.js sesuai larangan pada `design.md` §21.
- **Database:** Skema relasional lengkap 20 tabel sesuai `SRS.md` §10.2 dengan dukungan portabel untuk **PostgreSQL 14** (`pgsql` + guard `CREATE EXTENSION IF NOT EXISTS postgis` bila PostGIS tersedia) dan **SQLite** (`database/database.sqlite` sebagai default pengembangan lokal siap-jalan + test runner terisolasi). Kolom geometri menyimpan GeoJSON/WKT terstandarisasi `EPSG:4326` serta kolom PostGIS `geometry(..., 4326)` + indeks GiST otomatis bila ekstensi PostGIS terdeteksi pada server PostgreSQL target.

---

## 3. Kondisi Fitur, Database, dan API Saat Ini

- **Fitur berjalan:** Belum ada (0 modul; workspace kosong sebelum inisialisasi).
- **Database & Tabel:** Belum ada migrasi atau tabel yang dibuat.
- **API:** Belum ada endpoint yang berjalan.

---

## 4. Kesiapan Data dan Verifikasi Awal Angka Baseline

Seluruh angka pada `point_laporan.md` §8 telah diverifikasi ulang terhadap `produksi-tanaman-padi-ton (1).csv` dan rumus `SRS.md` §6.1:

| Tahun | Produksi GKG 15 Wilayah (ton) | Produksi Beras Estimasi (× 0,5748) | Penduduk (jiwa) | Konsumsi (kg/kap/th) | Kebutuhan Beras (ton) | Rasio Provinsi | Status Konsumsi |
|---:|---:|---:|---:|---:|---:|---:|---|
| 2021 | 2.485.452,78 | 1.428.638,26 | 9.096.500 | 80,90 | 735.906,85 | 1,94 | RESMI |
| 2022 | 2.688.159,74 | 1.545.154,22 | 9.206.260 | 80,88 | 744.602,31 | 2,08 | RESMI |
| 2023 | 2.757.898,19 | 1.585.239,88 | 9.313.990 | 81,36 | 757.786,23 | 2,09 | RESMI |
| 2024 | 2.791.347,53 | 1.604.466,56 | 9.419.590 | 79,20 | 746.031,53 | 2,15 | RESMI |
| 2025 | 3.252.627,27 | 1.869.610,15 | 9.522.900 | 79,20 | 754.213,68 | 2,48 | ASUMSI (dari 2024) |

**Temuan khusus CSV produksi:** Baris agregat `1800` tahun `2021` tertulis `285453` (hilang digit `2` di depan dari `2.485.453`), dan tahun 2022–2025 dibulatkan ke bilangan bulat. Sistem wajib mengabaikan baris `1800` dan selalu menghitung agregat provinsi dari 15 wilayah analisis.

**Status Kesiapan Data per Domain:**
- **Siap langsung di-seed dan dihitung:** Master 15 wilayah + geometri batas (`batas_kabupaten_lampung.geojson`), periode 2021–2025, sumber data resmi & tautan terbuka, produksi GKG 2021–2025, penduduk 2021–2025, konsumsi 2021–2025, luas baku sawah April 2025, parameter konversi `0.5748` (`v1.0`), perhitungan `hasil_neraca` 2021–2025, dan produktivitas relatif 2025 (P6).
- **Siap metadata dengan keterbatasan eksplisit:** 9 titik baseline `fasilitas` (`Gudang Campang Raya` dan `Pelabuhan Panjang` memiliki koordinat terverifikasi dari `titik_fasilitas_distribusi_beras.geojson`; `Gudang Mulang Maya` mencatat alternatif koordinat Kancab Lampung Utara dari `neraca_beras.qgs`; 7 gudang lain disimpan lengkap metadata/statusnya dengan `geom = NULL` / status `MENUNGGU_KOORDINAT_DIGITASI` hingga file GeoJSON/koordinat tim diunggah melalui modul admin — tidak ada koordinat fiktif yang dibuat).
- **Tertunda / Pending secara metodologis & data:**
  - **P4 (Skor Ketahanan Beras):** Menunggu penetapan bobot 4 kriteria, metode normalisasi, periode acuan, dan batas kelas rendah/sedang/tinggi (`OD-01`, `OD-14`). Modul konfigurasi model & versi disiapkan dengan status `DRAFT / MENUNGGU_PENETAPAN`.
  - **Aksesibilitas Jaringan Jalan (`hasil_aksesibilitas`):** Menunggu penetapan titik asal wilayah (`OD-02`), aturan kelas jalan/konektivitas (`OD-03`), koordinat 7 gudang Bulog, dan file jaringan jalan Geofabrik/hasil routing QGIS. Ditampilkan dengan status jujur `BELUM_DIHITUNG` tanpa mengganti dengan jarak garis lurus.
  - **Periode 2026:** Belum ada dataset lengkap; disediakan mekanisme import CSV transaksional dengan label wajib `SIMULASI` dan validasi ketat (15 kode unik, tolak duplikat, tolak `1800`).

---

## 5. Konflik dan Keputusan Metodologis Terbuka

1. **Konflik draft lama (26 Nov) vs laporan final (2 Des):**
   - Jumlah fasilitas: draft lama 12 titik (4 gudang + 8 pelabuhan) vs laporan final **9 titik** (8 gudang Bulog + 1 Pelabuhan Panjang) [`OD-04`]. **Keputusan:** ikuti laporan final 9 titik.
   - Angka konsumsi & produksi: draft lama memakai `81,54` dan angka bulat vs laporan final `80,90 / 80,88 / 81,36 / 79,20 / 79,20` dan desimal terverifikasi [`point_laporan.md`]. **Keputusan:** ikuti laporan final.
   - Kriteria P4: usulan awal menyebut 3 komponen (`neraca, tren, aksesibilitas`), sedangkan `point_laporan.md` / `SRS.md` menyebut **4 kandidat komponen** (`neraca, tren produksi, produktivitas relatif sawah, jarak fasilitas`) [`OD-14`]. **Keputusan:** sediakan 4 kandidat kriteria pada konfigurator P4 dengan status `MENUNGGU_PENETAPAN`.
2. **Keputusan terbuka SRS Bagian 15.1 yang tetap ditandai pending pada sistem:**
   - `OD-01`: Bobot, normalisasi, periode acuan, dan batas kelas P4.
   - `OD-02`: Titik asal per kabupaten/kota untuk routing (ibu kota, centroid, atau point-on-surface).
   - `OD-03`: Kelas jalan, konektivitas, dan apakah waktu tempuh akan dimodelkan (saat ini waktu tempuh **dilarang** ditampilkan).
   - `OD-05`: Status operasional `Gudang Mulang Maya` dan ketidakpastian titik perkiraan `Gudang Ganjar Agung`.
   - `OD-08` & `OD-09`: Verifikasi primer BPS untuk faktor `0.5748` dan rincian kabupaten/kota 2025.
   - `OD-11`: URL bukti primer masing-masing fasilitas dan tautan unduhan spesifik SIMOTANDI, serta file `fasilitas_distribusi_beras.geojson` untuk koordinat 7 gudang Bulog.
   - `OD-13`: Data simulasi/resmi 2026 lengkap (15 wilayah).

---

## 6. Cakupan Requirement SRS yang Dikerjakan

Seluruh requirement `SRS.md` v1.0 dipetakan ke implementasi bertahap:
- **Fungsional Penuh (Tahap 1–5):** `FR-01` s.d. `FR-06`, `FR-08` s.d. `FR-16`, `FR-20` s.d. `FR-32`, `FR-35`, `FR-36`.
- **Fungsional dengan Status Pending Terkendali (sesuai aturan SRS):** `FR-07`, `FR-33`, `FR-34` (modul P4 lengkap dengan versi, validasi bobot=1, dan status `Menunggu penetapan` hingga disahkan); `FR-17`, `FR-18`, `FR-19` (skema, API, import hasil routing/rute GeoJSON, dan UI aksesibilitas lengkap dengan status `Belum dihitung / Menunggu konfigurasi jaringan` hingga hasil routing tervalidasi diimpor).
- **Aturan Bisnis & Penerimaan:** `BR-01` s.d. `BR-07`, `NFR-01` s.d. `NFR-18`, dan verifikasi terhadap `AT-01` s.d. `AT-20`.
