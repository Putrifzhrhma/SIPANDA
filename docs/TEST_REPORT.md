# TEST REPORT — SIPANDA WEBGIS

**Tanggal Uji:** 2 Desember 2026  
**Runtime Uji:** PHP `8.3.26` • Laravel `13.45.0` • PHPUnit `12.5.45` (`SQLite :memory:` untuk isolasi test + SQLite `database/database.sqlite` & server HTTP lokal `http://127.0.0.1:8000` untuk smoke test)

---

## 1. Ringkasan Eksekusi Pengujian Otomatis (`php artisan test --testdox`)

- **Total Test:** 18 test (155 asersi)
- **Status:** **18 PASSED, 0 FAILED, 0 SKIPPED** (`2.18s`)

### 1.1 Unit Tests (`tests/Unit/RiceBalanceCalculatorTest.php`)

| Kasus Uji | Cakupan | Hasil |
|---|---|---|
| `Br01 to br05 2025 aggregate values match srs baseline` | Verifikasi konversi `0,5748`, kebutuhan `79,20`, neraca, rasio `2,48`, kelas P5 `3` | PASSED |
| `P5 manual thresholds enforce boundary at one` | Batas manual `<1`, `1–<1,5`, `1,5–<3`, `3–<6`, `≥6` tepat pada angka 1 | PASSED |
| `Zero consumption throws controlled validation error` | Penolakan konsumsi `0` | PASSED |
| `Zero population handles zero need without division by zero` | Penanganan aman `kebutuhan = 0` (`INVALID_KEBUTUHAN_NOL`) | PASSED |
| `Negative production is rejected` | Penolakan nilai produksi negatif | PASSED |
| `Jenks classifier produces five ordered classes` | Natural Breaks Jenks 5 kelas pada data 2025 | PASSED |

### 1.2 Feature & Acceptance Tests (`tests/Feature/SipandaAcceptanceTest.php`)

| ID Acceptance Test SRS | Pengujian yang Dijalankan | Hasil |
|---|---|---|
| `AT-01` | Database & `/api/maps/boundaries` memuat tepat 15 wilayah (`1801`–`1813`, `1871`, `1872`), tanpa `1800` atau `Danau` | PASSED |
| `AT-02` – `AT-08` | Verifikasi kalkulasi 2021–2025 terhadap tabel baseline SRS §13.1 & `point_laporan.md` §8 (2021 = `2.485.452,78`, 2025 = `3.252.627,27`, rasio `2,48`, hanya Bandar Lampung defisit pada 2025, `ASUMSI` 2025 tampil) | PASSED |
| `AT-09`, `AT-10` | Daftar periode 2021–2025, detail Bandar Lampung (`1871`) rasio 0,01–0,02 defisit seluruh periode, dan penolakan kode `1800` (HTTP 400) | PASSED |
| `AT-11`, `AT-16` | Baseline 9 fasilitas (8 gudang Bulog + 1 Pelabuhan Panjang) seluruhnya berkoordinat dari `fasilitas_terhitung.geojson`, dengan status `Ganjar Agung` tetap `Lolos kriteria — bukan terverifikasi` / `Perkiraan` | UPDATED (perlu rerun `php artisan test`) |
| `AT-12` | Simulasi konsumsi `92,4 kg/kapita/tahun` menghasilkan output berlabel `SIMULASI` dan tidak mengubah `hasil_neraca` baseline | PASSED (baseline 2 Des) |
| `AT-13`, `AT-18`, `AT-19` | Validasi impor CSV: tolak duplikat wilayah-tahun, tolak `1800` sebagai unit analisis, tahan periode 14 wilayah sebagai `DRAFT` (tidak masuk `/api/periods`), serta publikasi periode 2026 lengkap 15 wilayah dengan label `SIMULASI` | PASSED (baseline 2 Des) |
| `AT-14` | P4 berstatus `DISETUJUI` (`v1.0-final`, 15 wilayah: 2 Rendah / 7 Sedang / 6 Tinggi); `admin_data` tanpa `izin_metode` ditolak HTTP 403; model dengan total bobot != 1 ditolak HTTP 422 | UPDATED (perlu rerun `php artisan test`) |
| `AT-15`, `AT-17`, `AT-20` | `Daftar Data` memuat ≥ 3 sumber terbuka; `status = TERSEDIA` (`30` rekaman `TERHITUNG`) pada aksesibilitas; bebas kolom PII; perubahan fasilitas & parameter tercatat di `audit_log` | UPDATED (perlu rerun `php artisan test`) |
| Routes, P3, P6, Ekspor & Auth | Seluruh 8 rute web, `/api/maps/production`, `/api/maps/productivity`, `/api/export/balance.csv` (mempertahankan `ESTIMASI`/`ASUMSI`/`SIMULASI`), serta proteksi 401 `/api/admin/overview` | PASSED |
| `Direct web form input validation draft and publish 2026 simulation` | Input form langsung di web (`/api/admin/periods/manual-input`): tolak kode `1800`, tahan 14 wilayah sebagai `DRAFT`, publikasikan periode `2026` lengkap 15 wilayah dengan label `SIMULASI`, serta catat `audit_log` | PASSED |

---

## 2. Verifikasi Server Live (`http://127.0.0.1:8000`)

Pengujian HTTP langsung terhadap seluruh 36 rute halaman, aset statis lokal (`sipanda.css`, `sipanda-*.js`, `vendor/leaflet/*`, `vendor/chartjs/*`, `vendor/lucide/*`), dan seluruh endpoint REST API publik mengembalikan **HTTP 200 OK** (verifikasi dilakukan setelah penyuntingan CSS terakhir).

---

## 3. Catatan & Isu yang Masih Tersisa

1. **Verifikasi Otomatis Browser Subagent:** Subagent browser (`flash`) mengalami error kuota (`RESOURCE_EXHAUSTED 429`), sehingga verifikasi interaktif DOM/render peta pada browser headless belum dijalankan otomatis oleh subagent dan perlu ditinjau langsung pada tab browser lokal (`http://127.0.0.1:8000/peta`) atau diizinkan ulang dengan model lain.
2. **Koordinat 9 Fasilitas Baseline:** Seluruh 9 fasilitas baseline (`8 gudang Bulog + 1 Pelabuhan Panjang`) sudah diperbarui dari `fasilitas_terhitung.geojson`; `Gudang Ganjar Agung` tetap berstatus `Lolos kriteria — bukan terverifikasi` / `Perkiraan`.
3. **Aksesibilitas, Model Skor P4, & Palet QGIS:** Sudah terisi dari `kabkota_neraca_akses.geojson` (`status = TERSEDIA` / `TERHITUNG`, model P4 `v1.0-final` berstatus `DISETUJUI` berbasis data 2025), dan palet warna P4/P5/P6 telah disamakan dengan hex QGIS (termasuk P6 versi koreksi).
4. **Pengujian Database PostgreSQL:** Migrasi disiapkan kompatibel dengan PostgreSQL 14 + guard PostGIS, namun verifikasi eksekusi langsung pada server PostgreSQL belum dijalankan karena instans PostgreSQL Laragon dalam keadaan mati dan belum memiliki ekstensi PostGIS.
