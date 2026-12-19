<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'metode_pembayaran' => ['required', Rule::in(['transfer_bank', 'qris', 'e_wallet'])],
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'bukti.required' => 'File bukti pembayaran wajib diunggah.',
            'bukti.mimes' => 'Format bukti pembayaran harus JPG, JPEG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran file bukti pembayaran maksimal 2 MB.',
        ];
    }
}
