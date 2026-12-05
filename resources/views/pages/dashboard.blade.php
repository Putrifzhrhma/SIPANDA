@extends('layouts.app')

@section('title', 'Ringkasan Provinsi Lampung — SIPANDA')
@section('page_title', 'Ringkasan Provinsi Lampung')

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
            <h2 class="page-title">Ringkasan Neraca Beras Provinsi Lampung</h2>
            <p class="page-subtitle">
                Agregat dihitung dari 15 kabupaten/kota. Seluruh nilai neraca dan surplus/defisit merupakan <strong>estimasi</strong>, bukan stok fisik gudang.
            </p>
        </div>
        <div class="page-actions">
            <form action="/dashboard" method="GET" class="mvc-inline-filter">
                <label class="inline-select-label" for="dash-year">Periode:</label>
                <select id="dash-year" name="year" class="form-select" onchange="this.form.submit()">
                    @foreach ($periods as $p)
                        <option value="{{ $p->tahun }}" {{ $periode && $periode->tahun === $p->tahun ? 'selected' : '' }}>
                            {{ $p->tahun }}{{ $p->status_periode === 'SIMULASI' ? ' (Simulasi)' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
            <a href="/peta?tahun={{ $periode?->tahun }}" class="btn btn-primary">
                <i data-lucide="map"></i>
                <span>Buka Peta Interaktif</span>
            </a>
        </div>
    </div>

    @if ($topSurplus)
        <div class="insight-banner">
            <i data-lucide="sparkles"></i>
            <div>
                <strong>Sorotan {{ $periode?->tahun }}:</strong>
                Surplus estimasi tertinggi berada di <strong>{{ $topSurplus->wilayah->nama_wilayah }}</strong>
                (+{{ number_format((float) $topSurplus->neraca_ton, 0, ',', '.') }} ton beras).
                @if ($deficitRegions->isNotEmpty())
                    Terdapat <strong>{{ $deficitRegions->count() }} wilayah defisit estimasi</strong>:
                    {{ $deficitRegions->map(fn ($r) => $r->wilayah->nama_wilayah)->join(', ') }}.
                @else
                    Seluruh 15 wilayah berstatus non-defisit secara estimasi.
                @endif
            </div>
        </div>
    @endif

    @if ($statusKonsumsi === 'ASUMSI')
        <div class="alert-banner alert-warning" style="margin-bottom: 16px;">
            <i data-lucide="info"></i>
            <span>
                <strong>Catatan Asumsi Konsumsi ({{ $periode?->tahun }}):</strong>
                Angka konsumsi per kapita menggunakan acuan 2024 sebesar <strong>{{ number_format((float) $konsumsiKg, 2, ',', '.') }} kg/kapita/tahun</strong> (<span class="badge badge-asumsi">ASUMSI</span>).
            </span>
        </div>
    @endif

    <div class="kpi-strip">
        <div class="kpi-card">
            <div class="kpi-label">Produksi Beras Estimasi</div>
            <div class="kpi-value num">{{ number_format($summary['total_produksi_beras_ton'], 0, ',', '.') }} <small>ton</small></div>
            <div class="kpi-meta">Dari {{ number_format($summary['total_produksi_gkg_ton'], 0, ',', '.') }} ton GKG (&times; 0,5748)</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Kebutuhan Beras Estimasi</div>
            <div class="kpi-value num">{{ number_format($summary['total_kebutuhan_ton'], 0, ',', '.') }} <small>ton</small></div>
            <div class="kpi-meta">{{ number_format($summary['total_penduduk'], 0, ',', '.') }} jiwa &bull; {{ number_format((float) $konsumsiKg, 2, ',', '.') }} kg/kapita</div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Neraca Beras Provinsi</div>
            <div class="kpi-value num {{ $summary['neraca_provinsi_ton'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $summary['neraca_provinsi_ton'] >= 0 ? '+' : '' }}{{ number_format($summary['neraca_provinsi_ton'], 0, ',', '.') }} <small>ton</small>
            </div>
            <div class="kpi-meta">Rasio provinsi: <strong>{{ $summary['rasio_provinsi'] !== null ? number_format($summary['rasio_provinsi'], 2, ',', '.') : '-' }}</strong> <span class="badge badge-estimasi">ESTIMASI</span></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Sebaran 15 Kab/Kota</div>
            <div class="kpi-value num">{{ $summary['jumlah_non_defisit'] }} <small>Surplus</small> / {{ $summary['jumlah_defisit'] }} <small>Defisit</small></div>
            <div class="kpi-meta">{{ $facilities->count() }} titik fasilitas distribusi terpetakan</div>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Peta Surplus &amp; Defisit Beras &mdash; {{ $periode?->tahun }} <span class="badge badge-draft">P5</span></h3>
                    <p class="muted-text">Klik kabupaten/kota pada peta untuk melihat detail lengkapnya</p>
                </div>
                <a href="/peta?tahun={{ $periode?->tahun }}" class="btn btn-secondary btn-sm">Buka Peta Penuh</a>
            </div>
            <div id="dash-leaflet-map" class="mvc-dash-map"></div>
            <div class="mvc-mini-legend">
                @foreach ($p5Classes as $cls)
                    <span class="mvc-legend-chip">
                        <span class="mvc-legend-dot" style="background: {{ $cls['color'] }}; border-color: {{ $cls['border_color'] }};"></span>
                        <span>{{ $cls['interval_label'] }}</span>
                    </span>
                @endforeach
            </div>
        </div>

        <div class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Tren Produksi vs Kebutuhan Provinsi</h3>
                    <p class="muted-text">Perbandingan estimasi antar-tahun (2021&ndash;{{ $periods->last()?->tahun ?? 2025 }})</p>
                </div>
                <a href="/tren" class="btn btn-secondary btn-sm">Detail Tren</a>
            </div>
            <div class="mvc-chart-box">
                <canvas id="dash-trend-chart"></canvas>
            </div>
        </div>
    </div>

    <div class="panel-card" style="margin-top: 16px;">
        <div class="panel-card-header">
            <div>
                <h3>Ringkasan Cepat per Wilayah ({{ $periode?->tahun }})</h3>
                <p class="muted-text">Klik nama kabupaten/kota untuk membuka profil lengkap</p>
            </div>
            <a href="/neraca?tahun={{ $periode?->tahun }}" class="btn btn-secondary btn-sm">Lihat Tabel Neraca Lengkap</a>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kabupaten / Kota</th>
                        <th class="text-right">Produksi Beras (ton)</th>
                        <th class="text-right">Kebutuhan (ton)</th>
                        <th class="text-right">Neraca Estimasi (ton)</th>
                        <th class="text-right">Rasio</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows->take(8) as $r)
                        @php $isDef = $r->rasio !== null && (float) $r->rasio < 1.0; @endphp
                        <tr>
                            <td>
                                <a href="/neraca/wilayah/{{ $r->wilayah->kode_wilayah }}?tahun={{ $periode?->tahun }}" class="mvc-link-strong">
                                    {{ $r->wilayah->nama_wilayah }}
                                </a>
                            </td>
                            <td class="text-right num">{{ number_format((float) $r->produksi_beras_ton, 0, ',', '.') }}</td>
                            <td class="text-right num">{{ number_format((float) $r->kebutuhan_ton, 0, ',', '.') }}</td>
                            <td class="text-right num {{ (float) $r->neraca_ton >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ (float) $r->neraca_ton >= 0 ? '+' : '' }}{{ number_format((float) $r->neraca_ton, 0, ',', '.') }}
                            </td>
                            <td class="text-right num">{{ $r->rasio !== null ? number_format((float) $r->rasio, 2, ',', '.') : '-' }}</td>
                            <td>
                                <span class="badge {{ $isDef ? 'badge-defisit' : 'badge-surplus' }}">
                                    {{ $isDef ? 'Defisit' : 'Non-defisit' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="/neraca/wilayah/{{ $r->wilayah->kode_wilayah }}?tahun={{ $periode?->tahun }}" class="btn btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mini Leaflet Map (P5)
    const mapEl = document.getElementById('dash-leaflet-map');
    const p5Data = @json($p5GeoJson);
    const facilities = @json($facilities);
    const mapCfg = @json($mapConfig);

    if (mapEl && window.L) {
        const map = L.map(mapEl, {
            center: [mapCfg.center_lat ?? -4.88, mapCfg.center_lng ?? 105.02],
            zoom: mapCfg.default_zoom ?? 8,
            zoomControl: true,
        });

        L.tileLayer(mapCfg.tile_url || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: mapCfg.tile_max_zoom ?? 19,
            attribution: mapCfg.tile_attribution || '© OpenStreetMap contributors',
        }).addTo(map);

        const polyLayer = L.geoJSON(p5Data, {
            style: (feature) => {
                const p = feature.properties || {};
                return {
                    fillColor: p.color || '#E2E8F0',
                    color: p.border_color || '#334155',
                    weight: p.is_deficit ? 2.2 : 1.3,
                    dashArray: p.is_deficit ? '5,3' : null,
                    fillOpacity: 0.78,
                };
            },
            onEachFeature: (feature, layer) => {
                const p = feature.properties || {};
                const rasioStr = p.rasio !== null ? Number(p.rasio).toFixed(2).replace('.', ',') : '-';
                const neracaStr = Number(p.neraca_ton || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
                layer.bindTooltip(
                    `<strong>${p.nama_wilayah}</strong><br>Rasio: ${rasioStr} &bull; Neraca: ${p.neraca_ton >= 0 ? '+' : ''}${neracaStr} ton`,
                    { sticky: true }
                );
                layer.on('click', () => {
                    window.location.href = `/neraca/wilayah/${p.kode_wilayah}?tahun=${p.tahun || ''}`;
                });
            },
        }).addTo(map);

        if (p5Data.features && p5Data.features.length > 0) {
            map.fitBounds(polyLayer.getBounds(), { padding: [12, 12] });
        }

        facilities.forEach((f) => {
            const isPort = f.jenis === 'Pelabuhan';
            const iconHtml = isPort
                ? `<div style="width:12px;height:12px;background:#2563EB;border:1.5px solid #0F172A;border-radius:50%;box-shadow:0 1px 3px rgba(0,0,0,0.35);"></div>`
                : `<div style="width:11px;height:11px;background:#EA580C;border:1.5px solid #0F172A;border-radius:2px;box-shadow:0 1px 3px rgba(0,0,0,0.35);"></div>`;
            L.marker([f.lat, f.lng], {
                icon: L.divIcon({ className: 'sipanda-facility-icon', html: iconHtml, iconSize: [12, 12], iconAnchor: [6, 6] }),
            }).bindTooltip(`${f.nama} (${f.jenis})`).addTo(map);
        });
    }

    // 2. Provincial Trend Chart (Chart.js)
    const chartEl = document.getElementById('dash-trend-chart');
    const trend = @json($trend);
    if (chartEl && window.Chart && trend.length > 0) {
        new Chart(chartEl, {
            type: 'bar',
            data: {
                labels: trend.map((t) => String(t.tahun)),
                datasets: [
                    {
                        label: 'Produksi Beras Estimasi (ton)',
                        data: trend.map((t) => t.produksi_beras_ton),
                        backgroundColor: 'rgba(37, 99, 235, 0.82)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Kebutuhan Beras Estimasi (ton)',
                        data: trend.map((t) => t.kebutuhan_ton),
                        backgroundColor: 'rgba(234, 88, 12, 0.78)',
                        borderRadius: 6,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (val) => Number(val).toLocaleString('id-ID'),
                        },
                    },
                },
            },
        });
    }
});
</script>
@endpush
