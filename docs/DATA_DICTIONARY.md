# DATA DICTIONARY — SIPANDA WEBGIS

## 1. Unit Analisis Wilayah (`wilayah`)
Tepat 15 kabupaten/kota Provinsi Lampung dengan kode BPS/administrasi resmi (`1801`–`1813`, `1871`, `1872`). Kode `1800` (agregat Provinsi Lampung pada CSV sumber) dan poligon `Danau` (`18-88` pada berkas GeoJSON mentah) dikeluarkan secara permanen dari unit analisis.

## 2. Variabel dan Rumus Inti

| Nama Variabel | Tabel / Sumber | Satuan | Rumus / Definisi | Catatan & Status |
|---|---|---|---|---|
| `produksi_gkg_ton` | `produksi_padi` (Satu Data Lampung) | ton GKG | Produksi padi Gabah Kering Giling per kab/kota per tahun | `RESMI` (2021–2025). Kolom X/Y CSV diabaikan; rincian 2025 kab/kota belum dicocokkan satu per satu dengan BPS. |
| `jumlah_jiwa` | `penduduk` (BPS SP2020 via Bappeda) | jiwa | Proyeksi penduduk per kab/kota per tahun | `RESMI` (2021–2025). Total 15 kab/kota cocok dengan total provinsi. |
| `konsumsi_kg` | `konsumsi_perkapita` (Satu Data Lampung) | kg/kapita/tahun | Konsumsi beras tingkat provinsi diterapkan seragam ke 15 wilayah | `RESMI` (2021: 80,90; 2022: 80,88; 2023: 81,36; 2024: 79,20); `ASUMSI` (2025: 79,20 dari 2024). |
| `FAKTOR_KONVERSI_GKG_BERAS` | `parameter_perhitungan` | rasio | `0,5748` (`v1.0-bps`) | Parameter awal proyek dari perbandingan data BPS; belum ditautkan ke dokumen resmi konversi spesifik (`OD-08`). |
| `produksi_beras_ton` | `hasil_neraca` | ton beras | `produksi_gkg_ton × 0,5748` | `ESTIMASI`. |
| `kebutuhan_ton` | `hasil_neraca` | ton beras | `jumlah_jiwa × konsumsi_kg ÷ 1.000` | `ESTIMASI` (menggunakan `ASUMSI` konsumsi pada 2025). |
| `neraca_ton` | `hasil_neraca` | ton beras | `produksi_beras_ton − kebutuhan_ton` | `ESTIMASI`; bukan stok fisik gudang maupun volume perdagangan aktual. |
| `rasio` | `hasil_neraca` | rasio (tanpa satuan) | `produksi_beras_ton ÷ kebutuhan_ton` | `Defisit` bila `< 1`; `Non-defisit` bila `≥ 1`. Null/`INVALID` bila `kebutuhan_ton <= 0`. |
| `luas_baku_ha` | `luas_sawah` (Kementan SIMOTANDI Ed. 214) | hektare (ha) | Luas baku sawah snapshot 7–22 April 2025 | `RESMI` (statis satu periode; total 15 kab/kota = 363.869 ha). |
| `produktivitas_relatif` | Turunan 2025 (P6) | ton GKG/ha | `produksi_gkg_ton (2025) ÷ luas_baku_ha` | Indikator relatif dari 2 sumber berbeda; bukan produktivitas agronomis resmi berbasis luas panen. |
| `jarak_km` | `hasil_aksesibilitas` | kilometer (km) | Jarak jaringan jalan OSM (trunk/primary/secondary) + offset lurus dari centroid kabupaten/kota ke fasilitas terdekat | Status `TERHITUNG` (15 wilayah × 2 jenis fasilitas) dari hasil analisis QGIS (`kabkota_neraca_akses.geojson`). Tanpa waktu tempuh. |
| `nilai_skor` & `kelas` | `hasil_skoring` (`P4`) | skor `0–1` & ordinal (`Rendah`, `Sedang`, `Tinggi`) | Indeks ketahanan beras berbobot (rasio `0,40`; aksesibilitas `0,30` mode gudang `0,5`; produktivitas `0,15`; tren `0,15`) | Status `DISETUJUI` (`v1.0-final`, berbasis data 2025 & tren 2021–2025); batas kelas `< 0,47`, `0,47 – < 0,66`, `≥ 0,66` (sebaran 2 Rendah, 7 Sedang, 6 Tinggi). |

## 3. Klasifikasi & Palet Peta P4, P5, P6 (Diselaraskan dengan QGIS)

### P5 — Rasio Ketersediaan terhadap Kebutuhan (Manual 5 Kelas Tetap)

| Kelas | Interval Rasio | Makna Tampilan | Warna Fill (QGIS) | Garis Batas |
|---:|---|---|---:|---|
| 1 | `< 1` | Defisit estimasi | `#EFF3FF` | `#B91C1C` (putus-putus tegas pada batas 1) |
| 2 | `1 – < 1,5` | Dekat kebutuhan / surplus estimasi terbatas | `#BDD7E7` | `#1E3A5F` |
| 3 | `1,5 – < 3` | Surplus estimasi sedang | `#6BAED6` | `#1E3A5F` |
| 4 | `3 – < 6` | Surplus estimasi tinggi | `#3182BD` | `#0F172A` |
| 5 | `≥ 6` | Surplus estimasi sangat tinggi | `#08519C` | `#0F172A` |

### P4 — Kelas Ketahanan Beras Berbobot (Data 2025)

| Kelas | Interval Skor | Warna Fill (QGIS) | Garis Batas |
|---|---|---|---|
| `Rendah` | `< 0,47` | `#FFF5EB` | `#9A3412` |
| `Sedang` | `0,47 – < 0,66` | `#FD9243` | `#7C2D12` |
| `Tinggi` | `≥ 0,66` | `#7F2704` | `#431407` |

### P6 — Produktivitas Relatif Lahan Sawah 2025 (Jenks 5 Kelas, Versi Koreksi)

| Kelas | Interval (ton GKG/ha) | Warna Fill (QGIS) |
|---:|---|---|
| 1 | `5,69` | `#EDF8FB` |
| 2 | `> 5,69 – 7,67` (`7,17 – 7,67`) | `#B3CDE3` |
| 3 | `> 7,67 – 9,09` (`8,17 – 9,09`, termasuk Tanggamus `9,09`) | `#8C96C6` |
| 4 | `> 9,09 – 10,93` (`9,53 – 10,93`) | `#8856A7` |
| 5 | `> 10,93 – 12,98` (`11,70 – 12,98`) | `#810F7C` |

## 4. Label Status Epistemik

- **`RESMI`**: Diambil dari sumber resmi yang didokumentasikan (`2021–2024` penuh, produksi & penduduk `2025`, luas sawah April `2025`).
- **`ASUMSI`**: Nilai pengganti/ekstrapolasi eksplisit (konsumsi `2025 = 79,20` dari `2024`).
- **`SIMULASI`**: Output skenario konsumsi atau periode demo non-resmi (misal demo `2026`).
- **`DRAFT`**: Data impor belum lengkap (< 15 wilayah) atau belum disahkan untuk tampilan publik.
- **`INVALID`**: Data gagal validasi atau kondisi pembagi nol; tidak pernah dipakai dalam kalkulasi publik.
- **`ESTIMASI`**: Melekat pada seluruh keluaran neraca beras karena keterbatasan susut, benih, pakan, dan perdagangan antarwilayah.
