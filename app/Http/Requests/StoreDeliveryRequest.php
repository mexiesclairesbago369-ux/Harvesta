<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Delivery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Delivery::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'reference' => ['required', 'string', 'max:50'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'distinct', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:99999.99'],
        ];
    }

    /**
     * Messages for line rules are keyed by wildcard and rewritten with the line number below.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Choose the supplier.',
            'supplier_id.exists' => 'Choose a supplier from the list.',
            'reference.required' => 'Enter the supplier\'s delivery receipt or invoice number.',
            'reference.max' => 'The reference can be at most 50 characters.',
            'received_on.required' => 'Enter the date the delivery was received.',
            'received_on.date' => 'Enter a valid date.',
            'received_on.before_or_equal' => 'The received date cannot be in the future.',
            'notes.max' => 'Notes can be at most 1000 characters.',
            'lines.required' => 'Add at least one product to the delivery.',
            'lines.min' => 'Add at least one product to the delivery.',
            'lines.array' => 'Add at least one product to the delivery.',
            'lines.*.product_id.required' => 'Choose a product.',
            'lines.*.product_id.distinct' => 'This product is already on another line. Each product can appear only once.',
            'lines.*.product_id.exists' => 'Choose a product from the list.',
            'lines.*.quantity.required' => 'Enter a quantity of at least 1.',
            'lines.*.quantity.integer' => 'Enter a whole number for the quantity.',
            'lines.*.quantity.min' => 'Enter a quantity of at least 1.',
            'lines.*.quantity.max' => 'The quantity is too large.',
            'lines.*.unit_cost.required' => 'Enter the unit cost.',
            'lines.*.unit_cost.numeric' => 'The unit cost must be a number.',
            'lines.*.unit_cost.min' => 'The unit cost cannot be negative.',
            'lines.*.unit_cost.max' => 'The unit cost can be at most ₱99,999.99.',
        ];
    }

    /**
     * Prefix line errors with "Line N: " so the person knows which row to fix.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $errors = $validator->errors();
            $rewritten = [];
            foreach ($errors->messages() as $key => $messages) {
                foreach ($messages as $message) {
                    if (preg_match('/^lines\.(\d+)\./', $key, $m)) {
                        $message = 'Line '.((int) $m[1] + 1).': '.lcfirst($message);
                    }
                    $rewritten[$key][] = $message;
                }
            }
            foreach ($rewritten as $key => $messages) {
                $errors->forget($key);
                foreach ($messages as $message) {
                    $errors->add($key, $message);
                }
            }
        });
    }
}
