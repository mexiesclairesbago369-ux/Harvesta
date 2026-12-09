<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ProductUnit;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Product::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('sku'))) {
            $this->merge(['sku' => strtoupper(trim($this->input('sku')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:30', Rule::unique('products', 'sku')->ignore($this->route('product'))],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:255'],
            'unit' => ['required', Rule::enum(ProductUnit::class)],
            'unit_size' => ['nullable', 'string', 'max:30'],
            'cost_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'selling_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.required' => 'Enter a SKU for this product.',
            'sku.unique' => 'Another product already uses this SKU. Choose a different one.',
            'sku.max' => 'The SKU can be at most 30 characters.',
            'name.required' => 'Enter the product name.',
            'category_id.required' => 'Choose a category.',
            'category_id.exists' => 'Choose a category from the list.',
            'unit.required' => 'Choose how this product is sold.',
            'unit.enum' => 'Choose a unit from the list.',
            'cost_price.required' => 'Enter the cost price.',
            'cost_price.numeric' => 'The cost price must be a number.',
            'cost_price.min' => 'The cost price cannot be negative.',
            'cost_price.max' => 'The cost price is too large.',
            'selling_price.required' => 'Enter the selling price.',
            'selling_price.numeric' => 'The selling price must be a number.',
            'selling_price.min' => 'The selling price cannot be negative.',
            'selling_price.max' => 'The selling price is too large.',
            'reorder_level.required' => 'Enter the reorder level. Use 0 if you do not track it.',
            'reorder_level.integer' => 'The reorder level must be a whole number.',
            'reorder_level.min' => 'The reorder level cannot be negative.',
        ];
    }
}
