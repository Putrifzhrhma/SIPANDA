@extends('layouts.app')

@section('title', 'Pencarian — SIPANDA Lampung')
@section('page_title', 'Pencarian Wilayah & Fasilitas')

@section('content')
<div class="page-container">
    <div class="page-header-row">
        <div>
            <h2 class="page-title">Hasil Pencarian</h2>
            <p class="page-subtitle">
                @if ($query !== '')
                    Menampilkan hasil untuk kata kunci: <strong>"{{ $query }}"</strong>
                @else
                    Masukkan nama kabupaten/kota (mis. <em>Mesuji</em>, <em>1801</em>) atau nama fasilitas distribusi.
                @endif
            </p>
        </div>
        <div class="page-actions">
            <a href="/dashboard" class="btn btn-secondary">Kembali ke Dashboard</a>
        </div>
    </div>

    <div class="panel-card" style="margin-bottom: 16px;">
        <form action="{{ route('search') }}" method="GET" class="mvc-search-inline">
            <input
                type="search"
                name="q"
                value="{{ $query }}"
                class="form-input"
                placeholder="Cari kabupaten/kota, kode BPS, atau nama gudang/pelabuhan..."
                autofocus
            >
            <button type="submit" class="btn btn-primary">
                <i data-lucide="search"></i>
                <span>Cari</span>
            </button>
        </form>
    </div>

    @if ($query !== '')
        <div class="mvc-two-col">
            <div class="panel-card">
                <div class="panel-card-header">
                    <div>
                        <h3>Kabupaten / Kota ({{ $regions->count() }})</h3>
                        <p class="muted-text">Wilayah administratif Lampung (15 kab/kota)</p>
                    </div>
                </div>
                @if ($regions->isEmpty())
                    <p class="muted-text">Tidak ada wilayah yang cocok dengan "{{ $query }}".</p>
                @else
                    <div class="mvc-result-list">
                        @foreach ($regions as $region)
                            <div class="mvc-result-item">
                                <div>
                                    <strong>{{ $region->nama_wilayah }}</strong>
                                    <div class="muted-text mono">Kode: {{ $region->kode_wilayah }}</div>
                                </div>
                                <div class="mvc-result-actions">
                                    <a href="/neraca/wilayah/{{ $region->kode_wilayah }}{{ $latestPeriod ? '?tahun=' . $latestPeriod->tahun : '' }}" class="btn btn-secondary btn-sm">Neraca</a>
                                    <a href="/peta?wilayah={{ $region->kode_wilayah }}" class="btn btn-primary btn-sm">Lihat di Peta</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="panel-card">
                <div class="panel-card-header">
                    <div>
                        <h3>Fasilitas Distribusi ({{ $facilities->count() }})</h3>
                        <p class="muted-text">Gudang Bulog &amp; pelabuhan distribusi</p>
                    </div>
                </div>
                @if ($facilities->isEmpty())
                    <p class="muted-text">Tidak ada fasilitas yang cocok dengan "{{ $query }}".</p>
                @else
                    <div class="mvc-result-list">
                        @foreach ($facilities as $facility)
                            <div class="mvc-result-item">
                                <div>
                                    <strong>{{ $facility->nama }}</strong>
                                    <div class="muted-text">
                                        {{ $facility->jenis }} &bull; {{ $facility->wilayah?->nama_wilayah ?? 'Lampung' }}
                                    </div>
                                </div>
                                <div class="mvc-result-actions">
                                    <span class="badge {{ $facility->hasCoordinates() ? 'badge-resmi' : 'badge-asumsi' }}">
                                        {{ $facility->status_verifikasi }}
                                    </span>
                                    <a href="/distribusi" class="btn btn-secondary btn-sm">Detail Distribusi</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
