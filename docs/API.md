# API SPECIFICATION — SIPANDA WEBGIS

Seluruh endpoint berada di bawah prefix `/api` dan mengembalikan JSON (`application/json`) kecuali unduhan CSV (`text/csv`). Endpoint mutasi dilindungi CSRF (`X-CSRF-TOKEN`) dan autentikasi sesi Laravel untuk peran admin.

---

## 1. Endpoint Publik

| Metode & Endpoint | Fungsi | Parameter / Payload | Respons Inti |
|---|---|---|---|
| `GET /api/config` | Konfigurasi peta OSM, kelas P5, parameter konversi aktif, keterbatasan | — | `map`, `p5_classes`, `conversion_parameter`, `caveats` |
| `GET /api/periods` | Daftar periode berstatus `TERBIT` untuk slider & dropdown | — | `periods[]` (`tahun`, `status_periode`, `is_simulasi`, `konsumsi_kg`, `status_konsumsi`), `default_year` |
| `GET /api/dashboard` | Ringkasan provinsi, 15 wilayah, tren tahunan 2021–terbaru | `?year={tahun}` | `metadata`, `summary` (agregat 15 wilayah), `regions[15]`, `provincial_trend[]`, `caveats` |
| `GET /api/maps/boundaries` | Layer P1 batas 15 kabupaten/kota + `point_on_surface` | — | GeoJSON `FeatureCollection` (EPSG:4326) + `metadata` |
| `GET /api/maps/roads` | Layer vektor jalan utama P1 (`ruas_jalan`) | — | GeoJSON `FeatureCollection` + `metadata.available` |
| `GET /api/maps/facilities` | Layer P2 fasilitas distribusi baseline (9 titik) | — | GeoJSON `FeatureCollection` (titik berkoordinat) + `facilities[9]` lengkap |
| `GET /api/maps/ratio` | Layer P5 koroplet rasio 5 kelas manual tetap | `?year={tahun}` | GeoJSON `FeatureCollection` + `metadata.classes` |
| `GET /api/maps/production` | Layer P3 simbol proporsional produksi GKG pada `point_on_surface` | `?year={tahun}` (default `2025`) | GeoJSON `Point` `FeatureCollection` + `reference_values` |
| `GET /api/maps/productivity` | Layer P6 produktivitas relatif 2025 (Jenks 5 kelas) | — | GeoJSON `FeatureCollection` + `metadata.classes` + peringatan relatif |
| `GET /api/maps/scoring` | Status layer P4 kelas ketahanan beras | — | `approved: false`, `status: MENUNGGU_PENETAPAN`, 4 kriteria kandidat |
| `GET /api/regions/{kode}/detail` | Detail 1 wilayah (`1801`–`1813`, `1871`, `1872`; `1800` ditolak 400) | `?year={tahun}` | `wilayah`, `indikator`, `produktivitas_relatif_2025`, `aksesibilitas`, `fasilitas_dalam_wilayah`, `trend[]` |
| `GET /api/regions/{kode}/trend` | Runtun waktu & indeks produksi (`2021 = 100`) per wilayah | — | `series[]` |
| `GET /api/trends/compare` | Perbandingan multi-wilayah lintas tahun | `?codes=1805,1804,...` | `years[]`, `regions[]` |
| `GET /api/accessibility` | Hasil jarak jaringan jalan ke Bulog & pelabuhan | `?region={kode}` (opsional) | `status` (`BELUM_DIHITUNG`/`TERSEDIA`), `open_decisions[]`, `regions[15]` |
| `GET /api/datasets` | Katalog `Daftar Data` sumber terbuka & keterbatasan | — | `datasets[]`, `required_open_count`, `caveats` |
| `GET /api/search` | Pencarian wilayah & fasilitas SIPANDA | `?q={kata_kunci}` | `regions[]`, `facilities[]` |
| `GET /api/scenarios` | Daftar skenario konsumsi tersimpan | — | `scenarios[]` |
| `POST /api/scenarios` | Hitung simulasi konsumsi (opsional simpan tanpa mengubah baseline) | `{"year":2025,"konsumsi_kg":92.4,"nama_skenario":"...","simpan":true}` | `label: "SIMULASI"`, `summary_baseline`, `summary_skenario`, `regions[15]`, `geojson` |
| `GET /api/export/balance.csv` | Ekspor tabel neraca atau skenario ke CSV UTF-8 beserta provenance | `?year={tahun}&konsumsi_kg={opsional}` | `text/csv` dengan baris header `#` status `ESTIMASI`/`ASUMSI`/`SIMULASI` |

---

## 2. Endpoint Autentikasi & Admin

| Metode & Endpoint | Akses | Fungsi |
|---|---|---|
| `POST /api/auth/login` | Publik | Login sesi administrator (`username`, `password`) |
| `POST /api/auth/logout` | Sesi | Keluar dari sesi administrator |
| `GET /api/auth/me` | Publik | Memeriksa status sesi pengguna aktif |
| `GET /api/admin/overview` | `admin` / `admin_data` | Ringkasan periode (`TERBIT` & `DRAFT`), batch impor, audit log, parameter, fasilitas, sumber, model P4 |
| `GET /api/admin/templates/{type}` | `admin` / `admin_data` | Unduh template CSV UTF-8 (`produksi_padi`, `penduduk`, `konsumsi_perkapita`, `luas_sawah`, `aksesibilitas`) |
| `POST /api/admin/imports/preview` | `admin` / `admin_data` | Pratinjau & validasi CSV tanpa menulis ke database |
| `POST /api/admin/imports` | `admin` / `admin_data` | Simpan data CSV valid secara transaksional sebagai `DRAFT` |
| `GET /api/admin/periods/{tahun}/inputs` | `admin` / `admin_data` | Muat struktur 15 wilayah + nilai tersimpan / referensi 2025 untuk formulir input web |
| `POST /api/admin/periods/manual-input` | `admin` / `admin_data` | Simpan input formulir web 15 wilayah (`DRAFT` atau langsung `TERBIT` jika lengkap) |
| `POST /api/admin/periods/{tahun}/publish` | `admin` / `admin_data` | Validasi kelengkapan 15 wilayah, hitung `hasil_neraca`, dan publikasikan periode |
| `PUT /api/admin/facilities/{fasilitasId}` | `admin` / `admin_data` | Perbarui koordinat, status verifikasi, status aktif, catatan, & URL bukti + audit log |
| `POST /api/admin/facilities/import-geojson` | `admin` / `admin_data` | Impor batch koordinat GeoJSON untuk 9 fasilitas baseline |
| `POST /api/admin/roads/import-geojson` | `admin` / `admin_data` | Impor layer GeoJSON jaringan jalan OSM (`ruas_jalan`) |
| `PUT /api/admin/parameters/{parameterId}` | `admin` / `admin_data` | Buat versi baru parameter konversi + opsional hitung ulang + audit log |
| `POST /api/admin/sources` / `PUT /api/admin/sources/{id}` | `admin` / `admin_data` | Tambah / ubah metadata sumber data + audit log |
| `POST /api/admin/scoring-models` | `admin` / `admin_metode` (`izin_metode`) | Buat versi baru model skor P4; validasi 4 kriteria & total bobot = 1 |
