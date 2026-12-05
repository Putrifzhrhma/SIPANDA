<div id="mvc-guide-modal" class="modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="mvc-guide-title">
    <div class="modal-card modal-card-lg">
        <div class="modal-header">
            <h3 id="mvc-guide-title">Panduan Membaca SIPANDA</h3>
            <button type="button" class="icon-btn" data-close-guide aria-label="Tutup panduan">
                <i data-lucide="x"></i>
            </button>
        </div>
        <div class="modal-body">
            <div class="guide-grid">
                <div class="guide-item">
                    <h4>1. Angka Neraca Bersifat Estimasi</h4>
                    <p>Produksi beras dihitung dari produksi padi GKG &times; faktor konversi <code>0,5748</code>. Kebutuhan beras dihitung dari jumlah penduduk &times; konsumsi per kapita. Hasilnya adalah <strong>estimasi</strong>, bukan stok fisik gudang.</p>
                </div>
                <div class="guide-item">
                    <h4>2. Arti Label Status Data</h4>
                    <p>
                        <span class="badge badge-resmi">RESMI</span> berasal dari data publikasi instansi terkait.
                        <span class="badge badge-asumsi">ASUMSI</span> artinya nilai sementara memakai acuan tahun sebelumnya (mis. konsumsi 2025 memakai angka 2024: <code>79,20 kg/kapita</code>).
                        <span class="badge badge-estimasi">ESTIMASI</span> melekat pada seluruh hasil perhitungan neraca.
                    </p>
                </div>
                <div class="guide-item">
                    <h4>3. Membaca Peta (P1&ndash;P6)</h4>
                    <p><strong>P5</strong> menunjukkan rasio produksi/kebutuhan (&lt; 1 berarti defisit estimasi). <strong>P4</strong> menunjukkan kelas ketahanan beras berbobot (Rendah, Sedang, Tinggi). <strong>P6</strong> menunjukkan produktivitas relatif sawah (ton GKG/ha).</p>
                </div>
                <div class="guide-item">
                    <h4>4. Aksesibilitas Fasilitas</h4>
                    <p>Jarak distribusi dihitung menggunakan jaringan jalan OpenStreetMap (trunk/primary/secondary) + offset lurus dari centroid kabupaten/kota ke gudang Bulog/pelabuhan terdekat.</p>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary btn-sm" data-close-guide>Mengerti</button>
        </div>
    </div>
</div>
