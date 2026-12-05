# SIPANDA — Sistem Informasi Pangan dan Distribusi Beras Provinsi Lampung

Aplikasi WebGIS berbasis **Spatial Decision Support System (SDSS)** untuk analisis estimasi neraca beras, perbandingan antar-kabupaten/kota (15 wilayah) dan antar-tahun (2021–2025 serta periode baru tervalidasi), katalog fasilitas distribusi baseline (9 titik), produktivitas relatif sawah (2025), serta simulasi konsumsi per kapita.

> **Status Data & Metodologi:** Hasil neraca merupakan **estimasi** (bukan stok fisik). Konsumsi 2025 menggunakan angka 2024 (`79,20 kg/kapita/tahun`) sebagai **ASUMSI**. Data koordinat 9 fasilitas baseline, jarak jaringan jalan OSM + offset lurus (**Aksesibilitas**), model skor ketahanan beras **P4** (`v1.0-final`, berbasis data 2025), serta palet warna P4/P5/P6 telah diselaraskan dengan hasil analisis dan layout QGIS kelompok SI-04 (termasuk P6 versi koreksi).

---

## Prasyarat Lingkungan

- PHP `8.3+` (dengan ekstensi `pdo_sqlite` dan/atau `pdo_pgsql`, `mbstring`)
- Composer `2.x`
- SQLite3 (default siap pakai) atau PostgreSQL `14+` (+ ekstensi PostGIS opsional)

---

## Cara Menjalankan di Lokal

1. Pastikan berada di root workspace (`d:\SIG TUGAS\SIG WEB`).
2. Salin `.env.example` menjadi `.env` jika belum ada, dan pastikan `APP_KEY` terisi:
   ```sh
   php artisan key:generate
   ```
3. Siapkan database SQLite dan jalankan migrasi + seeder tervalidasi:
   ```sh
   php artisan migrate:fresh --seed
   ```
   *(Untuk PostgreSQL, ubah `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` pada `.env` sebelum menjalankan perintah di atas.)*
4. Jalankan server pengembangan lokal:
   ```sh
   php artisan serve --host=127.0.0.1 --port=8000
   ```
5. Buka di browser: `http://127.0.0.1:8000` (Dashboard) atau `http://127.0.0.1:8000/peta` (Peta Interaktif).

---

## Akun Administrator Default (Lingkungan Lokal/Demo)

- **Admin penuh (Data + Metode):** username `admin`, sandi bawaan seeder `SipandaAdmin2026!` (dapat diatur via variabel `SIPANDA_SEED_ADMIN_PASS` saat seeding; tersimpan dalam bentuk hash bcrypt).
- **Admin Data (tanpa izin metode P4):** username `admin_data`, sandi `SipandaAdmin2026!`.

> Jangan gunakan sandi default pada lingkungan produksi. Ubah `SIPANDA_SEED_ADMIN_PASS` sebelum deployment.

---

## Pengujian Otomatis

Jalankan seluruh unit test dan acceptance test (`AT-01` s.d. `AT-20`):

```sh
php artisan test
```

---

## Dokumentasi Proyek

- [Audit Proyek Awal](docs/PROJECT_AUDIT.md)
- [Rencana Implementasi](docs/IMPLEMENTATION_PLAN.md)
- [Arsitektur Aplikasi](docs/ARCHITECTURE.md)
- [Skema & Migrasi Database](docs/DATABASE.md)
- [Spesifikasi REST API](docs/API.md)
- [Kamus Data & Aturan Epistemik](docs/DATA_DICTIONARY.md)
- [Laporan Pengujian](docs/TEST_REPORT.md)
- [Catatan Perubahan](CHANGELOG.md)
