@extends('layouts.app')

@section('title', 'Neraca Beras Wilayah — SIPANDA')
@section('page_title', 'Neraca Beras Wilayah')

@section('period_badge')
    <div class="header-period-pill">
        <span class="pill-year">Tahun: <strong>{{ $periode?->tahun ?? '-' }}</strong></span>
        <span class="badge badge-estimasi">ESTIMASI</span>
        @if ($statusKonsumsi === 'ASUMSI')
            <span class="badge badge-asumsi">ASUMSI KONSUMSI</span>
        @endif
    </div>
@endsection

@section('content')
<div class="page-container">
    <div class="page-header-row">
        <div>
            <h2 class="page-title">Neraca Beras per Kabupaten / Kota</h2>
            <p class="page-subtitle">
                Menampilkan {{ $rows->count() }} dari {{ $summary['jumlah_wilayah'] }} wilayah analisis.
                Rumus: <code>Produksi Beras = GKG &times; 0,5748</code> &bull; <code>Kebutuhan = Penduduk &times; {{ number_format((float) $konsumsiKg, 2, ',', '.') }} kg &divide; 1.000</code>.
            </p>
        </div>
        <div class="page-actions">
            @if ($periode)
                <a href="/api/export/balance.csv?year={{ $periode->tahun }}" class="btn btn-secondary">
                    <i data-lucide="download"></i>
                    <span>Unduh CSV ({{ $periode->tahun }})</span>
                </a>
            @endif
            <a href="/peta?tahun={{ $periode?->tahun }}" class="btn btn-primary">
                <i data-lucide="map"></i>
                <span>Lihat di Peta</span>
            </a>
        </div>
    </div>

    <div class="panel-card" style="margin-bottom: 16px;">
        <form action="/neraca" method="GET" class="mvc-filter-bar">
            <div class="mvc-filter-item">
                <label for="filter-tahun">Periode Tahun</label>
                <select id="filter-tahun" name="tahun" class="form-select" onchange="this.form.submit()">
                    @foreach ($periods as $p)
                        <option value="{{ $p->tahun }}" {{ $periode && $periode->tahun === $p->tahun ? 'selected' : '' }}>
                            {{ $p->tahun }}{{ $p->status_periode === 'SIMULASI' ? ' (Simulasi)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="mvc-filter-item">
                <label for="filter-status">Status Neraca</label>
                <select id="filter-status" name="status" class="form-select" onchange="this.form.submit()">
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Wilayah (15)</option>
                    <option value="surplus" {{ $statusFilter === 'surplus' ? 'selected' : '' }}>Non-defisit / Surplus (Rasio &ge; 1)</option>
                    <option value="defisit" {{ $statusFilter === 'defisit' ? 'selected' : '' }}>Defisit Estimasi (Rasio &lt; 1)</option>
                </select>
            </div>
            <div class="mvc-filter-item">
                <label for="filter-sort">Urutkan Berdasarkan</label>
                <select id="filter-sort" name="sort" class="form-select" onchange="this.form.submit()">
                    <option value="kode" {{ $sortBy === 'kode' ? 'selected' : '' }}>Kode BPS (1801&ndash;1872)</option>
                    <option value="neraca_desc" {{ $sortBy === 'neraca_desc' ? 'selected' : '' }}>Surplus Terbesar</option>
                    <option value="neraca_asc" {{ $sortBy === 'neraca_asc' ? 'selected' : '' }}>Defisit Terbesar</option>
                    <option value="rasio_desc" {{ $sortBy === 'rasio_desc' ? 'selected' : '' }}>Rasio Tertinggi</option>
                    <option value="rasio_asc" {{ $sortBy === 'rasio_asc' ? 'selected' : '' }}>Rasio Terendah</option>
                    <option value="produksi_desc" {{ $sortBy === 'produksi_desc' ? 'selected' : '' }}>Produksi Beras Tertinggi</option>
                </select>
            </div>
            @if ($statusFilter !== 'all' || $sortBy !== 'kode')
                <div class="mvc-filter-item mvc-filter-reset">
                    <a href="/neraca?tahun={{ $periode?->tahun }}" class="btn btn-secondary btn-sm">Reset Filter</a>
                </div>
            @endif
        </form>
    </div>

    <div class="kpi-strip" style="margin-bottom: 16px;">
        <div class="kpi-card">
            <div class="kpi-label">Total Produksi GKG</div>
            <div class="kpi-value num">{{ number_format($summary['total_produksi_gkg_ton'], 0, ',', '.') }} <small>ton</small></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Total Produksi Beras</div>
            <div class="kpi-value num">{{ number_format($summary['total_produksi_beras_ton'], 0, ',', '.') }} <small>ton</small></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Total Kebutuhan</div>
            <div class="kpi-value num">{{ number_format($summary['total_kebutuhan_ton'], 0, ',', '.') }} <small>ton</small></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Neraca Provinsi</div>
            <div class="kpi-value num {{ $summary['neraca_provinsi_ton'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $summary['neraca_provinsi_ton'] >= 0 ? '+' : '' }}{{ number_format($summary['neraca_provinsi_ton'], 0, ',', '.') }} <small>ton</small>
            </div>
        </div>
    </div>

    <div class="panel-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kabupaten / Kota</th>
                        <th class="text-right">Produksi GKG (ton)</th>
                        <th class="text-right">Produksi Beras (ton)</th>
                        <th class="text-right">Penduduk (jiwa)</th>
                        <th class="text-right">Kebutuhan (ton)</th>
                        <th class="text-right">Neraca (ton)</th>
                        <th class="text-right">Rasio</th>
                        <th>Kelas P5</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        @php
                            $isDef = $r->rasio !== null && (float) $r->rasio < 1.0;
                            $cls = $p5Classes->get($r->kelas_p5);
                        @endphp
                        <tr>
                            <td class="mono">{{ $r->wilayah->kode_wilayah }}</td>
                            <td>
                                <a href="/neraca/wilayah/{{ $r->wilayah->kode_wilayah }}?tahun={{ $periode?->tahun }}" class="mvc-link-strong">
                                    {{ $r->wilayah->nama_wilayah }}
                                </a>
                            </td>
                            <td class="text-right num">{{ number_format((float) $r->produksi_gkg_ton, 2, ',', '.') }}</td>
                            <td class="text-right num">{{ number_format((float) $r->produksi_beras_ton, 2, ',', '.') }}</td>
                            <td class="text-right num">{{ number_format((int) $r->jumlah_penduduk, 0, ',', '.') }}</td>
                            <td class="text-right num">{{ number_format((float) $r->kebutuhan_ton, 2, ',', '.') }}</td>
                            <td class="text-right num {{ (float) $r->neraca_ton >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ (float) $r->neraca_ton >= 0 ? '+' : '' }}{{ number_format((float) $r->neraca_ton, 2, ',', '.') }}
                            </td>
                            <td class="text-right num"><strong>{{ $r->rasio !== null ? number_format((float) $r->rasio, 2, ',', '.') : '-' }}</strong></td>
                            <td>
                                @if ($cls)
                                    <span class="mvc-p5-pill" style="background: {{ $cls['color'] }}; border-color: {{ $cls['border_color'] }}; color: {{ $r->kelas_p5 >= 4 ? '#FFFFFF' : '#0F172A' }};">
                                        Kelas {{ $r->kelas_p5 }}
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $isDef ? 'badge-defisit' : 'badge-surplus' }}">
                                    {{ $isDef ? 'Defisit' : 'Non-defisit' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="/neraca/wilayah/{{ $r->wilayah->kode_wilayah }}?tahun={{ $periode?->tahun }}" class="btn btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center muted-text" style="padding: 24px;">
                                Tidak ada wilayah yang sesuai dengan filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
