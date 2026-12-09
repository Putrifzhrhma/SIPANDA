---
title: "Software Requirements Specification (SRS) SIPANDA WebGIS"
version: "1.0"
status: "Draft lengkap untuk review; keputusan metodologis tertentu masih terbuka"
date: "2026-12-02"
language: "id-ID"
---

# SOFTWARE REQUIREMENTS SPECIFICATION (SRS)

# SIPANDA

**Sistem Informasi Pangan dan Distribusi Beras Provinsi Lampung**  
**Analisis Neraca Beras dan Aksesibilitas Distribusi Antarkabupaten di Provinsi Lampung Berbasis WebGIS**  
Versi 1.0 — Baseline kebutuhan sistem  
2 Desember 2026

> **Status dokumen:** Dokumen kerja untuk ditinjau dan disahkan oleh pemilik proyek/kelompok dan dosen pengampu. Nama SIPANDA masih merupakan nama kerja/usulan.

## Petunjuk penting untuk AI agent dan pengembang

Dokumen ini adalah baseline kebutuhan produk. Saat memperbaiki, memperluas, atau meng-upgrade SIPANDA, AI agent/pengembang wajib membaca `SRS.md` dan `design.md` terlebih dahulu dan menjaga aturan berikut.

1. **Jangan mengubah ruang lingkup ilmiah tanpa persetujuan.** Wilayah studi tetap Provinsi Lampung dengan 15 kabupaten/kota; unit analisis bukan desa.
2. **Jangan mengubah angka sumber secara diam-diam.** Jangan membuat data, koordinat, URL bukti, bobot, kelas, hasil jarak, atau nilai 2026 yang tidak diberikan/terverifikasi.
3. **Gunakan kode wilayah untuk join.** Unit analisis adalah kode 1801–1813, 1871, dan 1872. Kode 1800 adalah agregat provinsi dan tidak boleh diperlakukan sebagai kabupaten/kota atau dijumlahkan bersama 15 wilayah.
4. **Abaikan kolom X/Y CSV produksi sampai format koordinatnya dikonfirmasi.** Geometri wilayah berasal dari dataset batas administrasi, bukan dari angka X/Y CSV yang saat ini format desimalnya meragukan.
5. **Baseline digitasi fasilitas adalah 9 titik, bukan 12.** Rinciannya 8 gudang Bulog dan 1 pelabuhan Panjang. Simpan status verifikasi dan catatan lokasi apa adanya.
6. **Pertahankan label epistemik.** Hasil neraca adalah estimasi; konsumsi 2025 adalah asumsi dari nilai 2024; data demo 2026 harus berlabel SIMULASI bila bukan data resmi.
7. **Jangan menerbitkan P4 sebagai hasil final sebelum model disahkan.** Empat kandidat indikator tersedia, tetapi bobot, normalisasi, periode acuan, dan batas kelas belum final.
8. **Jangan menyebut aksesibilitas selesai sebelum analisis jaringan benar-benar dihitung.** Titik asal wilayah, aturan jaringan, snapping, kelas jalan, dan versi jaringan harus terdokumentasi.
9. **Pisahkan data sumber, hasil turunan, dan skenario.** Perubahan parameter atau skenario tidak boleh menimpa data resmi maupun menghapus hasil historis tanpa audit.
10. **Semua perubahan harus dapat ditelusuri.** Perbarui dokumentasi, migrasi database bila ada, uji penerimaan, dan catatan perubahan setiap kali kontrak data atau perilaku sistem berubah.

### Urutan otoritas ketika ada konflik

1. Instruksi eksplisit terbaru dari pemilik proyek yang sudah dikonfirmasi.
2. SRS versi terbaru yang telah disetujui.
3. `point_laporan.md` versi/status terbaru untuk fakta dan angka penelitian yang telah final.
4. `Pasted markdown(1).md` untuk ketentuan tugas/ringkasan awal; jika bertentangan dengan laporan final terbaru, gunakan laporan final dan catat rekonsiliasinya.
5. CSV dan berkas sumber sebagai data mentah; jangan menganggap nilai agregat/koordinat mentah benar tanpa validasi.
6. Rekomendasi desain dalam `design.md` tidak boleh mengubah rumus, definisi indikator, atau keputusan metodologis.

### Alur wajib sebelum melakukan upgrade

- Baca kedua dokumen Markdown ini dan periksa struktur kode/database yang benar-benar ada.
- Identifikasi requirement ID, tabel, endpoint, dan komponen yang terdampak.
- Jelaskan perubahan sebagai perubahan perilaku/data, bukan sekadar perubahan tampilan.
- Buat migrasi yang aman dan kompatibel; jangan menghapus kolom atau data lama secara langsung.
- Jalankan validasi data, unit/integration tests, dan acceptance tests terkait.
- Perbarui SRS/design/API/ERD bila kontraknya berubah.
- Catat perubahan, asumsi baru, serta keputusan yang masih membutuhkan persetujuan.

**Larangan keras:** jangan mengisi kekosongan data dengan tebakan; jangan mengarang sumber; jangan menyederhanakan peta sampai simbolisasinya bertentangan dengan tingkat pengukuran; jangan mengganti arsitektur atau stack tanpa alasan teknis dan persetujuan; jangan mengubah data asli ketika pengguna menjalankan simulasi.

---

SOFTWARE REQUIREMENTS
SPECIFICATION

SIPANDA

Sistem Informasi Pangan dan Distribusi Beras Provinsi Lampung

Analisis Neraca Beras dan Aksesibilitas Distribusi Antarkabupaten
di Provinsi Lampung Berbasis WebGIS

Versi 1.0  |  Baseline kebutuhan sistem
2 Desember 2026

DOKUMEN KERJA — memerlukan validasi pemilik proyek dan dosen pembimbing


# KENDALI DOKUMEN

| Elemen | Keterangan |
| --- | --- |
| Nama dokumen | Software Requirements Specification (SRS) SIPANDA WebGIS |
| Versi | 1.0 — Baseline awal, disusun dari bahan proyek per 2 Desember 2026 |
| Status | Draft lengkap untuk ditinjau; sejumlah keputusan metodologis masih terbuka |
| Nama sistem | SIPANDA (nama kerja/usulan, belum dinyatakan sebagai nama final) |
| Wilayah / unit analisis | Provinsi Lampung / 15 kabupaten-kota |
| Rentang data awal | 2021–2025 (5 periode tahunan) |
| Platform | Aplikasi web responsif berbasis WebGIS |
| Pemilik keputusan/pengguna sasaran | Perum Bulog Kanwil Lampung; Dinas Ketahanan Pangan, Tanaman Pangan, dan Hortikultura Provinsi Lampung; Bappeda Provinsi Lampung |
| Acuan utama | Pasted markdown(1).md; point_laporan.md; produksi-tanaman-padi-ton (1).csv; ketentuan tugas yang diberikan di percakapan |


## Riwayat perubahan

| Versi | Tanggal | Perubahan |
| --- | --- | --- |
| 1.0 | 2 Desember 2026 | Penyusunan SRS berdasarkan laporan terakhir, ringkasan keputusan proyek, ketentuan tugas, dan audit CSV produksi. |


## Persetujuan

| Peran | Nama | Status persetujuan | Tanggal |
| --- | --- | --- | --- |
| Pemilik proyek / perwakilan kelompok | Belum diisi | Menunggu review | — |
| Dosen pembimbing / pengampu | Belum diisi | Menunggu review | — |
| Pengembang sistem | Belum diisi | Menunggu review | — |

| Catatan status dokumen / Dokumen ini mengubah keputusan yang sudah ditetapkan dalam point_laporan.md menjadi kebutuhan sistem yang dapat diuji. Hal yang belum diputuskan—khususnya bobot dan kelas skor P4, titik asal routing, serta URL bukti beberapa fasilitas—ditandai sebagai keputusan terbuka; dokumen tidak menganggap hasil analisis tersebut sudah tersedia. |
| --- |


# DAFTAR ISI / PETA DOKUMEN

- 1. Pendahuluan
- 2. Gambaran Umum Sistem
- 3. Data, Sumber, dan Hasil Audit
- 4. Aktor dan Proses Bisnis
- 5. Kebutuhan Fungsional
- 6. Aturan Bisnis dan Spesifikasi Analisis
- 7. Spesifikasi Peta dan Visualisasi
- 8. Kebutuhan Antarmuka Eksternal
- 9. Kebutuhan Nonfungsional
- 10. Persyaratan Data dan Rancangan Database
- 11. Rancangan ERD
- 12. Antarmuka dan Alur Pengguna
- 13. Kriteria Penerimaan dan Pengujian
- 14. Matriks Ketertelusuran
- 15. Risiko, Asumsi, dan Keputusan Terbuka
- Lampiran A. Daftar Data dan Tautan
- Lampiran B. Template CSV dan Validasi
- Lampiran C. Glosarium

# 1. PENDAHULUAN


## 1.1 Tujuan dokumen

Dokumen SRS ini mendefinisikan kebutuhan fungsional, kebutuhan nonfungsional, aturan bisnis, struktur data, antarmuka, dan kriteria penerimaan untuk SIPANDA. Dokumen menjadi acuan bersama bagi pemilik proyek, analis, perancang UI/UX, pengembang frontend dan backend, pengelola basis data, serta penguji.

SRS berorientasi pada sistem pendukung keputusan spasial (Spatial Decision Support System/SDSS). Sistem menggabungkan data tabular tahunan dan data geospasial untuk membantu pengguna menilai neraca beras, memeriksa aksesibilitas fasilitas distribusi, membandingkan perubahan antarwaktu, dan menjalankan skenario konsumsi.


## 1.2 Ruang lingkup produk

SIPANDA adalah aplikasi WebGIS untuk wilayah Provinsi Lampung dengan unit analisis 15 kabupaten/kota. Periode awal adalah 2021 sampai 2025. Sistem menggunakan Leaflet.js untuk peta web, OpenStreetMap sebagai peta dasar, GeoJSON untuk pertukaran geometri, Chart.js untuk grafik, dan basis data spasial untuk menyimpan data serta hasil analisis.

Sistem mencakup: dashboard; peta P1–P5; grafik tren; detail tiap kabupaten/kota; perhitungan neraca beras; peta fasilitas; penyajian hasil aksesibilitas berbasis jaringan jalan; simulasi konsumsi per kapita; manajemen data; impor periode baru; daftar sumber data; serta modul skor berbobot P4 setelah metode disetujui.


## 1.3 Tujuan sistem

- Menyediakan informasi estimasi produksi beras, kebutuhan beras, selisih neraca, dan rasio ketersediaan terhadap kebutuhan per kabupaten/kota dan tahun.
- Memvisualisasikan distribusi spasial produksi, fasilitas distribusi, dan status neraca melalui peta yang sesuai dengan tingkat pengukuran datanya.
- Menyajikan analisis jarak jaringan jalan dari titik representatif kabupaten/kota menuju gudang Bulog dan pelabuhan yang telah lolos kriteria proyek.
- Mendukung perbandingan antarwilayah dan runtun waktu 2021–2025 serta penambahan periode berikutnya.
- Mendukung simulasi perubahan konsumsi beras per kapita tanpa mengubah data resmi sumber.
- Menyediakan kerangka skor ketahanan beras berbobot tiga kelas yang parameternya dapat dikelola dan diberi versi setelah keputusan metodologis disahkan.

## 1.4 Batasan dan hal di luar ruang lingkup

- SIPANDA menyajikan estimasi neraca beras, bukan stok fisik, transaksi perdagangan beras, atau ketersediaan beras aktual di gudang.
- Sistem tidak mengelola transaksi pembelian, penjualan, pengiriman, stok harian, maupun operasional gudang Bulog.
- Sistem tidak melakukan optimasi alokasi tonase atau penjadwalan armada secara otomatis pada versi awal.
- Sistem tidak menghasilkan data resmi baru dan tidak menggantikan publikasi BPS, Satu Data Lampung, Kementerian Pertanian, Bulog, atau instansi lain.
- Analisis rute dibatasi oleh kelengkapan dan kualitas jaringan jalan OpenStreetMap serta fasilitas distribusi yang telah didigitasi dan memenuhi kriteria proyek.
- Data konsumsi beras per kapita hanya pada tingkat provinsi dan diterapkan seragam pada 15 kabupaten/kota; keterbatasan ini wajib ditampilkan kepada pengguna.

## 1.5 Definisi, singkatan, dan istilah

| Istilah | Definisi dalam dokumen |
| --- | --- |
| WebGIS | Aplikasi web yang menyajikan, mengelola, dan menganalisis informasi berbasis lokasi. |
| SDSS | Spatial Decision Support System; sistem yang membantu keputusan dengan menggabungkan data, analisis, dan visualisasi spasial. |
| GKG | Gabah Kering Giling; satuan produksi padi yang digunakan dalam dataset produksi. |
| Produksi beras estimasi | Produksi padi GKG dikalikan faktor konversi 0,5748. |
| Neraca beras | Selisih antara produksi beras estimasi dan kebutuhan beras estimasi. |
| Rasio ketersediaan | Produksi beras estimasi dibagi kebutuhan beras estimasi. |
| Rasio < 1 | Menunjukkan defisit menurut definisi perhitungan proyek. |
| Fasilitas distribusi | Gudang Bulog atau pelabuhan yang dimasukkan ke analisis aksesibilitas. |
| GeoJSON | Format pertukaran data geospasial berbasis JSON. |
| P1–P5 | Lima peta wajib sesuai ketentuan tugas; P6 adalah peta opsional. |
| SIMULASI | Label wajib untuk data demonstrasi yang bukan data resmi. |
| Point on Surface | Titik yang dijamin berada di dalam poligon; kandidat titik representatif wilayah untuk analisis jaringan, belum diputuskan final. |
| EPSG:4326 | Sistem referensi koordinat geografis WGS 84 yang lazim digunakan untuk GeoJSON/web map. |


## 1.6 Dokumen acuan

- Ketentuan tugas proyek WebGIS yang diberikan pengguna pada percakapan, termasuk syarat data terbuka, digitasi, analisis, runtun waktu, demo data baru, dan peta P1–P5.
- Pasted markdown(1).md: ringkasan keputusan proyek, tema, wilayah, unit analisis, digitasi, indikator dinamis, dan teknologi.
- point_laporan.md: bahan laporan final yang statusnya diperbarui 2 Desember 2026; memuat data final, metode, sumber, hasil neraca, fasilitas, keterbatasan, dan hal yang belum diputuskan.
- produksi-tanaman-padi-ton (1).csv: data input produksi GKG dengan 15 kabupaten/kota dan satu baris agregat provinsi.
- Referensi teknologi yang disebut dalam rancangan: Leaflet.js, OpenStreetMap, GeoJSON/CSV, PostgreSQL/PostGIS (rekomendasi arsitektur), QGIS, dan Chart.js.

# 2. GAMBARAN UMUM SISTEM


## 2.1 Perspektif produk

SIPANDA merupakan aplikasi baru yang menggunakan sumber data terbuka dan data hasil digitasi mandiri. Aplikasi tidak bergantung pada sistem transaksi eksternal. Peta dasar diperoleh dari penyedia tile yang menggunakan data OpenStreetMap sesuai kebijakan penggunaan penyedia. Data spasial untuk analisis disimpan atau diproses terpisah dari tile basemap.

![Diagram konteks SIPANDA](srs_assets/context.png)

*Gambar 1. Diagram konteks SIPANDA.*


## 2.2 Arsitektur referensi

Arsitektur yang direkomendasikan terdiri dari frontend, backend/API, basis data spasial, serta komponen pemrosesan GIS. Arsitektur berikut adalah baseline teknis yang dapat disesuaikan pada tahap implementasi, bukan klaim bahwa sistem telah dibangun.

![Arsitektur referensi SIPANDA](srs_assets/architecture.png)

*Gambar 2. Arsitektur referensi aplikasi dan aliran data.*

| Lapisan | Komponen yang direkomendasikan | Tanggung jawab |
| --- | --- | --- |
| Frontend | HTML, CSS, JavaScript; Leaflet.js; Chart.js | Dashboard, kontrol layer, slider tahun, popup/detail wilayah, grafik, formulir. |
| Backend | PHP/Laravel atau backend setara; REST API | Autentikasi admin, validasi, aturan bisnis, perhitungan, skenario, impor CSV, dan penyediaan data. |
| Basis data | PostgreSQL + PostGIS | Penyimpanan data tahunan, sumber, geometri, fasilitas, jaringan jalan, hasil analisis, dan audit. |
| Pengolahan GIS | QGIS; routing jaringan jalan; GeoJSON | Pembersihan batas, digitasi, perhitungan jarak jaringan, pemeriksaan geometri, dan ekspor layer. |
| Peta dasar | Tile layer berbasis OpenStreetMap | Konteks visual jalan, permukiman, dan lokasi; harus memiliki atribusi yang terlihat. |
| Grafik | Chart.js atau pustaka setara | Tren tahunan, perbandingan kabupaten/kota, dan visualisasi hasil skenario. |


## 2.3 Kelas pengguna

| Aktor | Hak akses dan kebutuhan |
| --- | --- |
| Pengunjung umum | Melihat dashboard, peta, grafik, detail kabupaten/kota, tren, legenda, dan daftar sumber data. Tidak dapat mengubah data. |
| Analis / pemangku kepentingan | Menggunakan filter tahun, membandingkan wilayah, melihat aksesibilitas, menjalankan skenario konsumsi, dan melihat hasil analisis. Penyimpanan skenario dapat memerlukan akun pada implementasi. |
| Administrator data | Login; mengelola data input dan sumber; mengunggah CSV; memvalidasi dan memublikasikan periode; mengelola fasilitas dan metadata; melihat log impor. |
| Administrator metode | Mengelola versi parameter dan konfigurasi skor, bobot, normalisasi, serta batas kelas. Perubahan model harus memiliki catatan dan status persetujuan. |

| Prinsip hak akses / Versi awal dapat menggunakan akses publik tanpa login untuk membaca informasi dan satu peran admin untuk pengelolaan data. Pemisahan “Administrator data” dan “Administrator metode” dapat diwujudkan sebagai dua izin di dalam peran admin, tanpa harus membuat dua jenis akun sejak awal. |
| --- |


## 2.4 Lingkungan operasi

- Aplikasi diakses melalui browser desktop dan browser ponsel modern; tata letak harus responsif.
- Server aplikasi menjalankan backend dan mengakses PostgreSQL/PostGIS melalui jaringan internal.
- Frontend memuat tile peta dari penyedia OpenStreetMap-compatible melalui HTTPS.
- Data spasial pertukaran web menggunakan GeoJSON dalam WGS 84; operasi jarak dan routing harus menggunakan geometri/jaringan dengan sistem koordinat metrik yang sesuai.
- File impor yang didukung pada versi awal adalah CSV UTF-8 dengan template terdefinisi.

## 2.5 Kendala desain dan implementasi

- Unit analisis wajib 15 kabupaten/kota Provinsi Lampung; satu desa tidak memenuhi syarat tugas.
- Peta dinamis wajib memuat minimal lima periode berurutan 2021–2025 dan dapat ditambah pada demo 2026.
- Minimal tiga sumber data terbuka dengan tautan harus ditampilkan pada halaman/ tab Daftar Data.
- Minimal satu layer digitasi mandiri wajib tersedia; baseline objek final laporan adalah sembilan titik fasilitas.
- Semua data pribadi tidak boleh dimasukkan. Data kesehatan/kecelakaan, bila suatu saat ditambahkan, hanya boleh agregat per wilayah; bukan bagian ruang lingkup saat ini.
- Data tahun 2026 yang belum resmi wajib diberi label SIMULASI pada tabel, peta, grafik, metadata, dan laporan ekspor.
- Peta P1–P5 merupakan kebutuhan wajib tugas; P4 memerlukan keputusan metodologis sebelum dipublikasikan sebagai hasil penelitian.

## 2.6 Asumsi dan dependensi

| ID | Asumsi / dependensi | Dampak jika tidak terpenuhi |
| --- | --- | --- |
| ASM-01 | Data produksi dan penduduk tersedia untuk 15 kabupaten/kota pada setiap tahun yang dipublikasikan. | Periode tidak dapat ditandai lengkap bila ada wilayah yang hilang. |
| ASM-02 | Konsumsi per kapita provinsi dapat dipakai sebagai asumsi seragam untuk semua kabupaten/kota. | Hasil neraca perlu dipahami sebagai estimasi dan tidak menangkap variasi konsumsi lokal. |
| ASM-03 | Faktor konversi 0,5748 digunakan sebagai parameter awal proyek. | Hasil akan berubah jika faktor dikoreksi; seluruh tahun harus dihitung ulang. |
| ASM-04 | Batas administrasi dapat dihubungkan ke tabel data dengan kode wilayah. | Jika kode tidak konsisten, penggabungan data dan poligon gagal. |
| ASM-05 | Jaringan jalan OSM cukup terhubung untuk menghitung rute ke fasilitas terpilih. | Sebagian wilayah dapat tidak memiliki rute atau menghasilkan jarak tidak representatif. |
| ASM-06 | Satu titik representatif dapat ditentukan untuk setiap kabupaten/kota. | Hasil jarak tidak dapat dihitung sampai titik asal disepakati. |
| ASM-07 | Penyedia tile OSM-compatible yang dipakai mengizinkan pola akses sistem. | Basemap dapat dibatasi atau perlu diganti penyedia. |
| ASM-08 | Bobot, normalisasi, dan batas skor P4 akan disahkan sebelum hasilnya dipakai sebagai kesimpulan. | P4 tidak boleh disajikan sebagai hasil final sebelum parameter disetujui. |


# 3. DATA, SUMBER, DAN HASIL AUDIT


## 3.1 Data masukan utama

| Data | Cakupan / periode | Satuan | Kegunaan | Status dalam laporan |
| --- | --- | --- | --- | --- |
| Produksi padi GKG | 15 kabupaten/kota; 2021–2025 | ton GKG | Konversi menjadi produksi beras; tren; P3 dan P5/P4 | Tersedia dan dicocokkan agregat kabupaten terhadap total BPS menurut laporan, tetapi catatan validasi per kabupaten 2025 masih ada. |
| Jumlah penduduk | 15 kabupaten/kota; 2021–2025 | jiwa | Menghitung kebutuhan beras | Tersedia; total kabupaten/kota cocok dengan total provinsi menurut laporan. |
| Konsumsi beras per kapita | Level provinsi; 2021–2024; 2025 memakai 2024 | kg/kapita/tahun | Menghitung kebutuhan dan simulasi | Tersedia; asumsi 2025 wajib ditandai. |
| Luas baku sawah | 15 kabupaten/kota; snapshot April 2025 | ha | Produktivitas relatif 2025 | Satu periode, diperlakukan statis; bukan luas panen. |
| Batas administrasi | 15 kabupaten/kota Provinsi Lampung | polygon | Peta wilayah dan join atribut | Sumber HDX/OCHA level 2; satu poligon “Danau” dikeluarkan. |
| Jaringan jalan OSM | Lampung; kelas trunk, primary, secondary | line/network | Jarak jaringan jalan ke fasilitas | Kualitas dan keterhubungan mengikuti data OSM. |
| Fasilitas distribusi | 8 gudang Bulog + 1 pelabuhan Panjang | point | P2 dan analisis aksesibilitas | Digitasi mandiri; status verifikasi berbeda antar titik. |


## 3.2 Sumber data terbuka dan tautan

| No. | Dataset / sumber | Tautan yang diberikan | Catatan pemakaian |
| --- | --- | --- | --- |
| 1 | Produksi tanaman padi (ton), Satu Data Lampung | https://opendata.lampungprov.go.id/dataset/produksi-tanaman-padi-ton | Sumber indikator dinamis 2021–2025; file CSV yang dilampirkan menjadi salah satu bahan audit. |
| 2 | Proyeksi Penduduk Kabupaten/Kota 2020–2035 Hasil SP2020; BPS Provinsi Lampung, file di situs Bappeda | https://bappeda.lampungprov.go.id/index.php/berkas/Proyeksi%20Penduduk%20Kabupaten_Kota%20Provinsi%20Lampung%202020-2035%20Hasil%20Sensus%20Penduduk%202020.pdf | Digunakan untuk penduduk 2021–2025; catat bahwa tautan hosting berada di situs Bappeda. |
| 3 | Persentase konsumsi pangan per kapita, Satu Data Lampung | https://opendata.lampungprov.go.id/dataset/presentase-konsumsi-pangan-per-kapita | Laporan memuat nilai konsumsi beras 2021–2024 di tingkat provinsi. |
| 4 | Batas administrasi Lampung level 1–4, HDX/OCHA | https://data.amerigeoss.org/dataset/indonesia-lampung-administrative-boundary-polygons-levels-1-4 | Gunakan level 2; filter 15 kabupaten/kota dengan kode administrasi. |
| 5 | Jaringan jalan Indonesia, Geofabrik / OpenStreetMap | https://download.geofabrik.de/asia/indonesia.html | Unduhan data jaringan jalan untuk pemrosesan; bukan tile basemap. |
| 6 | Luas baku sawah, Kementerian Pertanian SIMOTANDI, Edisi 214, 7–22 April 2025 | URL unduhan spesifik tidak dicantumkan dalam bahan yang diberikan | Wajib dilengkapi metadata/tautan atau file sumber asli sebelum rilis data. |
| 7 | Fasilitas Bulog dan pelabuhan | Google Maps sebagai koordinat awal; citra satelit/Street View sebagai verifikasi; RKPD Lampung 2026 untuk nama pelabuhan; pemberitaan resmi untuk keberadaan fasilitas | Simpan sumber bukti per fasilitas. URL berita/sumber primer per titik belum seluruhnya dicantumkan dalam bahan. |


## 3.3 Wilayah analisis

| Kode wilayah | Kabupaten/kota |
| --- | --- |
| 1801 | Lampung Barat |
| 1802 | Tanggamus |
| 1803 | Lampung Selatan |
| 1804 | Lampung Timur |
| 1805 | Lampung Tengah |
| 1806 | Lampung Utara |
| 1807 | Way Kanan |
| 1808 | Tulang Bawang |
| 1809 | Pesawaran |
| 1810 | Pringsewu |
| 1811 | Mesuji |
| 1812 | Tulang Bawang Barat |
| 1813 | Pesisir Barat |
| 1871 | Bandar Lampung |
| 1872 | Metro |

Join data tematik ke poligon administrasi wajib menggunakan kode wilayah/ADM2_PCODE, bukan nama saja. Hal ini diperlukan karena nama pada beberapa sumber tidak seragam, misalnya “Kota Bandar Lampung”, “Kota Metro”, dan “Tulangbawang”. Kode provinsi 18 dipakai untuk penyaringan wilayah Lampung; baris 1800 adalah agregat provinsi dan bukan unit analisis.


## 3.4 Hasil audit file CSV produksi

| Pemeriksaan | Hasil pemeriksaan | Persyaratan untuk sistem |
| --- | --- | --- |
| Struktur file | 16 baris data, 11 kolom: X, Y, kode provinsi, nama provinsi, kode kabupaten/kota, nama kabupaten/kota, dan tahun 2021–2025. | Parser mengenali format lebar tahun dan mengubahnya menjadi rekaman per wilayah-periode. |
| Jumlah unit | 15 kode kabupaten/kota ditambah satu agregat provinsi berkode 1800. | Untuk agregasi, gunakan 15 kode wilayah; jangan menjumlahkan baris 1800 bersama 15 kabupaten/kota. |
| Pemeriksaan total 2021 | Jumlah 15 wilayah = 2.485.452,78 ton; nilai baris 1800 pada CSV = 285.453,00 ton. | Baris agregat 1800 tidak digunakan; sistem menghitung total provinsi dengan SUM dari 15 unit. Catat anomali baris agregat dalam log validasi. |
| Pemeriksaan total 2022–2025 | Jumlah 15 wilayah berturut-turut = 2.688.159,74; 2.757.898,19; 2.791.347,53; 3.252.627,27 ton. Baris 1800 dibulatkan menjadi ton bulat. | Agregat provinsi dihitung ulang dari nilai per wilayah dengan presisi desimal, bukan mengandalkan baris 1800. |
| Kolom koordinat X/Y | Nilai tampak seperti angka koordinat yang kehilangan pemisah desimal. Contoh dugaan: X -5004242161044750 menjadi -5.004242161044750; Y 10412637491627200 menjadi 104.12637491627200. | Jangan gunakan X/Y sebagai geometri sebelum format dan sumbernya dikonfirmasi. Join geometri wilayah memakai kode administrasi. |
| Koordinat agregat 1800 | Nilai X/Y pada agregat sama dengan Bandar Lampung. | Agregat provinsi tidak boleh dipetakan sebagai titik wilayah; keluarkan dari layer unit analisis. |
| Kelengkapan tahun | Kolom 2021–2025 tersedia untuk 15 unit wilayah. | Periksa nilai null, negatif, duplikat kode, dan satuan sebelum import. |

| Aturan validasi CSV produksi / CSV yang dilampirkan tidak boleh langsung dipakai tanpa validasi. Nilai produksi per kabupaten/kota menjadi sumber detail; agregat provinsi dihitung otomatis oleh aplikasi. Kolom X/Y diabaikan dalam import produksi versi awal sampai format koordinat dikonfirmasi. Anomali baris agregat 1800 tahun 2021 harus dicatat sebagai temuan kualitas data. |
| --- |


## 3.5 Fasilitas yang menjadi baseline digitasi

| No. | Fasilitas | Wilayah | Status / catatan laporan |
| --- | --- | --- | --- |
| 1 | Gudang Campang Raya | Bandar Lampung | Terverifikasi |
| 2 | Gudang GSP Bhakti Rasa | Lampung Selatan | Terverifikasi |
| 3 | Gudang Gedong Dalam | Lampung Timur | Terverifikasi |
| 4 | Gudang Menggala/Pagar Dewa | Tulang Bawang | Terverifikasi |
| 5 | Gudang Mulang Maya | Lampung Utara | Lokasi terverifikasi; status aktif belum pasti karena pernah ditawarkan untuk disewakan. |
| 6 | Gudang Pisang Baru | Way Kanan | Terverifikasi |
| 7 | Gudang Rantau Tijang | Tanggamus | Terverifikasi |
| 8 | Gudang Ganjar Agung | Metro | Lolos kriteria, bukan terverifikasi; titik perkiraan dan bangunan gudang tidak teridentifikasi di sekitar 100 m dari pin. |
| 9 | Pelabuhan Panjang | Bandar Lampung | Satu-satunya pelabuhan yang lolos kriteria dokumentasi peran bongkar muat beras dalam laporan. |

Delapan nama pelabuhan lain yang dicatat dalam RKPD tidak otomatis menjadi lokasi analisis. Laporan menyarankan frasa “tidak ditemukan dokumentasi peran beras” untuk pelabuhan yang tidak lolos kriteria, bukan klaim bahwa pelabuhan tersebut terbukti tidak berperan. Setiap fasilitas perlu menyimpan status verifikasi, catatan, tanggal verifikasi, dan URL bukti.


## 3.6 Catatan keterbatasan data yang wajib tampak pada sistem

- Konsumsi beras per kapita tersedia hanya di tingkat provinsi dan dipakai seragam pada seluruh kabupaten/kota; nilai 2025 menggunakan nilai 2024 sebagai asumsi.
- Neraca belum memperhitungkan susut, benih, pakan, dan perdagangan antarwilayah; seluruh hasil neraca diberi label estimasi.
- Rasio konversi GKG menjadi beras 0,5748 dihitung dari data BPS dan belum diverifikasi terhadap dokumentasi resmi BPS yang disebut secara spesifik.
- Luas baku sawah hanya satu periode (April 2025), diperlakukan statis; indikator 2025 disebut produktivitas relatif, bukan produktivitas agronomis resmi yang memakai luas panen.
- Data produksi 2025 per kabupaten/kota belum dicocokkan satu per satu dengan BPS, walaupun total provinsi telah dicocokkan.
- Batas administrasi menggunakan versi valid_on 1 April 2020 dan disederhanakan sekitar 30 meter; satu poligon tidak valid setelah penyederhanaan telah diperbaiki dengan Fix Geometries.
- Daftar gudang tidak lengkap dibandingkan seluruh kompleks gudang Bulog; hasil hanya mewakili fasilitas yang lolos kriteria dan dapat dilokasikan.
- Jaringan jalan OSM tidak selalu merepresentasikan kondisi aktual di lapangan.

# 4. AKTOR DAN PROSES BISNIS


## 4.1 Alur bisnis utama

1.  Administrator menyiapkan data sumber, memeriksa metadata, dan mengunggah produksi, penduduk, konsumsi, luas sawah, batas administrasi, jaringan jalan, serta fasilitas.

2.  Backend memvalidasi kode wilayah, periode, satuan, kelengkapan 15 wilayah, duplikasi, status data, dan nilai yang tidak wajar.

3.  Setelah data wajib suatu tahun lengkap, backend menghitung produksi beras, kebutuhan, neraca, rasio, dan status neraca.

4.  Hasil analisis disajikan pada dashboard, peta tematik, detail kabupaten/kota, dan grafik tren.

5.  Analis dapat mengganti konsumsi per kapita untuk membuat skenario; hasil skenario disajikan terpisah dari data resmi.

6.  Analis melihat hasil jarak melalui jaringan jalan ke gudang dan pelabuhan terdekat. Hasil diberi tanggal pemrosesan dan versi jaringan.

7.  Model skor P4 dijalankan hanya menggunakan konfigurasi berbobot yang sudah disetujui dan memiliki nomor versi.

8.  Saat data periode baru ditambahkan, sistem memperbarui daftar tahun dan hasil analisis tanpa mengganti periode sebelumnya.


## 4.2 Daftar use case

| ID | Use case | Aktor utama | Hasil |
| --- | --- | --- | --- |
| UC-01 | Melihat dashboard | Pengunjung | Ringkasan indikator, tren, dan status wilayah. |
| UC-02 | Menjelajah peta P1–P5 | Pengunjung / Analis | Layer peta, legenda, metadata, dan kontrol layer. |
| UC-03 | Memilih tahun | Pengunjung / Analis | Peta P5, grafik, dan detail berubah sesuai tahun. |
| UC-04 | Melihat detail kabupaten/kota | Pengunjung / Analis | Rincian produksi, penduduk, kebutuhan, neraca, rasio, dan fasilitas terdekat. |
| UC-05 | Membandingkan tren wilayah | Analis | Grafik lintas tahun dan antarwilayah. |
| UC-06 | Melihat aksesibilitas fasilitas | Analis | Jarak jaringan jalan dan rute ke fasilitas terdekat. |
| UC-07 | Menjalankan simulasi konsumsi | Analis | Hasil neraca dan peta skenario tanpa mengubah data resmi. |
| UC-08 | Mengimpor periode baru | Administrator | Data baru tervalidasi dan tahun muncul ketika lengkap. |
| UC-09 | Mengelola fasilitas dan sumber | Administrator | Lokasi, status bukti, dan metadata terpelihara. |
| UC-10 | Mengelola model skor | Administrator metode | Model, kriteria, bobot, normalisasi, dan kelas memiliki versi. |
| UC-11 | Melihat daftar data | Pengunjung | Daftar dataset, tautan, cakupan, periode, satuan, status, dan keterbatasan. |
| UC-12 | Mengekspor ringkasan | Analis / Administrator | Tabel atau laporan yang mencantumkan periode, sumber, asumsi, dan status data. |


# 5. KEBUTUHAN FUNGSIONAL

Prioritas: MUST = wajib untuk memenuhi ruang lingkup; SHOULD = sangat disarankan untuk mutu sistem; CONDITIONAL = wajib diaktifkan setelah data atau keputusan metodologis tersedia.

| ID | Pernyataan kebutuhan | Prioritas |
| --- | --- | --- |
| FR-01 | Sistem harus menyediakan dashboard ringkasan Provinsi Lampung. | MUST |
| FR-02 | Dashboard harus menampilkan periode terpilih, total produksi GKG, produksi beras estimasi, jumlah penduduk, kebutuhan, rasio provinsi, serta jumlah wilayah defisit dan non-defisit. | MUST |
| FR-03 | Sistem harus menyediakan menu Peta Interaktif yang dapat mengaktifkan/nonaktifkan layer P1–P5. | MUST |
| FR-04 | P1 harus menampilkan batas 15 kabupaten/kota, nama wilayah, serta jaringan jalan utama yang digunakan sebagai konteks. | MUST |
| FR-05 | P2 harus menampilkan titik fasilitas dengan kategori nominal terpisah antara gudang Bulog dan pelabuhan; status verifikasi harus dapat dibedakan pada detail/legenda. | MUST |
| FR-06 | P3 harus menampilkan produksi GKG tahun 2025 sebagai simbol lingkaran proporsional pada titik representatif/centroid wilayah. | MUST |
| FR-07 | P4 harus menampilkan kelas ketahanan beras rendah, sedang, tinggi menggunakan koroplet ordinal sequential setelah bobot, normalisasi, dan batas kelas disetujui. | CONDITIONAL |
| FR-08 | P5 harus menampilkan rasio ketersediaan beras terhadap kebutuhan sebagai koroplet dan menyediakan slider tahun. | MUST |
| FR-09 | Slider P5 harus memuat sekurang-kurangnya 2021, 2022, 2023, 2024, dan 2025; periode baru yang sudah lengkap harus ditambahkan otomatis. | MUST |
| FR-10 | Saat tahun diganti, poligon P5, legenda, tabel, grafik terkait, dan detail wilayah harus diperbarui pada periode yang sama. | MUST |
| FR-11 | Sistem harus menyediakan popup atau panel detail ketika pengguna memilih poligon kabupaten/kota. | MUST |
| FR-12 | Detail wilayah harus menampilkan produksi GKG, produksi beras estimasi, penduduk, konsumsi yang digunakan, kebutuhan, neraca, rasio, dan status defisit/non-defisit. | MUST |
| FR-13 | Sistem harus menampilkan grafik tren produksi dan rasio untuk periode yang tersedia. | MUST |
| FR-14 | Sistem harus memungkinkan pemilihan satu atau beberapa kabupaten/kota untuk perbandingan tren. | SHOULD |
| FR-15 | Sistem harus menampilkan data sumber, unit, tahun/periode, metode klasifikasi, dan keterangan keterbatasan untuk setiap layer tematik. | MUST |
| FR-16 | Peta harus menyediakan skala, arah utara, legenda, judul, dan atribusi OpenStreetMap yang terlihat. | MUST |
| FR-17 | Sistem harus menampilkan fasilitas gudang Bulog dan pelabuhan terdekat berdasarkan jarak melalui jaringan jalan, bukan hanya jarak garis lurus. | MUST |
| FR-18 | Hasil aksesibilitas harus membedakan jenis fasilitas (gudang Bulog atau pelabuhan), jarak kilometer, versi/tanggal jaringan, dan status hasil. | MUST |
| FR-19 | Apabila tersedia geometri rute, sistem harus dapat menggambar rute terpilih pada peta; bila tidak tersedia, jarak tetap ditampilkan dengan penjelasan. | SHOULD |
| FR-20 | Sistem harus menyediakan kontrol konsumsi beras per kapita untuk menjalankan skenario pada periode terpilih. | MUST |
| FR-21 | Hasil skenario harus menghitung ulang kebutuhan, neraca, rasio, dan status untuk seluruh wilayah tanpa menimpa data dasar. | MUST |
| FR-22 | Hasil skenario harus diberi label SIMULASI/SKENARIO serta menampilkan nilai konsumsi yang digunakan dan waktu perhitungan. | MUST |
| FR-23 | Sistem harus menyediakan manajemen dataset dan halaman Daftar Data yang memuat minimal tiga sumber terbuka beserta tautan. | MUST |
| FR-24 | Administrator harus dapat mengunggah CSV produksi padi dan penduduk untuk periode baru melalui template terpisah atau gabungan yang terdokumentasi. | MUST |
| FR-25 | Sistem harus memvalidasi kelengkapan 15 kode wilayah, keunikan wilayah-periode, tipe numerik, satuan, periode, nilai null, dan nilai negatif sebelum data dipublikasikan. | MUST |
| FR-26 | Sistem harus mengecualikan kode 1800 dari kumpulan unit analisis serta menghitung agregat provinsi dari 15 wilayah. | MUST |
| FR-27 | Sistem harus menyimpan riwayat impor, nama file, pengguna, waktu, status, jumlah baris diterima/ditolak, dan pesan kesalahan. | MUST |
| FR-28 | Periode baru hanya boleh masuk slider dan dashboard sebagai periode lengkap setelah input wajib untuk 15 wilayah tersedia dan lolos validasi. | MUST |
| FR-29 | Periode demo 2026 yang bukan data resmi harus diberi status SIMULASI pada database, antarmuka, legenda/grafik, dan ekspor. | MUST |
| FR-30 | Administrator harus dapat mengelola metadata dan status verifikasi fasilitas serta menyimpan catatan/URL bukti lokasi. | MUST |
| FR-31 | Sistem harus mendukung perhitungan produktivitas relatif sawah tahun 2025 dari produksi GKG 2025 dibagi luas baku sawah April 2025. | MUST |
| FR-32 | Sistem harus menyediakan P6 produktivitas relatif 2025 sebagai peta opsional dengan klasifikasi Jenks lima kelas. | SHOULD |
| FR-33 | Sistem harus menyediakan modul model skor berbobot dengan kriteria, bobot, arah pengaruh, normalisasi, batas kelas, nomor versi, dan status persetujuan. | CONDITIONAL |
| FR-34 | Sistem harus menyimpan hasil skor beserta model/versi yang digunakan sehingga hasil dapat direproduksi. | CONDITIONAL |
| FR-35 | Sistem harus menyediakan ekspor ringkasan hasil dan metadata sumber ke format CSV atau PDF. | SHOULD |
| FR-36 | Sistem harus mencatat perubahan data penting dan perubahan parameter analisis pada log audit. | SHOULD |


## 5.1 Persyaratan impor dan publikasi periode

1.  Pengguna admin memilih jenis dataset (produksi, penduduk, konsumsi, atau luas sawah), tahun, dan file CSV sesuai template.

2.  Sistem memeriksa header, encoding, tipe data, kode wilayah, tahun, duplikasi, nilai kosong, nilai negatif, dan satuan.

3.  Sistem membuat pratinjau validasi yang memisahkan baris valid dan tidak valid.

4.  Admin dapat membatalkan impor atau mengonfirmasi penyimpanan. Data yang belum lengkap berstatus draft dan tidak mengubah peta publik.

5.  Setelah seluruh indikator wajib tersedia dan lulus validasi, backend menghitung hasil turunan dan menandai periode siap publikasi.

6.  Jika periode 2026 memakai data sintetis atau nilai asumsi, metadata dan status periode wajib menyatakan SIMULASI atau ASUMSI secara eksplisit.


## 5.2 Persyaratan tampilan skenario

- Skenario menampilkan nilai dasar konsumsi dari sumber dan nilai baru yang dimasukkan pengguna.
- Skenario dapat diterapkan pada tahun yang dipilih; kebutuhan dihitung dengan penduduk pada tahun tersebut.
- Peta skenario menampilkan rasio dan kelas yang dihitung ulang, sedangkan layer dasar tetap tersedia untuk perbandingan.
- Pengguna dapat mengembalikan tampilan ke data dasar dengan satu aksi “Kembali ke data dasar”.
- Skenario yang disimpan harus menyimpan parameter konsumsi, tahun, pengguna bila login, waktu, dan hasil per wilayah.

# 6. ATURAN BISNIS DAN SPESIFIKASI ANALISIS


## 6.1 Rumus neraca beras

| Kode | Aturan / rumus | Keterangan |
| --- | --- | --- |
| BR-01 | Produksi beras (ton) = produksi GKG (ton) × 0,5748 | Faktor konversi awal proyek. Parameter disimpan terpisah dan diberi sumber/versi. |
| BR-02 | Kebutuhan beras (ton) = jumlah penduduk (jiwa) × konsumsi beras (kg/kapita/tahun) ÷ 1.000 | Pembagian 1.000 mengubah kilogram menjadi ton. |
| BR-03 | Neraca (ton) = produksi beras (ton) − kebutuhan beras (ton) | Nilai positif berarti produksi estimasi melebihi kebutuhan estimasi; nilai negatif berarti di bawah kebutuhan. |
| BR-04 | Rasio = produksi beras (ton) ÷ kebutuhan beras (ton) | Rasio tidak terdefinisi jika kebutuhan = 0; kondisi tersebut harus ditangani sebagai error data. |
| BR-05 | Status = Defisit jika rasio < 1; selain itu Non-defisit / memenuhi kebutuhan secara estimasi | Istilah ini mengikuti batas utama laporan. Antarmuka sebaiknya tidak menyebut produksi surplus sebagai stok aktual. |
| BR-06 | Total provinsi = jumlah hasil 15 kabupaten/kota | Jangan menggunakan/menjumlahkan baris agregat kode 1800 dari file produksi. |
| BR-07 | Konsumsi 2025 = 79,20 kg/kapita/tahun dengan status asumsi | Nilai berasal dari penggunaan angka 2024; label asumsi wajib tampil. |


## 6.2 Tren produksi

Indeks produksi padi tahunan menggunakan tahun dasar 2021 = 100. Rumus yang disarankan: indeks tahun t = (produksi GKG tahun t / produksi GKG tahun 2021) × 100. Sistem harus menyimpan nilai produksi asli dan menghitung indeks sebagai nilai turunan; jangan mengganti data produksi sumber dengan indeks.


## 6.3 Produktivitas relatif lahan sawah

Produktivitas relatif 2025 = produksi GKG tahun 2025 (ton) / luas baku sawah April 2025 (ha), satuan ton GKG/ha. Indikator ini disebut produktivitas relatif, bukan produktivitas agronomis resmi, karena penyebut yang digunakan adalah luas baku sawah, bukan luas panen, dan kedua sumber data berbeda. Luas sawah hanya satu periode dan diperlakukan statis.


## 6.4 Aksesibilitas jaringan jalan

Analisis aksesibilitas harus menghitung jarak lintasan pada jaringan jalan dari satu titik asal representatif setiap kabupaten/kota menuju fasilitas Bulog terdekat dan pelabuhan terpilih. Laporan menyebut kelas jalan trunk, primary, dan secondary sebagai data jaringan. Hasil minimal adalah jarak terpendek dalam kilometer, identitas fasilitas, dan status keterhubungan jaringan. Waktu tempuh tidak boleh ditampilkan sebagai fakta kecuali model kecepatan dan asumsi lalu lintas ditetapkan serta diuji.

| Keputusan yang belum tersedia / Laporan belum menetapkan titik asal kabupaten/kota (ibu kota kabupaten, centroid, atau point-on-surface), profil kendaraan, batas kelas jalan, maupun konfigurasi konektivitas jaringan. SRS mensyaratkan parameter tersebut dicatat sebelum hasil aksesibilitas difinalkan. Rekomendasi awal untuk didiskusikan: gunakan satu point-on-surface yang berada di dalam setiap poligon sebagai titik asal tetap, lalu cari lintasan dengan panjang total terpendek pada jaringan yang disetujui. |
| --- |


## 6.5 Skor ketahanan beras berbobot (P4)

Laporan final terbaru menguraikan empat kandidat komponen: (1) neraca beras, (2) tren produksi, (3) produktivitas relatif lahan sawah, dan (4) jarak tempuh ke fasilitas distribusi. Keempat komponen harus disediakan dalam modul konfigurasi. Bobot, metode normalisasi, definisi rentang periode tren, batas kelas rendah/sedang/tinggi, serta status persetujuan belum ditentukan.

Rancangan matematis yang dapat didukung sistem setelah disetujui adalah skor komposit = Σ (bobot_i × nilai_normalisasi_i), dengan jumlah bobot = 1. Semua komponen perlu dipetakan ke skala yang sebanding. Arah kriteria yang diharapkan untuk diuji: rasio neraca lebih tinggi lebih baik; indeks/tren produksi lebih tinggi lebih baik; produktivitas relatif lebih tinggi lebih baik; jarak ke fasilitas lebih rendah lebih baik. Ini adalah rancangan implementasi, bukan bobot atau metode final yang sudah disepakati.

- Model harus memiliki nama, versi, tanggal berlaku, metode, kriteria, bobot, arah kriteria, metode normalisasi, batas kelas, catatan justifikasi, dan status persetujuan.
- Sistem harus menolak konfigurasi aktif bila bobot tidak lengkap, ada bobot negatif, atau jumlah bobot tidak sama dengan 1 dalam toleransi yang disepakati.
- Peta P4 hanya boleh diterbitkan setelah konfigurasi disahkan. Bila belum, tampilkan status “Metode skor menunggu penetapan” dan jangan menampilkan kelas seolah-olah final.
- Hasil historis harus menyimpan ID model/versi yang digunakan. Mengubah bobot menghasilkan versi baru, bukan menimpa jejak analisis lama.
- Perlu ditetapkan apakah P4 dihitung untuk setiap tahun atau satu tahun acuan. Karena produktivitas relatif yang tersedia hanya 2025 dan aksesibilitas bersifat snapshot jaringan, periode skor historis harus dijelaskan sebelum dibandingkan antarwaktu.

## 6.6 Simulasi konsumsi

Skenario mengganti nilai konsumsi per kapita untuk periode yang dipilih. Jumlah penduduk pada periode tersebut tetap mengacu pada data input yang dipilih. Sistem menghitung ulang kebutuhan, neraca, rasio, dan status. Data dasar tetap tersimpan tanpa perubahan. Skenario harus mencantumkan nilai konsumsi, tahun, waktu, status simulasi, dan sumber pembanding bila dipakai.


# 7. SPESIFIKASI PETA DAN VISUALISASI

Simbologi mengikuti tingkat pengukuran data. Judul peta harus menunjukkan variabel dan periode. Setiap peta menyajikan satuan, sumber, periode, metode klasifikasi, legenda, skala, arah utara, serta atribusi basemap.

| Peta | Variabel / tingkat ukur | Jenis peta & simbolisasi | Spesifikasi dan catatan |
| --- | --- | --- | --- |
| P1 Lokasi studi | Batas administratif; kategori/nama wilayah; jaringan jalan utama | Simbol tunggal untuk batas; garis dengan pembeda visual untuk jalan utama. | Menampilkan 15 kabupaten/kota, nama, dan konteks jalan/sungai utama jika tersedia. Tujuan: orientasi lokasi. |
| P2 Fasilitas distribusi | Jenis fasilitas: gudang Bulog / pelabuhan (nominal); status verifikasi sebagai atribut. | Unique values/kategori dengan bentuk atau hue berbeda. | Tampilkan sembilan titik baseline; popup berisi nama, jenis, wilayah, status verifikasi, catatan, dan bukti. |
| P3 Produksi padi 2025 | Produksi GKG (ton), rasio absolut. | Simbol titik proporsional pada centroid/point representatif; luas lingkaran sebanding nilai. | Nilai produksi total tidak dipetakan sebagai choropleth. Sediakan satuan ton GKG dan catatan titik representatif. |
| P4 Kelas ketahanan beras | Skor komposit, ordinal: rendah–sedang–tinggi. | Koroplet sequential value (terang ke gelap). | Menunggu bobot, normalisasi, periode acuan, dan batas kelas disetujui; simpan versi model. |
| P5 Rasio ketersediaan/kebutuhan | Rasio produksi beras terhadap kebutuhan, rasio relatif. | Koroplet graduated sequential dengan lima kelas manual. | Batas awal sesuai laporan: <1; 1–<1,5; 1,5–<3; 3–<6; ≥6. Slider 2021–2025. |
| P6 Produktivitas relatif (opsional) | Produksi GKG 2025 / luas baku sawah 2025 (ton/ha), rasio relatif. | Koroplet graduated dengan Natural Breaks/Jenks lima kelas. | Wajib diberi label “produktivitas relatif”; bukan produktivitas agronomis resmi. |


## 7.1 Rincian legenda dan klasifikasi P5

| Kelas | Interval rasio | Makna yang ditampilkan |
| --- | --- | --- |
| 1 | Rasio < 1 | Defisit estimasi |
| 2 | 1 ≤ rasio < 1,5 | Dekat dengan kebutuhan / surplus estimasi terbatas |
| 3 | 1,5 ≤ rasio < 3 | Surplus estimasi sedang |
| 4 | 3 ≤ rasio < 6 | Surplus estimasi tinggi |
| 5 | Rasio ≥ 6 | Surplus estimasi sangat tinggi |

Batas utama 1 harus jelas secara visual karena memisahkan defisit dari non-defisit. Hindari skema merah–hijau sebagai satu-satunya pembeda. Warna dapat menggunakan satu hue sequential untuk kelas berurutan, dengan anotasi tekstual khusus pada batas 1.


## 7.2 Aturan simbologi P3

Untuk produksi GKG yang merupakan nilai total/rasio absolut, lingkaran proporsional lebih tepat daripada pewarnaan poligon berdasarkan total. Sistem menampilkan simbol pada titik representatif wilayah. Ukuran simbol harus mengikuti nilai dan dilengkapi legenda ukuran yang mudah dibaca. Metode penskalaan (luas lingkaran proporsional atau koreksi Flannery) ditetapkan konsisten dalam konfigurasi peta.


## 7.3 Metadata yang wajib melekat pada setiap peta

- Judul peta dan nama indikator.
- Satuan nilai.
- Sumber data dan tanggal/versi data.
- Tahun/periode yang sedang ditampilkan.
- Metode klasifikasi dan batas kelas, bila diterapkan.
- Skala, arah utara, legenda, dan atribusi OpenStreetMap.
- Catatan asumsi, status simulasi, dan keterbatasan sumber.

# 8. KEBUTUHAN ANTARMUKA EKSTERNAL


## 8.1 Antarmuka pengguna

| Halaman / komponen | Kebutuhan tampilan |
| --- | --- |
| Dashboard | Kartu ringkasan, periode terpilih, grafik tren, indikator defisit/non-defisit, tautan ke peta. |
| Peta Interaktif | Peta dominan, panel layer, slider tahun, legenda dinamis, detail wilayah, kontrol zoom, skala, arah utara, atribusi. |
| Detail wilayah | Nama dan kode wilayah, indikator periode, grafik tren kecil, fasilitas terdekat, sumber dan catatan estimasi. |
| Simulasi | Nilai konsumsi dasar, input nilai skenario, tombol hitung, pembanding sebelum/sesudah, label SIMULASI. |
| Manajemen data | Login admin, template unduh, unggah file, pratinjau validasi, status impor, daftar periode. |
| Daftar Data | Nama dataset, instansi, tautan, cakupan wilayah, periode, satuan, lisensi/status, tanggal akses, keterbatasan. |


## 8.2 Antarmuka perangkat lunak

| Integrasi | Kontrak kebutuhan |
| --- | --- |
| OpenStreetMap-compatible tile service | Frontend meminta tile melalui HTTPS; atribusi “© OpenStreetMap contributors” atau atribusi penyedia harus ditampilkan sesuai sumber tile. URL tile harus dapat dikonfigurasi dan penggunaan harus mengikuti kebijakan penyedia. |
| GeoJSON | Backend menyediakan FeatureCollection untuk batas wilayah, fasilitas, serta rute jika tersedia. Koordinat untuk web map menggunakan WGS 84/EPSG:4326. |
| CSV | Backend menerima file UTF-8 yang mengikuti template import; parser menangani delimiter dan pemisah desimal secara eksplisit. |
| REST API | Frontend meminta data dashboard, layer, detail wilayah, tren, aksesibilitas, skenario, dan endpoint admin melalui API. |
| PostgreSQL/PostGIS | Penyimpanan atribut, geometri, relasi, dan kueri spasial. Operasi jarak harus menggunakan CRS/metode metrik yang sesuai. |
| QGIS / proses jaringan | Hasil pra-pemrosesan, fasilitas, jaringan, rute, dan validasi geometri dapat diimpor ke basis data dengan versi pemrosesan. |


## 8.3 Rancangan endpoint API (usulan)

| Metode & endpoint | Keterangan | Akses |
| --- | --- | --- |
| GET /api/dashboard?year={tahun} | Ringkasan statistik tahun terpilih. | Publik |
| GET /api/periods | Daftar periode yang telah dipublikasikan. | Publik |
| GET /api/maps/ratio?year={tahun} | GeoJSON/atribut P5 tahun terpilih. | Publik |
| GET /api/maps/production?year=2025 | Data P3 produksi dan titik simbol. | Publik |
| GET /api/regions/{kode}/detail?year={tahun} | Detail neraca dan fasilitas suatu wilayah. | Publik |
| GET /api/regions/{kode}/trend | Runtun waktu produksi/rasio. | Publik |
| GET /api/accessibility?region={kode} | Jarak jaringan ke gudang/pelabuhan. | Publik |
| POST /api/scenarios | Menghitung skenario konsumsi per kapita. | Publik/analis sesuai kebijakan |
| POST /api/admin/imports | Mengunggah dataset baru. | Admin |
| POST /api/admin/scoring-models | Membuat/memperbarui versi model skor. | Admin metode |

Endpoint di atas merupakan rancangan kontrak, bukan endpoint yang telah tersedia. Format respons sebaiknya JSON dengan metadata sumber, periode, satuan, status data, dan pesan validasi.


# 9. KEBUTUHAN NONFUNGSIONAL

| ID | Kebutuhan nonfungsional / kriteria | Prioritas |
| --- | --- | --- |
| NFR-01 Kinerja | Pada lingkungan uji yang disepakati, permintaan API dashboard/detail dengan dataset lokal harus memiliki waktu respons persentil ke-95 ≤ 3 detik; tidak termasuk waktu muat tile dari penyedia eksternal. | SHOULD |
| NFR-02 Kinerja peta | Layer batas 15 wilayah dan 9 titik fasilitas harus dapat ditampilkan tanpa mengirim seluruh jaringan jalan mentah ke browser. | MUST |
| NFR-03 Kinerja analisis | Perhitungan neraca untuk satu tahun (15 wilayah) dan satu skenario konsumsi harus selesai ≤ 5 detik pada lingkungan uji target. | SHOULD |
| NFR-04 Usability | Pengguna dapat memilih tahun dan layer tanpa harus memuat ulang seluruh halaman; kontrol slider memiliki label tahun yang jelas. | MUST |
| NFR-05 Responsif | Tampilan dapat digunakan pada desktop dan ponsel modern; peta, panel legenda, dan detail tidak saling menutupi pada lebar layar kecil. | MUST |
| NFR-06 Kompatibilitas | Mendukung versi stabil terbaru Chrome, Firefox, Edge, dan Safari pada saat pengujian penerimaan. | SHOULD |
| NFR-07 Keamanan autentikasi | Akun admin memakai password hash adaptif yang kuat; password tidak disimpan sebagai teks biasa. | MUST |
| NFR-08 Kontrol akses | Endpoint perubahan data, import, dan konfigurasi skor hanya dapat digunakan oleh peran yang berwenang. | MUST |
| NFR-09 Keamanan aplikasi | Input divalidasi di backend; mitigasi SQL injection, XSS, CSRF, upload file berbahaya, dan penyalahgunaan sesi diterapkan. | MUST |
| NFR-10 Privasi | Sistem tidak menyimpan nama, NIK, alamat, foto, atau pelat nomor individu. Data wilayah yang disimpan bersifat agregat. | MUST |
| NFR-11 Integritas | Foreign key, unique constraint, transaksi impor, dan validasi nilai wajib menjaga konsistensi data. | MUST |
| NFR-12 Keterlacakan | Data turunan dapat ditelusuri ke sumber, periode, parameter, versi metode, waktu hitung, dan batch impor. | MUST |
| NFR-13 Ketersediaan | Aplikasi tersedia selama sesi demonstrasi dan pengujian yang dijadwalkan; prosedur pemulihan dari backup harus diuji. SLA operasional produksi belum ditetapkan. | MUST |
| NFR-14 Backup | Basis data dan file sumber impor dibackup sebelum perubahan besar; frekuensi retensi ditetapkan oleh pengelola sistem. | SHOULD |
| NFR-15 Maintainability | Rumus, faktor konversi, bobot, batas kelas, dan daftar sumber disimpan sebagai konfigurasi/metadata, bukan hard-code tersebar di frontend. | MUST |
| NFR-16 Portabilitas | Layer vektor dapat diekspor ke GeoJSON dan tabel tematik dapat diekspor ke CSV. | SHOULD |
| NFR-17 Atribusi | Basemap dan data sumber menampilkan atribusi yang sesuai; tautan sumber data tersedia pada Daftar Data. | MUST |
| NFR-18 Kejelasan estimasi | Label estimasi, asumsi 2025, dan SIMULASI harus terlihat pada komponen yang menampilkan nilai terkait. | MUST |

Catatan: target kinerja di atas adalah target penerimaan awal yang diusulkan untuk skala proyek 15 kabupaten/kota. Target harus diuji pada server, jaringan, dan perangkat yang benar-benar digunakan; kinerja tile eksternal berada di luar kendali aplikasi.


# 10. PERSYARATAN DATA DAN RANCANGAN DATABASE


## 10.1 Prinsip desain data

- Data masukan (raw/source), parameter, hasil perhitungan dasar, hasil analisis, dan hasil skenario disimpan terpisah.
- Satu kabupaten/kota diidentifikasi dengan kode wilayah yang stabil dan unik; nama hanya atribut tampilan.
- Setiap dataset menyimpan sumber, periode, satuan, status resmi/asumsi/simulasi, dan batch impor bila ada.
- Data tahunan dimodelkan secara normalisasi per wilayah-periode, bukan satu kolom untuk setiap tahun di tabel produksi.
- Geometri batas, titik fasilitas, ruas jalan, dan rute disimpan sebagai kolom spasial PostGIS. GeoJSON digunakan untuk pertukaran dengan frontend.
- Hasil turunan harus dapat dihitung ulang dari sumber dan parameter; simpan versi perhitungan agar audit dapat dilakukan.
- Baris agregat provinsi bukan anggota tabel unit wilayah; agregat dihitung dari 15 kabupaten/kota.

## 10.2 Entitas / tabel basis data

| Tabel | Fungsi | Kolom inti (rancangan) |
| --- | --- | --- |
| wilayah | Master 15 kabupaten/kota. | wilayah_id PK; kode_wilayah UNIQUE; nama_wilayah; geom MULTIPOLYGON; luas_km2 nullable. |
| periode | Master periode tahunan. | periode_id PK; tahun UNIQUE; status_periode (resmi/simulasi/draft); status_publikasi. |
| sumber_data | Metadata sumber dan tautan. | sumber_id PK; nama_dataset; instansi; url; tanggal_akses; lisensi/catatan; cakupan. |
| pengguna | Akun admin/analis bila login. | pengguna_id PK; username UNIQUE; password_hash; role; status_aktif; created_at. |
| batch_import | Riwayat upload dan validasi. | batch_id PK; pengguna_id FK; periode_id FK; jenis_dataset; nama_file; waktu_upload; status; ringkasan_error. |
| produksi_padi | Produksi GKG per wilayah-tahun. | produksi_id PK; wilayah_id FK; periode_id FK; sumber_id FK; batch_id FK; produksi_gkg_ton; status_data; UNIQUE(wilayah_id, periode_id). |
| penduduk | Jumlah penduduk per wilayah-tahun. | penduduk_id PK; wilayah_id FK; periode_id FK; sumber_id FK; batch_id FK; jumlah_jiwa; status_data; UNIQUE(wilayah_id, periode_id). |
| konsumsi_perkapita | Konsumsi per kapita tingkat provinsi per tahun. | konsumsi_id PK; periode_id FK; sumber_id FK; konsumsi_kg; level_data; status_asumsi; status_data; UNIQUE(periode_id, level_data). |
| luas_sawah | Luas baku sawah per wilayah per snapshot. | sawah_id PK; wilayah_id FK; periode_id FK; sumber_id FK; luas_baku_ha; tanggal_snapshot; status_data; UNIQUE(wilayah_id, periode_id). |
| parameter_perhitungan | Parameter konversi dan parameter umum. | parameter_id PK; kode_parameter; nilai; satuan; berlaku_mulai; berlaku_sampai; sumber_id FK; versi; catatan. |
| fasilitas | Titik gudang Bulog/pelabuhan. | fasilitas_id PK; nama; jenis; wilayah_id FK nullable; geom POINT; status_verifikasi; status_aktif; catatan; url_bukti; tanggal_verifikasi. |
| ruas_jalan | Jaringan jalan hasil unduh/olah OSM. | jalan_id PK; osm_id; kelas_jalan; nama_jalan nullable; geom LINESTRING; network_version; sumber_id FK. |
| hasil_neraca | Hasil perhitungan neraca per wilayah-tahun. | hasil_neraca_id PK; wilayah_id FK; periode_id FK; produksi_beras_ton; kebutuhan_ton; neraca_ton; rasio; status_neraca; parameter_version; calculated_at. |
| hasil_aksesibilitas | Jarak rute dari wilayah ke fasilitas. | akses_id PK; wilayah_id FK; fasilitas_id FK; jarak_km; geom_rute nullable; network_version; metode; tanggal_hitung; status_rute. |
| model_skoring | Versi model skor ketahanan. | model_id PK; nama_model; versi; metode; periode_acuan; status_persetujuan; catatan; created_at. |
| bobot_kriteria | Bobot dan definisi tiap kriteria. | bobot_id PK; model_id FK; nama_kriteria; bobot; arah_pengaruh; metode_normalisasi; satuan; catatan. |
| hasil_skoring | Nilai komposit dan kelas per wilayah-periode/model. | skor_id PK; wilayah_id FK; periode_id FK; model_id FK; nilai_skor; kelas; rincian_normalisasi JSON; calculated_at. |
| skenario | Parameter skenario konsumsi. | skenario_id PK; pengguna_id FK nullable; periode_id FK; konsumsi_kg; label; status_simulasi; created_at. |
| hasil_skenario | Output skenario per wilayah. | hasil_skenario_id PK; skenario_id FK; wilayah_id FK; kebutuhan_ton; neraca_ton; rasio; status_neraca. |
| audit_log | Jejak perubahan penting. | audit_id PK; pengguna_id FK; aksi; entitas; entitas_id; waktu; ringkasan_perubahan. |


## 10.3 Constraint dan indeks utama

- UNIQUE(kode_wilayah) pada wilayah; hanya 15 kode wilayah yang aktif untuk unit analisis Lampung.
- UNIQUE(wilayah_id, periode_id) pada produksi_padi, penduduk, dan luas_sawah untuk mencegah duplikasi pengamatan.
- UNIQUE(periode_id) pada konsumsi untuk satu nilai konsumsi tingkat provinsi per tahun, kecuali sistem kelak mendukung versi/skenario konsumsi yang berbeda.
- CHECK nilai produksi, penduduk, konsumsi, luas sawah, jarak, dan bobot tidak negatif; konsumsi dan luas sawah harus lebih besar dari nol untuk rumus terkait.
- CHECK rasio neraca tidak dihitung jika kebutuhan bernilai nol; simpan status invalid/error agar pembagian nol tidak terjadi.
- CHECK bobot model tidak negatif dan total bobot model aktif = 1 sesuai toleransi yang disepakati.
- Indeks spasial GiST untuk kolom geom poligon, titik, garis, dan geometri rute; indeks B-tree untuk kode wilayah, tahun, dan foreign key.
- Semua kolom geometry memiliki SRID yang dinyatakan; operasi jarak menggunakan CRS/proses jaringan dengan satuan metrik yang sesuai.

## 10.4 Status data dan provenance

| Status | Arti | Aturan tampilan |
| --- | --- | --- |
| RESMI | Diambil dari sumber resmi sesuai data yang tersedia. | Tampilkan nama instansi, periode, satuan, dan tautan sumber. |
| ASUMSI | Nilai pengganti/ekstrapolasi yang ditetapkan untuk kebutuhan perhitungan, misalnya konsumsi 2025 = 2024. | Tampilkan badge/label ASUMSI pada tabel, grafik, popup, peta jika relevan, dan ekspor. |
| SIMULASI | Data contoh untuk demonstrasi atau skenario yang bukan data resmi. | Tampilkan label SIMULASI dengan jelas dan jangan gabungkan diam-diam dengan deret resmi. |
| DRAFT | Data hasil impor yang belum lengkap atau belum dipublikasikan. | Tidak tampil di dashboard dan peta publik. |
| INVALID | Data gagal validasi. | Tidak dapat dipakai untuk perhitungan; kesalahan tercatat pada batch impor. |


# 11. RANCANGAN ERD

ERD dipecah menjadi tiga pandangan agar relasi tidak terlalu padat pada satu gambar: (1) data masukan tahunan, (2) data spasial dan aksesibilitas, serta (3) hasil analisis dan skenario. Panah menggambarkan relasi satu-ke-banyak (1:N); kolom inti dan foreign key dijelaskan pada Bagian 10.


## 11.1 ERD data masukan

![ERD data masukan tahunan](srs_assets/erd-data-input.png)

*Gambar 3. Relasi master wilayah/periode/sumber dengan data produksi, penduduk, konsumsi, luas sawah, dan batch impor.*


## 11.2 ERD spasial dan aksesibilitas

![ERD data spasial dan aksesibilitas](srs_assets/erd-accessibility.png)

*Gambar 4. Relasi fasilitas dan jaringan jalan dengan hasil aksesibilitas per wilayah.*


## 11.3 ERD hasil analisis dan skenario

![ERD hasil analisis dan skenario](srs_assets/erd-analysis-scenario.png)

*Gambar 5. Relasi hasil neraca, model skor, bobot kriteria, hasil skoring, dan skenario.*


## 11.4 Penjelasan relasi utama

- WILAYAH 1:N data produksi, penduduk, luas sawah, hasil neraca, hasil aksesibilitas, hasil skoring, dan hasil skenario.
- PERIODE 1:N seluruh data tahunan, hasil neraca, hasil skoring, dan skenario.
- SUMBER_DATA 1:N dataset input, fasilitas, dan ruas jalan yang menggunakan sumber tersebut.
- FASILITAS 1:N HASIL_AKSESIBILITAS; satu fasilitas dapat menjadi tujuan analisis beberapa wilayah.
- MODEL_SKORING 1:N BOBOT_KRITERIA dan HASIL_SKORING; satu versi model dapat menghasilkan skor banyak wilayah/periode.
- PENGGUNA 1:N BATCH_IMPORT, SKENARIO, dan AUDIT_LOG; SKENARIO 1:N HASIL_SKENARIO.

## 11.5 Pertimbangan implementasi database

Hasil neraca dan hasil skenario dapat disimpan sebagai tabel hasil atau materialized view. Untuk kebutuhan audit dan reproduksi, rancangan ini menyimpan hasil dengan versi parameter dan waktu kalkulasi. Jika perhitungan dilakukan ulang, gunakan transaksi dan tandai hasil lama sebagai versi terdahulu atau hitung ulang secara terkendali; jangan mengubah data sumber tanpa jejak.


# 12. ANTARMUKA DAN ALUR PENGGUNA


## 12.1 Struktur navigasi

| Menu | Fungsi inti |
| --- | --- |
| Dashboard | Ringkasan indikator provinsi, status wilayah, dan tren. |
| Peta Interaktif | P1–P5; filter tahun; layer; legenda; popup; P6 opsional. |
| Analisis Neraca | Tabel produksi, produksi beras, kebutuhan, neraca, rasio, status. |
| Analisis Distribusi | Fasilitas terpilih, peta lokasi, jarak jaringan, rute bila tersedia. |
| Tren Tahunan | Grafik produksi, rasio, dan perbandingan antarwilayah. |
| Simulasi DSS | Input konsumsi per kapita, hitung ulang, perbandingan dasar vs skenario. |
| Manajemen Data | Login admin, impor CSV, validasi, publish periode, kelola fasilitas/sumber. |
| Daftar Data | Dataset, tautan, instansi, cakupan, periode, satuan, status, dan keterbatasan. |


## 12.2 Alur pengunjung melihat perubahan tahunan

1.  Pengguna membuka Dashboard dan melihat tahun default terbaru yang lengkap.

2.  Pengguna membuka Peta Interaktif dan memilih P5.

3.  Pengguna menggeser slider dari 2021 ke 2025.

4.  Sistem memuat rasio per wilayah pada tahun tersebut dan memperbarui warna poligon, legenda, ringkasan, serta detail.

5.  Pengguna memilih kabupaten/kota untuk melihat angka dan grafik runtun waktunya.


## 12.3 Alur analis membuat skenario konsumsi

1.  Analis memilih periode yang sudah lengkap.

2.  Sistem menampilkan konsumsi dasar dan statusnya (resmi/asumsi).

3.  Analis memasukkan nilai konsumsi alternatif dalam kg/kapita/tahun.

4.  Sistem memvalidasi nilai positif dan menghitung kebutuhan, neraca, rasio, dan status untuk 15 wilayah.

5.  Sistem menampilkan perbandingan data dasar dengan skenario dan memberi label SIMULASI.

6.  Analis dapat mengembalikan tampilan ke data dasar atau menyimpan skenario bila fitur akun diaktifkan.


## 12.4 Alur admin menambah periode 2026

1.  Admin login dan mengunduh template CSV yang sesuai.

2.  Admin mengunggah produksi GKG dan penduduk 2026 untuk 15 kabupaten/kota; nilai konsumsi 2026 juga harus tersedia atau dinyatakan sebagai asumsi/simulasi.

3.  Backend memeriksa struktur, kode wilayah, jumlah baris, duplikasi, satuan, nilai, dan metadata sumber.

4.  Admin membaca ringkasan validasi dan memperbaiki file jika terdapat kesalahan.

5.  Jika data bukan publikasi resmi, admin menandai periode/data sebagai SIMULASI.

6.  Setelah lolos validasi dan lengkap, admin menerbitkan periode.

7.  Backend menghitung ulang indikator; slider, grafik, tabel, dan peta menambahkan 2026.

8.  Sistem mempertahankan data 2021–2025 dan menyimpan log impor.


# 13. KRITERIA PENERIMAAN DAN PENGUJIAN

Pengujian penerimaan dilakukan dengan data yang disetujui pemilik proyek. Angka ekspektasi di bawah menggunakan laporan final sebagai baseline; angka neraca harus dihitung dengan rumus dan presisi yang sama.

| ID | Skenario | Langkah / data uji | Kriteria lulus |
| --- | --- | --- | --- |
| AT-01 | Kelengkapan wilayah | Peta dan database memuat tepat 15 wilayah analisis dengan kode 1801–1813, 1871, 1872. | Lulus bila tidak ada poligon “Danau” atau agregat 1800 sebagai wilayah. |
| AT-02 | Impor produksi | CSV produksi berisi 15 baris unit analisis untuk 2021–2025. | Data diterima; baris 1800 dikecualikan dari data wilayah; agregat sistem dihitung dari 15 wilayah. |
| AT-03 | Pemeriksaan total 2021 | Jumlah produksi GKG 15 wilayah 2021. | Hasil = 2.485.452,78 ton; baris agregat CSV 285.453 ton ditolak untuk agregasi. |
| AT-04 | Pemeriksaan agregat 2025 | Jumlah produksi GKG 15 wilayah 2025. | Hasil = 3.252.627,27 ton. |
| AT-05 | Rumus produksi beras | GKG 2025 total × 0,5748. | Hasil sekitar 1.869.610,15 ton, sesuai presisi pembulatan laporan. |
| AT-06 | Rumus kebutuhan | Penduduk × konsumsi / 1.000 untuk agregat 2025. | Dengan 9.522.900 jiwa dan 79,20 kg, hasil sekitar 754.213,68 ton. |
| AT-07 | Rasio provinsi | Produksi beras / kebutuhan 2025. | Hasil sekitar 2,48 sesuai laporan. |
| AT-08 | Kelas status wilayah 2025 | Hitung rasio per wilayah. | Semua wilayah non-defisit kecuali Bandar Lampung menurut nilai yang dilaporkan. |
| AT-09 | Slider waktu | Pilih 2021, lalu 2025. | Nilai, warna peta, legenda, detail dan grafik berpindah ke periode terpilih. |
| AT-10 | Detail Bandar Lampung | Buka detail Bandar Lampung pada 2021–2025. | Rasio tampil 0,01–0,02 dan status defisit untuk seluruh periode. |
| AT-11 | Fasilitas | Tampilkan P2. | Baseline memuat sembilan fasilitas: delapan gudang Bulog dan Pelabuhan Panjang. |
| AT-12 | Simulasi konsumsi | Masukkan nilai konsumsi alternatif. | Output neraca/rasio berubah; data dasar tidak berubah; label skenario terlihat. |
| AT-13 | Data 2026 simulasi | Impor template 2026 lengkap dan tandai simulasi. | Tahun 2026 muncul setelah validasi; label SIMULASI tampil pada peta/grafik/tabel. |
| AT-14 | P4 belum disetujui | Akses menu/peta P4 tanpa model final. | Sistem tidak menampilkan kelas final; tampilkan status menunggu penetapan. |
| AT-15 | Daftar Data | Buka halaman Daftar Data. | Minimal tiga dataset terbuka disertai link; metadata dan keterbatasan ditampilkan. |
| AT-16 | Atribusi peta | Lihat peta pada semua halaman. | Atribusi OpenStreetMap dan sumber layer tampil. |
| AT-17 | Privasi | Periksa seluruh dataset dan formulir. | Tidak ada nama, NIK, alamat personal, foto, atau pelat nomor individu. |
| AT-18 | Validasi duplikat | Unggah dua record untuk kode-wilayah dan tahun sama. | Sistem menolak atau menahan impor dan menunjukkan baris duplikat. |
| AT-19 | Validasi periode tidak lengkap | Unggah hanya 14 dari 15 wilayah. | Periode tidak dipublikasikan dan tidak masuk slider. |
| AT-20 | Audit perubahan | Ubah parameter konversi atau metadata fasilitas. | Perubahan dicatat dengan pengguna, waktu, entitas, dan ringkasan. |


## 13.1 Baseline angka pembanding dari laporan

| Tahun | Produksi GKG (ton) | Produksi beras (ton) | Penduduk (jiwa) | Kebutuhan (ton) | Rasio provinsi |
| --- | --- | --- | --- | --- | --- |
| 2021 | 2.485.452,78 | 1.428.638,26 | 9.096.500 | 735.906,85 | 1,94 |
| 2022 | 2.688.159,74 | 1.545.154,22 | 9.206.260 | 744.602,31 | 2,08 |
| 2023 | 2.757.898,19 | 1.585.239,88 | 9.313.990 | 757.786,23 | 2,09 |
| 2024 | 2.791.347,53 | 1.604.466,56 | 9.419.590 | 746.031,53 | 2,15 |
| 2025 | 3.252.627,27 | 1.869.610,15 | 9.522.900 | 754.213,68 | 2,48 |

Nilai pada tabel ini merupakan angka final yang dicantumkan dalam point_laporan.md; bila sumber mentah dikoreksi, tabel dan pengujian harus dihitung ulang menggunakan file data_neraca_beras.csv yang disebut dalam laporan, bukan menggunakan baris agregat 1800 dari CSV produksi yang dilampirkan.


# 14. MATRIKS KETERTELUSURAN

| Ketentuan / kebutuhan tugas | Kebutuhan sistem / uji | Pemenuhan dalam SRS |
| --- | --- | --- |
| Syarat 3 data terbuka + link | Halaman Daftar Data; FR-23; AT-15 | Produksi, penduduk, konsumsi memiliki link yang diberikan. |
| Unit analisis kabupaten/kota | FR-04, FR-25, FR-26; AT-01 | 15 poligon; kode wilayah; bukan desa tunggal. |
| Layer digitasi mandiri | FR-05, FR-30; AT-11 | Titik 8 gudang dan 1 pelabuhan dengan metadata bukti. |
| Analisis lebih dari satu variabel | FR-12, FR-17, FR-31, FR-33 | Neraca, aksesibilitas, produktivitas relatif, serta skor berbobot (setelah disahkan). |
| Data dinamis dan 5 periode | FR-08, FR-09, FR-13; AT-09 | 2021–2025 dengan slider dan grafik. |
| Demo memasukkan periode baru | FR-24 sampai FR-29; AT-13, AT-18, AT-19 | Impor tahun 2026 dan pembaruan otomatis jika lengkap. |
| P1 lokasi studi | FR-04, FR-16 | Batas, nama, jalan utama, legenda, skala, arah utara. |
| P2 tematik kualitatif | FR-05 | Kategori gudang dan pelabuhan. |
| P3 tematik kuantitatif | FR-06 | Produksi 2025, rasio absolut, simbol proporsional. |
| P4 hasil analisis | FR-07, FR-33, FR-34 | Kelas ordinal tiga tingkat; bergantung pada keputusan bobot dan kelas. |
| P5 peta dinamis | FR-08 sampai FR-10 | Rasio relatif, lima kelas manual, slider tahun. |
| Data pribadi dilarang | NFR-10; AT-17 | Hanya data agregat dan lokasi fasilitas yang relevan. |


# 15. RISIKO, ASUMSI, DAN KEPUTUSAN TERBUKA

| ID | Isu / risiko | Dampak | Tindakan sebelum rilis |
| --- | --- | --- | --- |
| OD-01 | Bobot, normalisasi, periode acuan, dan batas kelas P4 belum final. | P4 tidak dapat dianggap sebagai hasil yang sah; peringkat dapat berubah bila bobot berubah. | Tetapkan kriteria, metode, bobot, uji sensitivitas, kelas, dan persetujuan dosen/pemilik proyek. |
| OD-02 | Titik asal setiap wilayah untuk routing belum ditentukan. | Jarak jaringan akan berbeda menurut lokasi asal. | Pilih ibu kota kabupaten, centroid, atau point-on-surface; dokumentasikan dan gunakan konsisten. |
| OD-03 | Metode routing/jaringan belum dijalankan. | Belum ada hasil jarak yang dapat disajikan sebagai fakta. | Tetapkan kelas jalan, arah jalan, konektivitas, larangan/akses, snapping, dan metode shortest path; proses dan validasi. |
| OD-04 | Sembilan titik baseline berbeda dari angka awal 12 digitasi. | Perbedaan hitungan pada dokumen proyek. | Gunakan 9 titik dari laporan final; perbarui ringkasan proyek dan tabel daftar data. |
| OD-05 | Ganjar Agung berupa perkiraan dan Mulang Maya belum pasti aktif. | Analisis fasilitas terdekat dapat dipengaruhi status lokasi. | Tampilkan status dan analisis sensitivitas bila fasilitas dikeluarkan. |
| OD-06 | Hanya Pelabuhan Panjang yang lolos kriteria peran beras. | Analisis pelabuhan memiliki satu tujuan dan cakupan terbatas. | Jelaskan kriteria seleksi; jangan menyatakan pelabuhan lain pasti tidak berperan. |
| OD-07 | Konsumsi beras level provinsi diterapkan seragam; 2025 asumsi. | Status surplus dapat terlalu tinggi dan variasi konsumsi lokal tidak terwakili. | Pertahankan label estimasi/asumsi; sediakan skenario konsumsi. |
| OD-08 | Faktor konversi 0,5748 belum diverifikasi terhadap dokumen resmi spesifik. | Produksi beras dan semua hasil neraca sensitif terhadap faktor ini. | Lampirkan rujukan primer BPS dan simpan parameter dengan versi. |
| OD-09 | Produksi 2025 per kabupaten/kota belum dicocokkan satu per satu dengan BPS. | Ketidakpastian pada nilai wilayah 2025. | Lakukan validasi sebelum menyatakan hasil final. |
| OD-10 | Kolom X/Y pada CSV tidak memiliki pemisah desimal dan agregat 1800 2021 salah. | Koordinat bisa salah dan total bisa salah jika impor naif. | Abaikan X/Y sampai dikonfirmasi; hitung agregat dari 15 wilayah; log anomali baris 1800. |
| OD-11 | URL dataset spesifik luas sawah dan URL bukti per fasilitas belum lengkap. | Metadata tidak sepenuhnya dapat ditelusuri. | Tambahkan URL/file asli, tanggal akses, lisensi, dan bukti per titik. |
| OD-12 | Jaringan jalan OSM dapat tidak mencerminkan kondisi aktual. | Rute/jarak model bisa berbeda dari kondisi lapangan. | Cantumkan versi tanggal unduhan, sumber, asumsi, dan catatan keterbatasan. |
| OD-13 | Data penduduk/konsumsi untuk 2026 belum disediakan. | Slider 2026 belum dapat menampilkan neraca lengkap. | Demo harus menginput seluruh komponen wajib atau memberi status simulasi/asumsi yang jelas. |
| OD-14 | Kriteria bobot disebut 3 komponen dalam ringkasan awal tetapi 4 dalam laporan final terbaru. | Model skor dapat berbeda antarversi dokumen. | Gunakan 4 kandidat indikator dari point_laporan.md terbaru; minta pengesahan final sebelum implementasi P4. |


## 15.1 Daftar keputusan yang harus disahkan

1.  Apakah nama SIPANDA disetujui atau hanya digunakan sebagai nama kerja?

2.  Titik asal kabupaten/kota untuk analisis jaringan: ibu kota, centroid, atau point-on-surface?

3.  Apakah aksesibilitas mengukur jarak terpendek saja, atau akan menambahkan waktu tempuh dengan model kecepatan?

4.  Kelas jalan dan aturan konektivitas apa yang digunakan dalam routing?

5.  Apa bobot empat kriteria P4, metode normalisasi, dasar periode, dan batas rendah/sedang/tinggi?

6.  Apakah P4 dihitung per tahun atau untuk satu periode acuan? Bagaimana indikator produktivitas 2025 yang statis digunakan pada skor historis?

7.  Apakah skenario dapat disimpan oleh analis atau hanya dihitung sementara tanpa akun?

8.  Penyedia tile OSM-compatible mana yang akan digunakan untuk lingkungan demo/hosting?

9.  Sumber primer dan tautan unduhan untuk SIMOTANDI, faktor konversi 0,5748, serta bukti lokasi masing-masing fasilitas.


# LAMPIRAN A. DAFTAR DATA DAN TAUTAN

Halaman Daftar Data di dalam SIPANDA minimal menampilkan tiga sumber terbuka yang diwajibkan tugas. Rincian berikut adalah daftar awal berdasarkan tautan yang diberikan pengguna; metadata lisensi, tanggal unduh, dan versi file tetap perlu dicatat saat implementasi.

| Dataset | Tautan | Cakupan / peran |
| --- | --- | --- |
| Produksi padi (ton) | https://opendata.lampungprov.go.id/dataset/produksi-tanaman-padi-ton | Kabupaten/kota; data tahunan 2021–2025; indikator dinamis. |
| Proyeksi Penduduk 2020–2035 Hasil SP2020 | https://bappeda.lampungprov.go.id/index.php/berkas/Proyeksi%20Penduduk%20Kabupaten_Kota%20Provinsi%20Lampung%202020-2035%20Hasil%20Sensus%20Penduduk%202020.pdf | Penduduk kabupaten/kota; input kebutuhan. |
| Konsumsi pangan per kapita | https://opendata.lampungprov.go.id/dataset/presentase-konsumsi-pangan-per-kapita | Nilai konsumsi tingkat provinsi 2021–2024; 2025 asumsi. |
| Batas administrasi Lampung | https://data.amerigeoss.org/dataset/indonesia-lampung-administrative-boundary-polygons-levels-1-4 | Geometri level 2; 15 kabupaten/kota setelah filter. |
| Jaringan jalan Indonesia / OSM | https://download.geofabrik.de/asia/indonesia.html | Jaringan jalan untuk analisis rute; data harus diberi tanggal/versi unduhan. |
| SIMOTANDI luas baku sawah | Belum dicantumkan dalam berkas; tambahkan tautan/file sumber resmi. | Data snapshot April 2025; produktivitas relatif. |
| Digitasi fasilitas | Simpan tautan bukti individual pada setiap record fasilitas. | Delapan gudang Bulog dan satu pelabuhan Panjang. |


# LAMPIRAN B. TEMPLATE CSV DAN VALIDASI


## B.1 Template produksi padi

`kode_wilayah,tahun,produksi_gkg_ton,status_data,sumber_id`  
`1801,2026,59773.87,SIMULASI,1`  
`1802,2026,147439.74,SIMULASI,1`  
Nilai di atas hanya contoh bentuk template, bukan data produksi 2026 yang benar. File aktual harus memiliki satu baris untuk masing-masing 15 kode wilayah dan tahun yang sama.


## B.2 Template penduduk

`kode_wilayah,tahun,jumlah_jiwa,status_data,sumber_id`  
`1801,2026,319300,SIMULASI,2`  
`1802,2026,678020,SIMULASI,2`  
Nilai di atas hanya contoh bentuk template, bukan data penduduk 2026 yang benar.


## B.3 Template konsumsi per kapita

`tahun,konsumsi_kg_perkapita_tahun,status_data,sumber_id,keterangan`  
`2026,79.20,SIMULASI,3,Contoh asumsi untuk demo; bukan angka resmi`  

## B.4 Validasi minimal

- Header wajib tersedia dan sesuai template; satuan disebut eksplisit.
- kode_wilayah harus merupakan salah satu kode 1801–1813, 1871, atau 1872; kode 1800 ditolak sebagai unit wilayah.
- Untuk periode yang akan dipublikasikan, jumlah kode wilayah unik harus tepat 15 untuk setiap indikator wajib.
- Tidak boleh ada pasangan kode_wilayah–tahun duplikat.
- produksi_gkg_ton, jumlah_jiwa, konsumsi_kg_perkapita_tahun, dan luas_baku_ha harus numerik dan tidak negatif; nilai untuk rumus harus positif.
- Tahun harus berupa integer dan sama dengan periode impor yang dipilih.
- Status data harus salah satu dari RESMI, ASUMSI, SIMULASI, DRAFT, INVALID.
- Nilai kosong, separator ribuan/decimal ambigu, dan kolom koordinat tanpa format yang terkonfirmasi harus ditolak atau ditandai untuk verifikasi.
- Baris agregat provinsi tidak diimpor sebagai satuan analisis; agregat dihitung oleh sistem.
- Sumber data dan URL/bukti disimpan sebagai metadata.

# LAMPIRAN C. GLOSARIUM

| Istilah | Makna |
| --- | --- |
| ADM2_PCODE | Kode wilayah administrasi level 2 yang digunakan untuk join batas kabupaten/kota. |
| Choropleth / koroplet | Peta poligon yang warnanya menggambarkan nilai atribut wilayah. |
| Unique values / categorized | Simbologi kategori untuk data nominal. |
| Graduated | Simbologi kelas untuk data kuantitatif. |
| Jenks / Natural Breaks | Metode klasifikasi yang membentuk kelas berdasarkan pengelompokan nilai alami dalam data. |
| Rasio absolut | Jumlah/total pada satu wilayah; dalam proyek ini produksi GKG total yang divisualisasikan dengan simbol proporsional. |
| Rasio relatif | Nilai per satuan atau perbandingan; dalam proyek ini rasio ketersediaan/kebutuhan dan produktivitas relatif. |
| AHP | Analytical Hierarchy Process; metode pembobotan berpasangan yang dapat dipertimbangkan, tetapi belum ditetapkan. |
| Shortest path | Lintasan dengan total panjang terpendek pada graf jaringan yang digunakan. |
| PostGIS | Ekstensi spasial PostgreSQL untuk penyimpanan dan analisis geometri. |
| Tile layer | Citra peta dasar yang dikirim sebagai potongan tile, terpisah dari layer tematik milik aplikasi. |




## Appendix D. Invariants for implementation agents

This section is an operational checklist. It does not replace the numbered requirements above.

### D.1 Invariants of the domain model

- There are exactly 15 analysis regions. Use official region codes as stable keys; do not join only by display name.
- Annual observations are normalized as region-period records. New years add records; they do not add hard-coded database columns such as `produksi_2026`.
- Province totals are calculated from the 15 region records. The source CSV's `1800` row is excluded from analytical region records.
- Data states are explicit: `RESMI`, `ASUMSI`, `SIMULASI`, `DRAFT`, `INVALID`.
- Derived results retain the calculation parameter/version, source lineage, calculation timestamp, and import batch where applicable.
- Scenarios are separate records and never overwrite baseline results.

### D.2 Invariants of calculation

- Production rice estimate = GKG production × conversion factor 0.5748 (unless a formally approved parameter version replaces it).
- Rice need (ton) = population × per-capita consumption (kg/person/year) ÷ 1,000.
- Balance (ton) = estimated rice production − estimated rice need.
- Availability ratio = estimated rice production ÷ estimated rice need. A ratio below 1 is a deficit under this project's definition.
- If need is zero or missing, do not divide; return a controlled invalid/unavailable state.
- Productivity indicator is called **productivitas relatif** and is only calculated for 2025 from GKG 2025 divided by April 2025 standing paddy-field area. Do not rename it official agronomic yield.

### D.3 Invariants of spatial data and cartography

- Polygon choropleths represent relative values or ordinal classes, not raw absolute totals.
- P3 production GKG total uses proportional circle area at a representative point.
- P2 facility type is nominal and uses category/unique-value symbology.
- P5 ratio uses the five manual intervals: `<1`, `1–<1.5`, `1.5–<3`, `3–<6`, `≥6`.
- P4 is hidden or explicitly marked pending until the scoring method is approved.
- All maps show title, period, units, source, classification method where relevant, legend, scale, north indicator, and basemap attribution.
- GeoJSON delivered to web maps uses WGS 84/EPSG:4326. Distance/network calculations use a suitable metric CRS/network method.

### D.4 Definition of done for a feature change

A feature change is not complete until:

1. Requirements and impacted screens/data entities are identified.
2. Empty/loading/error/permission states are considered.
3. Data provenance and status labels remain visible.
4. Data validations and automated tests are updated.
5. Acceptance scenarios still pass or have an approved update.
6. `SRS.md`, `design.md`, API reference, ERD, or changelog are updated when the contract changes.
7. No synthetic values are presented as official values.

### D.5 Change log template

| Field | Required content |
|---|---|
| Tanggal | Tanggal perubahan |
| Versi | Versi aplikasi/dokumen |
| Area | Modul, endpoint, tabel, atau peta yang berubah |
| Requirement | FR/NFR/BR/AT yang terkait |
| Alasan | Masalah/kebutuhan yang dijawab |
| Dampak data | Migrasi, perubahan rumus, backfill, atau tidak ada |
| Validasi | Tes yang dijalankan dan hasilnya |
| Persetujuan | Pihak yang menyetujui perubahan metodologis |


# PENUTUP

SRS ini menjadi baseline kebutuhan SIPANDA. Sebelum implementasi P4 dan analisis aksesibilitas difinalkan, pemilik proyek perlu mengesahkan daftar keputusan terbuka pada Bagian 15. Data sumber yang belum memiliki tautan atau bukti yang dapat ditelusuri harus dilengkapi. Setiap perubahan data, parameter, dan metode analisis wajib terdokumentasi agar hasil dapat diuji dan direproduksi.

