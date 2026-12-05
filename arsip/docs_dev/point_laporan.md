# point_laporan.md - Bahan laporan SI-04 (hanya bagian yang sudah final)

Status: 2 Desember 2026. Dibuat supaya anggota lain bisa menyusun naskah ke format yang dipilih (Format A JTIIK atau Format B JACOST). Isi di sini hanya yang sudah diputuskan dan angkanya sudah terverifikasi. Bagian yang masih menunggu hasil atau keputusan sengaja TIDAK dimasukkan (lihat bagian 11).

## 0. Cara memakai file ini
- Salin per bagian ke naskah. Angka dan kalimat di sini sudah konsisten satu sama lain.
- Kedua format punya bab yang sama: Pendahuluan, Metode Penelitian, Hasil dan Pembahasan, Kesimpulan, Daftar Rujukan. Pemetaan: bagian 2 sampai 3 -> Pendahuluan; bagian 4 sampai 7 -> Metode Penelitian; bagian 8 -> Hasil dan Pembahasan (sebagian); bagian 9 -> dapat masuk Metode (rancangan) atau Pembahasan; bagian 10 -> Pembahasan (keterbatasan).
- Format A mewajibkan sitasi Harvard dan Format B sitasi IEEE bernomor dengan minimal 10 rujukan primer 5 tahun terakhir. Rujukan literatur BELUM ada di file ini (lihat bagian 11).
- Anggota kelompok: Tazkia Farra Saleha (2417052003), Sandi Zuliansyah (2417052010), Putri Fauziah Rahma (2417052012). Prodi S1 Sistem Informasi.

## 1. Judul
**Analisis Neraca Beras dan Aksesibilitas Distribusi Antarkabupaten di Provinsi Lampung Berbasis WebGIS** (12 kata, tanpa tahun dan tanpa subjudul).

## 2. Latar belakang (fakta yang boleh dipakai)
- Produksi padi (GKG) 15 kabupaten/kota di Provinsi Lampung naik dari 2.485.452,78 ton pada 2021 menjadi 3.252.627,27 ton pada 2025, atau sekitar 30,9 persen. Total tiap tahun sudah dicocokkan dengan total BPS.
- Produksi tidak tersebar merata. Kebutuhan konsumsi juga berbeda antarwilayah mengikuti jumlah penduduk. Akibatnya ada kabupaten yang menghasilkan beras jauh melebihi kebutuhannya, dan ada yang bergantung pada pasokan dari luar wilayahnya. Pola ini sulit terbaca dari tabel, sehingga perlu dipetakan dan dianalisis secara spasial.
- Hasil perhitungan awal menunjukkan ketimpangan tersebut (lihat bagian 8): Bandar Lampung berada jauh di bawah kebutuhan pada seluruh tahun, sedangkan Mesuji dan Tulang Bawang memiliki rasio tertinggi.
- Pertanyaan lanjutan: seberapa mudah wilayah-wilayah itu menjangkau simpul distribusi (gudang Bulog dan pelabuhan) melalui jaringan jalan.

## 3. Rumusan masalah dan tujuan (yang sudah final)
Rumusan masalah:
1. Kabupaten/kota mana di Provinsi Lampung yang surplus atau defisit beras pada 2021-2025, dan bagaimana perubahannya dari tahun ke tahun?
2. Seberapa terjangkau tiap kabupaten/kota ke gudang Bulog dan pelabuhan melalui jaringan jalan?

Tujuan:
1. Menghitung neraca beras per kabupaten/kota untuk 2021-2025.
2. Menganalisis keterjangkauan tiap kabupaten/kota ke gudang Bulog dan pelabuhan melalui jaringan jalan.
3. Menyajikan hasil dalam WebGIS yang memuat slider tahun sehingga perubahan antarwaktu dapat ditelusuri.

Pengguna hasil: Perum Bulog Kanwil Lampung; Dinas Ketahanan Pangan, Tanaman Pangan, dan Hortikultura Provinsi Lampung; Bappeda Provinsi Lampung (perencanaan distribusi dan cadangan beras).

Wilayah studi: Provinsi Lampung, unit analisis 15 kabupaten/kota (Lampung Barat, Tanggamus, Lampung Selatan, Lampung Timur, Lampung Tengah, Lampung Utara, Way Kanan, Tulang Bawang, Pesawaran, Pringsewu, Mesuji, Tulang Bawang Barat, Pesisir Barat, Bandar Lampung, Metro).

## 4. Data dan sumber
| Data | Sumber | Keterangan |
|---|---|---|
| Produksi padi per kabupaten/kota, 2021-2025 (ton GKG) | Dinas Ketahanan Pangan, Tanaman Pangan, dan Hortikultura Provinsi Lampung (Satu Data Lampung), https://opendata.lampungprov.go.id/dataset/produksi-tanaman-padi-ton | Total 15 kabupaten tiap tahun cocok dengan total BPS |
| Penduduk per kabupaten/kota, 2021-2025 | BPS Provinsi Lampung, Proyeksi Penduduk Kabupaten/Kota 2020-2035 Hasil SP2020 (berkas di bappeda.lampungprov.go.id) | Total 15 kabupaten cocok dengan total provinsi tiap tahun |
| Konsumsi beras per kapita (kg/kapita/tahun) | Dinas Ketahanan Pangan, Tanaman Pangan, dan Hortikultura Provinsi Lampung (Satu Data Lampung), https://opendata.lampungprov.go.id/dataset/presentase-konsumsi-pangan-per-kapita | 2021-2024, hanya level provinsi; 2025 memakai angka 2024 (asumsi) |
| Luas baku sawah per kabupaten/kota | Kementerian Pertanian, SIMOTANDI, Luas Sawah pada Fase Pertanaman Padi (Landsat 8), Edisi 214, 7-22 April 2025, kolom Luas Baku Sawah | Satu periode (April 2025), diperlakukan statis |
| Batas administrasi kabupaten/kota | UN OCHA / HDX, Indonesia administrative level 0-4 boundaries (COD-AB), level 2 | Dataset nasional (522 fitur level 2), difilter ke Lampung (kode ID18) menjadi 15 kabupaten/kota; poligon "Danau" dikeluarkan; nilai valid_on 1 April 2020; terakhir diperbarui di HDX 23 Juni 2026; disederhanakan sekitar 30 m untuk WebGIS |
| Jaringan jalan | OpenStreetMap, kelas jalan trunk, primary, dan secondary | Tidak selalu mencerminkan kondisi nyata |
| Fasilitas distribusi beras (gudang Bulog dan pelabuhan) | Digitasi mandiri: koordinat awal dari Google Maps, diverifikasi dengan citra satelit dan Street View; nama pelabuhan dari RKPD Provinsi Lampung 2026 | Lihat bagian 6 |

Parameter: rasio konversi GKG ke beras = 0,5748; konsumsi beras per kapita 2021 = 80,9; 2022 = 80,88; 2023 = 81,36; 2024 = 79,2; 2025 = 79,2 (asumsi).

## 5. Metode (yang sudah final)
Neraca beras tiap kabupaten/kota dihitung per tahun:

- Produksi beras = produksi GKG x 0,5748
- Kebutuhan beras = jumlah penduduk x konsumsi beras per kapita
- Selisih (neraca) = produksi beras - kebutuhan beras
- Rasio ketersediaan terhadap kebutuhan = produksi beras / kebutuhan beras (di bawah 1 berarti defisit; 1 atau lebih berarti surplus)

Produktivitas relatif lahan sawah 2025 = produksi GKG 2025 / luas baku sawah (ton GKG/ha). Karena produksi dan luas sawah berasal dari dua sumber berbeda, indikator ini disebut relatif dan bukan produktivitas agronomis resmi (yang memakai luas panen). Luas baku sawah hanya satu periode sehingga dipasangkan dengan produksi 2025 saja.

Pemetaan: peta simbol proporsional untuk produksi 2025 (satu warna, luas lingkaran sebanding produksi); peta koroplet rasio dengan klasifikasi manual lima kelas, batas 1; 1,5; 3; dan 6 (batas utama di angka 1 yang memisahkan defisit dan surplus); peta koroplet produktivitas relatif dengan natural breaks (Jenks) lima kelas. Skema warna sequential satu gradasi.

## 6. Fasilitas distribusi yang dihitung
Gudang Bulog dan pelabuhan dipilih sebagai simpul logistik dengan kriteria tertulis. Hanya titik yang lolos kriteria yang ikut dihitung: **9 titik = 8 gudang Bulog + 1 pelabuhan (Panjang)**.

Gudang Bulog yang dihitung (8): Campang Raya (Bandar Lampung); GSP Bhakti Rasa (Lampung Selatan); Gedong Dalam (Lampung Timur); Menggala/Pagar Dewa (Tulang Bawang); Mulang Maya (Lampung Utara); Pisang Baru (Way Kanan); Rantau Tijang (Tanggamus); Ganjar Agung (Metro).
- Tujuh gudang pertama berstatus **terverifikasi** (ada bukti visual kompleks gudang, misalnya papan nama Bulog dan bangunan gudang di citra atau Street View).
- **Ganjar Agung berstatus "lolos kriteria", bukan terverifikasi**: keberadaan gudang Bulog Metro didokumentasikan sumber berita (stok sekitar 3.658 ton, berita 7 Februari 2025), tetapi bangunan gudangnya belum teridentifikasi pada citra (tidak ada gudang dalam sekitar 100 m dari pin), sehingga posisi titik adalah perkiraan.
- Mulang Maya milik Bulog tetapi sempat ditawarkan untuk disewakan, sehingga status aktifnya belum pasti.
- Bulog melaporkan 13 kompleks gudang induk (dan sekitar 40 gudang sewa); daftar alamat lengkap tidak dipublikasikan. Yang didigitasi hanya yang dapat diverifikasi lokasinya. Gudang sewa dan gudang rencana tidak didigitasi.

Pelabuhan: dari delapan nama pada RKPD (Panjang, Kota Agung, Sebalang, Labuhan Maringgai, Menggala, Mesuji, Bakauheni, Teluk Betung) hanya **Panjang** yang lolos, karena hanya Panjang yang ditemukan dokumentasinya sebagai pelabuhan bongkar muat beras (sumber primer untuk Panjang belum dicatat). Pelabuhan lain tidak dihitung karena tidak ditemukan dokumentasi peran berasnya: Kota Agung (pelabuhan perikanan dan barang umum lokal), Sebalang (pengumpan regional/pelayaran rakyat), Labuhan Maringgai (pelabuhan perikanan dan KUPP Kelas III lokal), Menggala (angkutan sungai lokal), Mesuji (dermaga sungai lokal tanpa fasilitas bongkar muat), Bakauheni (penyeberangan feri; beras via truk penyeberangan tidak dimodelkan). Teluk Betung tidak didigitasi. Rumusan yang disarankan di naskah: "tidak ditemukan dokumentasi peran beras", bukan "terbukti tidak berperan".

## 7. Rancangan WebGIS (rancangan, belum diimplementasikan)
Leaflet.js dengan data GeoJSON dan CSV. Fitur yang dirancang: slider tahun 2021-2025 pada peta rasio; klik kabupaten untuk melihat neraca dan fasilitas terdekat; grafik tren; input konsumsi per kapita yang dapat diubah sebagai skenario; form atau unggah CSV untuk menambah periode baru (data demo 2026 diberi label SIMULASI).

## 8. Hasil neraca dan produktivitas (angka final)
### 8.1 Agregat provinsi (15 kabupaten/kota)
| Tahun | Produksi GKG (ton) | Produksi beras (ton) | Penduduk (jiwa) | Konsumsi (kg/kapita/tahun) | Kebutuhan (ton) | Rasio |
|---|---|---|---|---|---|---|
| 2021 | 2.485.452,78 | 1.428.638,26 | 9.096.500 | 80,90 | 735.906,85 | 1,94 |
| 2022 | 2.688.159,74 | 1.545.154,22 | 9.206.260 | 80,88 | 744.602,31 | 2,08 |
| 2023 | 2.757.898,19 | 1.585.239,88 | 9.313.990 | 81,36 | 757.786,23 | 2,09 |
| 2024 | 2.791.347,53 | 1.604.466,56 | 9.419.590 | 79,20 | 746.031,53 | 2,15 |
| 2025 | 3.252.627,27 | 1.869.610,15 | 9.522.900 | 79,20 (asumsi) | 754.213,68 | 2,48 |

### 8.2 Produksi padi per kabupaten/kota (ton GKG)
| Kabupaten/kota | 2021 | 2022 | 2023 | 2024 | 2025 |
|---|---|---|---|---|---|
| Lampung Barat | 60.665,89 | 62.802,09 | 70.922,62 | 63.045,97 | 59.773,87 |
| Tanggamus | 123.414,48 | 128.674,92 | 147.163,03 | 135.017,18 | 147.439,74 |
| Lampung Selatan | 330.325,73 | 339.941,87 | 294.548,78 | 317.834,20 | 460.852,55 |
| Lampung Timur | 397.374,49 | 449.294,90 | 475.668,41 | 482.716,29 | 526.198,40 |
| Lampung Tengah | 489.447,65 | 566.601,47 | 608.009,47 | 614.016,70 | 694.734,20 |
| Lampung Utara | 74.260,22 | 63.452,76 | 72.390,72 | 63.178,90 | 107.275,85 |
| Way Kanan | 82.234,55 | 100.985,27 | 84.631,42 | 95.711,27 | 119.141,68 |
| Tulang Bawang | 232.508,52 | 268.323,74 | 319.193,91 | 375.139,71 | 383.194,16 |
| Pesawaran | 113.402,71 | 130.558,89 | 121.692,61 | 115.934,28 | 157.353,95 |
| Pringsewu | 122.185,57 | 137.096,53 | 128.637,72 | 143.902,58 | 154.782,29 |
| Mesuji | 336.767,80 | 296.934,72 | 296.526,82 | 271.572,19 | 282.557,74 |
| Tulang Bawang Barat | 33.802,34 | 50.700,33 | 45.954,48 | 29.538,83 | 53.622,74 |
| Pesisir Barat | 62.295,74 | 60.772,93 | 60.121,34 | 51.619,38 | 72.006,79 |
| Bandar Lampung | 2.561,57 | 2.721,97 | 2.444,11 | 2.716,27 | 3.365,10 |
| Metro | 24.205,52 | 29.297,35 | 29.992,75 | 29.403,78 | 30.328,21 |

### 8.3 Penduduk per kabupaten/kota (jiwa)
| Kabupaten/kota | 2021 | 2022 | 2023 | 2024 | 2025 |
|---|---|---|---|---|---|
| Lampung Barat | 305.170 | 308.850 | 312.430 | 315.920 | 319.300 |
| Tanggamus | 646.510 | 654.590 | 662.540 | 670.370 | 678.020 |
| Lampung Selatan | 1.075.710 | 1.090.460 | 1.105.000 | 1.119.310 | 1.133.390 |
| Lampung Timur | 1.119.420 | 1.131.130 | 1.142.580 | 1.153.770 | 1.164.700 |
| Lampung Tengah | 1.473.680 | 1.491.200 | 1.508.330 | 1.525.090 | 1.541.430 |
| Lampung Utara | 641.350 | 647.670 | 653.850 | 659.890 | 665.760 |
| Way Kanan | 478.500 | 484.850 | 491.110 | 497.260 | 503.310 |
| Tulang Bawang | 434.470 | 439.870 | 445.170 | 450.340 | 455.400 |
| Pesawaran | 482.070 | 488.190 | 494.280 | 500.300 | 506.260 |
| Pringsewu | 409.330 | 414.470 | 419.590 | 424.680 | 429.740 |
| Mesuji | 230.420 | 234.200 | 237.940 | 241.600 | 245.210 |
| Tulang Bawang Barat | 288.690 | 292.150 | 295.480 | 298.700 | 301.790 |
| Pesisir Barat | 164.610 | 167.190 | 169.750 | 172.320 | 174.860 |
| Bandar Lampung | 1.176.450 | 1.189.440 | 1.202.070 | 1.214.330 | 1.226.210 |
| Metro | 170.120 | 172.000 | 173.870 | 175.710 | 177.520 |

### 8.4 Rasio ketersediaan beras terhadap kebutuhan (di bawah 1 = defisit)
| Kabupaten/kota | 2021 | 2022 | 2023 | 2024 | 2025 |
|---|---|---|---|---|---|
| Lampung Barat | 1,41 | 1,45 | 1,60 | 1,45 | 1,36 |
| Tanggamus | 1,36 | 1,40 | 1,57 | 1,46 | 1,58 |
| Lampung Selatan | 2,18 | 2,22 | 1,88 | 2,06 | 2,95 |
| Lampung Timur | 2,52 | 2,82 | 2,94 | 3,04 | 3,28 |
| Lampung Tengah | 2,36 | 2,70 | 2,85 | 2,92 | 3,27 |
| Lampung Utara | 0,82 | 0,70 | 0,78 | 0,69 | 1,17 |
| Way Kanan | 1,22 | 1,48 | 1,22 | 1,40 | 1,72 |
| Tulang Bawang | 3,80 | 4,34 | 5,07 | 6,05 | 6,11 |
| Pesawaran | 1,67 | 1,90 | 1,74 | 1,68 | 2,26 |
| Pringsewu | 2,12 | 2,35 | 2,17 | 2,46 | 2,61 |
| Mesuji | 10,38 | 9,01 | 8,80 | 8,16 | 8,36 |
| Tulang Bawang Barat | 0,83 | 1,23 | 1,10 | 0,72 | 1,29 |
| Pesisir Barat | 2,69 | 2,58 | 2,50 | 2,17 | 2,99 |
| Bandar Lampung | 0,02 | 0,02 | 0,01 | 0,02 | 0,02 |
| Metro | 1,01 | 1,21 | 1,22 | 1,21 | 1,24 |

Temuan yang boleh ditulis (semua dari tabel 8.4):
- Bandar Lampung defisit pada seluruh tahun 2021-2025 (rasio 0,01 sampai 0,02).
- Lampung Utara defisit pada 2021, 2022, 2023, 2024 (rasio 0,69 sampai 0,82) dan surplus pada 2025 (1,17).
- Tulang Bawang Barat defisit pada 2021, 2024 dan surplus pada 2022, 2023, dan 2025.
- Pada 2025 semua kabupaten/kota surplus kecuali Bandar Lampung.
- Mesuji memiliki rasio tertinggi pada seluruh tahun (8,16 sampai 10,38), disusul Tulang Bawang (3,80 pada 2021 dan 6,11 pada 2025). Pada 2025 rasio terendah di antara kabupaten surplus adalah Lampung Utara (1,17).
- Metro berada tepat di atas batas pada 2021 (1,01).
- Rasio dihitung dengan konsumsi seragam level provinsi, sehingga perbedaan antarkabupaten mencerminkan produksi dan jumlah penduduk, bukan perbedaan pola konsumsi.

### 8.5 Luas baku sawah dan produktivitas relatif 2025
| Kabupaten/kota | Luas baku sawah (ha) | Produksi GKG 2025 (ton) | Produktivitas relatif (ton GKG/ha) |
|---|---|---|---|
| Lampung Barat | 10.513 | 59.773,87 | 5,69 |
| Tanggamus | 16.214 | 147.439,74 | 9,09 |
| Lampung Selatan | 35.492 | 460.852,55 | 12,98 |
| Lampung Timur | 62.066 | 526.198,40 | 8,48 |
| Lampung Tengah | 81.371 | 694.734,20 | 8,54 |
| Lampung Utara | 14.954 | 107.275,85 | 7,17 |
| Way Kanan | 14.582 | 119.141,68 | 8,17 |
| Tulang Bawang | 52.074 | 383.194,16 | 7,36 |
| Pesawaran | 14.391 | 157.353,95 | 10,93 |
| Pringsewu | 13.232 | 154.782,29 | 11,70 |
| Mesuji | 29.648 | 282.557,74 | 9,53 |
| Tulang Bawang Barat | 7.318 | 53.622,74 | 7,33 |
| Pesisir Barat | 8.589 | 72.006,79 | 8,38 |
| Bandar Lampung | 439 | 3.365,10 | 7,67 |
| Metro | 2.986 | 30.328,21 | 10,16 |

Total luas baku sawah 15 kabupaten/kota = 363.869 ha (total provinsi pada sumber 363.871 ha; selisih 2 ha karena pembulatan). Produktivitas relatif provinsi 2025 = 8,94 ton GKG/ha. Tertinggi Lampung Selatan (12,98), terendah Lampung Barat (5,69). Interpretasikan hati-hati: indikator relatif dari dua sumber berbeda.

## 9. Batas administrasi: ringkasan pemeriksaan
- File nasional level 2 berisi 522 fitur. Berkode provinsi Lampung (ID18) ada 16, yaitu 15 kabupaten/kota ditambah satu poligon "Danau" yang dikeluarkan.
- Pesisir Barat (ID1813) terpisah dari Lampung Barat (ID1801).
- Penggabungan data memakai kode wilayah (adm2_pcode), bukan nama, karena nama di file batas berbeda dengan tabel data (misalnya "Kota Bandar Lampung", "Kota Metro", "Tulangbawang").
- Satu poligon menjadi tidak valid setelah penyederhanaan garis dan diperbaiki dengan Fix Geometries. Luas tiap poligon sudah dicek cocok dengan atributnya.

## 10. Keterbatasan (final)
- Konsumsi beras per kapita hanya tersedia level provinsi dan dipakai seragam untuk 15 kabupaten/kota; konsumsi 2025 memakai angka 2024 sebagai asumsi; pembanding nasional (sekitar 92,4 kg/kapita/tahun pada 2024) lebih tinggi, sehingga surplus dapat terlihat lebih besar dari kenyataan. Karena itu konsumsi dijadikan skenario di WebGIS.
- Neraca belum memperhitungkan susut, benih, pakan, dan perdagangan antarwilayah, sehingga disajikan sebagai estimasi.
- Rasio konversi GKG ke beras 0,5748 dihitung dari data BPS dan belum diverifikasi ke dokumentasi BPS.
- Luas baku sawah hanya satu periode (April 2025) dan diperlakukan statis; perubahan alih fungsi lahan 2021-2025 tidak tercermin.
- Produksi dan luas sawah berasal dari dua sumber berbeda, sehingga produktivitas bersifat relatif. Produksi 2025 per kabupaten baru dicocokkan pada total provinsi, belum satu per satu dengan BPS.
- Batas administrasi versi 2020 (valid_on) dan disederhanakan sekitar 30 m.
- Daftar gudang Bulog tidak lengkap (hanya yang dapat diverifikasi dari 13 kompleks); lokasi Ganjar Agung berupa perkiraan; pelabuhan hanya Panjang yang memenuhi kriteria.
- Jaringan jalan OSM tidak selalu mencerminkan kondisi nyata.

## 11. Status terbaru & yang masih tersisa (update 3 Desember 2026)
- **Hasil jarak/aksesibilitas** ke gudang dan pelabuhan (`kabkota_neraca_akses.geojson`): sudah selesai dihitung di QGIS (centroid kabupaten/kota melalui jaringan jalan OSM trunk/primary/secondary + offset lurus ke 9 fasilitas `fasilitas_terhitung.geojson`) dan sudah dimasukkan ke WebGIS (`hasil_aksesibilitas`, status `TERHITUNG`). Tabel "jaringan vs lurus" untuk perbandingan di laporan masih perlu dicek.
- **Skor ketahanan beras, bobot, batas kelas, dan peta P4**: bobot final disetujui (`rasio 0,40 / aksesibilitas 0,30 [BOBOT_GUD = 0,5] / produktivitas 0,15 / tren 0,15`, batas `< 0,47`, `0,47 – < 0,66`, `>= 0,66`, sebaran 2 Rendah / 7 Sedang / 6 Tinggi) dan sudah dimasukkan ke WebGIS (`v1.0-final`, `DISETUJUI`, berbasis data 2025).
- **Palet warna peta web vs cetak (QGIS)**: hex warna kelas P4, P5, dan P6 dari QGIS masih perlu dicatat untuk disamakan dengan peta cetak.
- **Gambar peta (layout P1-P6) dan tangkapan layar WebGIS**: P1, P2, ekspor ulang P3/P4/P6 (versi koreksi Tanggamus `9,09`), dan tangkapan layar WebGIS belum dibuat/final.
- **Kesimpulan dan saran**: siap disusun berdasarkan hasil jarak dan skor final.
- **Rujukan literatur**: belum dicari. Harus rujukan nyata dan bisa dicek (Format B: minimal 10 yang primer dan 5 tahun terakhir).
- **Judul bahasa Inggris, abstrak (Indonesia dan Inggris), dan kata kunci**: ditulis setelah hasil final.
- **Pemilihan Format A atau Format B**: diserahkan ke anggota yang menyusun naskah.

## 12. Hal yang perlu dijaga saat menulis
- Tulis status sesuai kenyataan (terverifikasi, lolos kriteria, perkiraan). Jangan menulis klaim yang belum dicek.
- Sebut semua hasil neraca sebagai estimasi.
- Jangan menyebut tahun atau versi data yang belum terlihat di sumber aslinya.
- Angka di bagian 8 dihasilkan langsung dari data_neraca_beras.csv; kalau ada koreksi data, hitung ulang tabel 8.1 sampai 8.5 dari file itu.
