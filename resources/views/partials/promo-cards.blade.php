@if ($vouchers->isNotEmpty())
    <section class="section" style="margin-top: 0;">
        <div class="container">
            <h2>Promo Aktif</h2>
            <div class="grid-layanan" style="margin-top: 16px;">
                @foreach ($vouchers as $voucher)
                    <article class="card-layanan card-voucher">
                        <div class="card-voucher__header">
                            <span class="badge badge--info">{{ $voucher->diskon_label }}</span>
                            <span class="card-voucher__code">{{ $voucher->kode_promo }}</span>
                        </div>
                        <div class="card-voucher__body">
                            <p class="card-voucher__desc">Minimal transaksi {{ $voucher->min_transaksi_rupiah }}</p>
                            <p class="card-voucher__period">Berlaku: {{ $voucher->periode_label }}</p>
                        </div>
                        <div class="card-voucher__footer">
                            <a href="{{ route('layanan.index') }}" class="btn btn--primary btn--sm">Pakai Sekarang</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif