{{--
    Partial form tambah/ubah voucher.
    Variabel opsional: $voucher (model Voucher) untuk mode ubah.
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
        <label for="kode_promo">Kode Promo</label>
        <input id="kode_promo" type="text" name="kode_promo" maxlength="50"
               value="{{ old('kode_promo', ($voucher ?? null)?->kode_promo) }}" required>
    </div>

    <div class="form-field">
        <label for="tipe_diskon">Tipe Diskon</label>
        <select id="tipe_diskon" name="tipe_diskon" required>
            <option value="">-- Pilih tipe diskon --</option>
            <option value="persen" @selected(old('tipe_diskon', ($voucher ?? null)?->tipe_diskon) === 'persen')>Persen (%)</option>
            <option value="nominal" @selected(old('tipe_diskon', ($voucher ?? null)?->tipe_diskon) === 'nominal')>Nominal (Rp)</option>
        </select>
    </div>

    <div class="form-field">
        <label for="nilai_diskon">Besaran Diskon</label>
        <input id="nilai_diskon" type="number" name="nilai_diskon" min="1" step="1"
               value="{{ old('nilai_diskon', ($voucher ?? null)?->nilai_diskon) }}" required>
        <span class="form-hint">Isi angka saja. Contoh: 10 (artinya 10%) atau 5000 (artinya Rp 5.000).</span>
    </div>

    <div class="form-field">
        <label for="min_transaksi">Minimal Transaksi (Rp)</label>
        <input id="min_transaksi" type="number" name="min_transaksi" min="0" step="1"
               value="{{ old('min_transaksi', ($voucher ?? null)?->min_transaksi ?? 0) }}">
        <span class="form-hint">Isi 0 bila tidak ada minimal transaksi.</span>
    </div>

    <div class="form-field">
        <label for="tgl_mulai">Tanggal Mulai Berlaku</label>
        <input id="tgl_mulai" type="date" name="tgl_mulai"
               value="{{ old('tgl_mulai', ($voucher ?? null)?->tgl_mulai?->format('Y-m-d')) }}" required>
    </div>

    <div class="form-field">
        <label for="tgl_berakhir">Tanggal Berakhir</label>
        <input id="tgl_berakhir" type="date" name="tgl_berakhir"
               value="{{ old('tgl_berakhir', ($voucher ?? null)?->tgl_berakhir?->format('Y-m-d')) }}" required>
    </div>
</div>
