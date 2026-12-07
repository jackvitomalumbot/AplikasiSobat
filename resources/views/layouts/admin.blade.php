<!DOCTYPE html>
<html lang="id" class="public-view-75">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — SobatMedis Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=Manrope:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=78">
    @stack('styles')
</head>
<body class="has-sidebar">
    {{-- Sidebar --}}
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="{{ url('/admin/dashboard') }}" class="sidebar-brand">
                @include('components.logo', ['size' => 52])
                <span>Admin Panel</span>
            </a>
        </div>

        <nav class="sidebar-nav">
            <a href="{{ url('/admin/dashboard') }}" class="sidebar-link {{ request()->is('admin/dashboard') ? 'active' : '' }}">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>
            @php
                $isMahasiswaOpen = request()->is('admin/mahasiswa*');
                $isPengajarOpen = request()->is('admin/pengajar*');
            @endphp

            <div class="sidebar-group {{ $isMahasiswaOpen ? 'is-open' : '' }}">
                <button type="button" class="sidebar-link sidebar-group-trigger" aria-expanded="{{ $isMahasiswaOpen ? 'true' : 'false' }}" aria-controls="sidebar-submenu-mahasiswa">
                    <span class="sidebar-group-label">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
                        Mahasiswa
                    </span>
                    <svg class="sidebar-chevron" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div id="sidebar-submenu-mahasiswa" class="sidebar-submenu">
                    <div class="sidebar-submenu-inner">
                        <a href="{{ route('admin.mahasiswa') }}" class="sidebar-sublink {{ request()->is('admin/mahasiswa') ? 'active' : '' }}">
                            Data Mahasiswa
                        </a>
                        <a href="{{ route('admin.mahasiswa.riwayat-kelas') }}" class="sidebar-sublink {{ request()->is('admin/mahasiswa/riwayat-kelas*') ? 'active' : '' }}">
                            Riwayat Kelas
                        </a>
                        <a href="{{ route('admin.mahasiswa.pindah-kelas') }}" class="sidebar-sublink {{ request()->is('admin/mahasiswa/pindah-kelas*') ? 'active' : '' }}">
                            Pengajuan Pindah Kelas
                        </a>
                    </div>
                </div>
            </div>

            <div class="sidebar-group {{ $isPengajarOpen ? 'is-open' : '' }}">
                <button type="button" class="sidebar-link sidebar-group-trigger" aria-expanded="{{ $isPengajarOpen ? 'true' : 'false' }}" aria-controls="sidebar-submenu-pengajar">
                    <span class="sidebar-group-label">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        Pengajar
                    </span>
                    <svg class="sidebar-chevron" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div id="sidebar-submenu-pengajar" class="sidebar-submenu">
                    <div class="sidebar-submenu-inner">
                        <a href="{{ route('admin.pengajar') }}" class="sidebar-sublink {{ request()->is('admin/pengajar') ? 'active' : '' }}">
                            Data Pengajar
                        </a>
                        <a href="{{ route('admin.pengajar.kelas') }}" class="sidebar-sublink {{ request()->is('admin/pengajar/kelas*') ? 'active' : '' }}">
                            Kelas Pengajar
                        </a>
                    </div>
                </div>
            </div>
            <a href="{{ url('/admin/info-pengajar') }}" class="sidebar-link {{ request()->is('admin/info-pengajar') ? 'active' : '' }}">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                Info Pengajar
            </a>
            <a href="{{ url('/admin/prestasi') }}" class="sidebar-link {{ request()->is('admin/prestasi') ? 'active' : '' }}">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                Prestasi
            </a>
            <a href="{{ url('/admin/transaksi') }}" class="sidebar-link {{ request()->is('admin/transaksi') ? 'active' : '' }}">
                <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Riwayat Transaksi
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <img src="{{ auth()->user()->foto_profile ? asset(auth()->user()->foto_profile) : 'https://ui-avatars.com/api/?name=' . urlencode(auth()->user()->nama) . '&size=40&background=cce5ff&color=004b73' }}" alt="" class="avatar">
                <div class="sidebar-user-info">
                    <span class="sidebar-user-name">{{ auth()->user()->nama }}</span>
                    <span class="sidebar-user-role">Admin</span>
                </div>
            </div>
            <form method="POST" action="{{ url('/logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost btn-sm btn-block" style="justify-content: flex-start;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Logout
                </button>
            </form>
        </div>
    </aside>

    {{-- Main Content --}}
    <div class="main-content">
        <header class="mobile-header" id="mobile-header">
            <button class="sidebar-toggle" id="sidebar-toggle" aria-label="Toggle sidebar">
                <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <span class="sidebar-brand" style="font-size: 16px;">Admin Panel</span>
        </header>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-error">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </div>

    <script src="{{ asset('js/app.js') }}?v=78"></script>
    @stack('scripts')
</body>
</html>
