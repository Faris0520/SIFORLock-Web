<?php

namespace App\Http\Requests;

use App\Models\Card;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('uid'))) {
            $this->merge([
                'uid' => Card::normalizeUid($this->input('uid')),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'uid' => ['required', 'string', 'regex:/^[0-9A-F]{8}$|^[0-9A-F]{14}$/', Rule::unique('cards', 'uid')->ignore($this->route('card'))],
            'holder_name' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'door_ids' => ['nullable', 'array'],
            'door_ids.*' => ['integer', 'distinct', 'exists:doors,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'uid.regex' => 'UID harus 8 atau 14 karakter hex.',
        ];
    }
}
