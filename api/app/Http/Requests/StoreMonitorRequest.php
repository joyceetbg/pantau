<?php

namespace App\Http\Requests;

use App\Enums\HttpMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMonitorRequest extends FormRequest
{
    public const INTERVALS = [1, 5, 15, 30, 60];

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
            'name' => ['required', 'string', 'max:100'],
            'url' => ['required', 'url:http,https', 'max:2048'],
            'method' => ['sometimes', Rule::enum(HttpMethod::class)],
            'expected_status' => ['sometimes', 'integer', 'between:100,599'],
            'interval_minutes' => ['sometimes', 'integer', Rule::in(self::INTERVALS)],
            'timeout_seconds' => ['sometimes', 'integer', 'between:1,30'],
            'is_active' => ['sometimes', 'boolean'],
            'is_public' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'url.url' => 'URL harus diawali http:// atau https://.',
            'interval_minutes.in' => 'Interval harus salah satu dari: '.implode(', ', self::INTERVALS).' menit.',
        ];
    }
}
