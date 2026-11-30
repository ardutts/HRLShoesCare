@extends('layouts.app')

@section('title', $pesanSekarang ? 'Pesan Sekarang' : 'Formulir Pemesanan')

@section('content')
    <section class="section">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('layanan.index') }}">Layanan</a>
                <span aria-hidden="true">/</span>
                <span class="breadcrumb__current">{{ $pesanSekarang ? 'Pesan Sekarang' : 'Keranjang' }}</span>
            </nav>

            @if ($pesanSekarang)
                <div class="pesanan-langsung__heading">
                    <h1>PESANAN</h1>
                    <p>Detail pesanan Anda</p>
                </div>
            @else
                <div class="page-head">
                    <h1>Formulir Pemesanan</h1>
                    <p>Periksa layanan di keranjang, lengkapi data pemesanan, lalu konfirmasi.</p>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert--danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($pesanSekarang)
                <form method="POST" action="{{ route('customer.pesanan.store') }}" class="pesanan-form pesanan-langsung">
                    @csrf
                    <input type="hidden" name="pesan_sekarang" value="1">
                    <input type="hidden" name="id_layanan" value="{{ $layananLangsung->id_layanan }}">

                    <div class="pesanan-langsung__layout">
                        <section class="panel pesanan-langsung__info">
                            <h2>Informasi Pesanan</h2>
                            <div class="form-field">
                                <label for="id_pelanggan">ID Pelanggan</label>
                                <input id="id_pelanggan" type="text" value="PLG-{{ str_pad(auth()->user()->id_users, 3, '0', STR_PAD_LEFT) }}" readonly>
                            </div>
                            <div class="form-field">
                                <label for="nama">Nama Pelanggan</label>
                                <input id="nama" type="text" name="nama" maxlength="100"
                                       value="{{ old('nama', auth()->user()->nama) }}" required>
                            </div>
                            <div class="form-field">
                                <label for="no_hp">Nomor Telepon / WhatsApp</label>
                                <input id="no_hp" type="text" name="no_hp" maxlength="100"
                                       value="{{ old('no_hp', auth()->user()->no_hp) }}" required>
                            </div>
                            <div class="form-field">
                                <label for="tanggal_pesanan">Tanggal Pemesanan</label>
                                <input id="tanggal_pesanan" type="text" value="{{ now()->format('Y-m-d') }}" readonly>
                            </div>
                            <div class="form-field">
                                <label>Status Pesanan</label>
                                <span class="pesanan-langsung__status">Belum dikonfirmasi</span>
                            </div>
                            <div class="form-field">
                                <label for="alamat">Alamat</label>
                                <input id="alamat" type="text" name="alamat" maxlength="255"
                                       value="{{ old('alamat') }}" required>
                                <span class="form-hint">Wajib diisi, terutama bila memilih metode pengantaran "Dijemput".</span>
                            </div>
                            <div class="form-field">
                                <label for="metode_pengantaran">Metode Pengantaran</label>
                                <select id="metode_pengantaran" name="metode_pengantaran" required>
                                    <option value="">-- Pilih metode pengantaran --</option>
                                    <option value="dijemput" @selected(old('metode_pengantaran') === 'dijemput')>Dijemput</option>
                                    <option value="antar_sendiri" @selected(old('metode_pengantaran') === 'antar_sendiri')>Antar Sendiri</option>
                                </select>
                            </div>
                        </section>

                        <section class="pesanan-langsung__detail">
                            <h2>Detail Pesanan</h2>
                            <div class="pesanan-langsung__layanan">
                                <h3>{{ $layananLangsung->nama_layanan }}</h3>
                                <dl>
                                    <div>
                                        <dt>ID Layanan</dt>
                                        <dd>LYN-{{ str_pad($layananLangsung->id_layanan, 3, '0', STR_PAD_LEFT) }}</dd>
                                    </div>
                                    <div>
                                        <dt>Nama Layanan</dt>
                                        <dd>{{ $layananLangsung->nama_layanan }}</dd>
                                    </div>
                                    <div>
                                        <dt>Harga</dt>
                                        <dd>{{ $layananLangsung->harga_rupiah }}</dd>
                                    </div>
                                    <div>
                                        <dt>Jumlah</dt>
                                        <dd>1</dd>
                                    </div>
                                    <div class="pesanan-langsung__subtotal">
                                        <dt>Subtotal</dt>
                                        <dd>{{ $layananLangsung->harga_rupiah }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="pesanan-langsung__total">
                                <span>Total Pembayaran</span>
                                <strong>Rp {{ number_format($total, 0, ',', '.') }}</strong>
                            </div>

                            <section class="panel pesanan-langsung__voucher">
                                <h3>Voucher Promo (opsional)</h3>
                                @if ($vouchers->isNotEmpty())
                                    <ul class="voucher-list">
                                        @foreach ($vouchers as $voucher)
                                            <li class="voucher-list__item">
                                                <span class="voucher-list__kode">{{ $voucher->kode_promo }}</span>
                                                <span class="badge badge--info">{{ $voucher->diskon_label }}</span>
                                                <span class="form-hint">
                                                    min. {{ $voucher->min_transaksi_rupiah }} &middot; {{ $voucher->periode_label }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="form-hint">Tidak ada voucher yang sedang berlaku saat ini.</p>
                                @endif
                                <div class="form-field" style="margin-top: 12px;">
                                    <label for="kode_promo">Kode Promo</label>
                                    <input id="kode_promo" type="text" name="kode_promo" maxlength="50"
                                           value="{{ old('kode_promo') }}" placeholder="Masukkan kode voucher bila ada">
                                </div>
                            </section>

                            <div class="pesanan-langsung__actions">
                                <button type="submit" class="btn btn--primary">Konfirmasi Pesanan</button>
                                <a href="{{ route('layanan.show', $layananLangsung->id_layanan) }}" class="btn btn--ghost">
                                    Batal
                                </a>
                            </div>
                        </section>
                    </div>
                </form>
            @else
                <form method="POST" action="{{ route('customer.pesanan.store') }}" class="pesanan-form">
                    @csrf

                    <div class="panel">
                        <h2>Ringkasan Keranjang</h2>
                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Layanan</th>
                                        <th>Harga</th>
                                        <th>Jumlah</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cartItems as $item)
                                        <tr>
                                            <td>{{ $item['nama_layanan'] }}</td>
                                            <td>{{ $item['harga_rupiah'] }}</td>
                                            <td>{{ $item['jumlah'] }}</td>
                                            <td>Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="summary">
                            <span>Total</span>
                            <strong>Rp <span id="total">{{ number_format($total, 0, ',', '.') }}</span></strong>
                        </div>
                    </div>

                    <div class="panel">
                        <h2>Data Pelanggan</h2>
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="nama">Nama</label>
                                <input id="nama" type="text" name="nama" maxlength="100"
                                       value="{{ old('nama', auth()->user()->nama) }}" required>
                            </div>

                            <div class="form-field">
                                <label for="no_hp">Nomor Telepon / WhatsApp</label>
                                <input id="no_hp" type="text" name="no_hp" maxlength="100"
                                       value="{{ old('no_hp', auth()->user()->no_hp) }}" required>
                            </div>

                            <div class="form-field form-field--full">
                                <label for="alamat">Alamat</label>
                                <input id="alamat" type="text" name="alamat" maxlength="255"
                                       value="{{ old('alamat') }}" required>
                                <span class="form-hint">Wajib diisi, terutama bila memilih metode pengantaran "Dijemput".</span>
                            </div>

                            <div class="form-field form-field--full">
                                <label for="metode_pengantaran">Metode Pengantaran</label>
                                <select id="metode_pengantaran" name="metode_pengantaran" required>
                                    <option value="">-- Pilih metode pengantaran --</option>
                                    <option value="dijemput" @selected(old('metode_pengantaran') === 'dijemput')>Dijemput</option>
                                    <option value="antar_sendiri" @selected(old('metode_pengantaran') === 'antar_sendiri')>Antar Sendiri</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="panel">
                        <h2>Voucher Promo (opsional)</h2>

                        @if ($vouchers->isEmpty())
                            <p class="form-hint">Tidak ada voucher yang sedang berlaku saat ini.</p>
                        @else
                            <ul class="voucher-list">
                                @foreach ($vouchers as $voucher)
                                    <li class="voucher-list__item">
                                        <span class="voucher-list__kode">{{ $voucher->kode_promo }}</span>
                                        <span class="badge badge--info">{{ $voucher->diskon_label }}</span>
                                        <span class="form-hint">
                                            min. {{ $voucher->min_transaksi_rupiah }} &middot; {{ $voucher->periode_label }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="form-field" style="margin-top: 12px;">
                            <label for="kode_promo">Kode Promo</label>
                            <input id="kode_promo" type="text" name="kode_promo" maxlength="50"
                                   value="{{ old('kode_promo') }}" placeholder="Masukkan kode voucher bila ada">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary">Konfirmasi Pesanan</button>
                        <a href="{{ route('layanan.index') }}" class="btn btn--ghost">Kembali ke Layanan</a>
                    </div>
                </form>
            @endif
        </div>
    </section>
@endsection