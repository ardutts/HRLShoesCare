{{-- Cart Sidebar --}}
<aside class="cart-sidebar" id="cart-sidebar" aria-label="Keranjang Belanja" role="dialog" aria-modal="true">
    <div class="cart-sidebar__overlay" id="cart-overlay" aria-hidden="true"></div>
    <div class="cart-sidebar__panel">
        <header class="cart-sidebar__header">
            <h2>Keranjang Belanja</h2>
            <button type="button" class="cart-sidebar__close" id="cart-close" aria-label="Tutup keranjang">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </header>

        <div class="cart-sidebar__body">
            <ul class="cart-list" id="cart-list">
                    @php
                        $cart = session('cart', []);
                        $layananIds = array_keys($cart);
                        $layanans = \App\Models\Layanan::whereIn('id_layanan', $layananIds)->get()->keyBy('id_layanan');
                    @endphp
                    @foreach ($cart as $key => $item)
                        @php
                            $layanan = $layanans->get($key);
                            $bisaDipesan = $layanan && (float) $layanan->harga > 0;
                            $harga = $bisaDipesan ? (float) $layanan->harga : 0;
                            $subtotal = $bisaDipesan ? $harga * $item['jumlah'] : 0;
                        @endphp
                        @if ($bisaDipesan)
                            <li class="cart-item" data-id="{{ $key }}">
                                <div class="cart-item__info">
                                    <h4 class="cart-item__name">{{ $layanan->nama_layanan }}</h4>
                                    <p class="cart-item__price">{{ 'Rp ' . number_format($harga, 0, ',', '.') }}</p>
                                </div>
                                <div class="cart-item__actions">
                                    <div class="cart-qty">
                                        <button type="button" class="cart-qty__btn" data-action="decrease" aria-label="Kurangi">−</button>
                                        <input type="number" class="cart-qty__input" value="{{ $item['jumlah'] }}" min="1" max="99" readonly>
                                        <button type="button" class="cart-qty__btn" data-action="increase" aria-label="Tambah">+</button>
                                    </div>
                                    <p class="cart-item__subtotal">{{ 'Rp ' . number_format($subtotal, 0, ',', '.') }}</p>
                                    <button type="button" class="cart-item__remove" aria-label="Hapus">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        </svg>
                                    </button>
                                </div>
                            </li>
                        @endif
                    @endforeach
            </ul>
            <p class="cart-empty" id="cart-empty" @if (session('cart') && count(session('cart')) > 0) hidden @endif>
                Keranjang kosong. Silakan tambahkan
                <a href="{{ route('layanan.index') }}">Layanan</a>.
            </p>
        </div>

        @php
            $total = 0;
            foreach ($cart as $key => $item) {
                $layanan = $layanans->get($key);
                if ($layanan && (float) $layanan->harga > 0) {
                    $total += (float) $layanan->harga * $item['jumlah'];
                }
            }
        @endphp
        <div class="cart-sidebar__footer">
                <div class="cart-summary">
                    <span>Total</span>
                    <strong>Rp <span id="cart-total">{{ number_format($total, 0, ',', '.') }}</span></strong>
                </div>
                <a href="{{ route('customer.pesanan.create') }}"
                   class="btn btn--primary btn--block" id="cart-checkout"
                   @if ($total <= 0) hidden @endif>
                    Lanjut ke Pemesanan
                </a>
        </div>
    </div>
</aside>