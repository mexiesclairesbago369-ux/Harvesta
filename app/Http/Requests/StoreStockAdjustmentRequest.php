<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\AdjustmentReason;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product && ($this->user()?->can('adjustStock', $product) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'direction' => ['required', Rule::in(['add', 'remove'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'reason' => ['required', Rule::enum(AdjustmentReason::class)],
            'notes' => ['nullable', 'string', 'max:1000', 'required_if:reason,other'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'direction.required' => 'Choose whether to add to or remove from stock.',
            'direction.in' => 'Choose whether to add to or remove from stock.',
            'quantity.required' => 'Enter how many to add or remove.',
            'quantity.integer' => 'The quantity must be a whole number.',
            'quantity.min' => 'Enter a quantity of at least 1.',
            'quantity.max' => 'That quantity is too large.',
            'reason.required' => 'Choose a reason for the adjustment.',
            'reason.enum' => 'Choose a reason from the list.',
            'notes.required_if' => 'Add a note explaining the adjustment when the reason is "Other".',
            'notes.max' => 'Notes can be at most 1000 characters.',
        ];
    }
}
