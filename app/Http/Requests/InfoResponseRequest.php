<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InfoResponseRequest extends FormRequest
{
    use PhotoRules;

    public function authorize(): bool
    {
        return $this->user()->can('respond', $this->route('request'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['answer' => ['required', 'string', 'max:500'], ...$this->photoRules()];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->photoMessages();
    }
}
