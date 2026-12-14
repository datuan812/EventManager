<?php

namespace App\Http\Requests;

use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveVenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('POST') ? ($this->user()?->can('create', Venue::class) ?? false) : ($this->user()?->can('update', $this->route('venue')) ?? false);
    }

    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:80', Rule::unique('venues', 'code')->ignore($this->route('venue'))],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+(). -]+$/'],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
