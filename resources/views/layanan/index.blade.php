@extends('layouts.app')

@section('title', 'Layanan')

@section('content')
    @if (request()->routeIs('home'))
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
    @endif

    @include('partials.layanan-cards', ['layanans' => $layanans])
@endsection
