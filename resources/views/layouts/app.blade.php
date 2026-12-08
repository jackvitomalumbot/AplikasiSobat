<!DOCTYPE html>
<html lang="id" class="public-view-75">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'SobatMedis — Platform Pembelajaran Medis Online')">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') — SobatMedis</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=Manrope:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=78">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/js/app.js'])
    @endif
</head>
<body>
    {{-- Top Navigation --}}
    <header class="topnav" id="topnav">
        <div class="container d-flex justify-between align-center">
            <a href="{{ url('/') }}" class="topnav-brand">
                @include('components.logo', ['size' => 56])
                <span>SobatMedis</span>
            </a>

            {{-- Desktop nav links --}}
            <nav class="topnav-links" id="topnav-links">
                <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'active' : '' }}">Beranda</a>
                <a href="{{ url('/info') }}" class="{{ request()->is('info') ? 'active' : '' }}">Info</a>
                <a href="{{ url('/bantuan') }}" class="{{ request()->is('bantuan') ? 'active' : '' }}">Pusat Bantuan</a>
            </nav>

            <div class="topnav-actions">
                @auth
                    @php $role = auth()->user()->role; @endphp
                    <a href="{{ url("/{$role}/dashboard") }}" class="btn btn-ghost btn-sm">{{ auth()->user()->nama }}</a>
                    <form method="POST" action="{{ url('/logout') }}" style="display:inline;">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">Logout</button>
                    </form>
                @else
                    <a href="{{ url('/login') }}" class="btn btn-primary btn-sm" id="btn-login">Login</a>
                @endauth

                {{-- Hamburger button (mobile only) --}}
                <button class="topnav-hamburger" id="topnav-hamburger" aria-label="Buka menu" aria-expanded="false">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    {{-- Mobile Menu --}}
    <div class="topnav-mobile-menu" id="topnav-mobile-menu">
        <nav class="topnav-mobile-links">
            <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'active' : '' }}">Beranda</a>
            <a href="{{ url('/info') }}" class="{{ request()->is('info') ? 'active' : '' }}">Info</a>
            <a href="{{ url('/bantuan') }}" class="{{ request()->is('bantuan') ? 'active' : '' }}">Pusat Bantuan</a>
        </nav>
    </div>

    {{-- Flash Messages --}}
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

    {{-- Page Content --}}
    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="footer">
        <div class="container text-center">
            <p>© {{ date('Y') }} SobatMedis. All rights reserved.</p>
        </div>
    </footer>

    <script src="{{ asset('js/app.js') }}?v=78"></script>
    @stack('scripts')

    <script>
        // Hamburger toggle
        (function() {
            var hamburger = document.getElementById('topnav-hamburger');
            var mobileMenu = document.getElementById('topnav-mobile-menu');
            if (!hamburger || !mobileMenu) return;

            hamburger.addEventListener('click', function () {
                var isOpen = mobileMenu.classList.toggle('open');
                hamburger.classList.toggle('open', isOpen);
                hamburger.setAttribute('aria-expanded', String(isOpen));
            });

            // Tutup saat klik link
            mobileMenu.querySelectorAll('a').forEach(function(link) {
                link.addEventListener('click', function() {
                    mobileMenu.classList.remove('open');
                    hamburger.classList.remove('open');
                    hamburger.setAttribute('aria-expanded', 'false');
                });
            });
        })();
    </script>
</body>
</html>
