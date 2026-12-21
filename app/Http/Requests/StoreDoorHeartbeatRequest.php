<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDoorHeartbeatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'etag' => ['nullable', 'string', 'max:80'],
            'ip' => ['nullable', 'ip'],
            'rssi' => ['nullable', 'integer', 'between:-128,127'],
            'uptime_seconds' => ['nullable', 'integer', 'min:0'],
            'reader_ok' => ['nullable', 'boolean:strict'],
            'card_count' => ['nullable', 'integer', 'min:0'],
            'pending_logs' => ['nullable', 'integer', 'min:0'],
            'lock_disabled' => ['nullable', 'boolean:strict'],
        ];
    }
}
