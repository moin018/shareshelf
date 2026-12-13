<?php

namespace App\Http\Requests;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation shared by "create item" and "edit item". Ownership is checked by ItemPolicy. */
class ItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'item_condition' => ['required', Rule::in(array_keys(Item::CONDITIONS))],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_available' => ['nullable', 'boolean'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'item_condition' => 'condition',
        ];
    }

    public function messages(): array
    {
        return [
            'photo.max' => 'The photo must be 2 MB or smaller.',
            'photo.image' => 'The photo must be a JPG, PNG or WebP image.',
        ];
    }
}
