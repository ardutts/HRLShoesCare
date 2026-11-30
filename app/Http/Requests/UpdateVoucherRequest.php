<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVoucherRequest extends FormRequest
{
    /**
     * Hanya Admin/Owner yang boleh mengubah voucher.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Aturan validasi ubah voucher.
     * Kode promo unik, tetapi mengabaikan voucher yang sedang diubah.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kode_promo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('voucher', 'kode_promo')->ignore(
                    $this->route('voucher')->id_voucher,
                    'id_voucher'
                ),
            ],
            'tipe_diskon' => ['required', Rule::in(['persen', 'nominal'])],
            'nilai_diskon' => ['required', 'integer', 'min:1'],
            'min_transaksi' => ['nullable', 'integer', 'min:0'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_berakhir' => ['required', 'date', 'after_or_equal:tgl_mulai'],
        ];
    }

    /**
     * Validasi tambahan: diskon persen tidak boleh melebihi 100%.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('tipe_diskon') === 'persen' && (int) $this->input('nilai_diskon') > 100) {
                $validator->errors()->add('nilai_diskon', 'Diskon dalam bentuk persen maksimal 100%.');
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
            'kode_promo.required' => 'Kode promo wajib diisi.',
            'kode_promo.unique' => 'Kode promo sudah digunakan.',
            'tipe_diskon.required' => 'Tipe diskon wajib dipilih.',
            'tipe_diskon.in' => 'Tipe diskon tidak valid.',
            'nilai_diskon.required' => 'Besaran diskon wajib diisi.',
            'nilai_diskon.integer' => 'Besaran diskon harus berupa angka bulat.',
            'nilai_diskon.min' => 'Besaran diskon minimal 1.',
            'min_transaksi.integer' => 'Minimal transaksi harus berupa angka bulat.',
            'min_transaksi.min' => 'Minimal transaksi tidak boleh negatif.',
            'tgl_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tgl_berakhir.required' => 'Tanggal berakhir wajib diisi.',
            'tgl_berakhir.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ];
    }
}
