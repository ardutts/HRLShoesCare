@extends('layouts.app')

@section('title', 'Ulasan & Rating')

@section('content')
    <section class="section">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('customer.pesanan.index') }}">Pesanan Saya</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('customer.pesanan.show', $pesanan->id_pesanan) }}">#{{ $pesanan->id_pesanan }}</a>
                <span aria-hidden="true">/</span>
                <span class="breadcrumb__current">Ulasan &amp; Rating</span>
            </nav>

            <div class="page-head">
                <h1>Ulasan &amp; Rating</h1>
                <p>Berikan penilaian Anda terhadap hasil pengerjaan pesanan #{{ $pesanan->id_pesanan }}.</p>
            </div>

            @if ($errors->any())
                <div class="alert alert--danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('customer.ulasan.store', $pesanan->id_pesanan) }}"
                  enctype="multipart/form-data" class="pesanan-form">
                @csrf

                <div class="panel">
                    <h2>Penilaian</h2>
                    <div class="form-grid">
                        <div class="form-field form-field--full">
                            <label for="rating">Rating (1 - 5 bintang)</label>
                            <select id="rating" name="rating" required>
                                <option value="">-- Pilih rating --</option>
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" @selected((int) old('rating') === $i)>
                                        {{ $i }} &mdash; {{ str_repeat('★', $i) . str_repeat('☆', 5 - $i) }}
                                    </option>
                                @endfor
                            </select>
                        </div>

                        <div class="form-field form-field--full">
                            <label for="komentar">Komentar</label>
                            <textarea id="komentar" name="komentar" rows="4" maxlength="1000"
                                      placeholder="Tuliskan kesan atau masukan Anda terhadap hasil pencucian">{{ old('komentar') }}</textarea>
                        </div>

                        <div class="form-field form-field--full">
                            <label for="foto_ulasan">Foto Hasil Pencucian (opsional)</label>
                            <input id="foto_ulasan" type="file" name="foto_ulasan" accept="image/png,image/jpeg">
                            <span class="form-hint">Format JPG/PNG, maksimal 2 MB.</span>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">Kirim Ulasan</button>
                    <a href="{{ route('customer.pesanan.show', $pesanan->id_pesanan) }}" class="btn btn--ghost">Batal</a>
                </div>
            </form>
        </div>
    </section>
@endsection
