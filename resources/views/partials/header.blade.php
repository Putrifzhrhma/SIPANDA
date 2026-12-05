<header class="app-header" role="banner">
    <div class="header-left">
        <button id="mvc-sidebar-toggle" class="icon-btn mobile-only" type="button" aria-label="Buka menu navigasi" aria-expanded="false">
            <i data-lucide="menu"></i>
        </button>
        <a href="/dashboard" class="brand-mark">
            <span class="brand-emblem" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                    <rect x="2" y="2" width="20" height="20" rx="5" fill="#172554"/>
                    <path d="M7 15.5L10.5 9L14 13L17 8.5" stroke="#60A5FA" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="17" cy="8.5" r="2" fill="#0F766E" stroke="#FFFFFF" stroke-width="1"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>SIPANDA</strong>
                <small>Provinsi Lampung &bull; Neraca &amp; Peta Beras</small>
            </span>
        </a>
        <span class="header-divider" aria-hidden="true"></span>
        <h1 class="header-module-title">@yield('page_title', 'SIPANDA WebGIS')</h1>
    </div>

    <div class="header-center">
        <form action="{{ route('search') }}" method="GET" class="global-search" role="search">
            <i data-lucide="search" class="search-icon"></i>
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari kabupaten/kota (mis. Mesuji) atau gudang Bulog..."
                autocomplete="off"
                aria-label="Pencarian wilayah dan fasilitas"
            >
        </form>
    </div>

    <div class="header-right">
        @hasSection('period_badge')
            @yield('period_badge')
        @else
            <div class="header-period-pill">
                <span class="pill-year">Cakupan: <strong>15 Kab/Kota</strong></span>
                <span class="badge badge-estimasi">ESTIMASI</span>
            </div>
        @endif

        @auth
            <div class="mvc-auth-pill">
                <a href="/admin" class="btn btn-secondary btn-sm" title="Buka Panel Admin">
                    <i data-lucide="shield-check"></i>
                    <span>{{ auth()->user()->nama_tampilan }}</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm" title="Keluar dari Admin">
                        <i data-lucide="log-out"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm">
                <i data-lucide="shield"></i>
                <span>Portal Admin</span>
            </a>
        @endauth
    </div>
</header>
