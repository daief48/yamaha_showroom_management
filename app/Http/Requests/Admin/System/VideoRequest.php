<?php

namespace App\Http\Requests\Admin\System;

use Illuminate\Foundation\Http\FormRequest;

class VideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'youtube_url' => ['required', 'string', 'max:255', 'regex:#^(https?://)?(www\.)?(youtube\.com/(watch\?|embed/|shorts/|live/|v/)|youtu\.be/)[A-Za-z0-9_\-?=&/.%]+$#i'],
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['youtube_url.regex' => 'Enter a valid YouTube link (youtube.com/watch…, youtu.be/… or an embed/shorts link).'];
    }
}
