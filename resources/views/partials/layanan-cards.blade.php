<section class="section">
    <div class="container">
        <h1 class="judul-layanan">LAYANAN</h1>

        @if ($layanans->isEmpty())
            <div class="empty-state">
                <p>Belum ada layanan yang tersedia saat ini.</p>
            </div>
        @else
            <div class="grid-layanan">
                @foreach ($layanans as $layanan)
                    <article class="card-layanan">
                        <div class="card-layanan__media">
                            @if ($layanan->image_url)
                                <img src="{{ $layanan->image_url }}"
                                     alt="Gambar layanan {{ $layanan->nama_layanan }}"
                                     class="card-layanan__img"
                                     loading="lazy">
                            @else
                                <div class="card-layanan__img card-layanan__img--placeholder" aria-hidden="true">
                                    <span>{{ $layanan->nama_layanan }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="card-layanan__body">
                            <h2 class="card-layanan__title">{{ $layanan->nama_layanan }}</h2>
                            <p class="card-layanan__desc">{{ $layanan->deskripsi }}</p>

                            <div class="card-layanan__footer">
                                <span class="card-layanan__price {{ (float) $layanan->harga <= 0 ? 'is-muted' : '' }}">
                                    {{ $layanan->harga_rupiah }}
                                </span>
                                @if ((float) $layanan->harga <= 0)
                                    <button type="button" class="btn btn--primary btn--sm" disabled aria-disabled="true">
                                        Belum tersedia
                                    </button>
                                @elseif (auth()->check() && auth()->user()->isCustomer())
                                    <div class="card-layanan__actions">
                                        <button type="button"
                                                class="btn btn--primary btn--sm"
                                                data-add-to-cart
                                                data-id-layanan="{{ $layanan->id_layanan }}"
                                                data-jumlah="1"
                                                aria-label="Tambah {{ $layanan->nama_layanan }} ke keranjang">
                                            + Keranjang
                                        </button>
                                        <a href="{{ route('customer.pesanan.create', ['layanan' => $layanan->id_layanan]) }}"
                                           class="btn btn--dark btn--sm">
                                            Pesan Sekarang
                                        </a>
                                    </div>
                                @elseif (auth()->guest())
                                    <a href="{{ route('login') }}" class="btn btn--primary btn--sm">Pesan Sekarang</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
