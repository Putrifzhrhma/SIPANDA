@extends('layouts.app')

@section('title', 'Sumber Data & Keterbatasan — SIPANDA')
@section('page_title', 'Sumber Data & Keterbatasan')

@section('content')
<div class="page-container">
    <div class="page-header-row">
        <div>
            <h2 class="page-title">Katalog Sumber Data &amp; Metodologi</h2>
            <p class="page-subtitle">
                Daftar sumber data resmi, parameter perhitungan aktif, serta catatan keterbatasan metodologi yang dipakai pada SIPANDA Lampung.
            </p>
        </div>
    </div>

    <div class="mvc-two-col" style="margin-bottom: 16px;">
        <div class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Parameter Perhitungan Aktif</h3>
                    <p class="muted-text">Konversi gabah &amp; parameter analisis</p>
                </div>
            </div>
            <div class="mvc-kv-list">
                @php
                    $paramLabels = [
                        'FAKTOR_KONVERSI_GKG_BERAS' => 'Faktor Konversi GKG ke Beras',
                    ];
                @endphp
                @foreach ($parameters as $param)
                    <div class="mvc-kv-row">
                        <div>
                            <strong>{{ $paramLabels[$param->kode_parameter] ?? ucwords(strtolower(str_replace('_', ' ', $param->kode_parameter))) }}</strong>
                            <div class="muted-text mono">{{ $param->kode_parameter }} ({{ $param->versi }})</div>
                        </div>
                        <strong class="num">{{ $param->nilai }}</strong>
                    </div>
                @endforeach
                @if ($activeP4)
                    <div class="mvc-kv-row">
                        <div>
                            <strong>{{ $activeP4->nama_model }}</strong>
                            <div class="muted-text">Versi {{ $activeP4->versi }} &bull; Acuan {{ $activeP4->periode_acuan }}</div>
                        </div>
                        <span class="badge badge-resmi">{{ $activeP4->status_persetujuan }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="panel-card">
            <div class="panel-card-header">
                <div>
                    <h3>Arti Status Epistemik Data</h3>
                    <p class="muted-text">Label transparansi asal &amp; sifat angka</p>
                </div>
            </div>
            <div class="mvc-kv-list">
                <div class="mvc-kv-row">
                    <span><span class="badge badge-resmi">RESMI</span></span>
                    <span class="muted-text">Data publikasi instansi (BPS, Kementan, Satu Data).</span>
                </div>
                <div class="mvc-kv-row">
                    <span><span class="badge badge-asumsi">ASUMSI</span></span>
                    <span class="muted-text">Ekstrapolasi eksplisit (mis. konsumsi 2025 = 2024).</span>
                </div>
                <div class="mvc-kv-row">
                    <span><span class="badge badge-estimasi">ESTIMASI</span></span>
                    <span class="muted-text">Hasil kalkulasi neraca, bukan stok fisik gudang.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="panel-card" style="margin-bottom: 16px;">
        <div class="panel-card-header">
            <div>
                <h3>Daftar Dataset Terdaftar ({{ $sources->count() }})</h3>
                <p class="muted-text">{{ $requiredOpenCount }} sumber data wajib terbuka &amp; terdokumentasi</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Dataset</th>
                        <th>Instansi</th>
                        <th>Periode</th>
                        <th>Satuan</th>
                        <th>Status</th>
                        <th>Tautan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sources as $s)
                        <tr>
                            <td class="mono">{{ $s->kode_sumber }}</td>
                            <td>
                                <strong>{{ $s->nama_dataset }}</strong>
                                @if ($s->lisensi_catatan)
                                    <div class="muted-text" style="font-size: 12px;">{{ $s->lisensi_catatan }}</div>
                                @endif
                            </td>
                            <td>{{ $s->instansi }}</td>
                            <td>{{ $s->periode_cakupan ?? '-' }}</td>
                            <td>{{ $s->satuan ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $s->status_data === 'RESMI' ? 'badge-resmi' : 'badge-asumsi' }}">
                                    {{ $s->status_data }}
                                </span>
                            </td>
                            <td>
                                @if ($s->url)
                                    <a href="{{ $s->url }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">Buka</a>
                                @else
                                    <span class="muted-text">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel-card">
        <div class="panel-card-header">
            <div>
                <h3>Catatan Keterbatasan Data &amp; Metodologi</h3>
                <p class="muted-text">Hal yang wajib diperhatikan saat membaca hasil analisis SIPANDA</p>
            </div>
        </div>
        <ul style="margin: 0; padding-left: 20px; display: flex; flex-direction: column; gap: 8px; color: var(--text-secondary);">
            @foreach ($caveats as $c)
                <li>{{ $c }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endsection
