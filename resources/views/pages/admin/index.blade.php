@extends('layouts.app')

@section('title', 'Kelola Data Admin — SIPANDA')
@section('page_title', 'Kelola Data Administrator')

@section('content')
<div class="page-container">
    <div class="page-header-row">
        <div>
            <h2 class="page-title">Panel Pengelolaan Data &amp; Metode (MySQL)</h2>
            <p class="page-subtitle">
                Login sebagai <strong>{{ auth()->user()->nama_tampilan }}</strong>
                (<code class="mono">{{ auth()->user()->role }}</code>). Semua perubahan langsung tersimpan ke database MySQL dan tercatat di Audit Log.
            </p>
        </div>
    </div>

    <!-- Clean Admin Navigation Tabs -->
    <div class="mvc-admin-tabs" role="tablist">
        <a href="/admin?tab=periode" class="mvc-tab-link {{ $tab === 'periode' ? 'active' : '' }}">Periode &amp; Input Manual</a>
        <a href="/admin?tab=impor" class="mvc-tab-link {{ $tab === 'impor' ? 'active' : '' }}">Impor CSV</a>
        <a href="/admin?tab=spasial" class="mvc-tab-link {{ $tab === 'spasial' ? 'active' : '' }}">Fasilitas &amp; Jalan</a>
        <a href="/admin?tab=parameter" class="mvc-tab-link {{ $tab === 'parameter' ? 'active' : '' }}">Parameter &amp; Sumber Data</a>
        @if (auth()->user()->canManageMethods())
            <a href="/admin?tab=metode" class="mvc-tab-link {{ $tab === 'metode' ? 'active' : '' }}">Model Skor P4</a>
        @endif
        <a href="/admin?tab=audit" class="mvc-tab-link {{ $tab === 'audit' ? 'active' : '' }}">Log Audit</a>
    </div>

    {{-- TAB 1: PERIODE & INPUT MANUAL --}}
    @if ($tab === 'periode')
        <div class="panel-card" style="margin-bottom: 16px;">
            <div class="panel-card-header">
                <div>
                    <h3>Daftar Periode Tahun</h3>
                    <p class="muted-text">Periode 2021&ndash;2025 dilindungi sebagai baseline resmi; periode baru/simulasi dapat dipublikasikan atau dihapus.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tahun</th>
                            <th>Status Periode</th>
                            <th>Publikasi</th>
                            <th>Kelengkapan (15 Wil.)</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($periods as $p)
                            @php $comp = $p->completeness; @endphp
                            <tr>
                                <td><strong>{{ $p->tahun }}</strong></td>
                                <td><span class="badge {{ $p->status_periode === 'SIMULASI' ? 'badge-asumsi' : 'badge-resmi' }}">{{ $p->status_periode }}</span></td>
                                <td><span class="badge {{ $p->status_publikasi === 'TERBIT' ? 'badge-surplus' : 'badge-draft' }}">{{ $p->status_publikasi }}</span></td>
                                <td class="num">
                                    Produksi {{ $comp['produksi_count'] }}/15 &bull; Penduduk {{ $comp['penduduk_count'] }}/15
                                    @if ($comp['is_complete'])
                                        <span class="badge badge-resmi">Lengkap</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div style="display: inline-flex; gap: 6px; flex-wrap: wrap;">
                                        <a href="/admin?tab=periode&edit_year={{ $p->tahun }}#form-manual" class="btn btn-secondary btn-sm">Edit Data</a>
                                        @if ($p->status_publikasi !== 'TERBIT')
                                            <form action="{{ route('admin.periods.publish', $p->tahun) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm">Publish</button>
                                            </form>
                                        @elseif ($p->can_delete)
                                            <form action="{{ route('admin.periods.unpublish', $p->tahun) }}" method="POST" style="display:inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-secondary btn-sm">Tarik</button>
                                            </form>
                                        @endif
                                        @if ($p->can_delete)
                                            <form action="{{ route('admin.periods.delete', $p->tahun) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus seluruh data periode {{ $p->tahun }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div id="form-manual" class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Input / Edit Manual per Periode</h3>
                    <p class="muted-text">Isi atau perbarui data 15 kabupaten/kota. Jika lengkap 15 wilayah, neraca otomatis dihitung ulang.</p>
                </div>
                <form action="/admin" method="GET" class="mvc-inline-filter">
                    <input type="hidden" name="tab" value="periode">
                    <label for="pick-edit-year" class="inline-select-label">Muat Tahun:</label>
                    <input id="pick-edit-year" type="number" name="edit_year" value="{{ $editYear }}" min="2021" max="2035" class="form-input" style="width: 95px;">
                    <button type="submit" class="btn btn-secondary btn-sm">Muat</button>
                </form>
            </div>

            <form action="{{ route('admin.manual-input') }}" method="POST">
                @csrf
                <div class="mvc-filter-bar" style="margin-bottom: 16px;">
                    <div class="mvc-filter-item">
                        <label for="m-tahun">Tahun</label>
                        <input id="m-tahun" type="number" name="tahun" value="{{ $editYear }}" min="2021" max="2035" class="form-input" required>
                    </div>
                    <div class="mvc-filter-item">
                        <label for="m-status">Status Data</label>
                        <select id="m-status" name="status_data" class="form-select">
                            @php $curSt = $editPeriode?->status_periode ?? ($editYear >= 2026 ? 'SIMULASI' : 'RESMI'); @endphp
                            <option value="RESMI" {{ $curSt === 'RESMI' ? 'selected' : '' }}>RESMI</option>
                            <option value="SIMULASI" {{ $curSt === 'SIMULASI' ? 'selected' : '' }}>SIMULASI</option>
                            <option value="ASUMSI" {{ $curSt === 'ASUMSI' ? 'selected' : '' }}>ASUMSI</option>
                            <option value="DRAFT" {{ $curSt === 'DRAFT' ? 'selected' : '' }}>DRAFT</option>
                        </select>
                    </div>
                    <div class="mvc-filter-item">
                        <label for="m-konsumsi">Konsumsi (kg/kapita/thn)</label>
                        <input id="m-konsumsi" type="number" step="0.01" name="konsumsi_kg" value="{{ $editPeriode?->konsumsi?->konsumsi_kg ?? 79.20 }}" class="form-input">
                    </div>
                    <div class="mvc-filter-item">
                        <label for="m-catatan">Catatan Periode</label>
                        <input id="m-catatan" type="text" name="catatan" value="{{ $editPeriode?->catatan }}" class="form-input" placeholder="Opsional">
                    </div>
                    <div class="mvc-filter-item">
                        <label style="display:flex;align-items:center;gap:6px;cursor:pointer;">
                            <input type="checkbox" name="publish" value="1">
                            <span>Langsung Publish</span>
                        </label>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Kabupaten / Kota</th>
                                <th>Produksi Padi GKG (ton)</th>
                                <th>Jumlah Penduduk (jiwa)</th>
                                <th>Luas Baku Sawah (ha, opsional)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($manualRows as $i => $row)
                                <tr>
                                    <td class="mono">
                                        {{ $row['kode_wilayah'] }}
                                        <input type="hidden" name="rows[{{ $i }}][kode_wilayah]" value="{{ $row['kode_wilayah'] }}">
                                    </td>
                                    <td>{{ $row['nama_wilayah'] }}</td>
                                    <td>
                                        <input type="number" step="0.01" min="0" name="rows[{{ $i }}][produksi_gkg_ton]" value="{{ $row['produksi_gkg_ton'] }}" class="form-input form-input-sm">
                                    </td>
                                    <td>
                                        <input type="number" min="1" name="rows[{{ $i }}][jumlah_jiwa]" value="{{ $row['jumlah_jiwa'] }}" class="form-input form-input-sm">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0.01" name="rows[{{ $i }}][luas_baku_ha]" value="{{ $row['luas_baku_ha'] }}" class="form-input form-input-sm">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="margin-top: 16px;">
                    <button type="submit" class="btn btn-primary">Simpan Data Periode ke MySQL</button>
                </div>
            </form>
        </div>

    {{-- TAB 2: IMPOR CSV (1 LANGKAH) --}}
    @elseif ($tab === 'impor')
        <div class="mvc-two-col" style="margin-bottom: 16px;">
            <div class="panel-card">
                <div class="panel-card-header">
                    <div>
                        <h3>Unggah &amp; Simpan CSV Dataset</h3>
                        <p class="muted-text">Validasi otomatis lalu langsung disimpan ke MySQL &amp; diarsipkan</p>
                    </div>
                </div>
                <form action="{{ route('admin.imports.store') }}" method="POST" enctype="multipart/form-data" class="mvc-form-stack">
                    @csrf
                    <div class="form-group">
                        <label for="dataset_type">Jenis Dataset</label>
                        <select id="dataset_type" name="dataset_type" class="form-select">
                            <option value="produksi_padi">Produksi Padi GKG (produksi_padi)</option>
                            <option value="penduduk">Proyeksi Penduduk (penduduk)</option>
                            <option value="konsumsi_perkapita">Konsumsi per Kapita (konsumsi_perkapita)</option>
                            <option value="luas_sawah">Luas Baku Sawah (luas_sawah)</option>
                        </select>
                    </div>
                    <div class="mvc-two-col">
                        <div class="form-group">
                            <label for="csv_tahun">Tahun Periode</label>
                            <input id="csv_tahun" type="number" name="tahun" value="2026" min="2000" max="2100" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label for="csv_status">Status Data (opsional)</label>
                            <select id="csv_status" name="status_data" class="form-select">
                                <option value="">Ikuti CSV / Default</option>
                                <option value="RESMI">RESMI</option>
                                <option value="SIMULASI">SIMULASI</option>
                                <option value="ASUMSI">ASUMSI</option>
                                <option value="DRAFT">DRAFT</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="csv_file">File CSV</label>
                        <input id="csv_file" type="file" name="csv_file" accept=".csv,text/csv" class="form-input" required>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">Unggah &amp; Simpan ke MySQL</button>
                    </div>
                </form>

                <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border);">
                    <strong style="font-size: 13px;">Unduh Template CSV:</strong>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px;">
                        <a href="/api/admin/templates/produksi_padi" class="btn btn-secondary btn-sm">Template Produksi</a>
                        <a href="/api/admin/templates/penduduk" class="btn btn-secondary btn-sm">Template Penduduk</a>
                        <a href="/api/admin/templates/konsumsi_perkapita" class="btn btn-secondary btn-sm">Template Konsumsi</a>
                    </div>
                </div>
            </div>

            <div class="panel-card">
                <div class="panel-card-header">
                    <div>
                        <h3>Ketentuan &amp; Status Validasi CSV</h3>
                        <p class="muted-text">Salinan file tersimpan di <code>database/seeders/data/imports/</code></p>
                    </div>
                </div>
                @if (session('import_errors'))
                    @php $ie = session('import_errors'); @endphp
                    <p>
                        Baris valid: <span class="badge badge-resmi">{{ $ie['valid_count'] ?? 0 }}</span>
                        &bull; Ditolak: <span class="badge badge-defisit">{{ $ie['invalid_count'] ?? 0 }}</span>
                    </p>
                    @if (! empty($ie['errors']))
                        <ul class="mvc-error-list" style="color: var(--accent-red); font-size: 13px; margin-bottom: 10px;">
                            @foreach ($ie['errors'] as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                    @if (! empty($ie['invalid_rows']))
                        <ul class="mvc-error-list" style="color: var(--accent-red); font-size: 12.5px;">
                            @foreach (array_slice($ie['invalid_rows'], 0, 8) as $ir)
                                <li>Baris {{ $ir['row'] }}: {{ implode('; ', $ir['reasons'] ?? []) }}</li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <ul style="margin: 0; padding-left: 18px; color: var(--text-secondary); font-size: 13px; display: flex; flex-direction: column; gap: 6px;">
                        <li>Kode wilayah wajib 15 kab/kota Lampung (<code>1801</code>&ndash;<code>1872</code>); kode <code>1800</code> otomatis ditolak.</li>
                        <li>Angka desimal memakai titik (<code>.</code>), tanpa pemisah ribuan ambigu.</li>
                        <li>Periode baru otomatis tersimpan sebagai <code>DRAFT</code> hingga lengkap 15 wilayah dan dipublikasikan.</li>
                    </ul>
                @endif
            </div>
        </div>

        <div class="panel-card">
            <div class="panel-card-header">
                <h3>Riwayat Batch Impor</h3>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Dataset</th>
                            <th>File</th>
                            <th>Admin</th>
                            <th class="text-right">Valid / Ditolak</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($batches as $b)
                            <tr>
                                <td class="mono">{{ $b->waktu_upload?->format('Y-m-d H:i') }}</td>
                                <td>{{ $b->jenis_dataset }}</td>
                                <td>{{ $b->nama_file }}</td>
                                <td>{{ $b->pengguna?->username ?? 'system' }}</td>
                                <td class="text-right num">{{ $b->baris_valid }} / {{ $b->baris_ditolak }}</td>
                                <td><span class="badge badge-resmi">{{ $b->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    {{-- TAB 3: FASILITAS & JALAN --}}
    @elseif ($tab === 'spasial')
        <div class="mvc-two-col" style="margin-bottom: 16px;">
            <div class="panel-card">
                <div class="panel-card-header">
                    <div>
                        <h3>Impor GeoJSON Fasilitas</h3>
                        <p class="muted-text">Perbarui koordinat 9 fasilitas baseline</p>
                    </div>
                </div>
                <form action="{{ route('admin.facilities.import') }}" method="POST" enctype="multipart/form-data" class="mvc-form-stack">
                    @csrf
                    <input type="file" name="geojson_file" accept=".geojson,.json" class="form-input" required>
                    <div><button type="submit" class="btn btn-primary">Impor GeoJSON Fasilitas</button></div>
                </form>
            </div>

            <div class="panel-card">
                <div class="panel-card-header">
                    <div>
                        <h3>Impor GeoJSON Jaringan Jalan OSM</h3>
                        <p class="muted-text">Saat ini tersimpan {{ number_format($roadsCount, 0, ',', '.') }} segmen jalan</p>
                    </div>
                </div>
                <form action="{{ route('admin.roads.import') }}" method="POST" enctype="multipart/form-data" class="mvc-form-stack">
                    @csrf
                    <input type="text" name="network_version" value="OSM-QuickOSM-QGIS-2026" class="form-input" required>
                    <input type="file" name="geojson_file" accept=".geojson,.json" class="form-input" required>
                    <div><button type="submit" class="btn btn-primary">Impor GeoJSON Jalan</button></div>
                </form>
            </div>
        </div>

        <div class="panel-card">
            <div class="panel-card-header">
                <h3>Kelola 9 Fasilitas Baseline</h3>
            </div>
            @foreach ($facilities as $f)
                <form id="facility-form-{{ $f->fasilitas_id }}" action="{{ route('admin.facilities.update', $f->fasilitas_id) }}" method="POST" class="hidden">
                    @csrf
                    @method('PUT')
                </form>
            @endforeach
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Fasilitas</th>
                            <th>Longitude</th>
                            <th>Latitude</th>
                            <th>Verifikasi</th>
                            <th>Status Aktif</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($facilities as $f)
                            @php $fForm = 'facility-form-' . $f->fasilitas_id; @endphp
                            <tr>
                                <td>
                                    <strong>{{ $f->nama }}</strong>
                                    <div class="muted-text">{{ $f->jenis }} &bull; {{ $f->wilayah?->nama_wilayah }}</div>
                                </td>
                                <td><input type="number" step="0.000001" name="longitude" form="{{ $fForm }}" value="{{ $f->longitude }}" class="form-input form-input-sm" style="width:120px;"></td>
                                <td><input type="number" step="0.000001" name="latitude" form="{{ $fForm }}" value="{{ $f->latitude }}" class="form-input form-input-sm" style="width:120px;"></td>
                                <td><input type="text" name="status_verifikasi" form="{{ $fForm }}" value="{{ $f->status_verifikasi }}" class="form-input form-input-sm" required></td>
                                <td><input type="text" name="status_aktif" form="{{ $fForm }}" value="{{ $f->status_aktif }}" class="form-input form-input-sm" style="width:110px;" required></td>
                                <td><button type="submit" form="{{ $fForm }}" class="btn btn-primary btn-sm">Simpan</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    {{-- TAB 4: PARAMETER & SUMBER DATA --}}
    @elseif ($tab === 'parameter')
        <div class="panel-card" style="margin-bottom: 16px;">
            <div class="panel-card-header">
                <div>
                    <h3>Parameter Perhitungan (Faktor Konversi GKG ke Beras)</h3>
                    <p class="muted-text">Membuat versi baru yang aktif agar riwayat parameter lama tetap terjaga</p>
                </div>
            </div>
            @php $activeParam = $parameters->firstWhere('is_active', true); @endphp
            @if ($activeParam)
                <form action="{{ route('admin.parameters.update', $activeParam->parameter_id) }}" method="POST" class="mvc-filter-bar">
                    @csrf
                    @method('PUT')
                    <div class="mvc-filter-item">
                        <label>Nilai Konversi</label>
                        <input type="number" step="0.0001" name="nilai" value="{{ $activeParam->nilai }}" class="form-input" required>
                    </div>
                    <div class="mvc-filter-item">
                        <label>Versi Baru</label>
                        <input type="text" name="versi" value="{{ $activeParam->versi }}" class="form-input" required>
                    </div>
                    <div class="mvc-filter-item" style="min-width: 280px;">
                        <label>Catatan Perubahan</label>
                        <input type="text" name="catatan" value="{{ $activeParam->catatan }}" class="form-input" required>
                    </div>
                    <div class="mvc-filter-item">
                        <label style="display:flex;align-items:center;gap:6px;">
                            <input type="checkbox" name="recalculate" value="1" checked>
                            <span>Hitung ulang semua periode terbit</span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan Parameter</button>
                </form>
            @endif
        </div>

        <div class="panel-card" style="margin-bottom: 16px;">
            <div class="panel-card-header">
                <h3>Tambah Sumber Data Baru</h3>
            </div>
            <form action="{{ route('admin.sources.store') }}" method="POST" class="mvc-filter-bar">
                @csrf
                <div class="mvc-filter-item"><label>Kode Sumber</label><input type="text" name="kode_sumber" placeholder="SRC-BARU-2026" class="form-input" required></div>
                <div class="mvc-filter-item"><label>Nama Dataset</label><input type="text" name="nama_dataset" class="form-input" required></div>
                <div class="mvc-filter-item"><label>Instansi</label><input type="text" name="instansi" class="form-input" required></div>
                <div class="mvc-filter-item">
                    <label>Status</label>
                    <select name="status_data" class="form-select">
                        <option value="RESMI">RESMI</option>
                        <option value="ASUMSI">ASUMSI</option>
                        <option value="SIMULASI">SIMULASI</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Tambah Sumber</button>
            </form>
        </div>

        <div class="panel-card">
            <div class="panel-card-header"><h3>Daftar Sumber Data ({{ $sources->count() }})</h3></div>
            @foreach ($sources as $s)
                <form id="source-form-{{ $s->sumber_id }}" action="{{ route('admin.sources.update', $s->sumber_id) }}" method="POST" class="hidden">
                    @csrf
                    @method('PUT')
                </form>
            @endforeach
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Kode</th><th>Nama Dataset</th><th>Instansi</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($sources as $s)
                            @php $sForm = 'source-form-' . $s->sumber_id; @endphp
                            <tr>
                                <td class="mono">{{ $s->kode_sumber }}</td>
                                <td><input type="text" name="nama_dataset" form="{{ $sForm }}" value="{{ $s->nama_dataset }}" class="form-input form-input-sm" required></td>
                                <td><input type="text" name="instansi" form="{{ $sForm }}" value="{{ $s->instansi }}" class="form-input form-input-sm" required></td>
                                <td>
                                    <select name="status_data" form="{{ $sForm }}" class="form-select">
                                        @foreach (['RESMI','ASUMSI','SIMULASI','DRAFT','INVALID'] as $st)
                                            <option value="{{ $st }}" {{ $s->status_data === $st ? 'selected' : '' }}>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><button type="submit" form="{{ $sForm }}" class="btn btn-secondary btn-sm">Simpan</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    {{-- TAB 5: MODEL SKOR P4 --}}
    @elseif ($tab === 'metode' && auth()->user()->canManageMethods())
        <div class="panel-card" style="margin-bottom: 16px;">
            <div class="panel-card-header">
                <div>
                    <h3>Versi Model Skoring Ketahanan Beras (P4)</h3>
                    <p class="muted-text">Total bobot 4 kriteria harus sama dengan 1,0000 untuk disetujui.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Versi</th><th>Nama Model</th><th>Acuan</th><th>Status</th><th>Aktif</th></tr></thead>
                    <tbody>
                        @foreach ($scoringModels as $m)
                            <tr>
                                <td class="mono">{{ $m->versi }}</td>
                                <td>{{ $m->nama_model }}</td>
                                <td>{{ $m->periode_acuan ?? '-' }}</td>
                                <td><span class="badge {{ $m->status_persetujuan === 'DISETUJUI' ? 'badge-resmi' : 'badge-draft' }}">{{ $m->status_persetujuan }}</span></td>
                                <td>{{ $m->is_active ? 'Ya' : 'Tidak' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel-card">
            <div class="panel-card-header"><h3>Buat Versi Baru Model P4</h3></div>
            <form action="{{ route('admin.scoring-models.store') }}" method="POST" class="mvc-form-stack">
                @csrf
                <div class="mvc-filter-bar">
                    <div class="mvc-filter-item"><label>Versi</label><input type="text" name="versi" placeholder="v1.1" class="form-input" required></div>
                    <div class="mvc-filter-item"><label>Periode Acuan</label><input type="text" name="periode_acuan" value="2025" class="form-input"></div>
                    <div class="mvc-filter-item"><label>Batas Rendah Maks</label><input type="number" step="0.01" name="batas_rendah_maks" value="0.47" class="form-input"></div>
                    <div class="mvc-filter-item"><label>Batas Sedang Maks</label><input type="number" step="0.01" name="batas_sedang_maks" value="0.66" class="form-input"></div>
                    <div class="mvc-filter-item">
                        <label>Status</label>
                        <select name="status_persetujuan" class="form-select">
                            <option value="DRAFT">DRAFT</option>
                            <option value="DISETUJUI">DISETUJUI</option>
                        </select>
                    </div>
                </div>
                @php
                    $criteriaDefaults = [
                        ['kode' => 'rasio_neraca', 'nama' => 'Rasio Neraca Beras', 'bobot' => '0.40'],
                        ['kode' => 'jarak_fasilitas_km', 'nama' => 'Aksesibilitas Jarak Fasilitas', 'bobot' => '0.30'],
                        ['kode' => 'produktivitas_relatif', 'nama' => 'Produktivitas Relatif 2025', 'bobot' => '0.15'],
                        ['kode' => 'indeks_tren_produksi', 'nama' => 'Tren Produksi (2021=100)', 'bobot' => '0.15'],
                    ];
                @endphp
                <div class="mvc-filter-bar">
                    @foreach ($criteriaDefaults as $idx => $cd)
                        <div class="mvc-filter-item">
                            <label>{{ $cd['nama'] }}</label>
                            <input type="hidden" name="kriteria[{{ $idx }}][kode_kriteria]" value="{{ $cd['kode'] }}">
                            <input type="number" step="0.01" min="0" max="1" name="kriteria[{{ $idx }}][bobot]" value="{{ $cd['bobot'] }}" class="form-input">
                        </div>
                    @endforeach
                </div>
                <div><button type="submit" class="btn btn-primary">Simpan Versi Model P4</button></div>
            </form>
        </div>

    {{-- TAB 6: AUDIT LOG --}}
    @else
        <div class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Log Audit Aktivitas Admin (30 Terakhir)</h3>
                    <p class="muted-text">Tercatat otomatis di tabel <code>audit_log</code> MySQL</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>Entitas</th><th>Ringkasan</th></tr></thead>
                    <tbody>
                        @foreach ($auditLogs as $log)
                            <tr>
                                <td class="mono">{{ $log->waktu?->format('Y-m-d H:i:s') }}</td>
                                <td>{{ $log->pengguna?->username ?? 'system' }}</td>
                                <td><span class="badge badge-draft">{{ $log->aksi }}</span></td>
                                <td class="mono">{{ $log->entitas }}</td>
                                <td>{{ $log->ringkasan_perubahan }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
