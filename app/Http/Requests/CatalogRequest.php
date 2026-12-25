<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

abstract class CatalogRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }
    }

    protected function catalogRules(string $table): array
    {
        $unique = Rule::unique($table, 'slug');
        if ($this->isMethod('put')) {
            $unique->ignore($this->integer('id'));
        }

        return [
            'id' => $this->isMethod('put')
                ? ['bail', 'required', 'integer', 'min:1', Rule::exists($table, 'id')->withoutTrashed()]
                : 'prohibited',
            'name' => 'required|string|max:255',
            'slug' => ['bail', 'required', 'string', 'max:255', $unique],
            'image' => [
                $this->isMethod('post') && $table !== 'products' ? 'required' : 'nullable',
                'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=5000,max_height=5000',
            ],
        ];
    }
}
