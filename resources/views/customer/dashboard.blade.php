@extends('layouts.app')

@section('title', 'Dashboard Customer')

@section('content')
    <section class="hero hero--foto"
             style="--hero-foto: url('{{ asset('image/layanan/bghrl.jpg') }}');">
        <div class="container">
            <p class="hero__eyebrow">Katalog Layanan</p>
            <h1 class="hero__title">Layanan HRLShoesCare</h1>
            <p class="hero__subtitle">
                Pilih layanan perawatan sepatu dan tas yang sesuai kebutuhan kamu.
            </p>
        </div>
    </section>

    @include('partials.layanan-cards', ['layanans' => $layanans])

    @include('partials.promo-cards', ['vouchers' => $vouchers])

    <section class="section">
        <div class="container">
            <h2>Ulasan dan Rating</h2>

            @if ($ulasans->isEmpty())
                <div class="empty-state" style="margin-top: 16px;">
                    <p>Belum ada ulasan pelanggan.</p>
                </div>
            @else
                <div class="ulasan-list" style="margin-top: 16px;">
                    @foreach ($ulasans as $ulasan)
                        <article class="ulasan-card">
                            <div class="ulasan-card__header">
                                <div class="ulasan-card__layanan">
                                    <h3>{{ $ulasan->pesanan?->detailPesanan->first()?->layanan?->nama_layanan ?? 'Layanan' }}</h3>
                                    <p class="ulasan-card__date">
                                        {{ $ulasan->pelanggan?->nama ?? 'Pelanggan' }}
                                        &middot;
                                        {{ $ulasan->created_at?->format('d M Y') }}
                                    </p>
                                </div>
                                <div class="ulasan-card__rating" aria-label="Rating {{ $ulasan->rating }} dari 5">
                                    {{ $ulasan->rating_bintang }}
                                </div>
                            </div>
                            @if ($ulasan->komentar)
                                <p class="ulasan-card__komentar">{{ $ulasan->komentar }}</p>
                            @endif
                            @if ($ulasan->foto_url)
                                <div class="ulasan-card__foto">
                                    <img src="{{ $ulasan->foto_url }}" alt="Foto ulasan" loading="lazy">
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
