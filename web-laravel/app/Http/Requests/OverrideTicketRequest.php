<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OverrideTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'override_reason' => ['required', 'string', 'min:5', 'max:255'],
            'lock_version' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'priority.required' => 'Prioritas baru wajib dipilih.',
            'override_reason.required' => 'Alasan manual override wajib diisi untuk audit trail.',
            'override_reason.min' => 'Alasan override minimal :min karakter.',
            'override_reason.max' => 'Alasan override maksimal :max karakter.',
            'lock_version.required' => 'Versi kunci tiket tidak valid. Muat ulang halaman.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'override_reason' => is_string($this->override_reason) ? trim($this->override_reason) : $this->override_reason,
            'status' => $this->status === '' ? null : $this->status,
        ]);
    }
}
