<?php

namespace App\Http\Requests;

class UpdateMonitorRequest extends StoreMonitorRequest
{
    /**
     * Sama seperti saat membuat, tetapi semua field opsional (partial update).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return collect(parent::rules())
            ->map(fn (array $rules) => array_values(array_diff($rules, ['required', 'sometimes'])))
            ->map(fn (array $rules) => ['sometimes', ...$rules])
            ->all();
    }
}
