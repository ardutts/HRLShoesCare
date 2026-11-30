<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') &middot; HRLShoesCare</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/hrls.css') }}">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a href="{{ route('admin.dashboard') }}" class="brand">
<img src="{{ asset('image/layanan/hrllogo.jpg') }}"
     alt="HRLShoesCare"
     class="brand__logo">                
     <span class="brand__name">HRLShoesCare</span>
            </a>

            <nav class="admin-nav" aria-label="Navigasi admin">
                <a href="{{ route('admin.dashboard') }}"
                   class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">Dashboard</a>

                @if (Route::has('admin.layanan.index'))
                    <a href="{{ route('admin.layanan.index') }}"
                       class="{{ request()->routeIs('admin.layanan.*') ? 'is-active' : '' }}">Layanan</a>
                @else
                    <span class="is-disabled" title="Belum tersedia">Layanan</span>
                @endif

                @if (Route::has('admin.voucher.index'))
                    <a href="{{ route('admin.voucher.index') }}"
                       class="{{ request()->routeIs('admin.voucher.*') ? 'is-active' : '' }}">Voucher</a>
                @else
                    <span class="is-disabled" title="Belum tersedia">Voucher</span>
                @endif

                @if (Route::has('admin.pesanan.index'))
                    <a href="{{ route('admin.pesanan.index') }}"
                       class="{{ request()->routeIs('admin.pesanan.*') ? 'is-active' : '' }}">Pesanan</a>
                @else
                    <span class="is-disabled" title="Belum tersedia">Pesanan</span>
                @endif

                @if (Route::has('admin.pembayaran.index'))
                    <a href="{{ route('admin.pembayaran.index') }}"
                       class="{{ request()->routeIs('admin.pembayaran.*') ? 'is-active' : '' }}">Pembayaran</a>
                @else
                    <span class="is-disabled" title="Belum tersedia">Pembayaran</span>
                @endif

                @if (Route::has('admin.ulasan.index'))
                    <a href="{{ route('admin.ulasan.index') }}"
                       class="{{ request()->routeIs('admin.ulasan.*') ? 'is-active' : '' }}">Ulasan</a>
                @else
                    <span class="is-disabled" title="Belum tersedia">Ulasan</span>
                @endif

                @if (Route::has('admin.laporan.index'))
                    <a href="{{ route('admin.laporan.index') }}"
                       class="{{ request()->routeIs('admin.laporan.*') ? 'is-active' : '' }}">Laporan</a>
                @else
                    <span class="is-disabled" title="Belum tersedia">Laporan</span>
                @endif
            </nav>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <span class="admin-topbar__title">Panel Admin/Owner</span>
                <div class="admin-topbar__user">
                    <span>{{ auth()->user()->nama ?? '' }}</span>
                    <form method="POST" action="{{ route('logout') }}"
                          data-logout-form>
                        @csrf
                        <button type="submit" class="btn btn--ghost btn--sm">Logout</button>
                    </form>
                </div>
            </header>

            <main class="admin-content">
                @yield('content')
            </main>
        </div>
    </div>
    @include('layouts.partials.logout-confirmation')
    <script src="{{ asset('js/hrls.js') }}" defer></script>
</body>
</html>
