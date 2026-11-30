<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Layanan') &middot; HRLShoesCare</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/hrls.css') }}">
</head>
<body
    @if (auth()->check() && auth()->user()->isCustomer())
        data-cart-index-url="{{ route('cart.index') }}"
        data-cart-store-url="{{ route('cart.store') }}"
        data-cart-update-url="{{ route('cart.update', ['idLayanan' => '__ID__']) }}"
        data-cart-destroy-url="{{ route('cart.destroy', ['idLayanan' => '__ID__']) }}"
        data-services-url="{{ route('layanan.index') }}"
        data-checkout-url="{{ route('customer.pesanan.create') }}"
    @endif
>
    <header class="site-header">
        <div class="container site-header__inner">
<a href="{{ url('/') }}" class="brand">
    <img src="{{ asset('image/layanan/hrllogo.jpg') }}" alt="HRLShoesCare" class="brand__logo">
    <span class="brand__name">HRLShoesCare</span>
</a>

            <nav class="site-nav" aria-label="Navigasi utama">
                <a href="{{ auth()->check() && auth()->user()->isCustomer() ? route('dashboard') : route('home') }}"
                   class="site-nav__link {{ request()->routeIs('home', 'dashboard') ? 'is-active' : '' }}">Dashboard</a>
                <a href="{{ route('layanan.index') }}"
                   class="site-nav__link {{ request()->routeIs('layanan.*') ? 'is-active' : '' }}">
                    Layanan
                </a>

                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}"
                           class="site-nav__link {{ request()->routeIs('admin.*') ? 'is-active' : '' }}">
                            Dasbor Admin
                        </a>
                    @else
                        <a href="{{ route('profile') }}"
                           class="site-nav__link {{ request()->routeIs('profile') ? 'is-active' : '' }}">
                            Profile
                        </a>
                    @endif

                    {{-- Cart icon for customers --}}
                    @if (auth()->user()->isCustomer())
                        <a href="#" class="site-nav__cart" id="cart-toggle" aria-label="Keranjang" aria-expanded="false">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                            <span class="cart-badge" id="cart-badge" aria-live="polite" style="display: none;">0</span>
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}" class="site-nav__form"
                          data-logout-form>
                        @csrf
                        <button type="submit" class="site-nav__button">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="site-nav__link">Masuk</a>
                    <a href="{{ route('register') }}" class="site-nav__link">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    {{-- Cart sidebar --}}
    @if (auth()->check() && auth()->user()->isCustomer())
        @include('customer.partials.cart-sidebar')
    @endif

    <main class="site-main">
        @if (session('status'))
            <div class="container">
                <div class="alert alert--success" style="margin-top: 16px;">{{ session('status') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="container">
                <div class="alert alert--danger" style="margin-top: 16px;">{{ session('error') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        @if (auth()->check() && auth()->user()->isCustomer() && request()->routeIs('dashboard'))
        <section class="site-footer__contact" aria-labelledby="footer-contact-title">
            <div class="container site-footer__contact-layout">
                <div class="site-footer__contact-details">
                    <h2 id="footer-contact-title" class="site-footer__contact-title">Hubungi Kami</h2>
                    <div class="site-footer__contact-item">
                        <span>Instagram</span>
                        <a href="https://www.instagram.com/HRLSHOESCARE/"
                           target="_blank" rel="noopener noreferrer">@HRLSHOESCARE</a>
                    </div>
                    <div class="site-footer__contact-item">
                        <span>WhatsApp</span>
                        <a href="https://wa.me/6285814166355"
                           target="_blank" rel="noopener noreferrer">0858-1416-6355</a>
                    </div>
                    <div class="site-footer__contact-item">
                        <span>Email</span>
                        <a href="mailto:aryadutasatriaa@gmail.com">aryadutasatriaa@gmail.com</a>
                    </div>
                    <div class="site-footer__contact-item">
                        <span>Alamat</span>
                        <address>
                            HRL Tomang, Jl. Mandala Utara VI No. 8 7, RT.7/RW.7, Tomang,
                            Jakarta Barat, DKI Jakarta 11440
                        </address>
                    </div>
                </div>

                <div class="site-footer__map">
                    <iframe
                        src="https://maps.google.com/maps?q=HRL%20Tomang%2C%20Jl.%20Mandala%20Utara%20VI%20No.%208%207%2C%20RT.7%2FRW.7%2C%20Tomang%2C%20Jakarta%20Barat%2C%20DKI%20Jakarta%2011440&output=embed"
                        title="Peta lokasi HRL Tomang"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen>
                    </iframe>
                    <a href="https://maps.app.goo.gl/S5RPK82eLPJdBM4J7"
                       target="_blank" rel="noopener noreferrer">Buka Google Maps</a>
                </div>
            </div>
        </section>
        @endif

        <div class="container site-footer__inner">
            <p class="site-footer__brand">HRL SHOES CARE</p>
            <p class="site-footer__copy">&copy; {{ date('Y') }} HRLSHOESCARE. SEMUA HAK DILINDUNGI.</p>
        </div>
    </footer>
    @include('layouts.partials.logout-confirmation')
    <script src="{{ asset('js/hrls.js') }}" defer></script>
</body>
</html>
