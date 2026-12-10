<?php

namespace App\Http\Requests\Admin\Ops;

use Illuminate\Foundation\Http\FormRequest;

class ReviewReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('reviews.manage') ?? false;
    }

    public function rules(): array
    {
        return ['admin_reply' => ['nullable', 'string', 'max:1000']];
    }
}
