<?php

namespace App\Http\Requests;

use App\Models\StatusPesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStatusPencucianRequest extends FormRequest
{
    /**
     * Hanya Admin/Owner yang boleh memperbarui status pencucian.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Aturan validasi status pencucian.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status_proses' => ['required', Rule::in(StatusPesanan::PROSES)],
            'catatan_kondisi' => ['nullable', 'string', 'max:1000'],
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
            'status_proses.required' => 'Tahapan proses wajib dipilih.',
            'status_proses.in' => 'Tahapan proses tidak valid.',
            'catatan_kondisi.max' => 'Catatan kondisi maksimal 1000 karakter.',
        ];
    }
}
