@extends('layouts.admin')

@section('title', 'Ubah Layanan')

@section('content')
    <div class="page-head">
        <h1>Ubah Layanan</h1>
        <p>Perbarui informasi layanan <strong>{{ $layanan->nama_layanan }}</strong>.</p>
    </div>

    <div class="panel">
        <form method="POST" action="{{ route('admin.layanan.update', $layanan->id_layanan) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('admin.layanan._form', ['layanan' => $layanan])

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">Simpan</button>
                <a href="{{ route('admin.layanan.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
