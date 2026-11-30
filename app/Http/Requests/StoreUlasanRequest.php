<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUlasanRequest extends FormRequest
{
    /**
     * Hanya Customer yang boleh memberikan ulasan.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isCustomer();
    }

    /**
     * Aturan validasi ulasan & rating.
     * Kolom mengikuti tabel `ulasan` pada dokumen skripsi (rating 1-5).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
            'foto_ulasan' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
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
            'rating.required' => 'Beri penilaian bintang terlebih dahulu.',
            'rating.integer' => 'Penilaian harus berupa angka.',
            'rating.min' => 'Penilaian minimal 1 bintang.',
            'rating.max' => 'Penilaian maksimal 5 bintang.',
            'komentar.max' => 'Komentar maksimal 1000 karakter.',
            'foto_ulasan.image' => 'Foto ulasan harus berupa gambar.',
            'foto_ulasan.mimes' => 'Foto ulasan harus berformat JPG atau PNG.',
            'foto_ulasan.max' => 'Ukuran foto ulasan maksimal 2 MB.',
        ];
    }
}
