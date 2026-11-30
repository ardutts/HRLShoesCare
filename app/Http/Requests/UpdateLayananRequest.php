<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLayananRequest extends FormRequest
{
    /**
     * Hanya Admin/Owner yang boleh mengubah layanan.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Aturan validasi ubah layanan.
     * Nama layanan unik, tetapi mengabaikan layanan yang sedang diubah.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_layanan' => [
                'required',
                'string',
                'max:100',
                Rule::unique('layanan', 'nama_layanan')->ignore(
                    $this->route('layanan')->id_layanan,
                    'id_layanan'
                ),
            ],
            'deskripsi' => ['required', 'string'],
            'harga' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'estimasi_pengerjaan' => ['required', 'string', 'max:50'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Pesan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_layanan.required' => 'Nama layanan wajib diisi.',
            'nama_layanan.max' => 'Nama layanan maksimal 100 karakter.',
            'nama_layanan.unique' => 'Nama layanan sudah ada.',
            'deskripsi.required' => 'Deskripsi layanan wajib diisi.',
            'harga.required' => 'Harga layanan wajib diisi.',
            'harga.numeric' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga tidak boleh negatif.',
            'estimasi_pengerjaan.required' => 'Estimasi pengerjaan wajib diisi.',
            'estimasi_pengerjaan.max' => 'Estimasi pengerjaan maksimal 50 karakter.',
            'gambar.image' => 'File gambar harus berupa gambar yang valid.',
            'gambar.mimes' => 'Gambar layanan harus berformat JPG, PNG, atau WebP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
        ];
    }
}
