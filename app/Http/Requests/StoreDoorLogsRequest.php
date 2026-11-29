<?php

namespace App\Http\Requests;

use App\Models\Card;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDoorLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $logs = $this->input('logs');

        if (! is_array($logs)) {
            return;
        }

        $this->merge([
            'logs' => array_map(function (mixed $log): mixed {
                if (! is_array($log) || ! is_string($log['uid'] ?? null)) {
                    return $log;
                }

                $log['uid'] = Card::normalizeUid($log['uid']);

                return $log;
            }, $logs),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'logs' => ['required', 'array', 'min:1', 'max:100'],
            'logs.*.uid' => ['required', 'string', 'regex:/^[0-9A-F]{8}$|^[0-9A-F]{14}$/'],
            'logs.*.granted' => ['required', 'boolean'],
            'logs.*.reason' => ['required', 'in:ok,unknown_card'],
            'logs.*.at' => ['nullable', 'date'],
        ];
    }
}
