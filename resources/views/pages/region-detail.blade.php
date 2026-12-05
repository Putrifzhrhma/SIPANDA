@extends('layouts.app')

@section('title', $wilayah->nama_wilayah . ' — Detail Neraca SIPANDA')
@section('page_title', 'Detail Wilayah: ' . $wilayah->nama_wilayah)

@section('content')
<div class="page-container">
    <div class="page-header-row">
        <div>
            <div class="mvc-breadcrumb">
                <a href="/neraca?tahun={{ $periode?->tahun }}">Neraca Wilayah</a>
                <span>/</span>
                <span>{{ $wilayah->nama_wilayah }} ({{ $wilayah->kode_wilayah }})</span>
            </div>
            <h2 class="page-title">{{ $wilayah->nama_wilayah }}</h2>
            <p class="page-subtitle">
                Kode BPS: <code class="mono">{{ $wilayah->kode_wilayah }}</code>
                &bull; Tahun: <strong>{{ $periode?->tahun ?? '-' }}</strong>
                <span class="badge badge-estimasi">ESTIMASI</span>
            </p>
        </div>
        <div class="page-actions">
            <form action="/neraca/wilayah/{{ $wilayah->kode_wilayah }}" method="GET" class="mvc-inline-filter">
                <select name="tahun" class="form-select" onchange="this.form.submit()">
                    @foreach ($periods as $p)
                        <option value="{{ $p->tahun }}" {{ $periode && $periode->tahun === $p->tahun ? 'selected' : '' }}>
                            Tahun {{ $p->tahun }}
                        </option>
                    @endforeach
                </select>
            </form>
            <a href="/peta?wilayah={{ $wilayah->kode_wilayah }}&tahun={{ $periode?->tahun }}" class="btn btn-primary">
                <i data-lucide="map"></i>
                <span>Fokus di Peta</span>
            </a>
        </div>
    </div>

    @if ($neraca)
        @php $isDef = $neraca->rasio !== null && (float) $neraca->rasio < 1.0; @endphp
        <div class="kpi-strip" style="margin-bottom: 16px;">
            <div class="kpi-card">
                <div class="kpi-label">Produksi Beras Estimasi</div>
                <div class="kpi-value num">{{ number_format((float) $neraca->produksi_beras_ton, 2, ',', '.') }} <small>ton</small></div>
                <div class="kpi-meta">{{ number_format((float) $neraca->produksi_gkg_ton, 2, ',', '.') }} ton GKG</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Kebutuhan Beras Estimasi</div>
                <div class="kpi-value num">{{ number_format((float) $neraca->kebutuhan_ton, 2, ',', '.') }} <small>ton</small></div>
                <div class="kpi-meta">{{ number_format((int) $neraca->jumlah_penduduk, 0, ',', '.') }} jiwa &bull; {{ number_format((float) $neraca->konsumsi_kg, 2, ',', '.') }} kg/kap</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Neraca Estimasi</div>
                <div class="kpi-value num {{ (float) $neraca->neraca_ton >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ (float) $neraca->neraca_ton >= 0 ? '+' : '' }}{{ number_format((float) $neraca->neraca_ton, 2, ',', '.') }} <small>ton</small>
                </div>
                <div class="kpi-meta">{{ $neraca->status_neraca }}</div>
            </div>
            <div class="kpi-card">
                <div class="kpi-label">Rasio &amp; Kelas P5</div>
                <div class="kpi-value num">{{ $neraca->rasio !== null ? number_format((float) $neraca->rasio, 2, ',', '.') : '-' }}</div>
                <div class="kpi-meta">
                    <span class="badge {{ $isDef ? 'badge-defisit' : 'badge-surplus' }}">{{ $isDef ? 'Defisit' : 'Non-defisit' }}</span>
                    <span>Kelas P5: {{ $neraca->kelas_p5 ?? '-' }}</span>
                </div>
            </div>
        </div>
    @endif

    <div class="mvc-two-col" style="margin-bottom: 16px;">
        <div class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Skor Ketahanan Beras (P4) &amp; Produktivitas (P6)</h3>
                    <p class="muted-text">Indikator berbasis data acuan 2025</p>
                </div>
            </div>
            <div class="mvc-kv-list">
                <div class="mvc-kv-row">
                    <span>Skor Ketahanan P4</span>
                    <strong>
                        @if ($skorP4)
                            {{ number_format((float) $skorP4->nilai_skor, 4, ',', '.') }}
                            <span class="badge badge-resmi">{{ $skorP4->kelas }}</span>
                        @else
                            <span class="muted-text">Belum tersedia</span>
                        @endif
                    </strong>
                </div>
                <div class="mvc-kv-row">
                    <span>Luas Baku Sawah (April 2025)</span>
                    <strong class="num">{{ $sawah ? number_format((float) $sawah->luas_baku_ha, 0, ',', '.') . ' ha' : '-' }}</strong>
                </div>
                <div class="mvc-kv-row">
                    <span>Produktivitas Relatif 2025</span>
                    <strong class="num">{{ $prodRel2025 !== null ? number_format($prodRel2025, 2, ',', '.') . ' ton GKG/ha' : '-' }}</strong>
                </div>
            </div>
        </div>

        <div class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Aksesibilitas Fasilitas Distribusi</h3>
                    <p class="muted-text">Jarak jaringan jalan OSM + offset lurus</p>
                </div>
                <a href="/distribusi" class="btn btn-secondary btn-sm">Lihat Semua</a>
            </div>
            @if ($akses->isEmpty())
                <p class="muted-text">Belum ada data jarak aksesibilitas untuk wilayah ini.</p>
            @else
                <div class="mvc-kv-list">
                    @foreach ($akses as $a)
                        <div class="mvc-kv-row">
                            <div>
                                <strong>{{ $a->jenis_fasilitas }}</strong>
                                <div class="muted-text">{{ $a->fasilitas?->nama ?? '-' }}</div>
                            </div>
                            <strong class="num">{{ $a->jarak_km !== null ? number_format((float) $a->jarak_km, 2, ',', '.') . ' km' : '-' }}</strong>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-card-header">
            <div>
                <h3>Tren Neraca Beras {{ $wilayah->nama_wilayah }}</h3>
                <p class="muted-text">Perkembangan produksi beras vs kebutuhan antar-tahun</p>
            </div>
        </div>
        <div class="mvc-chart-box">
            <canvas id="region-trend-chart"></canvas>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('region-trend-chart');
    const trend = @json($trend);
    if (!el || !window.Chart || trend.length === 0) return;

    new Chart(el, {
        type: 'line',
        data: {
            labels: trend.map((t) => String(t.tahun)),
            datasets: [
                {
                    label: 'Produksi Beras Estimasi (ton)',
                    data: trend.map((t) => t.produksi_beras_ton),
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37, 99, 235, 0.12)',
                    tension: 0.25,
                    fill: true,
                },
                {
                    label: 'Kebutuhan Beras Estimasi (ton)',
                    data: trend.map((t) => t.kebutuhan_ton),
                    borderColor: '#EA580C',
                    backgroundColor: 'rgba(234, 88, 12, 0.08)',
                    tension: 0.25,
                    fill: false,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: (val) => Number(val).toLocaleString('id-ID') },
                },
            },
        },
    });
});
</script>
@endpush
