@php
    $currentPath = trim(request()->path(), '/');
    $isModule = fn (string $slug) => $currentPath === $slug || str_starts_with($currentPath, $slug . '/');
@endphp
<aside id="mvc-sidebar" class="main-sidebar" role="navigation" aria-label="Navigasi utama">
    <div class="sidebar-scroll">
        <div class="nav-group">
            <div class="nav-group-label">RINGKASAN &amp; PETA</div>
            <a href="/dashboard" class="nav-item {{ $isModule('dashboard') || $currentPath === '' ? 'active' : '' }}">
                <i data-lucide="layout-dashboard"></i>
                <span>Ringkasan (Dashboard)</span>
            </a>
            <a href="/peta" class="nav-item {{ $isModule('peta') ? 'active' : '' }}">
                <i data-lucide="map"></i>
                <span>Peta Interaktif</span>
            </a>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">ANALISIS DATA</div>
            <a href="/neraca" class="nav-item {{ $isModule('neraca') ? 'active' : '' }}">
                <i data-lucide="scale"></i>
                <span>Neraca Wilayah</span>
            </a>
            <a href="/distribusi" class="nav-item {{ $isModule('distribusi') ? 'active' : '' }}">
                <i data-lucide="warehouse"></i>
                <span>Distribusi &amp; Gudang</span>
            </a>
            <a href="/tren" class="nav-item {{ $isModule('tren') ? 'active' : '' }}">
                <i data-lucide="trending-up"></i>
                <span>Tren Antar-Tahun</span>
            </a>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">SUMBER &amp; KELOLA</div>
            <a href="/data" class="nav-item {{ $isModule('data') ? 'active' : '' }}">
                <i data-lucide="database"></i>
                <span>Sumber Data</span>
            </a>
            @auth
                @if (auth()->user()->canManageData())
                    <a href="/admin" class="nav-item {{ $isModule('admin') ? 'active' : '' }}">
                        <i data-lucide="settings-2"></i>
                        <span>Kelola Data Admin</span>
                    </a>
                @endif
            @endauth
        </div>
    </div>

    <div class="sidebar-footer">
        <div class="sidebar-study-note">
            <div class="note-title">Cakupan Wilayah</div>
            <div class="note-text">15 Kabupaten/Kota Lampung (kode 1801&ndash;1872). Baris agregat 1800 dikecualikan.</div>
        </div>
    </div>
</aside>
