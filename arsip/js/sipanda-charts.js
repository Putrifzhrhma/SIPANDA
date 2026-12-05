import { fmtNum } from './sipanda-utils.js';

const chartRegistry = new Map();

function destroyIfExists(canvasId) {
    if (chartRegistry.has(canvasId)) {
        chartRegistry.get(canvasId).destroy();
        chartRegistry.delete(canvasId);
    }
}

export function renderProvincialTrendChart(canvasId, trendData) {
    destroyIfExists(canvasId);
    const canvas = document.getElementById(canvasId);
    if (!canvas || !window.Chart) return;

    const labels = trendData.map((t) => t.is_simulasi ? `${t.tahun} (SIMULASI)` : (t.status_konsumsi === 'ASUMSI' ? `${t.tahun}*` : String(t.tahun)));
    const prodBeras = trendData.map((t) => t.produksi_beras_ton);
    const kebBeras = trendData.map((t) => t.kebutuhan_ton);
    const rasio = trendData.map((t) => t.rasio_provinsi);

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Produksi Beras Estimasi (ton)',
                    data: prodBeras,
                    backgroundColor: '#2563EB',
                    borderRadius: 4,
                    yAxisID: 'y',
                },
                {
                    label: 'Kebutuhan Beras Estimasi (ton)',
                    data: kebBeras,
                    backgroundColor: '#94A3B8',
                    borderRadius: 4,
                    yAxisID: 'y',
                },
                {
                    label: 'Rasio Ketersediaan',
                    data: rasio,
                    type: 'line',
                    borderColor: '#0F766E',
                    backgroundColor: '#0F766E',
                    borderWidth: 2.5,
                    tension: 0.2,
                    yAxisID: 'y1',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${fmtNum(ctx.parsed.y, 2)}`,
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: { display: true, text: 'Ton Beras', font: { size: 11 } },
                    ticks: { callback: (v) => (v / 1000).toLocaleString('id-ID') + ' rb' },
                },
                y1: {
                    position: 'right',
                    beginAtZero: true,
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: 'Rasio', font: { size: 11 } },
                },
            },
        },
    });
    chartRegistry.set(canvasId, chart);
}

export function renderBalanceBarChart(canvasId, regions) {
    destroyIfExists(canvasId);
    const canvas = document.getElementById(canvasId);
    if (!canvas || !window.Chart) return;

    const sorted = [...regions].sort((a, b) => (b.rasio ?? 0) - (a.rasio ?? 0));
    const labels = sorted.map((r) => r.nama_wilayah);
    const ratios = sorted.map((r) => r.rasio ?? 0);
    const colors = sorted.map((r) => {
        const val = r.rasio ?? 0;
        if (val < 1) return '#DC2626';
        if (val < 1.5) return '#BDD7E7';
        if (val < 3) return '#6BAED6';
        if (val < 6) return '#3182BD';
        return '#08519C';
    });

    const thresholdLinePlugin = {
        id: 'thresholdLineOne',
        afterDraw(chart) {
            const xScale = chart.scales.x;
            const yScale = chart.scales.y;
            if (!xScale || !yScale) return;
            const xPos = xScale.getPixelForValue(1);
            if (xPos >= xScale.left && xPos <= xScale.right) {
                const ctx = chart.ctx;
                ctx.save();
                ctx.beginPath();
                ctx.setLineDash([5, 4]);
                ctx.strokeStyle = '#B91C1C';
                ctx.lineWidth = 1.5;
                ctx.moveTo(xPos, yScale.top);
                ctx.lineTo(xPos, yScale.bottom);
                ctx.stroke();
                ctx.fillStyle = '#B91C1C';
                ctx.font = 'bold 11px sans-serif';
                ctx.fillText('Batas = 1', xPos + 4, yScale.top + 12);
                ctx.restore();
            }
        },
    };

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Rasio Ketersediaan Beras',
                data: ratios,
                backgroundColor: colors,
                borderRadius: 3,
            }],
        },
        plugins: [thresholdLinePlugin],
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `Rasio: ${fmtNum(ctx.parsed.x, 2)} (${ctx.parsed.x < 1 ? 'Defisit estimasi' : 'Non-defisit'})`,
                    },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    title: { display: true, text: 'Rasio Ketersediaan (Produksi Beras ÷ Kebutuhan)' },
                },
            },
        },
    });
    chartRegistry.set(canvasId, chart);
}

export function renderMultiRegionTrendChart(canvasId, years, regionSeries, metricKey) {
    destroyIfExists(canvasId);
    const canvas = document.getElementById(canvasId);
    if (!canvas || !window.Chart) return;

    const linePalette = ['#1E3A8A', '#2563EB', '#0F766E', '#EA580C', '#DC2626', '#7C3AED', '#0891B2', '#16A34A', '#B45309', '#475569'];
    const datasets = regionSeries.map((reg, idx) => ({
        label: reg.nama_wilayah,
        data: reg.points.map((p) => p[metricKey]),
        borderColor: linePalette[idx % linePalette.length],
        backgroundColor: linePalette[idx % linePalette.length],
        borderWidth: 2.2,
        tension: 0.18,
        pointRadius: 4,
    }));

    const chart = new Chart(canvas, {
        type: 'line',
        data: {
            labels: years.map(String),
            datasets,
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                tooltip: {
                    callbacks: {
                        label: (ctx) => `${ctx.dataset.label}: ${fmtNum(ctx.parsed.y, 2)}`,
                    },
                },
            },
            scales: {
                y: {
                    beginAtZero: metricKey !== 'neraca_ton',
                },
            },
        },
    });
    chartRegistry.set(canvasId, chart);
}

export function renderDetailMiniChart(canvasId, trendRows) {
    destroyIfExists(canvasId);
    const canvas = document.getElementById(canvasId);
    if (!canvas || !window.Chart) return;

    const chart = new Chart(canvas, {
        type: 'line',
        data: {
            labels: trendRows.map((t) => String(t.tahun)),
            datasets: [{
                label: 'Rasio Ketersediaan',
                data: trendRows.map((t) => t.rasio),
                borderColor: '#2563EB',
                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                fill: true,
                tension: 0.2,
                pointRadius: 3.5,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { font: { size: 10 } },
                },
                x: {
                    ticks: { font: { size: 10 } },
                },
            },
        },
    });
    chartRegistry.set(canvasId, chart);
}
