<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCreditPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $customer = $this->route('customer');

        return $customer !== null && ($this->user()?->can('collectUtang', $customer) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:99999999.99'],
            'method' => ['required', 'in:cash,gcash'],
            'reference' => ['required_if:method,gcash', 'nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Enter the amount paid.',
            'amount.numeric' => 'Enter the amount as a number.',
            'amount.decimal' => 'Enter the amount with at most 2 decimal places.',
            'amount.gt' => 'Enter an amount greater than zero.',
            'amount.max' => 'That amount is too large to record.',
            'method.required' => 'Choose cash or GCash.',
            'method.in' => 'Choose cash or GCash.',
            'reference.required_if' => 'Enter the GCash reference number.',
            'reference.max' => 'The reference number can be at most 50 characters.',
            'notes.max' => 'Notes can be at most 500 characters.',
        ];
    }
}
