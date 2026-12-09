import { escapeHtml, fmtInt, fmtNum, statusBadgeHtml } from './sipanda-utils.js';

export class SipandaMapController {
    constructor(containerId, config, options = {}) {
        this.containerId = containerId;
        this.config = config;
        this.options = options;
        this.map = null;
        this.layers = {
            polygon: null,
            labels: null,
            roads: null,
            production: null,
            facilities: null,
            routes: null,
        };
        this.selectedKode = null;
        this.tileErrorShown = false;
        this.init();
    }

    init() {
        const el = document.getElementById(this.containerId);
        if (!el || !window.L) return;

        const mapCfg = this.config.map || {};
        this.map = L.map(el, {
            center: [mapCfg.center_lat ?? -4.88, mapCfg.center_lng ?? 105.02],
            zoom: mapCfg.default_zoom ?? 8,
            zoomControl: false,
            attributionControl: true,
        });

        const tileUrl = mapCfg.tile_url || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        const attribution = mapCfg.tile_attribution || '© OpenStreetMap contributors';

        const tileLayer = L.tileLayer(tileUrl, {
            maxZoom: mapCfg.tile_max_zoom ?? 19,
            attribution,
        });

        tileLayer.on('tileerror', () => {
            if (this.tileErrorShown) return;
            this.tileErrorShown = true;
            if (this.options.onTileError) {
                this.options.onTileError('Sebagian tile basemap OpenStreetMap gagal dimuat; layer data SIPANDA tetap aktif.');
            }
        });

        tileLayer.addTo(this.map);

        L.control.scale({ imperial: false, metric: true, position: 'bottomleft' }).addTo(this.map);

        if (this.options.onCoordMove) {
            this.map.on('mousemove', (e) => {
                this.options.onCoordMove(e.latlng.lat, e.latlng.lng);
            });
        }
    }

    invalidate() {
        if (this.map) {
            setTimeout(() => this.map.invalidateSize(), 60);
        }
    }

    zoomIn() { this.map?.zoomIn(); }
    zoomOut() { this.map?.zoomOut(); }

    resetView() {
        if (!this.map) return;
        const b = this.config.map?.bounds;
        if (b) {
            this.map.fitBounds(b, { padding: [16, 16] });
        } else {
            this.map.setView([-4.88, 105.02], 8);
        }
    }

    focusPoint(lng, lat, zoom = 12) {
        if (this.map && lng !== null && lat !== null) {
            this.map.setView([lat, lng], zoom, { animate: true });
        }
    }

    clearLayer(key) {
        if (this.layers[key] && this.map) {
            this.map.removeLayer(this.layers[key]);
            this.layers[key] = null;
        }
    }

    setSelectedRegion(kode) {
        this.selectedKode = kode;
        if (this.layers.polygon) {
            this.layers.polygon.eachLayer((lyr) => {
                const p = lyr.feature?.properties;
                if (!p) return;
                const isSel = p.kode_wilayah === kode;
                lyr.setStyle({
                    weight: isSel ? 3 : (p.is_deficit ? 2 : 1.2),
                    color: isSel ? '#0F766E' : (p.border_color || '#334155'),
                });
                if (isSel) lyr.bringToFront();
            });
        }
    }

    renderPolygonLayer(geojson, mode, { showLabels = true, onSelectRegion = null } = {}) {
        this.clearLayer('polygon');
        this.clearLayer('labels');
        if (!this.map || !geojson?.features?.length) return;

        const labelsGroup = L.layerGroup();

        this.layers.polygon = L.geoJSON(geojson, {
            style: (feature) => {
                const p = feature.properties || {};
                const isSel = this.selectedKode && p.kode_wilayah === this.selectedKode;

                if (mode === 'P1') {
                    return {
                        fillColor: '#FFFFFF',
                        fillOpacity: 0.14,
                        color: isSel ? '#0F766E' : '#1E3A5F',
                        weight: isSel ? 3 : 1.6,
                    };
                }

                if (mode === 'P6') {
                    return {
                        fillColor: p.color || '#E2E8F0',
                        fillOpacity: 0.78,
                        color: isSel ? '#0F766E' : '#1E293B',
                        weight: isSel ? 3 : 1.3,
                    };
                }

                if (mode === 'P4') {
                    return {
                        fillColor: p.color || '#E2E8F0',
                        fillOpacity: 0.80,
                        color: isSel ? '#0F766E' : (p.border_color || '#1E293B'),
                        weight: isSel ? 3 : 1.4,
                    };
                }

                // P5
                const isDef = p.is_deficit === true;
                return {
                    fillColor: p.color || '#EFF3FF',
                    fillOpacity: 0.82,
                    color: isSel ? '#0F766E' : (isDef ? '#B91C1C' : (p.border_color || '#1E3A5F')),
                    weight: isSel ? 3 : (isDef ? 2.2 : 1.2),
                    dashArray: isDef && !isSel ? '4 2' : null,
                };
            },
            onEachFeature: (feature, layer) => {
                const p = feature.properties || {};
                const pos = p.point_on_surface || null;
                const center = pos ? [pos[1], pos[0]] : layer.getBounds().getCenter();

                if (showLabels) {
                    const lbl = L.tooltip({
                        permanent: true,
                        direction: 'center',
                        className: 'map-region-label',
                    }).setLatLng(center).setContent(escapeHtml(p.nama_wilayah));
                    labelsGroup.addLayer(lbl);
                }

                let hoverHtml = `<strong>${escapeHtml(p.nama_wilayah)}</strong> (${escapeHtml(p.kode_wilayah)})`;
                if (mode === 'P6') {
                    hoverHtml += `<br>Produktivitas relatif: <b>${fmtNum(p.produktivitas_relatif, 2)}</b> ton GKG/ha`;
                } else if (mode === 'P4') {
                    hoverHtml += `<br>Skor P4 (${escapeHtml(p.periode_acuan || '2025')}): <b>${fmtNum(p.nilai_skor, 4)}</b> • Kelas: <b>${escapeHtml(p.kelas || '')}</b>`;
                } else if (mode === 'P5') {
                    hoverHtml += `<br>Rasio (${escapeHtml(p.tahun)}): <b>${fmtNum(p.rasio, 2)}</b> • ${escapeHtml(p.label_kelas || '')}`;
                }
                layer.bindTooltip(hoverHtml, { sticky: true });

                layer.on('click', () => {
                    this.setSelectedRegion(p.kode_wilayah);
                    if (onSelectRegion) onSelectRegion(p.kode_wilayah, feature);
                });
            },
        }).addTo(this.map);

        if (showLabels) {
            this.layers.labels = labelsGroup.addTo(this.map);
        }

        if (this.options.fitOnRender) {
            this.map.fitBounds(this.layers.polygon.getBounds(), { padding: [14, 14] });
        }
    }

    renderRoadsLayer(geojson) {
        this.clearLayer('roads');
        if (!this.map || !geojson?.features?.length) return;

        const roadStyles = {
            trunk: { color: '#DC2626', weight: 2.8, opacity: 0.9, label: 'Arteri / Lintas (trunk)' },
            primary: { color: '#D97706', weight: 2.1, opacity: 0.85, label: 'Jalan Primer (primary)' },
            secondary: { color: '#334155', weight: 1.5, opacity: 0.8, label: 'Jalan Sekunder (secondary)' },
        };

        this.layers.roads = L.geoJSON(geojson, {
            style: (feature) => {
                const rawClass = String(feature.properties?.kelas_jalan || feature.properties?.highway || 'primary').toLowerCase();
                const cfg = roadStyles[rawClass] || roadStyles.primary;
                return {
                    color: cfg.color,
                    weight: cfg.weight,
                    opacity: cfg.opacity,
                };
            },
            onEachFeature: (feature, layer) => {
                const p = feature.properties || {};
                const rawClass = String(p.kelas_jalan || p.highway || 'primary').toLowerCase();
                const cfg = roadStyles[rawClass];
                const nama = p.nama_jalan || p.name || (p.ref ? `Ruas ${p.ref}` : 'Ruas Jalan');
                const refBadge = p.ref && (p.nama_jalan || p.name) ? ` [${p.ref}]` : '';
                layer.bindTooltip(`${escapeHtml(nama)}${escapeHtml(refBadge)} • ${escapeHtml(cfg ? cfg.label : rawClass)}`);
            },
        }).addTo(this.map);
    }

    renderProductionCircles(geojson, { onSelectRegion = null } = {}) {
        this.clearLayer('production');
        if (!this.map || !geojson?.features?.length) return;

        const maxVal = Math.max(1, geojson.metadata?.max_value || 694734.2);
        const rMax = 28;
        const rMin = 5;

        this.layers.production = L.geoJSON(geojson, {
            pointToLayer: (feature, latlng) => {
                const val = Number(feature.properties?.produksi_gkg_ton || 0);
                // Area-proportional: radius proportional to sqrt(value / maxValue)
                const radius = Math.max(rMin, rMax * Math.sqrt(val / maxVal));
                return L.circleMarker(latlng, {
                    radius,
                    fillColor: '#1E3A8A',
                    fillOpacity: 0.55,
                    color: '#0F172A',
                    weight: 1.5,
                });
            },
            onEachFeature: (feature, layer) => {
                const p = feature.properties || {};
                layer.bindTooltip(
                    `<strong>${escapeHtml(p.nama_wilayah)}</strong><br>Produksi GKG ${escapeHtml(p.tahun)}: <b>${fmtNum(p.produksi_gkg_ton, 2)} ton</b>`
                );
                layer.on('click', () => {
                    if (onSelectRegion) onSelectRegion(p.kode_wilayah, feature);
                });
            },
        }).addTo(this.map);
    }

    renderFacilitiesLayer(geojson, { onSelectFacility = null, showLabels = false } = {}) {
        this.clearLayer('facilities');
        if (!this.map || !geojson?.features?.length) return;

        this.layers.facilities = L.geoJSON(geojson, {
            pointToLayer: (feature, latlng) => {
                const p = feature.properties || {};
                const isPort = p.jenis === 'Pelabuhan';
                const verified = String(p.status_verifikasi || '').toLowerCase().includes('terverifikasi')
                    && !String(p.status_verifikasi || '').toLowerCase().includes('bukan');

                const iconHtml = isPort
                    ? `<div style="width:16px;height:16px;background:#2563EB;border:2px solid #0F172A;border-radius:50%;box-shadow:0 1px 4px rgba(0,0,0,0.4);"></div>`
                    : `<div style="width:15px;height:15px;background:#EA580C;border:${verified ? '2px solid #0F172A' : '2px dashed #0F172A'};border-radius:3px;box-shadow:0 1px 4px rgba(0,0,0,0.4);"></div>`;

                return L.marker(latlng, {
                    icon: L.divIcon({
                        className: 'sipanda-facility-icon',
                        html: iconHtml,
                        iconSize: [16, 16],
                        iconAnchor: [8, 8],
                    }),
                });
            },
            onEachFeature: (feature, layer) => {
                const p = feature.properties || {};
                const shortName = String(p.nama || '').replace(/^Gudang\s+/i, '');
                if (showLabels) {
                    layer.bindTooltip(escapeHtml(shortName), {
                        permanent: true,
                        direction: 'right',
                        offset: [10, 0],
                        className: 'map-facility-label',
                    });
                } else {
                    layer.bindTooltip(
                        `<strong>${escapeHtml(p.nama)}</strong><br>${escapeHtml(p.jenis)} • ${escapeHtml(p.nama_wilayah)}<br><em>${escapeHtml(p.status_verifikasi)}</em>`
                    );
                }
                layer.on('click', () => {
                    if (onSelectFacility) onSelectFacility(p);
                });
            },
        }).addTo(this.map);
    }

    renderRoutes(accessibilityRegions) {
        this.clearLayer('routes');
        if (!this.map) return;

        const group = L.layerGroup();
        let count = 0;
        for (const r of accessibilityRegions || []) {
            for (const key of ['gudang_bulog', 'pelabuhan']) {
                const item = r[key];
                if (item?.route_geom) {
                    L.geoJSON(item.route_geom, {
                        style: {
                            color: key === 'pelabuhan' ? '#0891B2' : '#EA580C',
                            weight: 3,
                            opacity: 0.85,
                        },
                    }).addTo(group);
                    count++;
                }
            }
        }
        if (count > 0) {
            this.layers.routes = group.addTo(this.map);
        }
    }
}

export function renderDynamicLegend(targetBoxId, state) {
    const titleEl = document.getElementById('legend-title');
    const subEl = document.getElementById('legend-subtitle');
    const bodyEl = document.getElementById('legend-body');
    if (!titleEl || !subEl || !bodyEl) return;

    const { activePolygonMode, activeYear, activePeriodMeta, p4Meta, p5Meta, p6Meta, p3Meta, p2Active, p2Meta, p3Active, p1Roads, roadsAvailable, config } = state;

    let html = '';
    if (activePolygonMode === 'P5') {
        const badge = activePeriodMeta?.is_simulasi
            ? statusBadgeHtml('SIMULASI')
            : (activePeriodMeta?.status_konsumsi === 'ASUMSI' ? `${statusBadgeHtml('ESTIMASI')} ${statusBadgeHtml('ASUMSI')}` : statusBadgeHtml('ESTIMASI'));
        titleEl.textContent = `P5 — Rasio Ketersediaan Beras (${activeYear})`;
        subEl.innerHTML = `${badge} Satuan: rasio • Manual 5 kelas`;
        for (const c of config.p5_classes) {
            const border = c.is_deficit ? '2px dashed #B91C1C' : `1px solid ${c.border_color}`;
            html += `<div class="legend-swatch-row"><span class="legend-swatch" style="background:${c.color};border:${border}"></span><span><b>${escapeHtml(c.interval_label)}</b> — ${escapeHtml(c.label)}</span></div>`;
        }
        html += `<div class="legend-source-note">Batas utama <b>1</b> memisahkan defisit estimasi dan non-defisit.<br>Sumber: ${escapeHtml(p5Meta?.sumber || 'Satu Data Lampung & BPS SP2020')}.</div>`;
    } else if (activePolygonMode === 'P6') {
        titleEl.textContent = 'P6 — Produktivitas Relatif Sawah (2025)';
        subEl.innerHTML = `${statusBadgeHtml('ASUMSI')} Satuan: ton GKG/ha • Jenks 5 kelas`;
        for (const c of p6Meta?.classes || []) {
            html += `<div class="legend-swatch-row"><span class="legend-swatch" style="background:${c.color};"></span><span><b>${escapeHtml(c.label)}</b> ton GKG/ha (${c.count} kab/kota)</span></div>`;
        }
        html += `<div class="legend-source-note">${escapeHtml(p6Meta?.keterbatasan || 'Bukan produktivitas agronomis resmi (memakai luas baku sawah April 2025).')}</div>`;
    } else if (activePolygonMode === 'P1') {
        titleEl.textContent = 'P1 — Lokasi Studi Provinsi Lampung';
        subEl.textContent = '15 Kabupaten/Kota (EPSG:4326)';
        html += `<div class="legend-swatch-row"><span class="legend-swatch" style="background:#FFFFFF;border:1.5px solid #1E3A5F;"></span><span>Batas Administrasi Kabupaten/Kota (tanpa poligon Danau)</span></div>`;
        if (!p1Roads) {
            html += `<div class="legend-source-note">Aktifkan overlay jaringan jalan OSM di panel kiri untuk menampilkan kelas jalan <em>trunk</em>, <em>primary</em>, dan <em>secondary</em>.</div>`;
        }
        html += `<div class="legend-source-note">Sumber: UN OCHA / HDX COD-AB (valid_on 1 April 2020; ~30 m).</div>`;
    } else if (activePolygonMode === 'P4') {
        if (p4Meta?.approved && p4Meta?.metadata) {
            const m = p4Meta.metadata;
            titleEl.textContent = 'P4 — Kelas Ketahanan Beras (Data 2025)';
            subEl.innerHTML = `${statusBadgeHtml('RESMI')} 3 kelas ordinal • Versi ${escapeHtml(m.versi || 'v1.0')}`;
            for (const c of m.classes || []) {
                html += `<div class="legend-swatch-row"><span class="legend-swatch" style="background:${c.color};border:1px solid ${c.border_color || '#1E293B'}"></span><span><b>${escapeHtml(c.kelas)}</b> (${escapeHtml(c.interval_label)}) — ${c.count ?? 0} kab/kota</span></div>`;
            }
            html += `<div class="legend-source-note">${escapeHtml(m.keterbatasan || '')}</div>`;
        } else {
            titleEl.textContent = 'P4 — Kelas Ketahanan Beras';
            subEl.innerHTML = statusBadgeHtml('ASUMSI') + ' Menunggu penetapan';
            html += `<div class="alert-banner alert-warning" style="margin:4px 0;padding:6px 8px;font-size:11.5px;">Metode skor menunggu penetapan bobot, normalisasi, periode acuan, dan batas kelas rendah/sedang/tinggi (OD-01).</div>`;
        }
    }

    if (p3Active) {
        const p3Max = Math.max(1, p3Meta?.max_value || 694734.2);
        const refs = p3Meta?.reference_values || [100000, 300000, 600000];
        const circlesHtml = refs.map((val) => {
            const d = Math.round(2 * Math.max(5, 28 * Math.sqrt(val / p3Max)));
            const lbl = val >= 1000 ? `${Math.round(val / 1000)} rb` : String(val);
            return `<span style="display:inline-flex;align-items:center;gap:5px;"><span style="width:${d}px;height:${d}px;border-radius:50%;background:rgba(30,58,138,0.55);border:1.5px solid #0F172A;display:inline-block;flex-shrink:0;"></span><span>${lbl}</span></span>`;
        }).join('');

        html += `<div class="legend-source-note"><b>P3 — Produksi Padi ${escapeHtml(p3Meta?.tahun || 2025)} (ton GKG):</b><br>
            <div style="display:flex;align-items:center;gap:12px;margin-top:6px;flex-wrap:wrap;">
                ${circlesHtml}
            </div>
            <small>Luas lingkaran sebanding nilai (Point on Surface).</small>
        </div>`;
    }

    if (p1Roads && roadsAvailable) {
        html += `<div class="legend-source-note"><b>Jaringan Jalan OSM (3 kelas):</b>
            <div class="legend-swatch-row" style="margin-top:4px;"><span class="legend-swatch" style="background:#DC2626;height:3.5px;border:none;"></span><span>Jalan Arteri / Lintas (<em>trunk</em>)</span></div>
            <div class="legend-swatch-row"><span class="legend-swatch" style="background:#D97706;height:2.5px;border:none;"></span><span>Jalan Primer (<em>primary</em>)</span></div>
            <div class="legend-swatch-row"><span class="legend-swatch" style="background:#334155;height:2px;border:none;"></span><span>Jalan Sekunder (<em>secondary</em>)</span></div>
        </div>`;
    }

    if (p2Active) {
        html += `<div class="legend-source-note"><b>P2 — Fasilitas Distribusi (${p2Meta?.mapped_count ?? 0}/${p2Meta?.total_baseline ?? 9} berkoordinat):</b>
            <div class="legend-swatch-row" style="margin-top:4px;"><span style="width:12px;height:12px;background:#EA580C;border:1.5px solid #0F172A;border-radius:2px;display:inline-block;"></span><span>Gudang Bulog (8 titik; putus-putus = perkiraan)</span></div>
            <div class="legend-swatch-row"><span style="width:12px;height:12px;background:#2563EB;border:1.5px solid #0F172A;border-radius:50%;display:inline-block;"></span><span>Pelabuhan Panjang (1 titik)</span></div>
        </div>`;
    }

    bodyEl.innerHTML = html;
}
