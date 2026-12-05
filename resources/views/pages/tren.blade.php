@extends('layouts.app')

@section('title', 'Tren Antar-Tahun — SIPANDA Lampung')
@section('page_title', 'Tren Antar-Tahun')

@section('content')
<div class="page-container">
    <div class="page-header-row">
        <div>
            <h2 class="page-title">Perbandingan Tren Antar-Tahun</h2>
            <p class="page-subtitle">
                Bandingkan perkembangan produksi GKG, neraca beras estimasi, rasio, atau indeks pertumbuhan (2021 = 100) antar-kabupaten/kota.
            </p>
        </div>
    </div>

    <div class="panel-card" style="margin-bottom: 16px;">
        <form action="/tren" method="GET">
            <div class="mvc-filter-bar" style="margin-bottom: 12px;">
                <div class="mvc-filter-item">
                    <label for="tren-metric">Metrik Grafik</label>
                    <select id="tren-metric" name="metric" class="form-select">
                        <option value="produksi_gkg_ton" {{ $metric === 'produksi_gkg_ton' ? 'selected' : '' }}>Produksi Padi GKG (ton)</option>
                        <option value="neraca_ton" {{ $metric === 'neraca_ton' ? 'selected' : '' }}>Neraca Beras Estimasi (ton)</option>
                        <option value="rasio" {{ $metric === 'rasio' ? 'selected' : '' }}>Rasio Ketersediaan / Kebutuhan</option>
                        <option value="indeks_2021" {{ $metric === 'indeks_2021' ? 'selected' : '' }}>Indeks Produksi (2021 = 100)</option>
                    </select>
                </div>
                <div class="mvc-filter-item">
                    <button type="submit" class="btn btn-primary">Terapkan Perbandingan</button>
                </div>
            </div>

            <div class="mvc-region-checks">
                @foreach ($allRegions as $w)
                    <label class="mvc-check-chip">
                        <input type="checkbox" name="codes[]" value="{{ $w->kode_wilayah }}" {{ in_array($w->kode_wilayah, $selectedCodes, true) ? 'checked' : '' }}>
                        <span>{{ $w->nama_wilayah }}</span>
                    </label>
                @endforeach
            </div>
        </form>
    </div>

    <div class="panel-card" style="margin-bottom: 16px;">
        <div class="panel-card-header">
            <div>
                <h3>Grafik Perbandingan Antar-Wilayah</h3>
                <p class="muted-text">Menampilkan {{ count($series) }} kabupaten/kota terpilih untuk periode {{ $years->first() }}&ndash;{{ $years->last() }}</p>
            </div>
        </div>
        <div class="mvc-chart-box" style="height: 360px;">
            <canvas id="tren-compare-chart"></canvas>
        </div>
    </div>

    <div class="panel-card" style="margin-bottom: 16px;">
        <div class="panel-card-header">
            <div>
                <h3>Ringkasan Agregat Provinsi Lampung</h3>
                <p class="muted-text">Total produksi, kebutuhan, dan neraca estimasi 15 kabupaten/kota per tahun</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Tahun</th>
                        <th>Status Periode</th>
                        <th class="text-right">Produksi GKG (ton)</th>
                        <th class="text-right">Produksi Beras (ton)</th>
                        <th class="text-right">Kebutuhan (ton)</th>
                        <th class="text-right">Neraca Provinsi (ton)</th>
                        <th class="text-right">Rasio</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($provincialTrend as $pt)
                        <tr>
                            <td><strong>{{ $pt['tahun'] }}</strong></td>
                            <td>
                                <span class="badge {{ $pt['status_periode'] === 'SIMULASI' ? 'badge-asumsi' : 'badge-resmi' }}">
                                    {{ $pt['status_periode'] }}
                                </span>
                            </td>
                            <td class="text-right num">{{ number_format($pt['total_produksi_gkg_ton'], 0, ',', '.') }}</td>
                            <td class="text-right num">{{ number_format($pt['total_produksi_beras_ton'], 0, ',', '.') }}</td>
                            <td class="text-right num">{{ number_format($pt['total_kebutuhan_ton'], 0, ',', '.') }}</td>
                            <td class="text-right num {{ $pt['neraca_provinsi_ton'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $pt['neraca_provinsi_ton'] >= 0 ? '+' : '' }}{{ number_format($pt['neraca_provinsi_ton'], 0, ',', '.') }}
                            </td>
                            <td class="text-right num"><strong>{{ $pt['rasio_provinsi'] !== null ? number_format($pt['rasio_provinsi'], 2, ',', '.') : '-' }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('tren-compare-chart');
    const years = @json($years);
    const series = @json($series);
    const metric = @json($metric);

    if (!el || !window.Chart || !series.length) return;

    const palette = ['#2563EB', '#EA580C', '#0F766E', '#7C3AED', '#DC2626', '#0891B2', '#16A34A', '#D97706'];

    new Chart(el, {
        type: 'line',
        data: {
            labels: years.map(String),
            datasets: series.map((s, idx) => ({
                label: s.nama_wilayah,
                data: s.points.map((pt) => pt[metric]),
                borderColor: palette[idx % palette.length],
                backgroundColor: palette[idx % palette.length],
                tension: 0.22,
                pointRadius: 4,
                fill: false,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y: {
                    ticks: {
                        callback: (val) => Number(val).toLocaleString('id-ID'),
                    },
                },
            },
        },
    });
});
</script>
@endpush
