@extends('layouts.app')

@section('title', 'Detail Pesanan')

@section('content')
    <section class="section section--detail">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('customer.pesanan.index') }}">Pesanan Saya</a>
                <span aria-hidden="true">/</span>
                <span class="breadcrumb__current">#{{ $pesanan->id_pesanan }}</span>
            </nav>

            @if (session('status'))
                <div class="alert alert--success">{{ session('status') }}</div>
            @endif

            <div class="panel">
                <div class="toolbar">
                    <div>
                        <h2>ID Pesanan: #{{ $pesanan->id_pesanan }}</h2>
                        <p class="form-hint">
                            Tanggal: {{ $pesanan->tgl_pesanan?->format('d-m-Y H:i') }}
                        </p>
                    </div>
                    <div>
                        <p class="form-hint">Status Pesanan</p>
                        <span class="badge {{ $pesanan->status_badge }}">{{ $pesanan->status_label }}</span>
                    </div>
                </div>

                <dl class="detail__meta">
                    <div class="detail__meta-row">
                        <dt>Metode Pengantaran</dt>
                        <dd>{{ $pesanan->pengantaran_label }}</dd>
                    </div>
                    <div class="detail__meta-row">
                        <dt>Alamat</dt>
                        <dd>{{ $pesanan->alamat ?? 'Belum ditentukan' }}</dd>
                    </div>
                </dl>

                @if ($pembayaran = $pesanan->pembayaran->first())
                    <dl class="detail__meta" style="margin-top: 16px;">
                        <div class="detail__meta-row">
                            <dt>Metode Pembayaran</dt>
                            <dd>{{ $pembayaran->metode_pembayaran }}</dd>
                        </div>
                        <div class="detail__meta-row">
                            <dt>Status Pembayaran</dt>
                            <dd>{{ $pembayaran->status_label }}</dd>
                        </div>
                    </dl>
                @endif

                <div class="table-wrap" style="margin-top: 16px;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Layanan</th>
                                <th>Jumlah</th>
                                <th>Harga</th>
                                <th>Subtotal</th>
                                <th>Status Pengerjaan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pesanan->detailPesanan as $detail)
                                <tr>
                                    <td>{{ $detail->layanan->nama_layanan ?? 'Layanan tidak ditemukan' }}</td>
                                    <td>{{ $detail->jumlah }}</td>
                                    <td>{{ $detail->harga_rupiah }}</td>
                                    <td>{{ $detail->subtotal_rupiah }}</td>
                                    <td>
                                        <span class="badge {{ $detail->statusTerakhir->status_badge ?? '' }}">
                                            {{ $detail->statusTerakhir->status_label ?? 'Belum ada' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($pesanan->voucher)
                    <div class="detail__meta" style="margin-top: 16px;">
                        <div class="detail__meta-row">
                            <dt>Voucher Digunakan</dt>
                            <dd>{{ $pesanan->voucher->kode_promo }} ({{ $pesanan->voucher->diskon_label }})</dd>
                        </div>
                        <div class="detail__meta-row">
                            <dt>Potongan Voucher</dt>
                            <dd>- {{ $pesanan->diskon_rupiah }}</dd>
                        </div>
                    </div>
                @endif

                <div class="summary">
                    <span>Total</span>
                    <strong>{{ $pesanan->total_rupiah }}</strong>
                </div>

                <div class="tracking">
                    <h3 class="detail__desc-title">Riwayat Status Pengerjaan</h3>

                    @php($adaStatus = $pesanan->detailPesanan->contains(fn ($d) => $d->statusPesanan->isNotEmpty()))

                    @if (! $adaStatus)
                        <p class="form-hint">Belum ada pembaruan status pencucian dari Admin/Owner.</p>
                    @else
                        @foreach ($pesanan->detailPesanan as $detail)
                            @if ($detail->statusPesanan->isNotEmpty())
                                <div class="tracking__group">
                                    <p class="tracking__title">
                                        {{ $detail->layanan->nama_layanan ?? 'Layanan tidak ditemukan' }}
                                    </p>
                                    <ul class="timeline__list">
                                        @foreach ($detail->statusPesanan as $riwayat)
                                            <li class="timeline__item">
                                                <span class="badge {{ $riwayat->status_badge }}">{{ $riwayat->status_label }}</span>
                                                <span class="timeline__time">{{ $riwayat->created_at?->format('d-m-Y H:i') }}</span>
                                                @if ($riwayat->catatan_kondisi)
                                                    <span class="timeline__note">{{ $riwayat->catatan_kondisi }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        @endforeach
                    @endif
                </div>

                @php($ulasan = $pesanan->ulasan->first())

                <div class="form-actions">
                    @if (Route::has('customer.pembayaran.create') && ($pesanan->status_pesanan === 'menunggu_pembayaran' || $canRetryMidtrans || $canContinueMidtrans))
                        <a href="{{ route('customer.pembayaran.create', $pesanan->id_pesanan) }}"
                           class="btn btn--primary">
                            {{ $canContinueMidtrans ? 'Lanjutkan Pembayaran' : ($canRetryMidtrans ? 'Coba Bayar Lagi' : 'Bayar') }}
                        </a>
                    @endif

                    <a href="{{ route('customer.pesanan.nota', $pesanan->id_pesanan) }}" class="btn btn--ghost">
                        Unduh Nota
                    </a>

                    @if ($pesanan->status_pesanan === 'selesai' && ! $ulasan)
                        <a href="{{ route('customer.ulasan.create', $pesanan->id_pesanan) }}"
                           class="btn btn--primary">Beri Ulasan</a>
                    @endif

                    <a href="{{ route('customer.pesanan.index') }}" class="btn btn--ghost">
                        Kembali ke Pesanan Saya
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
