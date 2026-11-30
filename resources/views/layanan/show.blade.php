@extends('layouts.app')

@section('title', $layanan->nama_layanan)

@section('content')
    <section class="section section--detail">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('layanan.index') }}">Layanan</a>
                <span aria-hidden="true">/</span>
                <span class="breadcrumb__current">{{ $layanan->nama_layanan }}</span>
            </nav>

            <div class="detail">
                <div class="detail__media">
                    @if ($layanan->image_url)
                        <img src="{{ $layanan->image_url }}"
                             alt="Gambar layanan {{ $layanan->nama_layanan }}"
                             class="detail__img">
                    @else
                        <div class="detail__img detail__img--placeholder" aria-hidden="true"></div>
                    @endif
                </div>

                <div class="detail__info">
                    <h1 class="detail__title">{{ $layanan->nama_layanan }}</h1>

                    <p class="detail__price {{ (float) $layanan->harga <= 0 ? 'is-muted' : '' }}">
                        {{ $layanan->harga_rupiah }}
                    </p>

                    <dl class="detail__meta">
                        <div class="detail__meta-row">
                            <dt>Estimasi Pengerjaan</dt>
                            <dd>{{ $layanan->estimasi_pengerjaan }}</dd>
                        </div>
                    </dl>

                    <div class="detail__desc">
                        <h2 class="detail__desc-title">Deskripsi</h2>
                        <p>{{ $layanan->deskripsi }}</p>
                    </div>

                    @php($bisaDipesan = (float) $layanan->harga > 0)

                    <div class="detail__actions">
                        @if (! $bisaDipesan)
                            <button type="button" class="btn btn--primary" aria-disabled="true" disabled>
                                Pesan Sekarang
                            </button>
                            <p class="detail__note">
                                Harga layanan ini belum ditentukan, sehingga belum dapat dipesan.
                            </p>
                        @elseif (auth()->check() && auth()->user()->isCustomer())
                            <a href="{{ route('customer.pesanan.create', ['layanan' => $layanan->id_layanan]) }}"
                               class="btn btn--primary"
                               aria-label="Pesan {{ $layanan->nama_layanan }} sekarang">
                                Pesan Sekarang
                            </a>
                        @elseif (auth()->check())
                            {{-- Admin/Owner tidak melakukan pemesanan. --}}
                        @else
                            <a href="{{ route('login') }}" class="btn btn--primary">Pesan Sekarang</a>
                        @endif

                        <a href="{{ route('layanan.index') }}" class="btn btn--ghost">
                            Kembali ke Layanan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
