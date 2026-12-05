@extends('layouts.app')

@section('title', 'Distribusi & Jarak Gudang — SIPANDA')
@section('page_title', 'Distribusi & Jarak Gudang')

@section('content')
<div class="page-container">
    <div class="page-header-row">
        <div>
            <h2 class="page-title">Distribusi Fasilitas &amp; Aksesibilitas Wilayah</h2>
            <p class="page-subtitle">
                Katalog {{ $facilities->count() }} titik fasilitas baseline dan jarak jaringan jalan OSM (<em>trunk/primary/secondary</em>) + offset lurus dari centroid kabupaten/kota ke fasilitas terdekat. <strong>Tidak menampilkan waktu tempuh.</strong>
            </p>
        </div>
        <div class="page-actions">
            <form action="/distribusi" method="GET" class="mvc-inline-filter">
                <label for="dist-wilayah" class="inline-select-label">Fokus Rute:</label>
                <select id="dist-wilayah" name="wilayah" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua Wilayah (15)</option>
                    @foreach ($wilayahList as $w)
                        <option value="{{ $w->kode_wilayah }}" {{ $selectedWilayah === $w->kode_wilayah ? 'selected' : '' }}>
                            {{ $w->nama_wilayah }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="dashboard-grid" style="margin-bottom: 16px;">
        <div class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Peta Fasilitas &amp; Rute Aksesibilitas</h3>
                    <p class="muted-text">Oranye = rute ke Gudang Bulog &bull; Biru/Cyan = rute ke Pelabuhan</p>
                </div>
                <span class="badge {{ $computedCount > 0 ? 'badge-resmi' : 'badge-asumsi' }}">
                    {{ $computedCount > 0 ? 'TERHITUNG (' . $computedCount . ' rute)' : 'BELUM DIHITUNG' }}
                </span>
            </div>
            <div id="dist-leaflet-map" class="mvc-dash-map" style="height: 360px;"></div>
            <div class="mvc-mini-legend">
                <span class="mvc-legend-chip">
                    <span style="display:inline-block;width:12px;height:12px;background:#EA580C;border:1.5px solid #0F172A;border-radius:2px;"></span>
                    <span>Gudang Bulog</span>
                </span>
                <span class="mvc-legend-chip">
                    <span style="display:inline-block;width:12px;height:12px;background:#2563EB;border:1.5px solid #0F172A;border-radius:50%;"></span>
                    <span>Pelabuhan</span>
                </span>
                <span class="mvc-legend-chip">
                    <span style="display:inline-block;width:16px;height:4px;background:#DC2626;border-radius:2px;"></span>
                    <span>Rute Gudang</span>
                </span>
                <span class="mvc-legend-chip">
                    <span style="display:inline-block;width:16px;height:4px;background:#2563EB;border-radius:2px;"></span>
                    <span>Rute Pelabuhan</span>
                </span>
            </div>
        </div>

        <div class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Katalog Fasilitas Baseline ({{ $facilities->count() }})</h3>
                    <p class="muted-text">Titik distribusi beras terdata di Provinsi Lampung</p>
                </div>
            </div>
            <div class="mvc-result-list" style="max-height: 390px; overflow-y: auto;">
                @foreach ($facilities as $f)
                    <div class="mvc-result-item">
                        <div>
                            <strong>{{ $f->nama }}</strong>
                            <div class="muted-text">
                                {{ $f->jenis }} &bull; {{ $f->wilayah?->nama_wilayah ?? 'Lampung' }}
                                @if ($f->hasCoordinates())
                                    <span class="mono">({{ number_format((float) $f->latitude, 4) }}, {{ number_format((float) $f->longitude, 4) }})</span>
                                @endif
                            </div>
                        </div>
                        <span class="badge {{ $f->hasCoordinates() ? 'badge-resmi' : 'badge-asumsi' }}">
                            {{ $f->status_verifikasi }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-card-header">
            <div>
                <h3>Jarak Jaringan Jalan per Kabupaten / Kota</h3>
                <p class="muted-text">Jarak terdekat (km) ke Gudang Bulog dan Pelabuhan berdasarkan hasil analisis QGIS</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kabupaten / Kota</th>
                        <th>Gudang Bulog Terdekat</th>
                        <th class="text-right">Jarak Gudang (km)</th>
                        <th>Pelabuhan Terdekat</th>
                        <th class="text-right">Jarak Pelabuhan (km)</th>
                        <th>Status Rute</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($accessibilityRows as $row)
                        <tr class="{{ $selectedWilayah === $row['kode_wilayah'] ? 'mvc-row-highlight' : '' }}">
                            <td class="mono">{{ $row['kode_wilayah'] }}</td>
                            <td>
                                <a href="/neraca/wilayah/{{ $row['kode_wilayah'] }}" class="mvc-link-strong">
                                    {{ $row['nama_wilayah'] }}
                                </a>
                            </td>
                            <td>{{ $row['bulog_nama'] }}</td>
                            <td class="text-right num"><strong>{{ $row['bulog_km'] !== null ? number_format($row['bulog_km'], 2, ',', '.') : '-' }}</strong></td>
                            <td>{{ $row['port_nama'] }}</td>
                            <td class="text-right num"><strong>{{ $row['port_km'] !== null ? number_format($row['port_km'], 2, ',', '.') : '-' }}</strong></td>
                            <td>
                                <span class="badge {{ $row['bulog_status'] === 'TERHITUNG' ? 'badge-resmi' : 'badge-asumsi' }}">
                                    {{ $row['bulog_status'] }}
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="/distribusi?wilayah={{ $row['kode_wilayah'] }}" class="btn btn-secondary btn-sm">Fokus Rute</a>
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
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapEl = document.getElementById('dist-leaflet-map');
    const mapCfg = @json($mapConfig);
    const boundaries = @json($boundariesGeoJson);
    const facilities = @json($facilitiesMap);
    const routesData = @json($routesData);
    const selectedKode = @json($selectedWilayah);

    if (!mapEl || !window.L) return;

    const map = L.map(mapEl, {
        center: [mapCfg.center_lat ?? -4.88, mapCfg.center_lng ?? 105.02],
        zoom: mapCfg.default_zoom ?? 8,
    });

    L.tileLayer(mapCfg.tile_url || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: mapCfg.tile_max_zoom ?? 19,
        attribution: mapCfg.tile_attribution || '© OpenStreetMap contributors',
    }).addTo(map);

    let selectedPolyBounds = null;
    const polyLayer = L.geoJSON(boundaries, {
        style: (feature) => {
            const isSel = selectedKode && feature.properties?.kode_wilayah === selectedKode;
            if (selectedKode) {
                return {
                    fillColor: isSel ? '#EFF6FF' : '#F8FAFC',
                    fillOpacity: isSel ? 0.45 : 0.12,
                    color: isSel ? '#0F766E' : '#94A3B8',
                    weight: isSel ? 2.8 : 1,
                };
            }
            return {
                fillColor: '#FFFFFF',
                fillOpacity: 0.14,
                color: '#1E3A5F',
                weight: 1.3,
            };
        },
        onEachFeature: (feature, lyr) => {
            lyr.bindTooltip(feature.properties?.nama_wilayah || '', { sticky: true });
            if (selectedKode && feature.properties?.kode_wilayah === selectedKode) {
                selectedPolyBounds = lyr.getBounds();
            }
        },
    }).addTo(map);

    const routeGroup = L.featureGroup().addTo(map);
    const drawRoute = (geom, color, tooltipText) => {
        if (selectedKode) {
            L.geoJSON(geom, {
                interactive: false,
                style: { color: '#FFFFFF', weight: 8, opacity: 0.92 },
            }).addTo(routeGroup);
        }
        L.geoJSON(geom, {
            style: {
                color,
                weight: selectedKode ? 4.5 : 2.2,
                opacity: selectedKode ? 1 : 0.85,
            },
        }).bindTooltip(tooltipText).addTo(routeGroup);
    };

    routesData.forEach((r) => {
        if (r.bulog_route) {
            drawRoute(r.bulog_route, '#DC2626', `${r.nama_wilayah} &rarr; ${r.bulog_nama} (${r.bulog_km} km)`);
        }
        if (r.port_route) {
            drawRoute(r.port_route, '#2563EB', `${r.nama_wilayah} &rarr; ${r.port_nama} (${r.port_km} km)`);
        }
    });

    facilities.forEach((f) => {
        const isPort = f.jenis === 'Pelabuhan';
        const verified = String(f.status_verifikasi || '').toLowerCase().includes('terverifikasi')
            && !String(f.status_verifikasi || '').toLowerCase().includes('bukan');
        const iconHtml = isPort
            ? `<div style="width:15px;height:15px;background:#2563EB;border:2px solid #0F172A;border-radius:50%;box-shadow:0 1px 3px rgba(0,0,0,0.4);"></div>`
            : `<div style="width:14px;height:14px;background:#EA580C;border:${verified ? '2px solid #0F172A' : '2px dashed #0F172A'};border-radius:3px;box-shadow:0 1px 3px rgba(0,0,0,0.4);"></div>`;

        L.marker([f.lat, f.lng], {
            icon: L.divIcon({ className: 'sipanda-facility-icon', html: iconHtml, iconSize: [16, 16], iconAnchor: [8, 8] }),
        }).bindPopup(`<strong>${f.nama}</strong><br>${f.jenis} &bull; ${f.wilayah}`).addTo(map);
    });

    if (selectedKode) {
        const routeBounds = routeGroup.getLayers().length ? routeGroup.getBounds() : null;
        if (routeBounds && routeBounds.isValid()) {
            const combined = selectedPolyBounds ? routeBounds.extend(selectedPolyBounds) : routeBounds;
            map.fitBounds(combined, { padding: [24, 24] });
        } else if (selectedPolyBounds) {
            map.fitBounds(selectedPolyBounds, { padding: [24, 24] });
        }
    } else if (boundaries.features?.length) {
        map.fitBounds(polyLayer.getBounds(), { padding: [12, 12] });
    }
});
</script>
@endpush
