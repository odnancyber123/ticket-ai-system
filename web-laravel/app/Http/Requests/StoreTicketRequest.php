<?php

namespace App\Http\Requests;

use App\Enums\TicketCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'category' => ['required', Rule::enum(TicketCategory::class)],
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'idempotency_key.required' => 'Kunci keamanan formulir tidak ditemukan. Muat ulang halaman lalu coba lagi.',
            'idempotency_key.uuid' => 'Format kunci keamanan formulir tidak valid.',
            'category.required' => 'Kategori keluhan wajib dipilih.',
            'category.Illuminate\Validation\Rules\Enum' => 'Kategori keluhan yang dipilih tidak valid.',
            'subject.required' => 'Judul/subjek tiket wajib diisi.',
            'subject.min' => 'Judul tiket minimal harus :min karakter.',
            'subject.max' => 'Judul tiket maksimal :max karakter.',
            'message.required' => 'Isi keluhan atau ulasan wajib diisi.',
            'message.min' => 'Isi keluhan minimal harus :min karakter agar AI dapat menganalisis dengan akurat.',
            'message.max' => 'Isi keluhan maksimal :max karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'subject' => is_string($this->subject) ? trim($this->subject) : $this->subject,
            'message' => is_string($this->message) ? trim($this->message) : $this->message,
        ]);
    }
}
