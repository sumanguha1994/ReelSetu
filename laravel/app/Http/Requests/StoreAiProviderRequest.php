<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAiProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:transcribe,text'],
            'driver' => ['required', 'in:whisper_local,openai,gemini,claude'],
            'model' => ['nullable', 'string', 'max:100'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'priority' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'enabled' => ['nullable', 'boolean'],
            'daily_call_limit' => ['nullable', 'integer', 'min:0'],
            'cost_note' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($this->input('driver') === 'claude' && $this->input('type') === 'transcribe') {
                $v->errors()->add('driver', 'Claude is text-only; it cannot transcribe audio.');
            }
        });
    }
}
