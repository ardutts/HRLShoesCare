@extends('layouts.app')

@section('title', 'Profile')

@section('content')
    <section class="section">
        <div class="container">
            <div class="profile-page-head">
                <div>
                    <h1>Halo, {{ $user->nama }}</h1>
                    <p>Kelola akun dan pantau aktivitas Anda di HRLShoesCare.</p>
                </div>
            
            </div>

            <div class="stat-grid profile-stat-grid">
                <div class="stat-card">
                    <p class="stat-card__label">Pesanan Aktif</p>
                    <p class="stat-card__value">{{ $pesananAktif }}<span>sedang diproses</span></p>
                </div>
                <div class="stat-card">
                    <p class="stat-card__label">Total Pesanan</p>
                    <p class="stat-card__value">{{ $totalPesanan }}<span>pesanan Anda</span></p>
                </div>
                <div class="stat-card">
                    <p class="stat-card__label">Layanan Tersedia</p>
                    <p class="stat-card__value">{{ $totalLayanan }}<span>siap dipilih</span></p>
                </div>
            </div>

            <div class="profile-layout">
                <section class="panel profile-card">
                    <div class="profile-card__identity">
                        <div>
                            <p class="profile-card__eyebrow">Informasi akun</p>
                            <h2 class="profile-card__name">{{ $user->nama }}</h2>
                            <p class="profile-card__hint">Informasi akun pribadi Anda.</p>
                        </div>
                    </div>

                    <dl class="profile-details">
                        <div class="profile-details__row">
                            <dt>Email</dt>
                            <dd>{{ $user->email }}</dd>
                        </div>
                        <div class="profile-details__row">
                            <dt>Nomor Telepon / WhatsApp</dt>
                            <dd>{{ $user->no_hp ?: 'Belum ditambahkan' }}</dd>
                        </div>
                    </dl>
                </section>

                <aside class="panel profile-shortcuts">
                    <h2>Menu Cepat</h2>
                    <p>Butuh perawatan baru atau ingin memantau pesanan yang sudah dibuat?</p>
                    <a href="{{ route('layanan.index') }}" class="btn btn--primary btn--block">Pesan Layanan</a>
                    <a href="{{ route('customer.pesanan.index') }}" class="btn btn--ghost btn--block">Pesanan Saya</a>
                </aside>
            </div>

            <section class="profile-reviews">
                <div class="profile-reviews__heading">
                    <div>
                        <h2>Ulasan Saya</h2>
                    </div>
                </div>

                @if ($ulasanSaya->isEmpty())
                    <div class="empty-state profile-reviews__empty">
                        <p>Anda belum memberikan ulasan. Setelah pesanan selesai, bagikan pengalaman Anda di halaman detail pesanan.</p>
                    </div>
                @else
                    <div class="ulasan-list">
                        @foreach ($ulasanSaya as $ulasan)
                            <article class="ulasan-card">
                                <div class="ulasan-card__header">
                                    <div class="ulasan-card__layanan">
                                        <h3>{{ $ulasan->pesanan?->detailPesanan->first()?->layanan?->nama_layanan ?? 'Layanan' }}</h3>
                                        <p class="ulasan-card__date">{{ $ulasan->created_at?->format('d M Y') }}</p>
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
                                        <img src="{{ $ulasan->foto_url }}" alt="Foto ulasan Anda" loading="lazy">
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </section>
@endsection