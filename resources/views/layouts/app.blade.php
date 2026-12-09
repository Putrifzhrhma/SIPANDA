<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIPANDA — Sistem Informasi Pangan dan Distribusi Beras Provinsi Lampung')</title>
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sipanda.css') }}?v={{ filemtime(public_path('css/sipanda.css')) }}">
    @stack('styles')
</head>
<body>
<div class="app-shell">
    @include('partials.header')

    <div class="app-body">
        @include('partials.sidebar')
        <div id="mvc-sidebar-backdrop" class="sidebar-backdrop hidden"></div>

        <main class="app-main" role="main">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>

<script src="{{ asset('vendor/lucide/lucide.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (window.lucide) window.lucide.createIcons();

    const sidebar = document.getElementById('mvc-sidebar');
    const backdrop = document.getElementById('mvc-sidebar-backdrop');
    const toggleBtn = document.getElementById('mvc-sidebar-toggle');
    if (toggleBtn && sidebar && backdrop) {
        const closeSidebar = () => {
            sidebar.classList.remove('open');
            backdrop.classList.add('hidden');
            toggleBtn.setAttribute('aria-expanded', 'false');
        };
        toggleBtn.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('open');
            backdrop.classList.toggle('hidden', !isOpen);
            toggleBtn.setAttribute('aria-expanded', String(isOpen));
        });
        backdrop.addEventListener('click', closeSidebar);
    }
});
</script>
@stack('scripts')
</body>
</html>
