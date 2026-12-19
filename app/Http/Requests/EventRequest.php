<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'kategori_event_id' => ['required', 'exists:kategori_events,id'],
            'judul' => ['required', 'string', 'max:180'],
            'deskripsi' => ['required', 'string'],
            'pembicara' => ['required', 'string', 'max:150'],
            'lokasi' => ['required', 'string', 'max:200'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'kuota' => ['required', 'integer', 'min:1', 'max:100000'],
            'harga' => ['required', 'integer', 'min:0', 'max:100000000'],
            'banner' => ['nullable', 'string', 'max:255'],
            'banner_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'status' => ['required', Rule::in(['dibuka', 'penuh', 'ditutup', 'selesai'])],
        ];
    }
}
