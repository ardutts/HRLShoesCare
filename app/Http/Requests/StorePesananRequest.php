<?php

namespace App\Http\Requests;

use App\Models\Layanan;
use App\Models\Voucher;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePesananRequest extends FormRequest
{
    /**
     * Hanya Customer yang boleh membuat pesanan.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isCustomer();
    }

    /**
     * Aturan validasi formulir pemesanan.
     *
     * Jumlah dan layanan pesanan dibaca dari keranjang pada session, bukan
     * dari input formulir, agar total tidak dapat diubah oleh pengguna.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'metode_pengantaran' => ['required', Rule::in(['dijemput', 'antar_sendiri'])],
            'kode_promo' => ['nullable', 'string', 'max:50'],
            'pesan_sekarang' => ['sometimes', 'boolean'],
            'id_layanan' => ['required_if:pesan_sekarang,1', 'nullable', 'integer', 'exists:layanan,id_layanan'],
        ];
    }

    /**
     * Validasi tambahan: minimal satu layanan dipesan dan layanan yang
     * harganya belum ditentukan (0) tidak boleh dipesan.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $cart = $this->boolean('pesan_sekarang')
                ? [(int) $this->input('id_layanan') => ['jumlah' => 1]]
                : $this->session()->get('cart', []);
            $keranjang = collect($cart);
            $jumlahInvalid = $keranjang->contains(
                fn ($item) => ! is_array($item)
                    || (int) ($item['jumlah'] ?? 0) < 1
                    || (int) ($item['jumlah'] ?? 0) > 99
            );

            if ($keranjang->isEmpty() || $jumlahInvalid) {
                $validator->errors()->add('jumlah', 'Keranjang kosong atau tidak memiliki layanan yang valid.');

                return;
            }

            $dipilih = $keranjang->map(fn ($item) => (int) $item['jumlah']);
            $layanans = Layanan::whereIn('id_layanan', $dipilih->keys())->get()->keyBy('id_layanan');

            $total = 0;

            foreach ($dipilih as $idLayanan => $qty) {
                $layanan = $layanans[$idLayanan] ?? null;

                if (! $layanan) {
                    $validator->errors()->add('jumlah', 'Salah satu layanan di keranjang sudah tidak tersedia.');

                    continue;
                }

                if ((float) $layanan->harga <= 0) {
                    $validator->errors()->add(
                        'jumlah',
                        "Harga layanan \"{$layanan->nama_layanan}\" belum ditentukan sehingga belum dapat dipesan."
                    );
                }

                $total += (float) $layanan->harga * $qty;
            }

            // Validasi kode voucher (opsional).
            if ($this->filled('kode_promo')) {
                $voucher = Voucher::where('kode_promo', $this->input('kode_promo'))->first();

                if (! $voucher) {
                    $validator->errors()->add('kode_promo', 'Kode voucher tidak ditemukan.');
                } elseif (! $voucher->berlaku()) {
                    $validator->errors()->add('kode_promo', 'Voucher belum berlaku atau sudah kedaluwarsa.');
                } elseif ($total < (float) $voucher->min_transaksi) {
                    $validator->errors()->add(
                        'kode_promo',
                        'Minimal transaksi untuk voucher ini adalah ' . $voucher->min_transaksi_rupiah . '.'
                    );
                }
            }
        });
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi.',
            'no_hp.required' => 'Nomor telepon wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
            'metode_pengantaran.required' => 'Metode pengantaran wajib dipilih.',
            'metode_pengantaran.in' => 'Metode pengantaran tidak valid.',
        ];
    }
}
