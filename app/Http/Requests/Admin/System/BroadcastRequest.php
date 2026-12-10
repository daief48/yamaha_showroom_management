<?php

namespace App\Http\Requests\Admin\System;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BroadcastRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'audience' => ['required', 'in:all,one'],
            'email' => ['required_if:audience,one', 'nullable', 'email', Rule::exists('users', 'email')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:1000'],
            'url' => ['nullable', 'string', 'max:255', 'regex:#^(https?://|/)#i'],
            'send_email' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['email.exists' => 'No customer with that email address.', 'url.regex' => 'The link must start with http://, https:// or /.'];
    }
}
