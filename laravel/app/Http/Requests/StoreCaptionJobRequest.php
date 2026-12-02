<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCaptionJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'post_id' => ['nullable', 'integer', 'exists:posts,id'],
            'video' => ['nullable', 'file', 'mimes:mp4,mov', 'max:102400'],
            'language' => ['required', 'in:en,bn,hi,hinglish,benglish'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if (!$this->input('post_id') && !$this->hasFile('video')) {
                $v->errors()->add('video', 'Provide a post or a video file.');
            }
        });
    }
}
