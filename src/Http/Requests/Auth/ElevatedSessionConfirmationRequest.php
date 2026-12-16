<?php

namespace Statamic\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

use function Statamic\trans as __;

class ElevatedSessionConfirmationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password' => ['required_without_all:verification_code,id', 'nullable', 'string'],
            'verification_code' => ['required_without_all:password,id', 'nullable', 'string'],
            'id' => ['required_without_all:password,verification_code', 'nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required_without_all' => __('statamic::validation.required'),
            'verification_code.required_without_all' => __('statamic::validation.required'),
            'id.required_without_all' => __('statamic::validation.required'),
        ];
    }
}
