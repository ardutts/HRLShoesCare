{{--
    Partial form tambah/ubah layanan.
    Variabel opsional: $layanan (model Layanan) untuk mode ubah.
--}}

@if ($errors->any())
    <div class="alert alert--danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="form-grid">
    <div class="form-field">
        <label for="nama_layanan">Nama Layanan</label>
        <input id="nama_layanan" type="text" name="nama_layanan" maxlength="100"
               value="{{ old('nama_layanan', $layanan->nama_layanan ?? '') }}" required>
    </div>

    <div class="form-field">
        <label for="harga">Harga (Rp)</label>
        <input id="harga" type="number" name="harga" min="0" step="0.01"
               value="{{ old('harga', $layanan->harga ?? '') }}" required>
        <span class="form-hint">Masukkan angka saja, contoh: 35000 (tanpa titik/format Rupiah).</span>
    </div>

    <div class="form-field">
        <label for="estimasi_pengerjaan">Estimasi Pengerjaan</label>
        <input id="estimasi_pengerjaan" type="text" name="estimasi_pengerjaan" maxlength="50"
               value="{{ old('estimasi_pengerjaan', $layanan->estimasi_pengerjaan ?? '') }}" required>
        <span class="form-hint">Bila belum ditentukan, isi "Belum ditentukan".</span>
    </div>

    <div class="form-field form-field--full">
        <label for="gambar">Foto Layanan</label>
        <input id="gambar" type="file" name="gambar" accept="image/jpeg,image/png,image/webp">
        <span class="form-hint">Format JPG, PNG, atau WebP; ukuran maksimal 2 MB. Kosongkan jika tidak ingin mengganti foto.</span>
        @if (isset($layanan) && $layanan->image_url)
            <img src="{{ $layanan->image_url }}" alt="Foto layanan {{ $layanan->nama_layanan }}"
                 style="width: 180px; aspect-ratio: 4 / 3; object-fit: cover; margin-top: 8px;">
        @endif
    </div>

    <div class="form-field form-field--full">
        <label for="deskripsi">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" rows="4" required>{{ old('deskripsi', $layanan->deskripsi ?? '') }}</textarea>
    </div>

</div>
