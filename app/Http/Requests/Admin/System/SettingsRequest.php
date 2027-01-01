<?php

namespace App\Http\Requests\Admin\System;

use Illuminate\Foundation\Http\FormRequest;

/** Rules are generated from config/settings_defaults.php so the form and validation never drift. */
class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [];
        foreach (config('settings_defaults', []) as $group) {
            foreach ($group['fields'] ?? [] as $key => $f) {
                $rules[$key] = match ($f['type'] ?? 'text') {
                    'bool' => ['sometimes', 'boolean'],
                    'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif,ico', 'max:2048'],
                    'days' => ['nullable', 'array'],
                    default => explode('|', $f['rules'] ?? 'nullable|string|max:1000'),
                };
                if (($f['type'] ?? '') === 'days') {
                    $rules[$key.'.*'] = ['in:saturday,sunday,monday,tuesday,wednesday,thursday,friday'];
                }
            }
        }

        return $rules;
    }
}
