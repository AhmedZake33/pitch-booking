<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePitchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->canManagePitches();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:80'],
            'surface' => ['required', 'in:artificial_grass,natural_grass,futsal_court,concrete'],
            'capacity' => ['required', 'integer', 'between:2,30'],
            'price_per_hour_cents' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'opens_at' => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
            'slot_minutes' => ['required', 'integer', 'in:30,60,90,120'],
        ];
    }
}
