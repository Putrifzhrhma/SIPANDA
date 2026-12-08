@extends('layouts.app')

@section('title', 'Peta Interaktif — SIPANDA Lampung')
@section('page_title', 'Peta Interaktif & Lapisan Data')

@section('period_badge')
    <div class="header-period-pill">
        <span class="pill-year">Tahun: <strong>{{ $periode?->tahun ?? '-' }}</strong></span>
        <span class="badge badge-estimasi">ESTIMASI</span>
    </div>
@endsection

@section('content')
<div class="mvc-map-workspace">
    <!-- Top Control Bar -->
    <div class="mvc-map-toolbar">
        <form action="/peta" method="GET" class="mvc-inline-filter">
            <label for="peta-tahun" class="inline-select-label">Periode:</label>
            <select id="peta-tahun" name="tahun" class="form-select" onchange="this.form.submit()">
                @foreach ($periods as $p)
                    <option value="{{ $p->tahun }}" {{ $periode && $periode->tahun === $p->tahun ? 'selected' : '' }}>
                        {{ $p->tahun }}{{ $p->status_periode === 'SIMULASI' ? ' (Simulasi)' : '' }}
                    </option>
                @endforeach
            </select>
            <input type="hidden" name="layer" id="peta-hidden-layer" value="{{ $activeLayer }}">
        </form>

        <div class="mvc-layer-pills" role="group" aria-label="Pilih layer utama">
            <button type="button" class="mvc-pill-btn {{ $activeLayer === 'P5' ? 'active' : '' }}" data-layer="P5">P5 Rasio Neraca</button>
            <button type="button" class="mvc-pill-btn {{ $activeLayer === 'P4' ? 'active' : '' }}" data-layer="P4">P4 Ketahanan Beras</button>
            <button type="button" class="mvc-pill-btn {{ $activeLayer === 'P6' ? 'active' : '' }}" data-layer="P6">P6 Produktivitas 2025</button>
            <button type="button" class="mvc-pill-btn {{ $activeLayer === 'P1' ? 'active' : '' }}" data-layer="P1">P1 Batas Wilayah</button>
        </div>

        <div class="mvc-overlay-checks">
            <label><input type="checkbox" id="chk-p2" checked> P2 Fasilitas ({{ $facilities->count() }})</label>
            <label><input type="checkbox" id="chk-p3"> P3 Produksi GKG</label>
            <label><input type="checkbox" id="chk-labels" checked> Label Wilayah</label>
            <label><input type="checkbox" id="chk-roads"> Jaringan Jalan OSM</label>
        </div>
    </div>

    <!-- Map + Detail Split -->
    <div class="mvc-map-body">
        <div class="mvc-map-stage">
            <div id="peta-leaflet-map" class="mvc-full-map"></div>
            <div id="peta-legend-box" class="mvc-floating-legend"></div>
        </div>

        <aside class="mvc-map-inspector" aria-label="Detail wilayah terpilih">
            <div class="mvc-inspector-head">
                <h3>Detail Kabupaten / Kota</h3>
                <button type="button" id="btn-reset-map" class="btn btn-secondary btn-sm">Reset Peta</button>
            </div>

            <div class="form-group" style="margin-bottom: 12px;">
                <label for="inspector-region-select" style="font-size: 12px;">Pilih Cepat Wilayah:</label>
                <select id="inspector-region-select" class="form-select">
                    <option value="">-- Klik wilayah di peta atau pilih --</option>
                    @foreach ($wilayahOptions as $w)
                        <option value="{{ $w->kode_wilayah }}" {{ $selectedWilayah === $w->kode_wilayah ? 'selected' : '' }}>
                            {{ $w->kode_wilayah }} &mdash; {{ $w->nama_wilayah }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="inspector-content" class="mvc-inspector-content">
                <p class="muted-text">Klik salah satu poligon kabupaten/kota pada peta untuk melihat ringkasan neraca, skor P4, dan produktivitas.</p>
            </div>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapCfg = @json($mapConfig);
    const activeYear = @json($periode?->tahun);
    const initialLayer = @json($activeLayer);
    const initialRegion = @json($selectedWilayah);

    const p1Data = @json($p1GeoJson);
    const p5Data = @json($p5GeoJson);
    const p3Data = @json($p3GeoJson);
    const p4Data = @json($p4GeoJson);
    const p6Data = @json($p6GeoJson);
    const facilities = @json($facilities);

    const p5Classes = @json($p5Classes);
    const p4Classes = @json($p4Classes);
    const p6Classes = @json($p6Classes);

    const map = L.map('peta-leaflet-map', {
        center: [mapCfg.center_lat ?? -4.88, mapCfg.center_lng ?? 105.02],
        zoom: mapCfg.default_zoom ?? 8,
    });

    L.tileLayer(mapCfg.tile_url || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: mapCfg.tile_max_zoom ?? 19,
        attribution: mapCfg.tile_attribution || '© OpenStreetMap contributors',
    }).addTo(map);
    L.control.scale({ imperial: false, metric: true, position: 'bottomleft' }).addTo(map);

    let currentMode = initialLayer;
    let selectedKode = initialRegion || null;
    let polygonLayer = null;
    let labelLayer = L.layerGroup().addTo(map);
    let p2Layer = L.layerGroup().addTo(map);
    let p3Layer = L.featureGroup();
    let roadLayer = null;

    // Build lookup by kode_wilayah from P5, P4, P6
    const lookup = {};
    (p5Data.features || []).forEach((f) => {
        const p = f.properties;
        lookup[p.kode_wilayah] = { ...p };
    });
    (p4Data.features || []).forEach((f) => {
        const p = f.properties;
        lookup[p.kode_wilayah] = { ...(lookup[p.kode_wilayah] || {}), skor_p4: p.nilai_skor, kelas_p4: p.kelas };
    });
    (p6Data.features || []).forEach((f) => {
        const p = f.properties;
        lookup[p.kode_wilayah] = { ...(lookup[p.kode_wilayah] || {}), produktivitas_2025: p.produktivitas_relatif, luas_baku_ha: p.luas_baku_ha };
    });

    const fmt = (n, d = 0) => (n === null || n === undefined) ? '-' : Number(n).toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });

    function updateInspector(kode) {
        const box = document.getElementById('inspector-content');
        const sel = document.getElementById('inspector-region-select');
        if (sel) sel.value = kode || '';
        const d = lookup[kode];
        if (!d) {
            box.innerHTML = '<p class="muted-text">Klik salah satu poligon kabupaten/kota pada peta untuk melihat ringkasan neraca, skor P4, dan produktivitas.</p>';
            return;
        }
        const isDef = d.is_deficit;
        box.innerHTML = `
            <div class="mvc-insp-title">
                <h4>${d.nama_wilayah}</h4>
                <span class="mono muted-text">Kode ${d.kode_wilayah} &bull; ${activeYear ?? ''}</span>
            </div>
            <div class="mvc-kv-list" style="margin-top:10px;">
                <div class="mvc-kv-row"><span>Status Neraca</span><span class="badge ${isDef ? 'badge-defisit' : 'badge-surplus'}">${isDef ? 'Defisit Estimasi' : 'Non-defisit'}</span></div>
                <div class="mvc-kv-row"><span>Produksi Beras</span><strong class="num">${fmt(d.produksi_beras_ton, 0)} ton</strong></div>
                <div class="mvc-kv-row"><span>Kebutuhan Beras</span><strong class="num">${fmt(d.kebutuhan_ton, 0)} ton</strong></div>
                <div class="mvc-kv-row"><span>Neraca Estimasi</span><strong class="num ${d.neraca_ton >= 0 ? 'text-success' : 'text-danger'}">${d.neraca_ton >= 0 ? '+' : ''}${fmt(d.neraca_ton, 0)} ton</strong></div>
                <div class="mvc-kv-row"><span>Rasio (P5)</span><strong class="num">${fmt(d.rasio, 2)}</strong></div>
                <div class="mvc-kv-row"><span>Skor P4 (2025)</span><strong>${d.skor_p4 !== undefined ? fmt(d.skor_p4, 4) + ' (' + d.kelas_p4 + ')' : '-'}</strong></div>
                <div class="mvc-kv-row"><span>Produktivitas (P6)</span><strong class="num">${d.produktivitas_2025 !== undefined ? fmt(d.produktivitas_2025, 2) + ' t/ha' : '-'}</strong></div>
            </div>
            <div style="margin-top:14px;">
                <a href="/neraca/wilayah/${d.kode_wilayah}?tahun=${activeYear ?? ''}" class="btn btn-primary" style="width:100%;justify-content:center;">Buka Profil Lengkap</a>
            </div>
        `;
    }

    function renderLegend(mode) {
        const box = document.getElementById('peta-legend-box');
        let html = '';
        if (mode === 'P5') {
            html = `<strong>Legenda P5 — Rasio Neraca (${activeYear ?? ''})</strong>` +
                p5Classes.map((c) => `<div class="mvc-leg-row"><span class="mvc-legend-dot" style="background:${c.color};border-color:${c.border_color};"></span><span>${c.interval_label} (${c.label})</span></div>`).join('');
        } else if (mode === 'P4') {
            html = `<strong>Legenda P4 — Ketahanan Beras (2025)</strong>` +
                p4Classes.map((c) => `<div class="mvc-leg-row"><span class="mvc-legend-dot" style="background:${c.color};border-color:${c.border_color};"></span><span>${c.kelas} (${c.interval_label || ''})</span></div>`).join('');
        } else if (mode === 'P6') {
            html = `<strong>Legenda P6 — Produktivitas (ton GKG/ha)</strong>` +
                p6Classes.map((c) => `<div class="mvc-leg-row"><span class="mvc-legend-dot" style="background:${c.color};border-color:#1E293B;"></span><span>${c.label || c.interval_label || ''}</span></div>`).join('');
        } else {
            html = `<strong>P1 — Batas Administrasi</strong><div class="mvc-leg-row"><span class="mvc-legend-dot" style="background:#FFFFFF;border-color:#1E3A5F;"></span><span>15 Kabupaten/Kota Lampung</span></div>`;
        }

        if (document.getElementById('chk-p2')?.checked) {
            html += `<div style="margin-top:8px;padding-top:6px;border-top:1px solid #E2E8F0;"><strong>Fasilitas (P2)</strong>
                <div class="mvc-leg-row"><span style="display:inline-block;width:11px;height:11px;background:#EA580C;border:1.5px solid #0F172A;border-radius:2px;"></span><span>Gudang Bulog</span></div>
                <div class="mvc-leg-row"><span style="display:inline-block;width:11px;height:11px;background:#2563EB;border:1.5px solid #0F172A;border-radius:50%;"></span><span>Pelabuhan</span></div>
            </div>`;
        }
        if (document.getElementById('chk-p3')?.checked) {
            html += `<div style="margin-top:6px;"><div class="mvc-leg-row"><span style="display:inline-block;width:12px;height:12px;background:rgba(30,58,138,0.55);border:1.5px solid #0F172A;border-radius:50%;"></span><span>Produksi Padi GKG (P3)</span></div></div>`;
        }
        if (document.getElementById('chk-roads')?.checked) {
            html += `<div style="margin-top:8px;padding-top:6px;border-top:1px solid #E2E8F0;"><strong>Jaringan Jalan OSM</strong>
                <div class="mvc-leg-row"><span style="display:inline-block;width:16px;height:3px;background:#DC2626;"></span><span>Arteri / Lintas (trunk)</span></div>
                <div class="mvc-leg-row"><span style="display:inline-block;width:16px;height:2.5px;background:#D97706;"></span><span>Jalan Primer (primary)</span></div>
                <div class="mvc-leg-row"><span style="display:inline-block;width:16px;height:2px;background:#334155;"></span><span>Jalan Sekunder (secondary)</span></div>
            </div>`;
        }
        box.innerHTML = html;
    }

    function syncOverlayOrder() {
        if (roadLayer && map.hasLayer(roadLayer)) roadLayer.bringToFront();
        if (p3Layer && map.hasLayer(p3Layer)) p3Layer.bringToFront();
    }

    function renderBaseLayer(mode) {
        currentMode = mode;
        document.getElementById('peta-hidden-layer').value = mode;
        document.querySelectorAll('.mvc-pill-btn').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.layer === mode);
        });

        if (polygonLayer) map.removeLayer(polygonLayer);
        labelLayer.clearLayers();

        const source = mode === 'P4' && p4Data.approved ? p4Data : (mode === 'P6' && p6Data.available ? p6Data : (mode === 'P1' ? p1Data : p5Data));

        polygonLayer = L.geoJSON(source, {
            style: (feature) => {
                const p = feature.properties || {};
                const isSel = selectedKode && p.kode_wilayah === selectedKode;
                if (mode === 'P1') {
                    return { fillColor: '#FFFFFF', color: isSel ? '#0F766E' : '#1E3A5F', weight: isSel ? 3 : 1.6, fillOpacity: 0.14 };
                }
                if (mode === 'P6') {
                    return { fillColor: p.color || '#E2E8F0', color: isSel ? '#0F766E' : '#1E293B', weight: isSel ? 3 : 1.3, fillOpacity: 0.78 };
                }
                if (mode === 'P4') {
                    return { fillColor: p.color || '#E2E8F0', color: isSel ? '#0F766E' : (p.border_color || '#1E293B'), weight: isSel ? 3 : 1.4, fillOpacity: 0.80 };
                }
                const isDef = p.is_deficit === true;
                return {
                    fillColor: p.color || '#EFF3FF',
                    color: isSel ? '#0F766E' : (isDef ? '#B91C1C' : (p.border_color || '#1E3A5F')),
                    weight: isSel ? 3 : (isDef ? 2.2 : 1.2),
                    dashArray: (isDef && !isSel) ? '4 2' : null,
                    fillOpacity: 0.82,
                };
            },
            onEachFeature: (feature, lyr) => {
                const p = feature.properties || {};
                lyr.bindTooltip(`<strong>${p.nama_wilayah}</strong>`, { sticky: true });
                lyr.on('click', () => {
                    selectedKode = p.kode_wilayah;
                    renderBaseLayer(currentMode);
                    updateInspector(selectedKode);
                });
                if (p.center && p.center[0] && p.center[1]) {
                    L.marker(p.center, {
                        interactive: false,
                        icon: L.divIcon({ className: 'mvc-map-label', html: `<span>${p.nama_wilayah.replace(/^Kabupaten\s+/i, 'Kab. ')}</span>`, iconSize: [120, 18] }),
                    }).addTo(labelLayer);
                }
            },
        }).addTo(map);

        if (!selectedKode && source.features?.length) {
            map.fitBounds(polygonLayer.getBounds(), { padding: [16, 16] });
        }
        syncOverlayOrder();
        renderLegend(mode);
    }

    // Facilities (P2) — exact symbols: Pelabuhan = blue circle, Gudang Bulog = orange square
    facilities.forEach((f) => {
        const isPort = f.jenis === 'Pelabuhan';
        const verified = String(f.status_verifikasi || '').toLowerCase().includes('terverifikasi')
            && !String(f.status_verifikasi || '').toLowerCase().includes('bukan');
        const iconHtml = isPort
            ? `<div style="width:16px;height:16px;background:#2563EB;border:2px solid #0F172A;border-radius:50%;box-shadow:0 1px 4px rgba(0,0,0,0.4);"></div>`
            : `<div style="width:15px;height:15px;background:#EA580C;border:${verified ? '2px solid #0F172A' : '2px dashed #0F172A'};border-radius:3px;box-shadow:0 1px 4px rgba(0,0,0,0.4);"></div>`;

        L.marker([f.lat, f.lng], {
            icon: L.divIcon({
                className: 'sipanda-facility-icon',
                html: iconHtml,
                iconSize: [16, 16],
                iconAnchor: [8, 8],
            }),
        }).bindPopup(`<strong>${f.nama}</strong><br>${f.jenis} &bull; ${f.wilayah || 'Lampung'}<br><small>Status: ${f.status_verifikasi}</small>`).addTo(p2Layer);
    });

    // Production Circles (P3) — exact dark navy proportional circles
    const maxGkg = p3Data.max_gkg || 1;
    (p3Data.features || []).forEach((f) => {
        const gkg = f.properties.produksi_gkg_ton || 0;
        const r = Math.max(5, 28 * Math.sqrt(gkg / maxGkg));
        const [lng, lat] = f.geometry.coordinates;
        L.circleMarker([lat, lng], {
            radius: r,
            fillColor: '#1E3A8A',
            color: '#0F172A',
            weight: 1.5,
            fillOpacity: 0.55,
        }).bindTooltip(`<strong>${f.properties.nama_wilayah}</strong><br>Produksi GKG: ${fmt(gkg, 0)} ton`).addTo(p3Layer);
    });

    // Event bindings
    document.querySelectorAll('.mvc-pill-btn').forEach((btn) => {
        btn.addEventListener('click', () => renderBaseLayer(btn.dataset.layer));
    });

    document.getElementById('chk-p2').addEventListener('change', (e) => {
        e.target.checked ? p2Layer.addTo(map) : map.removeLayer(p2Layer);
        renderLegend(currentMode);
    });
    document.getElementById('chk-p3').addEventListener('change', (e) => {
        if (e.target.checked) {
            p3Layer.addTo(map);
            p3Layer.bringToFront();
        } else {
            map.removeLayer(p3Layer);
        }
        renderLegend(currentMode);
    });
    document.getElementById('chk-labels').addEventListener('change', (e) => {
        e.target.checked ? labelLayer.addTo(map) : map.removeLayer(labelLayer);
    });
    document.getElementById('chk-roads').addEventListener('change', async (e) => {
        if (e.target.checked) {
            if (!roadLayer) {
                const roadStyles = {
                    trunk: { color: '#DC2626', weight: 2.8, opacity: 0.9, label: 'Arteri / Lintas (trunk)' },
                    primary: { color: '#D97706', weight: 2.1, opacity: 0.85, label: 'Jalan Primer (primary)' },
                    secondary: { color: '#334155', weight: 1.5, opacity: 0.8, label: 'Jalan Sekunder (secondary)' },
                };
                const res = await fetch('/api/maps/roads');
                const geo = await res.json();
                roadLayer = L.geoJSON(geo, {
                    style: (feature) => {
                        const rawClass = String(feature.properties?.kelas_jalan || feature.properties?.highway || 'primary').toLowerCase();
                        const cfg = roadStyles[rawClass] || roadStyles.primary;
                        return { color: cfg.color, weight: cfg.weight, opacity: cfg.opacity };
                    },
                    onEachFeature: (feature, layer) => {
                        const p = feature.properties || {};
                        const rawClass = String(p.kelas_jalan || p.highway || 'primary').toLowerCase();
                        const cfg = roadStyles[rawClass];
                        const nama = p.nama_jalan || p.name || (p.ref ? `Ruas ${p.ref}` : 'Ruas Jalan');
                        layer.bindTooltip(`${nama} &bull; ${cfg ? cfg.label : rawClass}`);
                    },
                });
            }
            roadLayer.addTo(map);
            roadLayer.bringToFront();
        } else if (roadLayer) {
            map.removeLayer(roadLayer);
        }
        renderLegend(currentMode);
    });

    document.getElementById('inspector-region-select').addEventListener('change', (e) => {
        selectedKode = e.target.value || null;
        renderBaseLayer(currentMode);
        updateInspector(selectedKode);
        if (selectedKode && lookup[selectedKode]?.center) {
            map.setView(lookup[selectedKode].center, 10, { animate: true });
        }
    });

    document.getElementById('btn-reset-map').addEventListener('click', () => {
        selectedKode = null;
        renderBaseLayer(currentMode);
        updateInspector(null);
        if (polygonLayer) map.fitBounds(polygonLayer.getBounds(), { padding: [16, 16] });
    });

    renderBaseLayer(currentMode);
    if (selectedKode) {
        updateInspector(selectedKode);
        if (lookup[selectedKode]?.center) {
            map.setView(lookup[selectedKode].center, 10);
        }
    }
});
</script>
@endpush
