<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pitch_id' => ['required', 'integer', 'exists:pitches,id'],
            'slots' => ['required', 'array', 'min:1', 'max:8'],
            'slots.*' => ['integer', 'distinct', 'exists:slots,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
