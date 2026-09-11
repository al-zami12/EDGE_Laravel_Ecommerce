<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    /**
     * The slug is derived from the name unless one is given, so the form does
     * not have to ask for it.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug($this->filled('slug') ? $this->string('slug') : $this->string('name')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('products', 'slug')],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:2048'],
        ];
    }

    /**
     * Major units in the form, minor units in the column. round() before the
     * cast because 19.99 * 100 is 1998.9999999999998 in binary floating point,
     * and (int) truncates.
     */
    public function priceCents(): int
    {
        return (int) round(((float) $this->validated('price')) * 100);
    }

    /**
     * An absent checkbox means false, which is why this does not come from
     * validated().
     */
    public function isActive(): bool
    {
        return $this->boolean('is_active');
    }
}
