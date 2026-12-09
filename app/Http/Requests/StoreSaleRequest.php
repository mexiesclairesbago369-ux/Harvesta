<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Sale;
use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Sale::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'discount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'payment_type' => ['required', 'in:cash,gcash,utang'],
            'customer_id' => ['required_if:payment_type,utang', 'nullable', 'integer', 'exists:customers,id'],
            'amount_tendered' => ['required_if:payment_type,cash', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'gcash_reference' => ['required_if:payment_type,gcash', 'nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lines.required' => 'Add at least one product to the sale.',
            'lines.array' => 'Add at least one product to the sale.',
            'lines.min' => 'Add at least one product to the sale.',
            'lines.*.product_id.required' => 'One of the products in this sale is missing.',
            'lines.*.product_id.exists' => 'One of the products in this sale no longer exists.',
            'lines.*.quantity.required' => 'Each item needs a quantity of at least 1.',
            'lines.*.quantity.integer' => 'Quantities must be whole numbers.',
            'lines.*.quantity.min' => 'Each item needs a quantity of at least 1.',
            'lines.*.quantity.max' => 'One of the quantities is too large.',
            'discount.numeric' => 'Enter the discount as an amount in pesos.',
            'discount.min' => 'Enter a discount of zero or more.',
            'discount.decimal' => 'Enter the discount with at most 2 decimal places.',
            'amount_tendered.decimal' => 'Enter the amount tendered with at most 2 decimal places.',
            'payment_type.required' => 'Choose how the customer is paying.',
            'payment_type.in' => 'Choose cash, GCash or utang.',
            'customer_id.required_if' => 'Choose the customer for this utang sale.',
            'customer_id.exists' => 'That customer no longer exists.',
            'amount_tendered.required_if' => 'Enter the amount tendered.',
            'amount_tendered.numeric' => 'Enter the amount tendered as a number.',
            'amount_tendered.min' => 'The amount tendered cannot be negative.',
            'amount_tendered.max' => 'The amount tendered is too large.',
            'gcash_reference.required_if' => 'Enter the GCash reference number.',
            'gcash_reference.max' => 'The GCash reference number can be at most 50 characters.',
        ];
    }
}
