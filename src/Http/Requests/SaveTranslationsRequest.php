<?php

namespace BitMx\StatamicTranslateLangFiles\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveTranslationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'locale' => ['nullable', 'string', 'max:16'],
            'group' => ['required', 'string', 'max:128', 'regex:/^[a-zA-Z0-9_\-.]+$/'],
            'translations' => ['required', 'array'],
            'translations.*' => ['nullable', 'string'],
        ];
    }
}
