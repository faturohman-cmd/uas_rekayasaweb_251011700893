<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $pesertaId = $this->user()?->peserta?->id;

        return [
            'name' => ['required', 'string', 'max:120'],
            'nim_nik' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('pesertas', 'nim_nik')->ignore($pesertaId),
            ],
            'no_hp' => ['required_with:nim_nik,instansi,alamat', 'nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'instansi' => ['nullable', 'string', 'max:120'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ];
    }
}
