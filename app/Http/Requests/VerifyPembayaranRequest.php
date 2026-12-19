<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'status_verifikasi' => ['required', Rule::in(['valid', 'ditolak'])],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ];
    }
}
