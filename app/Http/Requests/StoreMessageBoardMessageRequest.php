<?php

namespace App\Http\Requests;

use App\Models\MessageBoardMessage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMessageBoardMessageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => MessageBoardMessage::sanitizeName($this->input('name')),
            'message' => MessageBoardMessage::sanitizeMessage($this->input('message')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'message' => ['required', 'string', 'max:500'],
            'color' => ['required', 'string', Rule::in(array_keys(MessageBoardMessage::colorOptions()))],
            // Honeypot anti-bot: field tersembunyi harus tetap kosong.
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 60 karakter.',
            'message.required' => 'Pesan wajib diisi.',
            'message.max' => 'Pesan maksimal 500 karakter.',
            'color.required' => 'Pilih warna sticky note.',
            'color.in' => 'Warna sticky note tidak valid.',
            'website.max' => 'Pengiriman ditolak.',
        ];
    }
}
